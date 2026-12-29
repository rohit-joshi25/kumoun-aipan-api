<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class RazorpayService
{
    public function keyId(): ?string
    {
        $value = config('razorpay.key_id');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function keySecret(): ?string
    {
        $value = config('razorpay.key_secret');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function webhookSecret(): ?string
    {
        $value = config('razorpay.webhook_secret');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function isConfigured(): bool
    {
        return $this->keyId() !== null && $this->keySecret() !== null;
    }

    /**
     * Create an order on Razorpay (amount must be in smallest currency unit: paise).
     *
     * @param  array<string, mixed>  $notes
     * @return array<string, mixed>
     */
    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Razorpay keys are not configured.');
        }

        $response = Http::withBasicAuth($this->keyId(), $this->keySecret())
            ->acceptJson()
            ->timeout(15)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountPaise,
                'currency' => config('razorpay.currency', 'INR'),
                'receipt' => $receipt,
                'notes' => $notes,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Razorpay order creation failed: '.$response->body()
            );
        }

        return (array) $response->json();
    }

    public function verifyPaymentSignature(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
    {
        $secret = $this->keySecret();
        if (! $secret || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', "{$razorpayOrderId}|{$razorpayPaymentId}", $secret);

        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = $this->webhookSecret();
        if (! $secret || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signature);
    }
}
