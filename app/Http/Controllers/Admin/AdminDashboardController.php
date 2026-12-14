<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PreorderPeriod;
use App\Models\Product;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $periods = PreorderPeriod::latest()->get();
        $products = Product::with('variants')->latest()->get();
        $orders = Order::with('customer')->latest()->limit(10)->get();

        return view('admin.dashboard', compact('periods', 'products', 'orders'));
    }
}
