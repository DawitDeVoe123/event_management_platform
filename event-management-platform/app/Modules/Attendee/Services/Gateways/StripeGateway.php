<?php

namespace App\Modules\Attendee\Services\Gateways;

use Stripe\Stripe;
use Stripe\PaymentIntent;
use Stripe\Refund;
use App\Modules\Attendee\Models\Payment;

class StripeGateway
{
    protected $secretKey;
    
    public function __construct()
    {
        $this->secretKey = config('services.stripe.secret');
        Stripe::setApiKey($this->secretKey);
    }
    
    /**
     * Process a charge
     */
    public function charge(Payment $payment, array $data = [])
    {
        try {
            $intent = PaymentIntent::create([
                'amount' => $payment->amount * 100, // Convert to cents
                'currency' => strtolower($payment->currency),
                'payment_method' => $data['payment_method_id'] ?? null,
                'confirmation_method' => 'manual',
                'confirm' => true,
                'metadata' => [
                    'booking_id' => $payment->booking_id,
                    'payment_id' => $payment->id
                ]
            ]);
            
            return [
                'success' => true,
                'transaction_id' => $intent->id,
                'details' => [
                    'status' => $intent->status,
                    'payment_method' => $intent->payment_method,
                    'client_secret' => $intent->client_secret
                ]
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Process a refund
     */
    public function refund(Payment $payment, $amount, $reason = null)
    {
        try {
            $refund = Refund::create([
                'payment_intent' => $payment->transaction_id,
                'amount' => $amount * 100,
                'reason' => $reason === 'duplicate' ? 'duplicate' : 'requested_by_customer'
            ]);
            
            return [
                'success' => true,
                'refund_id' => $refund->id,
                'details' => [
                    'status' => $refund->status,
                    'amount' => $refund->amount / 100
                ]
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}