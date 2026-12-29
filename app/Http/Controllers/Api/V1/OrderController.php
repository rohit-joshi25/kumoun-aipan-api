<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(CreateOrderRequest $request, RazorpayService $razorpay): JsonResponse
    {
        if (! $razorpay->isConfigured()) {
            return response()->json([
                'message' => 'Online payments are not configured yet. Please order via WhatsApp.',
            ], 503);
        }

        $data = $request->validated();

        $resolvedItems = [];
        $subtotalPaise = 0;

        foreach ($data['items'] as $index => $line) {
            $product = null;
            if (! empty($line['product_id'])) {
                $product = Product::query()->where('is_active', true)->find($line['product_id']);
            } elseif (! empty($line['slug'])) {
                $product = Product::query()->where('is_active', true)->where('slug', $line['slug'])->first();
            }

            if (! $product) {
                throw ValidationException::withMessages([
                    "items.{$index}" => 'Selected product is unavailable.',
                ]);
            }

            if ($product->pricing_type !== 'fixed' || ! $product->price_inr || $product->price_inr < 1) {
                throw ValidationException::withMessages([
                    "items.{$index}" => "{$product->name} does not have a fixed online price yet. Please order via WhatsApp.",
                ]);
            }

            $quantity = (int) $line['quantity'];
            $unitPaise = $product->price_inr * 100;
            $lineTotalPaise = $unitPaise * $quantity;
            $subtotalPaise += $lineTotalPaise;

            $resolvedItems[] = [
                'product' => $product,
                'quantity' => $quantity,
                'unit_price_paise' => $unitPaise,
                'line_total_paise' => $lineTotalPaise,
                'customisation' => $line['customisation'] ?? null,
            ];
        }

        // Shipping is kept at 0 by default until a flat/zone shipping policy is confirmed.
        $shippingPaise = 0;
        $totalPaise = $subtotalPaise + $shippingPaise;

        $order = DB::transaction(function () use ($data, $resolvedItems, $subtotalPaise, $shippingPaise, $totalPaise) {
            $orderNumber = 'KAA-'.now()->format('Y').'-'.strtoupper(Str::random(6));
            while (Order::query()->where('order_number', $orderNumber)->exists()) {
                $orderNumber = 'KAA-'.now()->format('Y').'-'.strtoupper(Str::random(6));
            }

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? null,
                'customer_phone' => $data['customer_phone'],
                'shipping_address' => $data['shipping_address'],
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'country' => strtoupper($data['country'] ?? 'IN'),
                'subtotal_paise' => $subtotalPaise,
                'shipping_paise' => $shippingPaise,
                'total_paise' => $totalPaise,
                'currency' => config('razorpay.currency', 'INR'),
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($resolvedItems as $item) {
                $order->items()->create([
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'sku' => $item['product']->sku,
                    'unit_price_paise' => $item['unit_price_paise'],
                    'quantity' => $item['quantity'],
                    'line_total_paise' => $item['line_total_paise'],
                    'customisation' => $item['customisation'],
                ]);
            }

            return $order;
        });

        try {
            $rzpOrder = $razorpay->createOrder(
                $totalPaise,
                $order->order_number,
                [
                    'order_number' => $order->order_number,
                    'customer_phone' => $order->customer_phone,
                ],
            );
        } catch (\Throwable $e) {
            $order->update(['status' => 'cancelled']);

            return response()->json([
                'message' => 'Could not initiate payment gateway. Please try again or order on WhatsApp.',
            ], 502);
        }

        $rzpOrderId = (string) ($rzpOrder['id'] ?? '');
        $order->update(['razorpay_order_id' => $rzpOrderId]);

        Payment::query()->create([
            'order_id' => $order->id,
            'provider' => 'razorpay',
            'razorpay_order_id' => $rzpOrderId,
            'status' => 'created',
            'amount_paise' => $totalPaise,
            'raw_payload' => $rzpOrder,
        ]);

        return response()->json([
            'data' => [
                'order_number' => $order->order_number,
                'razorpay_order_id' => $rzpOrderId,
                'amount' => $totalPaise,
                'currency' => $order->currency,
                'key_id' => $razorpay->keyId(),
                'customer' => [
                    'name' => $order->customer_name,
                    'email' => $order->customer_email,
                    'contact' => $order->customer_phone,
                ],
            ],
        ], 201);
    }

    public function show(Request $request, string $orderNumber): JsonResponse
    {
        $contact = trim((string) $request->query('contact', ''));
        if ($contact === '') {
            return response()->json([
                'message' => 'Please provide the phone or email used on the order.',
            ], 422);
        }

        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with('items')
            ->firstOrFail();

        $normalizedInputPhone = preg_replace('/\D+/', '', $contact);
        $normalizedOrderPhone = preg_replace('/\D+/', '', $order->customer_phone);

        $phoneMatch = $normalizedInputPhone !== ''
            && str_ends_with($normalizedOrderPhone, substr($normalizedInputPhone, -10));
        $emailMatch = $order->customer_email
            && strcasecmp($order->customer_email, $contact) === 0;

        if (! $phoneMatch && ! $emailMatch) {
            return response()->json([
                'message' => 'Order not found for the provided contact.',
            ], 404);
        }

        return response()->json([
            'data' => [
                'order_number' => $order->order_number,
                'status' => $order->status,
                'currency' => $order->currency,
                'subtotal_inr' => $order->subtotal_paise / 100,
                'shipping_inr' => $order->shipping_paise / 100,
                'total_inr' => $order->total_paise / 100,
                'tracking_number' => $order->tracking_number,
                'created_at' => $order->created_at?->toIso8601String(),
                'items' => $order->items->map(fn ($item) => [
                    'product_name' => $item->product_name,
                    'sku' => $item->sku,
                    'quantity' => $item->quantity,
                    'unit_price_inr' => $item->unit_price_paise / 100,
                    'line_total_inr' => $item->line_total_paise / 100,
                ])->values()->all(),
            ],
        ]);
    }
}
