<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SiteSlide;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $products = Product::published()
            ->orderBy('sort')
            ->with('category')
            ->take(6)
            ->get()
            ->each(fn ($p) => $p->min_price = $p->minPrice());

        // آمار واقعی سامانه (بدون داده ساختگی)
        $stats = [
            'customers' => Customer::count(),
            'orders'    => Order::count(),
            'products'  => Product::published()->count(),
            'paidToman' => (int) round(Payment::where('status', 'confirmed')->sum('amount') / 10),
        ];

        return view('public.home', [
            'products' => $products,
            'stats'    => $stats,
            'slides'   => SiteSlide::active()->ordered()->get(),
        ]);
    }
}
