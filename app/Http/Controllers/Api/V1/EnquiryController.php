<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnquiryRequest;
use App\Mail\NewEnquiryMail;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Support\WhatsAppLinkBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EnquiryController extends Controller
{
    public function store(StoreEnquiryRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Silent honeypot drop for bots
        if (! empty($data['website'])) {
            return response()->json([
                'data' => [
                    'id' => null,
                    'status' => 'received',
                    'whatsapp_url' => WhatsAppLinkBuilder::forEnquiry($data),
                ],
            ], 201);
        }

        $product = null;
        if (! empty($data['product_id'])) {
            $product = Product::query()->find($data['product_id']);
        } elseif (! empty($data['product_slug'])) {
            $product = Product::query()->where('slug', $data['product_slug'])->first();
        }

        $enquiry = Enquiry::query()->create([
            'type' => $data['type'],
            'product_id' => $product?->id,
            'customer_name' => $data['customer_name'],
            'contact' => $data['contact'],
            'product_type' => $data['product_type'] ?? $product?->category?->name,
            'preferred_size' => $data['preferred_size'] ?? null,
            'quantity' => $data['quantity'] ?? null,
            'subject' => $data['subject'] ?? null,
            'customisation_notes' => $data['customisation_notes'] ?? null,
            'message' => $data['message'] ?? null,
            'status' => 'new',
        ]);

        $whatsappUrl = WhatsAppLinkBuilder::forEnquiry($data, $product);

        $brand = SiteSetting::getValue('brand', []);
        $notifyEmail = config('services.admin.email') ?: ($brand['email'] ?? null);
        if ($notifyEmail) {
            try {
                Mail::to($notifyEmail)->send(new NewEnquiryMail($enquiry->load('product')));
            } catch (\Throwable $e) {
                Log::warning('Failed to send enquiry email notification', [
                    'enquiry_id' => $enquiry->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'data' => [
                'id' => $enquiry->id,
                'status' => $enquiry->status,
                'whatsapp_url' => $whatsappUrl,
            ],
        ], 201);
    }
}
