<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PreorderPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PreorderPeriodController extends Controller
{
    public function index()
    {
        $periods = PreorderPeriod::latest()->get();

        return view('admin.periods.index', compact('periods'));
    }

    public function create()
    {
        return view('admin.periods.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:preorder_periods,slug'],
            'description' => ['nullable', 'string'],
            'banner_image' => ['nullable', 'image', 'max:2048'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $validated['is_published'] = (bool) ($request->boolean('is_published'));

        if ($request->hasFile('banner_image')) {
            $validated['banner_image'] = $request->file('banner_image')->store('period-banners', 'public');
        }

        PreorderPeriod::create($validated);

        return redirect()->route('admin.periods.index')->with('success', 'Periode PO berhasil dibuat.');
    }

    public function edit(PreorderPeriod $period)
    {
        return view('admin.periods.edit', compact('period'));
    }

    public function update(Request $request, PreorderPeriod $period)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:preorder_periods,slug,'.$period->id],
            'description' => ['nullable', 'string'],
            'banner_image' => ['nullable', 'image', 'max:2048'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $validated['is_published'] = (bool) $request->boolean('is_published');

        if ($request->hasFile('banner_image')) {
            $validated['banner_image'] = $request->file('banner_image')->store('period-banners', 'public');
        }

        $period->update($validated);

        return redirect()->route('admin.periods.index')->with('success', 'Periode PO berhasil diperbarui.');
    }

    public function destroy(PreorderPeriod $period)
    {
        $period->delete();

        return redirect()->route('admin.periods.index')->with('success', 'Periode PO berhasil dihapus.');
    }
}
