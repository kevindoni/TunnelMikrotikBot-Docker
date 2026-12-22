<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        return view('welcome', [
            'tunnelPrice' => \App\Models\Setting::tunnelPrice(),
            'packages' => array_map(fn (array $package) => $package + [
                'resolved_price' => \App\Support\TunnelPackages::priceForProfile($package['profile']),
            ], \App\Support\TunnelPackages::all()),
        ]);
    }
}
