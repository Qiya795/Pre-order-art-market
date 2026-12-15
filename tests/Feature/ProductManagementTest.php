<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PreorderPeriod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_product_with_a_photo_and_variants(): void
    {
        Storage::fake('public');
        $period = $this->createPeriod();
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'preorder_period_id' => $period->id,
            'name' => 'PMH Pin Button',
            'category' => 'Pin Button',
            'description' => 'Pin button bertema Project Hail Mary.',
            'base_price' => 15000,
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('pin.png'),
            'variants' => [
                ['name' => 'Desain sesuai ilustrasi admin', 'additional_price' => 99999],
            ],
        ]);

        $product = Product::where('name', 'PMH Pin Button')->firstOrFail();
        $response->assertRedirect(route('admin.products.index'));
        $this->assertSame('Pin Button', $product->category);
        $this->assertSame(15000, $product->base_price);
        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image);
        $variant = $product->variants()->firstOrFail();
        $this->assertSame('Desain sesuai ilustrasi admin', $variant->name);
        $this->assertSame(0, $variant->additional_price);
    }

    public function test_admin_can_replace_and_remove_a_product_photo_and_edit_variants(): void
    {
        Storage::fake('public');
        $product = $this->createProduct();
        $oldImage = UploadedFile::fake()->image('old.jpg')->store('products', 'public');
        $product->update(['image' => $oldImage]);
        $variant = $product->variants()->create([
            'name' => 'Desain awal',
            'additional_price' => 0,
            'is_active' => true,
        ]);
        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($oldImage));

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'preorder_period_id' => $product->preorder_period_id,
            'name' => 'PMH Keychain — Rocky',
            'category' => 'Keychain',
            'description' => 'Keychain Rocky.',
            'base_price' => 35000,
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('replacement.webp'),
            'variants' => [
                ['id' => $variant->id, 'name' => 'Desain Rocky', 'additional_price' => 77777],
            ],
        ])->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $replacementImage = $product->image;
        $this->assertNotSame($oldImage, $replacementImage);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($replacementImage);
        $this->assertSame('Desain Rocky', $variant->fresh()->name);
        $this->assertSame(0, $variant->fresh()->additional_price);

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'preorder_period_id' => $product->preorder_period_id,
            'name' => $product->name,
            'category' => $product->category,
            'description' => $product->description,
            'base_price' => $product->base_price,
            'is_active' => 1,
            'remove_image' => 1,
            'variants' => [
                ['id' => $variant->id, 'name' => 'Desain Rocky', 'additional_price' => 0],
            ],
        ])->assertRedirect(route('admin.products.index'));

        $this->assertNull($product->fresh()->image);
        Storage::disk('public')->assertMissing($replacementImage);
    }

    public function test_admin_cannot_upload_an_unsupported_photo_format(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $period = $this->createPeriod();

        $this->actingAs($admin)->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'preorder_period_id' => $period->id,
                'name' => 'Bad Image',
                'category' => 'Keychain',
                'base_price' => 10000,
                'image' => UploadedFile::fake()->create('photo.gif', 20, 'image/gif'),
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('products', ['name' => 'Bad Image']);
    }

    public function test_admin_cannot_upload_a_photo_larger_than_two_megabytes(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $period = $this->createPeriod();

        $this->actingAs($admin)->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'preorder_period_id' => $period->id,
                'name' => 'Oversized Image',
                'category' => 'Keychain',
                'base_price' => 10000,
                'image' => UploadedFile::fake()->image('large.jpg')->size(2049),
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('products', ['name' => 'Oversized Image']);
    }

    public function test_unauthenticated_visitors_cannot_access_product_management(): void
    {
        $this->get(route('admin.products.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_public_catalog_displays_product_photos_and_a_placeholder_when_missing(): void
    {
        Storage::fake('public');
        $period = $this->createPeriod();
        $withPhoto = $this->createProduct($period, [
            'name' => 'PMH Keychain — Rocky',
            'category' => 'Keychain',
        ]);
        $withPhoto->update(['image' => UploadedFile::fake()->image('rocky.png')->store('products', 'public')]);
        $this->createProduct($period, [
            'name' => 'PMH Sticker Pack',
            'category' => 'Sticker Pack',
        ]);

        $this->get(route('public.po.home', $period->slug))
            ->assertOk()
            ->assertSee('storage/'.$withPhoto->image)
            ->assertSee('PMH Keychain — Rocky')
            ->assertSee('Keychain')
            ->assertSee('Foto belum tersedia');
    }

    public function test_variant_does_not_increase_order_price_even_if_legacy_extra_price_exists(): void
    {
        $period = $this->createPeriod();
        $product = $this->createProduct($period, ['base_price' => 15000]);
        $variant = $product->variants()->create([
            'name' => 'Desain khusus',
            'additional_price' => 50000,
            'is_active' => true,
        ]);

        $this->withSession([
            'po_cart' => [
                $product->id.':'.$variant->id => [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'quantity' => 2,
                ],
            ],
        ])->post(route('public.po.checkout.store', $period->slug), [
            'full_name' => 'Buyer Test',
            'email' => 'buyer@example.test',
            'whatsapp' => '081234567890',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $item = OrderItem::where('order_id', $order->id)->firstOrFail();
        $this->assertSame(15000, $item->unit_price);
        $this->assertSame(30000, $item->subtotal);
        $this->assertSame(30000, $order->total);
        $this->assertSame(30000, $order->initial_payment);
    }

    public function test_database_seeder_adds_the_six_pmh_products_once_and_preserves_legacy_products(): void
    {
        $period = $this->createPeriod('october-art-market');
        $legacyProduct = $this->createProduct($period, [
            'name' => 'Tote Bag',
            'category' => null,
            'is_active' => true,
        ]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $expectedSlugs = [
            'pmh-pin-button',
            'pmh-keychain-ryland-grace',
            'pmh-keychain-rocky',
            'pmh-sticker-pack',
            'ryland-grace-plushie',
            'grace-blanket-handkerchief',
        ];

        $this->assertSame(6, Product::whereIn('slug', $expectedSlugs)->count());
        $this->assertSame(6, ProductVariant::whereIn('product_id', Product::whereIn('slug', $expectedSlugs)->select('id'))->count());
        $this->assertSame('PMH Pin Button', Product::where('slug', 'pmh-pin-button')->firstOrFail()->name);
        $this->assertSame('Pin Button', Product::where('slug', 'pmh-pin-button')->firstOrFail()->category);
        $this->assertSame(15000, Product::where('slug', 'pmh-pin-button')->firstOrFail()->base_price);
        $this->assertSame(35000, Product::where('slug', 'pmh-keychain-ryland-grace')->firstOrFail()->base_price);
        $this->assertSame(35000, Product::where('slug', 'pmh-keychain-rocky')->firstOrFail()->base_price);
        $this->assertSame(20000, Product::where('slug', 'pmh-sticker-pack')->firstOrFail()->base_price);
        $this->assertSame(120000, Product::where('slug', 'ryland-grace-plushie')->firstOrFail()->base_price);
        $this->assertSame(30000, Product::where('slug', 'grace-blanket-handkerchief')->firstOrFail()->base_price);
        $this->assertFalse($legacyProduct->fresh()->is_active);
        $this->assertSame(7, Product::count());
    }

    public function test_product_with_order_history_cannot_be_deleted_from_admin(): void
    {
        $period = $this->createPeriod();
        $product = $this->createProduct($period);
        $customer = Customer::create([
            'full_name' => 'Buyer Test',
            'email' => 'buyer@example.test',
            'whatsapp' => '081234567890',
        ]);
        $order = Order::create([
            'preorder_period_id' => $period->id,
            'customer_id' => $customer->id,
            'order_code' => 'PO-TEST-0001',
            'payment_token' => str_repeat('a', 64),
            'subtotal' => 15000,
            'total' => 15000,
            'initial_payment' => 15000,
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'unit_price' => 15000,
            'quantity' => 1,
            'subtotal' => 15000,
        ]);
        $admin = User::factory()->create();

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasErrors('product');

        $this->assertModelExists($product);
        $this->assertModelExists($item);
    }

    private function createPeriod(string $slug = 'test-art-market'): PreorderPeriod
    {
        return PreorderPeriod::create([
            'name' => 'Test Art Market',
            'slug' => $slug,
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
            'is_published' => true,
        ]);
    }

    private function createProduct(?PreorderPeriod $period = null, array $attributes = []): Product
    {
        $period ??= $this->createPeriod();

        return Product::create(array_merge([
            'preorder_period_id' => $period->id,
            'slug' => 'test-product-'.$period->id.'-'.Product::count(),
            'name' => 'Test Product',
            'category' => 'Test Category',
            'description' => 'Test description',
            'base_price' => 10000,
            'is_active' => true,
        ], $attributes));
    }
}
