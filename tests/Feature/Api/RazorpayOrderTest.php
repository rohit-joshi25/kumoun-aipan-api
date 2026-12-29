<?php

namespace Tests\Feature\Api;

use App\Mail\OrderPaidMail;
use App\Models\Order;
use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RazorpayOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'razorpay.key_id' => 'rzp_test_123456',
            'razorpay.key_secret' => 'test_secret_abcdef',
            'razorpay.webhook_secret' => 'whsec_test_999',
        ]);

        $this->seed([
            SiteSettingSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
        ]);
    }

    public function test_order_rejects_non_fixed_price_products(): void
    {
        $product = Product::query()->firstOrFail();

        $this->postJson('/api/v1/orders', [
            'customer_name' => 'Rohan Rawat',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Mall Road',
            'city' => 'Nainital',
            'state' => 'Uttarakhand',
            'pincode' => '263001',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0']);
    }

    public function test_order_creation_calculates_price_server_side_and_verifies_signature(): void
    {
        Mail::fake();
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpTest001',
                'amount' => 299800,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
        ]);

        $product = Product::query()->firstOrFail();
        $product->update([
            'pricing_type' => 'fixed',
            'price_inr' => 1499,
        ]);

        // Even if a malicious client sends unit_price: 1, server ignores it and charges 2 * 1499 * 100 paise.
        $orderRes = $this->postJson('/api/v1/orders', [
            'customer_name' => 'Kavita Joshi',
            'customer_email' => 'kavita@example.com',
            'customer_phone' => '+91 98765 43210',
            'shipping_address' => 'Aincholi',
            'city' => 'Pithoragarh',
            'state' => 'Uttarakhand',
            'pincode' => '262530',
            'items' => [
                ['slug' => $product->slug, 'quantity' => 2, 'unit_price' => 1],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.razorpay_order_id', 'order_RzpTest001')
            ->assertJsonPath('data.amount', 299800)
            ->assertJsonPath('data.key_id', 'rzp_test_123456');

        $orderNumber = $orderRes->json('data.order_number');
        $this->assertDatabaseHas('orders', [
            'order_number' => $orderNumber,
            'total_paise' => 299800,
            'status' => 'pending',
        ]);

        // Tampered signature must be rejected
        $this->postJson('/api/v1/payments/verify', [
            'order_number' => $orderNumber,
            'razorpay_order_id' => 'order_RzpTest001',
            'razorpay_payment_id' => 'pay_RzpTest001',
            'razorpay_signature' => 'invalid_signature',
        ])->assertStatus(400);

        $validSig = hash_hmac('sha256', 'order_RzpTest001|pay_RzpTest001', 'test_secret_abcdef');

        $this->postJson('/api/v1/payments/verify', [
            'order_number' => $orderNumber,
            'razorpay_order_id' => 'order_RzpTest001',
            'razorpay_payment_id' => 'pay_RzpTest001',
            'razorpay_signature' => $validSig,
        ])->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.verified', true);

        Mail::assertSent(OrderPaidMail::class, 1);

        // Status lookup requires matching phone/email
        $this->getJson("/api/v1/orders/{$orderNumber}?contact=wrong@example.com")->assertNotFound();
        $this->getJson("/api/v1/orders/{$orderNumber}?contact=9876543210")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.total_inr', 2998);
    }

    public function test_razorpay_webhook_verifies_signature_and_is_idempotent(): void
    {
        Mail::fake();
        $order = Order::query()->create([
            'order_number' => 'KAA-2026-HOOK01',
            'customer_name' => 'Deepak Pant',
            'customer_phone' => '9988776655',
            'shipping_address' => 'Haldwani',
            'city' => 'Nainital',
            'state' => 'Uttarakhand',
            'pincode' => '263139',
            'country' => 'IN',
            'subtotal_paise' => 149900,
            'shipping_paise' => 0,
            'total_paise' => 149900,
            'currency' => 'INR',
            'status' => 'pending',
            'razorpay_order_id' => 'order_Hook01',
        ]);

        $body = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_Hook01',
                        'order_id' => 'order_Hook01',
                        'amount' => 149900,
                        'method' => 'upi',
                    ],
                ],
            ],
        ]);

        // Bad signature rejected
        $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => 'bad_sig',
        ], $body)->assertStatus(400);

        $sig = hash_hmac('sha256', $body, 'whsec_test_999');

        // First valid webhook marks paid & sends email
        $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
        ], $body)->assertOk();

        $this->assertEquals('paid', $order->fresh()->status);
        $this->assertDatabaseHas('payments', [
            'razorpay_payment_id' => 'pay_Hook01',
            'status' => 'captured',
            'method' => 'upi',
            'signature_verified' => true,
        ]);
        Mail::assertSent(OrderPaidMail::class, 1);

        // Duplicate webhook is ignored cleanly (no second email)
        $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $sig,
        ], $body)->assertOk();

        Mail::assertSent(OrderPaidMail::class, 1);
    }
}
