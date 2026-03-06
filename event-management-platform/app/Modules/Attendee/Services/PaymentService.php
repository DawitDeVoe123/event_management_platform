<?php

namespace App\Modules\Attendee\Services;

use App\Modules\Attendee\Models\Payment;
use App\Modules\Attendee\Models\Booking;
use App\Modules\Attendee\Models\AttendeeSetting;
use App\Modules\Attendee\Events\PaymentReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    protected $gateways = [];
    protected $stripeGateway;
    protected $paypalGateway;
    
    public function __construct(
        StripeGateway $stripeGateway,
        PayPalGateway $paypalGateway
    ) {
        $this->stripeGateway = $stripeGateway;
        $this->paypalGateway = $paypalGateway;
        
        $this->initializeGateways();
    }
    
    /**
     * Initialize payment gateways based on settings
     */
    protected function initializeGateways()
    {
        if (AttendeeSetting::get('stripe_enabled', false)) {
            $this->gateways['stripe'] = $this->stripeGateway;
        }
        
        if (AttendeeSetting::get('paypal_enabled', false)) {
            $this->gateways['paypal'] = $this->paypalGateway;
        }
    }
    
    /**
     * Process a payment
     */
    public function processPayment(Booking $booking, $method, $paymentData = [])
    {
        DB::beginTransaction();
        
        try {
            $payment = Payment::create([
                'booking_id' => $booking->id,
                'amount' => $booking->final_price,
                'currency' => AttendeeSetting::get('currency', 'USD'),
                'payment_method' => $method,
                'status' => 'pending',
                'payment_details' => $paymentData
            ]);
            
            // Process with gateway if available
            if (isset($this->gateways[$method])) {
                $result = $this->gateways[$method]->charge($payment, $paymentData);
                
                if ($result['success']) {
                    $payment->update([
                        'status' => 'completed',
                        'transaction_id' => $result['transaction_id'],
                        'paid_at' => now(),
                        'payment_details' => array_merge($payment->payment_details ?? [], $result['details'] ?? [])
                    ]);
                    
                    $booking->update([
                        'payment_id' => $payment->id,
                        'payment_status' => 'paid'
                    ]);
                    
                    DB::commit();
                    
                    event(new PaymentReceived($payment));
                    
                    return $payment;
                } else {
                    $payment->update([
                        'status' => 'failed',
                        'payment_details' => array_merge($payment->payment_details ?? [], ['error' => $result['error']])
                    ]);
                    
                    DB::commit();
                    
                    throw new \Exception($result['error'] ?? 'Payment failed');
                }
            } else {
                // Manual payment method (bank transfer, cash, etc.)
                $payment->update(['status' => 'pending_manual']);
                DB::commit();
                
                return $payment;
            }
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment processing failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Process a refund
     */
    public function processRefund(Payment $payment, $amount = null, $reason = null)
    {
        $refundAmount = $amount ?? $payment->amount;
        
        if ($refundAmount > $payment->amount) {
            throw new \Exception('Refund amount cannot exceed payment amount');
        }
        
        DB::beginTransaction();
        
        try {
            // Process refund through gateway if available
            if (isset($this->gateways[$payment->payment_method]) && $payment->transaction_id) {
                $result = $this->gateways[$payment->payment_method]->refund($payment, $refundAmount, $reason);
                
                if (!$result['success']) {
                    throw new \Exception($result['error'] ?? 'Refund failed');
                }
            }
            
            $refundDetails = [
                'amount' => $refundAmount,
                'reason' => $reason,
                'refunded_at' => now(),
                'refunded_by' => auth()->id()
            ];
            
            $payment->update([
                'status' => 'refunded',
                'refund_details' => array_merge($payment->refund_details ?? [], $refundDetails)
            ]);
            
            $payment->booking->update(['status' => 'refunded']);
            
            DB::commit();
            
            return $payment;
            
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Mark a payment as paid manually
     */
    public function markAsPaid(Booking $booking, $method, $reference = null)
    {
        DB::beginTransaction();
        
        try {
            $payment = Payment::create([
                'booking_id' => $booking->id,
                'amount' => $booking->final_price,
                'currency' => AttendeeSetting::get('currency', 'USD'),
                'payment_method' => $method,
                'status' => 'completed',
                'transaction_id' => $reference ?? 'MANUAL-' . uniqid(),
                'paid_at' => now()
            ]);
            
            $booking->update([
                'payment_id' => $payment->id,
                'payment_status' => 'paid',
                'status' => 'confirmed'
            ]);
            
            DB::commit();
            
            event(new PaymentReceived($payment));
            
            return $payment;
            
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * Get payment statistics
     */
    public function getPaymentStats()
    {
        return [
            'total' => Payment::sum('amount'),
            'completed' => Payment::where('status', 'completed')->sum('amount'),
            'pending' => Payment::where('status', 'pending')->sum('amount'),
            'failed' => Payment::where('status', 'failed')->sum('amount'),
            'refunded' => Payment::where('status', 'refunded')->sum('amount'),
            'count' => [
                'total' => Payment::count(),
                'completed' => Payment::where('status', 'completed')->count(),
                'pending' => Payment::where('status', 'pending')->count(),
            ]
        ];
    }
}