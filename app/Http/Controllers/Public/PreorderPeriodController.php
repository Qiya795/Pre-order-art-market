<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PreorderPeriod;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PreorderPeriodController extends Controller
{
    public function show(string $slug)
    {
        $period = PreorderPeriod::where('slug', $slug)->firstOrFail();
        $products = Product::with([
            'variants' => fn ($query) => $query->where('is_active', true),
        ])->where('is_active', true)->where('preorder_period_id', $period->id)->get();
        $productIds = $products->modelKeys();
        $cartCount = collect(session('po_cart', []))
            ->filter(fn (array $item): bool => in_array($item['product_id'] ?? null, $productIds, true))
            ->sum('quantity');
        $addedProductId = session('cart_added_product_id');
        $addedQuantity = session('cart_added_quantity');

        return view('public.po.show', compact('period', 'products', 'cartCount', 'addedProductId', 'addedQuantity'));
    }

    public function lookup(Request $request)
    {
        $orders = collect();
        $searched = $request->isMethod('post');

        if ($searched) {
            $validated = $request->validate([
                'email' => ['required', 'email', 'max:255'],
            ], [
                'email.required' => 'Masukkan email yang digunakan saat memesan.',
            ]);

            $orders = Order::query()
                ->with('items')
                ->whereHas('customer', fn ($query) => $query->whereRaw('LOWER(email) = ?', [Str::lower($validated['email'])]))
                ->latest()
                ->get();
        }

        return view('public.po.lookup', compact('orders', 'searched'));
    }

    public function addToCart(Request $request, string $slug)
    {
        $period = PreorderPeriod::where('slug', $slug)->firstOrFail();

        if (! $period->isOpen()) {
            abort(403, 'PO belum dibuka atau sudah ditutup.');
        }

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'variant_id' => ['nullable', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = Product::with('variants')
            ->where('preorder_period_id', $period->id)
            ->findOrFail($validated['product_id']);
        $variant = $product->variants()->find($validated['variant_id'] ?? null);

        if (! $product->is_active || ($variant && ! $variant->is_active)) {
            abort(422, 'Produk atau varian tidak tersedia.');
        }

        $cart = session()->get('po_cart', []);
        $key = $product->id.':'.($variant?->id ?? 'none');

        $cart[$key] = [
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'quantity' => ($cart[$key]['quantity'] ?? 0) + $validated['quantity'],
        ];

        session()->put('po_cart', $cart);

        return redirect()->to(route('public.po.home', ['slug' => $slug]).'#product-'.$product->id)
            ->with('cart_added_product_id', $product->id)
            ->with('cart_added_quantity', $validated['quantity']);
    }

    public function cart(string $slug)
    {
        $period = PreorderPeriod::where('slug', $slug)->firstOrFail();
        $items = $this->cartItems(session('po_cart', []), $period->id);

        return view('public.po.cart', compact('period', 'items'));
    }

    public function removeFromCart(Request $request, string $slug)
    {
        $period = PreorderPeriod::where('slug', $slug)->firstOrFail();
        $validated = $request->validate([
            'cart_key' => ['required', 'string', 'max:255'],
        ]);

        $cart = session('po_cart', []);
        $entry = $cart[$validated['cart_key']] ?? null;

        abort_unless($entry, 404);
        abort_unless(Product::whereKey($entry['product_id'])->where('preorder_period_id', $period->id)->exists(), 404);

        unset($cart[$validated['cart_key']]);
        session()->put('po_cart', $cart);

        return redirect()->route('public.po.cart.show', ['slug' => $slug])
            ->with('success', 'Barang dihapus dari keranjang.');
    }

    public function checkout(string $slug)
    {
        $period = PreorderPeriod::where('slug', $slug)->firstOrFail();

        if (! $period->isOpen()) {
            abort(403, 'PO telah ditutup atau belum dibuka.');
        }

        $cart = session('po_cart', []);
        $items = $this->cartItems($cart, $period->id);
        if (empty($items)) {
            return redirect()->route('public.po.home', ['slug' => $slug])->withErrors(['cart' => 'Keranjang masih kosong.']);
        }

        return view('public.po.checkout', compact('period', 'items'));
    }

    public function storeCheckout(Request $request, string $slug)
    {
        $period = PreorderPeriod::where('slug', $slug)->firstOrFail();

        if (! $period->isOpen()) {
            abort(403, 'PO telah ditutup atau belum dibuka.');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'whatsapp' => ['required', 'string', 'max:30'],
        ]);

        $cart = session('po_cart', []);
        $cartItems = $this->cartItems($cart, $period->id);
        if (empty($cartItems)) {
            abort(422, 'Keranjang tidak boleh kosong.');
        }

        $orderItems = [];
        $subtotal = 0;

        foreach ($cartItems as $cartItem) {
            $product = $cartItem['product'];
            $variant = $cartItem['variant'];
            $lineSubtotal = $product->base_price * $cartItem['quantity'];
            $subtotal += $lineSubtotal;

            $orderItems[] = [
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'product_name_snapshot' => $product->name,
                'category_snapshot' => $product->category,
                'variant_name_snapshot' => $variant?->name,
                'unit_price' => $product->base_price,
                'quantity' => $cartItem['quantity'],
                'subtotal' => $lineSubtotal,
            ];
        }

        $order = null;

        DB::transaction(function () use ($validated, $period, $orderItems, $subtotal, &$order) {
            $customer = Customer::updateOrCreate(
                ['email' => $validated['email']],
                [
                    'full_name' => $validated['full_name'],
                    'whatsapp' => $validated['whatsapp'],
                ],
            );

            $orderCode = 'PO-'.now('Asia/Jakarta')->format('Ymd').'-'.str_pad((Order::count() + 1), 4, '0', STR_PAD_LEFT);
            $order = Order::create([
                'preorder_period_id' => $period->id,
                'customer_id' => $customer->id,
                'order_code' => $orderCode,
                'payment_token' => Str::random(64),
                'recipient_name' => $validated['full_name'],
                'recipient_whatsapp' => $validated['whatsapp'],
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'initial_payment' => $subtotal,
                'payment_status' => 'pending',
                'order_status' => 'pending',
            ]);

            foreach ($orderItems as $item) {
                $order->items()->create($item + ['order_id' => $order->id]);
            }
        });

        $cart = session('po_cart', []);
        foreach ($cartItems as $cartItem) {
            unset($cart[$cartItem['key']]);
        }
        session()->put('po_cart', $cart);

        return redirect()->route('public.po.payment', ['slug' => $slug, 'order' => $order->payment_token])
            ->with('success', 'Pesanan berhasil dibuat.');
    }

    private function cartItems(array $cart, int $periodId): array
    {
        $productIds = collect($cart)->pluck('product_id')->filter()->unique();
        $products = Product::with('variants')
            ->where('preorder_period_id', $periodId)
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $items = [];
        foreach ($cart as $key => $entry) {
            $product = $products->get($entry['product_id']);
            if (! $product) {
                continue;
            }

            $items[] = [
                'key' => $key,
                'product' => $product,
                'variant' => $product->variants->firstWhere('id', $entry['variant_id'] ?? null),
                'quantity' => $entry['quantity'],
            ];
        }

        return $items;
    }

    public function payment(string $slug, Order $order)
    {
        $period = PreorderPeriod::where('slug', $slug)->firstOrFail();
        abort_unless($order->preorder_period_id === $period->id, 404);
        $order->load('customer', 'items');

        return view('public.po.payment', compact('period', 'order'));
    }

    public function cancelOrder(string $slug, Order $order): RedirectResponse
    {
        $period = PreorderPeriod::where('slug', $slug)->firstOrFail();
        abort_unless($order->preorder_period_id === $period->id, 404);

        $cancelled = Order::query()
            ->whereKey($order->getKey())
            ->where('preorder_period_id', $period->id)
            ->where('order_status', 'pending')
            ->where('payment_status', 'pending')
            ->whereNull('payment_proof')
            ->update(['order_status' => 'cancelled']);

        abort_unless($cancelled === 1, 403, 'Pesanan ini tidak dapat dibatalkan karena pembayaran sudah dikirim atau pesanan sudah diproses.');

        return redirect()->route('public.po.payment', ['slug' => $slug, 'order' => $order->payment_token])
            ->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function storePaymentProof(Request $request, string $slug, Order $order)
    {
        $period = PreorderPeriod::where('slug', $slug)->firstOrFail();
        abort_unless($order->preorder_period_id === $period->id, 404);
        abort_if($order->order_status === 'cancelled', 403, 'Pesanan ini sudah dibatalkan.');
        abort_if($order->payment_status === 'verified', 403, 'Pembayaran pesanan ini sudah diverifikasi.');

        $validated = $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ]);

        $path = $validated['payment_proof']->store('payment-proofs', 'local');

        if (! $path) {
            throw new RuntimeException('Bukti pembayaran gagal disimpan.');
        }

        $previousProof = $order->payment_proof;
        $order->update([
            'payment_proof' => $path,
            'payment_status' => 'pending',
            'paid_at' => null,
        ]);

        $disk = Storage::disk('local');
        if ($previousProof && $disk->exists($previousProof) && ! $disk->delete($previousProof)) {
            throw new RuntimeException('Bukti transfer sebelumnya gagal dihapus.');
        }

        session()->put('po_cart', []);

        return redirect()->route('public.po.payment', ['slug' => $slug, 'order' => $order->payment_token])
            ->with('success', 'Bukti transfer berhasil dikirim dan menunggu konfirmasi admin.');
    }
}
