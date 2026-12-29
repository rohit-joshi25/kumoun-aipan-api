<?php

namespace Tests\Feature\Api;

use App\Mail\NewEnquiryMail;
use App\Models\Testimonial;
use Database\Seeders\CategorySeeder;
use Database\Seeders\GalleryItemSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CatalogueApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            SiteSettingSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            GalleryItemSeeder::class,
        ]);
    }

    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('service', 'kumoun-aipan-api');
    }

    public function test_bootstrap_returns_settings_categories_and_featured_products(): void
    {
        $this->getJson('/api/v1/bootstrap')
            ->assertOk()
            ->assertJsonPath('data.settings.name', 'Kumoun Aipan Art')
            ->assertJsonCount(6, 'data.categories')
            ->assertJsonPath('data.productsCount', 18)
            ->assertJsonCount(6, 'data.galleryPreview');
    }

    public function test_products_filtering_and_detail_endpoints(): void
    {
        $this->getJson('/api/v1/products?category=aipan-wall-clocks')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'kumaoni-mandala-handpainted-wall-clock');

        $this->getJson('/api/v1/products?search=Kedarnath')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/v1/products/kumaoni-mandala-handpainted-wall-clock')
            ->assertOk()
            ->assertJsonPath('data.id', 'KAA-WC-001')
            ->assertJsonCount(5, 'data.images')
            ->assertJsonCount(3, 'related');

        $this->getJson('/api/v1/products/does-not-exist')->assertNotFound();
    }

    public function test_product_exposes_cut_price_and_discount_percent(): void
    {
        $product = \App\Models\Product::query()
            ->where('slug', 'kumaoni-mandala-handpainted-wall-clock')
            ->firstOrFail();

        $product->update([
            'pricing_type' => 'fixed',
            'price_inr' => 1499,
            'compare_at_price_inr' => 1999,
        ]);

        $this->getJson('/api/v1/products/kumaoni-mandala-handpainted-wall-clock')
            ->assertOk()
            ->assertJsonPath('data.price', 1499)
            ->assertJsonPath('data.compareAtPrice', 1999)
            ->assertJsonPath('data.discountPercent', 25);
    }

    public function test_gallery_and_testimonials_endpoints(): void
    {
        $this->getJson('/api/v1/gallery')
            ->assertOk()
            ->assertJsonPath('meta.total', 16);

        $this->getJson('/api/v1/gallery?category=aipan-wall-clocks')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        Testimonial::query()->create([
            'name' => 'Hidden Reviewer',
            'quote' => 'Not approved yet',
            'is_approved' => false,
        ]);

        Testimonial::query()->create([
            'name' => 'Approved Reviewer',
            'location' => 'Dehradun',
            'quote' => 'Beautiful brushwork!',
            'is_approved' => true,
        ]);

        $this->getJson('/api/v1/testimonials')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Approved Reviewer');
    }

    public function test_enquiry_creation_validation_email_and_honeypot(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/enquiries', [
            'type' => 'custom_order',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_name', 'contact']);

        $response = $this->postJson('/api/v1/enquiries', [
            'type' => 'custom_order',
            'customer_name' => 'Aarti Bisht',
            'contact' => '+91 98111 22334',
            'product_type' => 'Photo Frames',
            'preferred_size' => '12x16 in',
            'customisation_notes' => 'Add wedding date',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'new');

        $this->assertStringStartsWith('https://wa.me/', $response->json('data.whatsapp_url'));
        $this->assertDatabaseHas('enquiries', [
            'customer_name' => 'Aarti Bisht',
            'type' => 'custom_order',
            'status' => 'new',
        ]);
        Mail::assertSent(NewEnquiryMail::class);

        // Honeypot silently drops spam without persisting
        $this->postJson('/api/v1/enquiries', [
            'type' => 'contact',
            'customer_name' => 'Spam Bot',
            'contact' => 'bot@spam.example',
            'website' => 'https://spam.example',
        ])->assertCreated()
            ->assertJsonPath('data.id', null);

        $this->assertDatabaseMissing('enquiries', ['customer_name' => 'Spam Bot']);
    }

    public function test_sitemap_xml_contains_categories_and_products(): void
    {
        $response = $this->get('/sitemap.xml')
            ->assertOk();

        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('/product/kumaoni-mandala-handpainted-wall-clock', $response->getContent());
        $this->assertStringContainsString('/shop?category=aipan-wall-clocks', $response->getContent());
    }
}
