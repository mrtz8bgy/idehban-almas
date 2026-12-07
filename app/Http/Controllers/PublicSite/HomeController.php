<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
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
            ->take(12)
            ->get()
            ->each(fn ($p) => $p->min_price = $p->minPrice());

        return view('public.home', [
            'products' => $products,
            'slides'   => SiteSlide::active()->ordered()->get(),
        ]);
    }
}
