<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\PreorderPeriod;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('variants', 'preorderPeriod')->latest()->get();

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        $periods = PreorderPeriod::all();
        $product = new Product;

        return view('admin.products.create', compact('periods', 'product'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'preorder_period_id' => ['required', 'exists:preorder_periods,id'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'base_price' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'variants' => ['nullable', 'array'],
            'variants.*.name' => ['required', 'string', 'max:255'],
            'variants.*.is_active' => ['sometimes', 'boolean'],
        ]);

        $imagePath = $this->storeImage($request);
        $variants = $validated['variants'] ?? [];

        try {
            $product = DB::transaction(function () use ($validated, $imagePath, $variants): Product {
                $product = Product::create([
                    'preorder_period_id' => $validated['preorder_period_id'],
                    'slug' => $this->availableSlug($validated['name'], $validated['preorder_period_id']),
                    'name' => $validated['name'],
                    'category' => $validated['category'],
                    'description' => $validated['description'] ?? null,
                    'image' => $imagePath,
                    'base_price' => $validated['base_price'],
                    'is_active' => (bool) ($validated['is_active'] ?? false),
                ]);

                foreach ($variants as $variant) {
                    $product->variants()->create([
                        'name' => $variant['name'],
                        'additional_price' => 0,
                        'is_active' => (bool) ($variant['is_active'] ?? true),
                    ]);
                }

                return $product;
            });
        } catch (Throwable $exception) {
            $this->deleteImage($imagePath);

            throw $exception;
        }

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil dibuat.');
    }

    public function edit(Product $product)
    {
        $periods = PreorderPeriod::all();
        $product->load('variants');

        return view('admin.products.edit', compact('product', 'periods'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'preorder_period_id' => ['required', 'exists:preorder_periods,id'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'base_price' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'variants' => ['nullable', 'array'],
            'variants.*.id' => [
                'nullable',
                'integer',
                'distinct',
                Rule::exists('product_variants', 'id')->where('product_id', $product->id),
            ],
            'variants.*.name' => ['required', 'string', 'max:255'],
            'variants.*.is_active' => ['sometimes', 'boolean'],
        ]);

        $newImagePath = $this->storeImage($request);
        $previousImagePath = $product->image;
        $variants = $validated['variants'] ?? [];
        $imagePath = $newImagePath ?: ($request->boolean('remove_image') ? null : $previousImagePath);

        try {
            DB::transaction(function () use ($validated, $product, $imagePath, $variants): void {
                $product->update([
                    'preorder_period_id' => $validated['preorder_period_id'],
                    'name' => $validated['name'],
                    'category' => $validated['category'],
                    'description' => $validated['description'] ?? null,
                    'image' => $imagePath,
                    'base_price' => $validated['base_price'],
                    'is_active' => (bool) ($validated['is_active'] ?? false),
                ]);

                $submittedVariantIds = collect($variants)
                    ->pluck('id')
                    ->filter()
                    ->all();

                $variantsToDeactivate = $product->variants();
                if ($submittedVariantIds !== []) {
                    $variantsToDeactivate->whereNotIn('id', $submittedVariantIds);
                }
                $variantsToDeactivate->update(['is_active' => false]);

                foreach ($variants as $variant) {
                    if (! empty($variant['id'])) {
                        $product->variants()->whereKey($variant['id'])->update([
                            'name' => $variant['name'],
                            'additional_price' => 0,
                            'is_active' => (bool) ($variant['is_active'] ?? true),
                        ]);
                    } else {
                        $product->variants()->create([
                            'name' => $variant['name'],
                            'additional_price' => 0,
                            'is_active' => (bool) ($variant['is_active'] ?? true),
                        ]);
                    }
                }
            });
        } catch (Throwable $exception) {
            if ($newImagePath) {
                $this->deleteImage($newImagePath);
            }

            throw $exception;
        }

        if ($previousImagePath && $imagePath !== $previousImagePath) {
            $this->deleteImage($previousImagePath);
        }

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        if (OrderItem::where('product_id', $product->id)->exists()) {
            return redirect()->route('admin.products.index')
                ->withErrors(['product' => 'Produk ini sudah memiliki riwayat pesanan dan tidak dapat dihapus.']);
        }

        $imagePath = $product->image;
        $product->delete();

        if ($imagePath) {
            $this->deleteImage($imagePath);
        }

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil dihapus.');
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->store('products', 'public');

        if (! $path) {
            throw new RuntimeException('Foto produk gagal disimpan.');
        }

        return $path;
    }

    private function deleteImage(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path) && ! Storage::disk('public')->delete($path)) {
            throw new RuntimeException('Foto produk lama gagal dihapus dari penyimpanan.');
        }
    }

    private function availableSlug(string $name, int|string $periodId): string
    {
        $baseSlug = Str::slug($name).'-'.$periodId;
        $slug = $baseSlug;
        $suffix = 2;

        while (Product::query()
            ->where('slug', $slug)
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }
}
