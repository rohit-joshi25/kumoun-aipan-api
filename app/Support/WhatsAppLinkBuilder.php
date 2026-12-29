<?php

namespace App\Support;

use App\Models\Product;
use App\Models\SiteSetting;

class WhatsAppLinkBuilder
{
    public static function cleanNumber(): string
    {
        $brand = SiteSetting::getValue('brand', []);
        $raw = (string) ($brand['whatsapp_number'] ?? '917876516970');

        return preg_replace('/\D+/', '', $raw) ?: '';
    }

    public static function siteUrl(): string
    {
        $brand = SiteSetting::getValue('brand', []);

        return rtrim((string) ($brand['site_url'] ?? config('app.url')), '/');
    }

    public static function brandName(): string
    {
        $brand = SiteSetting::getValue('brand', []);

        return (string) ($brand['name'] ?? config('app.name', 'Kumoun Aipan Art'));
    }

    public static function url(string $message): string
    {
        $phone = self::cleanNumber();
        $encoded = rawurlencode($message);

        return $phone !== ''
            ? "https://wa.me/{$phone}?text={$encoded}"
            : "https://wa.me/?text={$encoded}";
    }

    public static function forEnquiry(array $data, ?Product $product = null): string
    {
        $brandName = self::brandName();
        $type = $data['type'] ?? 'contact';

        if ($type === 'product' && $product) {
            $priceText = match ($product->pricing_type) {
                'fixed' => $product->price_inr ? '₹'.number_format($product->price_inr) : 'Ask price on WhatsApp',
                'starting' => $product->starting_price_inr ? '₹'.number_format($product->starting_price_inr) : 'Ask price on WhatsApp',
                default => $product->price_label ?: 'Ask price on WhatsApp',
            };
            $qty = (int) ($data['quantity'] ?? 1);
            $productUrl = self::siteUrl()."/product/{$product->slug}";

            $lines = [
                "Namaste {$brandName},",
                'I would like to order / enquire about this handmade piece:',
                '',
                "• Product Name: {$product->name}",
                "• Product ID: {$product->sku}",
                "• Price: {$priceText}",
                "• Quantity: {$qty}",
                "• Product Link: {$productUrl}",
            ];

            if (! empty($data['message'])) {
                $lines[] = "• Message: {$data['message']}";
            }

            return self::url(implode("\n", $lines));
        }

        if ($type === 'custom_order') {
            $lines = [
                "Namaste {$brandName},",
                'I would like to request a Custom Aipan Order:',
                '',
                "• Name: {$data['customer_name']}",
                "• Contact: {$data['contact']}",
                '• Product Type: '.($data['product_type'] ?? 'Custom piece'),
                '• Preferred Size: '.($data['preferred_size'] ?: 'Open to suggestions'),
                '• Customisation: '.($data['customisation_notes'] ?? 'N/A'),
            ];

            if (! empty($data['message'])) {
                $lines[] = "• Message: {$data['message']}";
            }

            return self::url(implode("\n", $lines));
        }

        $lines = [
            "Namaste {$brandName},",
            ! empty($data['subject']) ? "Regarding: {$data['subject']}" : 'I have an enquiry:',
            '',
            "• Name: {$data['customer_name']}",
            "• Contact: {$data['contact']}",
        ];

        if (! empty($data['message'])) {
            $lines[] = "• Message: {$data['message']}";
        }

        return self::url(implode("\n", $lines));
    }
}
