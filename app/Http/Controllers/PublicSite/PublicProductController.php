<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\View\View;

class PublicProductController extends Controller
{
    public function index(): View
    {
        $products = Product::published()->orderBy('sort')->with('category')->get()
            ->each(fn ($p) => $p->min_price = $p->minPrice());

        return view('public.products.index', ['products' => $products]);
    }

    public function show(string $slug): View
    {
        $product = Product::published()->where('slug', $slug)
            ->with(['features', 'activePlans'])
            ->firstOrFail();

        $plans = $product->activePlans->map(function ($plan) use ($product) {
            $price = $product->currentPrice($plan->id);

            return (object) [
                'plan'   => $plan,
                'amount' => $price?->amount,
                'price'  => $price,
            ];
        });

        return view('public.products.show', [
            'product'   => $product,
            'plans'     => $plans,
            'basePrice' => $product->currentPrice(),
        ]);
    }

    public function pricing(): View
    {
        $products = Product::published()->orderBy('sort')
            ->with(['activePlans', 'features'])
            ->get();

        $rows = $products->map(function ($product) {
            $plans = $product->activePlans->map(function ($plan) use ($product) {
                $price = $product->currentPrice($plan->id);

                return (object) [
                    'plan'   => $plan,
                    'amount' => $price?->amount,
                    'price'  => $price,
                ];
            });
            $basePrice = $product->currentPrice();

            return (object) [
                'product'   => $product,
                'basePrice' => $basePrice?->amount,
                'baseTariff' => $basePrice,
                'plans'     => $plans,
            ];
        });

        return view('public.products.pricing', ['rows' => $rows]);
    }
}
