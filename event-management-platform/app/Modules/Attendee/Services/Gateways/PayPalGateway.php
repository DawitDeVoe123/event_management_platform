<?php

namespace App\Modules\Attendee\Services\Gateways;

use PayPalCheckoutSdk\Core\PayPalHttpClient;
use PayPalCheckoutSdk\Core\SandboxEnvironment;
use PayPalCheckoutSdk\Core\ProductionEnvironment;
use PayPalCheckoutSdk\Orders\OrdersCreateRequest;
use PayPalCheckoutSdk\Orders\OrdersCaptureRequest;
use App\Modules\Attendee\Models\Payment;

class PayPalGateway
{
    protected $client;
    
    public function __construct()
    {
        $environment = app()->environment('production')
            ? new ProductionEnvironment(
                config('services.paypal.client_id'),
                config('services.paypal.secret')
              )
            : new SandboxEnvironment(
                config('services.paypal.client_id'),
                config('services.paypal.secret')
              );
              
        $this->client = new PayPalHttpClient($environment);
    }
    
    /**
     * Process a charge
     */
    public function charge(Payment $payment, array $data = [])
    {
        try {
            $request = new OrdersCreateRequest();
            $request->prefer('return=representation');
            $request->body = [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $payment->booking_id,
                    'amount' => [
                        'currency_code' => $payment->currency,
                        'value' => number_format($payment->amount, 2, '.', '')
                    ],
                    'custom_id' => $payment->id
                ]],
                'application_context' => [
                    'return_url' => route('attendee.front.payments.success', $payment->booking),
                    'cancel_url' => route('attendee.front.payments.cancel', $payment->booking)
                ]
            ];
            
            $response = $this->client->execute($request);
            
            if ($response->statusCode == 201) {
                return [
                    'success' => true,
                    'transaction_id' => $response->result->id,
                    'details' => [
                        'status' => $response->result->status,
                        'approval_url' => $this->getApprovalUrl($response->result)
                    ]
                ];
            }
            
            return [
                'success' => false,
                'error' => 'Failed to create PayPal order'
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Capture an order
     */
    public function capture($orderId)
    {
        try {
            $request = new OrdersCaptureRequest($orderId);
            $response = $this->client->execute($request);
            
            if ($response->statusCode == 201) {
                return [
                    'success' => true,
                    'details' => $response->result
                ];
            }
            
            return [
                'success' => false,
                'error' => 'Failed to capture payment'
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
        // PayPal refund implementation
        try {
            // In a real implementation, you would call PayPal's refund API here
            return [
                'success' => true,
                'refund_id' => 'REFUND_' . uniqid(),
                'details' => [
                    'amount' => $amount,
                    'reason' => $reason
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
     * Get approval URL from order
     */
    protected function getApprovalUrl($order)
    {
        foreach ($order->links as $link) {
            if ($link->rel === 'approve') {
                return $link->href;
            }
        }
        
        return null;
    }
}