<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PreorderPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.orders.index', [
            'orders' => $this->orderList($request, false),
            'isHistory' => false,
        ]);
    }

    public function history(Request $request)
    {
        return view('admin.orders.index', [
            'orders' => $this->orderList($request, true),
            'isHistory' => true,
        ]);
    }

    public function show(Order $order)
    {
        $order->load('customer', 'items', 'preorderPeriod');

        return view('admin.orders.show', compact('order'));
    }

    public function updateCustomer(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($order->customer_id)],
            'whatsapp' => ['required', 'string', 'max:30'],
        ]);

        $order->customer->update($validated);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Data pembeli berhasil diperbarui.');
    }

    public function gmail(Order $order): RedirectResponse
    {
        return redirect()->away($order->customer->gmail_compose_url);
    }

    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'payment_status' => ['required', 'in:pending,verified,rejected'],
            'order_status' => ['required', 'in:pending,confirmed,on_process,shipping,shipped,delivered,completed,cancelled'],
        ]);

        if ($validated['payment_status'] === 'verified' && ! $order->payment_proof) {
            return back()
                ->withErrors(['payment_status' => 'Unggah bukti transfer belum tersedia untuk diverifikasi.'])
                ->withInput();
        }

        $order->update([
            'payment_status' => $validated['payment_status'],
            'order_status' => $validated['order_status'],
            'paid_at' => $validated['payment_status'] === 'verified' ? now() : null,
        ]);

        $destination = in_array($order->order_status, ['completed', 'cancelled'], true)
            ? 'admin.orders.history'
            : 'admin.orders.index';

        return redirect()->route($destination)->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function paymentProof(Order $order): Response
    {
        abort_unless($order->payment_proof, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($order->payment_proof), 404);

        return response()->file($disk->path($order->payment_proof), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function export(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $orders = Order::with('customer', 'items')
            ->whereIn('order_status', ['completed', 'cancelled'])
            ->when($validated['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search) {
                $query->where('order_code', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customerQuery) => $customerQuery->whereRaw('LOWER(email) LIKE ?', ['%'.Str::lower($search).'%']));
            }))
            ->latest()
            ->lazy(100);

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="riwayat-pesanan.csv"',
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Kode Pesanan', 'Tanggal', 'Nama', 'Email', 'WhatsApp', 'Produk', 'Kategori',
                'Varian', 'Jumlah', 'Harga Satuan', 'Subtotal Item', 'Total', 'Status Pembayaran',
                'Status Pesanan',
            ]);

            foreach ($orders as $order) {
                $items = $order->items->isEmpty() ? [null] : $order->items;

                foreach ($items as $item) {
                    fputcsv($file, [
                        $order->order_code,
                        $order->created_at?->toDateTimeString(),
                        $order->customer?->full_name,
                        $order->customer?->email,
                        $order->recipient_whatsapp ?? $order->customer?->whatsapp,
                        $item?->product_name_snapshot,
                        $item?->category_snapshot ?? ($item ? 'Lainnya' : null),
                        $item?->variant_name_snapshot,
                        $item?->quantity,
                        $item?->unit_price,
                        $item?->subtotal,
                        $order->total,
                        $order->payment_status,
                        $order->order_status,
                    ]);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function orderList(Request $request, bool $history)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        return Order::with('customer', 'preorderPeriod')
            ->when(
                $history,
                fn ($query) => $query->whereIn('order_status', ['completed', 'cancelled']),
                fn ($query) => $query->whereNotIn('order_status', ['completed', 'cancelled']),
            )
            ->when($validated['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search) {
                $query->where('order_code', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customerQuery) => $customerQuery->whereRaw('LOWER(email) LIKE ?', ['%'.Str::lower($search).'%']));
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();
    }

    public function productionSummary(Request $request)
    {
        $period = $this->selectedProductionPeriod($request);
        $items = $this->productionItems($period?->id);

        $categories = $items->groupBy('category_name')->map(function ($categoryItems, $categoryName) {
            return [
                'name' => $categoryName ?: 'Lainnya',
                'products' => $categoryItems->groupBy('product_name_snapshot')
                    ->map(fn ($productItems) => [
                        'quantity' => $productItems->sum('quantity'),
                        'variants' => $productItems,
                    ]),
            ];
        })->values();

        return view('admin.orders.production-summary', [
            'categories' => $categories,
            'totalUnits' => $items->sum('quantity'),
            'period' => $period,
            'periods' => PreorderPeriod::query()->orderByDesc('end_at')->get(['id', 'name', 'end_at']),
        ]);
    }

    public function exportProductionSummary(Request $request): Response
    {
        $period = $this->selectedProductionPeriod($request);
        $items = $this->productionItems($period?->id);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Produksi');
        $sheet->setCellValue('A1', 'Rekap Produksi');
        $sheet->setCellValue('A2', 'Periode PO');
        $sheet->setCellValue('B2', $period?->name ?? 'Semua Periode');
        $sheet->setCellValue('A3', 'Tanggal tutup PO');
        $sheet->setCellValue('B3', $period?->end_at?->format('d-m-Y H:i') ?? '-');
        $sheet->fromArray(['Kategori', 'Produk', 'Varian', 'Jumlah perlu dibuat'], null, 'A5');

        $row = 6;
        foreach ($items as $item) {
            $sheet->fromArray([
                $item->category_name ?: 'Lainnya',
                $item->product_name_snapshot,
                $item->variant_name_snapshot ?: 'Tanpa varian',
                (int) $item->quantity,
            ], null, 'A'.$row);
            $row++;
        }

        $sheet->fromArray(['', '', 'Total unit', (int) $items->sum('quantity')], null, 'A'.$row);
        $sheet->getStyle('A1:A3')->getFont()->setBold(true);
        $sheet->getStyle('A5:D5')->getFont()->setBold(true);
        $sheet->getStyle('C'.$row.':D'.$row)->getFont()->setBold(true);
        $sheet->freezePane('A6');
        if ($row > 6) {
            $sheet->setAutoFilter('A5:D'.($row - 1));
        }
        foreach (range('A', 'D') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'rekap-produksi-'.($period ? Str::slug($period->slug) : 'semua-periode').'.xlsx';

        return response()->streamDownload(
            static fn () => $writer->save('php://output'),
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    private function selectedProductionPeriod(Request $request): ?PreorderPeriod
    {
        $validated = $request->validate([
            'period_id' => ['nullable', 'integer', 'exists:preorder_periods,id'],
        ]);

        return isset($validated['period_id'])
            ? PreorderPeriod::query()->findOrFail($validated['period_id'])
            : null;
    }

    private function productionItems(?int $periodId)
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->whereNotIn('orders.order_status', ['completed', 'cancelled'])
            ->when($periodId, fn ($query) => $query->where('orders.preorder_period_id', $periodId))
            ->select('order_items.product_name_snapshot', 'order_items.variant_name_snapshot')
            ->selectRaw("COALESCE(order_items.category_snapshot, products.category, 'Lainnya') AS category_name")
            ->selectRaw('SUM(order_items.quantity) AS quantity')
            ->groupByRaw("COALESCE(order_items.category_snapshot, products.category, 'Lainnya')")
            ->groupBy('order_items.product_name_snapshot', 'order_items.variant_name_snapshot')
            ->orderBy('category_name')
            ->orderBy('order_items.product_name_snapshot')
            ->get();
    }
}
