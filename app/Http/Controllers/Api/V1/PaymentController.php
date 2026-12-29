<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\OrderPaidMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SiteSetting;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{
    public function verify(Request $request, RazorpayService $razorpay): JsonResponse
    {
        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:60'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        $order = Order::query()
            ->where('order_number', $data['order_number'])
            ->where('razorpay_order_id', $data['razorpay_order_id'])
            ->firstOrFail();

        if (! $razorpay->verifyPaymentSignature(
            $data['razorpay_order_id'],
            $data['razorpay_payment_id'],
            $data['razorpay_signature'],
        )) {
            return response()->json([
                'message' => 'Payment signature verification failed.',
            ], 400);
        }

        $newlyPaid = $this->markOrderPaid(
            $order,
            $data['razorpay_order_id'],
            $data['razorpay_payment_id'],
            $order->total_paise,
            null,
            true,
            $data,
        );

        if ($newlyPaid) {
            $this->notifyOwner($order->fresh('items'));
        }

        return response()->json([
            'data' => [
                'order_number' => $order->order_number,
                'status' => $order->fresh()->status,
                'verified' => true,
            ],
        ]);
    }

    public function webhook(Request $request, RazorpayService $razorpay): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');

        if (! $razorpay->verifyWebhookSignature($rawBody, $signature)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 400);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid JSON payload.'], 400);
        }

        $event = (string) ($payload['event'] ?? '');
        $entity = $payload['payload']['payment']['entity'] ?? [];
        $rzpOrderId = (string) ($entity['order_id'] ?? '');
        $rzpPaymentId = (string) ($entity['id'] ?? '');
        $amountPaise = (int) ($entity['amount'] ?? 0);
        $method = isset($entity['method']) ? (string) $entity['method'] : null;

        if ($rzpOrderId === '') {
            return response()->json(['status' => 'ignored']);
        }

        $order = Order::query()->where('razorpay_order_id', $rzpOrderId)->first();
        if (! $order) {
            Log::warning('Razorpay webhook for unknown order', ['razorpay_order_id' => $rzpOrderId, 'event' => $event]);

            return response()->json(['status' => 'ignored']);
        }

        if ($event === 'payment.captured') {
            $newlyPaid = $this->markOrderPaid(
                $order,
                $rzpOrderId,
                $rzpPaymentId,
                $amountPaise > 0 ? $amountPaise : $order->total_paise,
                $method,
                true,
                $payload,
            );
            if ($newlyPaid) {
                $this->notifyOwner($order->fresh('items'));
            }
        } elseif ($event === 'payment.failed') {
            Payment::query()->updateOrCreate(
                ['razorpay_order_id' => $rzpOrderId, 'razorpay_payment_id' => $rzpPaymentId ?: null],
                [
                    'order_id' => $order->id,
                    'provider' => 'razorpay',
                    'status' => 'failed',
                    'amount_paise' => $amountPaise > 0 ? $amountPaise : $order->total_paise,
                    'method' => $method,
                    'signature_verified' => true,
                    'raw_payload' => $payload,
                ],
            );
        } elseif ($event === 'refund.processed') {
            $order->update(['status' => 'refunded']);
            Payment::query()
                ->where('razorpay_order_id', $rzpOrderId)
                ->update(['status' => 'refunded']);
        }

        return response()->json(['status' => 'ok']);
    }

    private function markOrderPaid(
        Order $order,
        string $rzpOrderId,
        string $rzpPaymentId,
        int $amountPaise,
        ?string $method,
        bool $signatureVerified,
        array $payload,
    ): bool {
        return DB::transaction(function () use ($order, $rzpOrderId, $rzpPaymentId, $amountPaise, $method, $signatureVerified, $payload) {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $payment = Payment::query()
                ->where('razorpay_order_id', $rzpOrderId)
                ->first();

            if ($payment && $payment->status === 'captured' && $payment->razorpay_payment_id === $rzpPaymentId) {
                return false;
            }

            if ($payment) {
                $payment->update([
                    'razorpay_payment_id' => $rzpPaymentId,
                    'status' => 'captured',
                    'amount_paise' => $amountPaise,
                    'method' => $method ?: $payment->method,
                    'signature_verified' => $signatureVerified,
                    'raw_payload' => $payload,
                    'paid_at' => $payment->paid_at ?: now(),
                ]);
            } else {
                Payment::query()->create([
                    'order_id' => $locked->id,
                    'provider' => 'razorpay',
                    'razorpay_order_id' => $rzpOrderId,
                    'razorpay_payment_id' => $rzpPaymentId,
                    'status' => 'captured',
                    'amount_paise' => $amountPaise,
                    'method' => $method,
                    'signature_verified' => $signatureVerified,
                    'raw_payload' => $payload,
                    'paid_at' => now(),
                ]);
            }

            $wasAlreadyPaid = in_array($locked->status, ['paid', 'crafting', 'shipped', 'delivered', 'refunded'], true);
            if (! $wasAlreadyPaid) {
                $locked->update(['status' => 'paid']);

                return true;
            }

            return false;
        });
    }

    private function notifyOwner(Order $order): void
    {
        $brand = SiteSetting::getValue('brand', []);
        $notifyEmail = config('services.admin.email') ?: ($brand['email'] ?? null);

        if (! $notifyEmail) {
            return;
        }

        try {
            Mail::to($notifyEmail)->send(new OrderPaidMail($order));
        } catch (\Throwable $e) {
            Log::warning('Failed to send order paid email', [
                'order_number' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
