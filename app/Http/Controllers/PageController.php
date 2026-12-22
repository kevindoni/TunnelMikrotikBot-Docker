<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function guide()
    {
        return view('pages.guide', [
            'packages' => array_map(fn (array $package) => $package + [
                'resolved_price' => \App\Support\TunnelPackages::priceForProfile($package['profile']),
            ], \App\Support\TunnelPackages::all()),
            'protocols' => \App\Support\TunnelProtocols::all(),
        ]);
    }

    public function privacy()
    {
        return $this->legalPage('Kebijakan Privasi', 'pages.partials.privacy');
    }

    public function terms()
    {
        return $this->legalPage('Syarat & Ketentuan', 'pages.partials.terms');
    }

    protected function legalPage(string $title, string $contentView)
    {
        $data = [
            'packages' => array_map(fn (array $package) => $package + [
                'resolved_price' => \App\Support\TunnelPackages::priceForProfile($package['profile']),
            ], \App\Support\TunnelPackages::all()),
        ];

        if (auth()->check()) {
            return view('pages.legal', array_merge($data, [
                'title' => $title,
                'icon' => $contentView === 'pages.partials.privacy' ? 'lock' : 'file-text',
                'contentView' => $contentView,
            ]));
        }

        return view('layouts.public', array_merge($data, [
            'title' => $title,
            'contentView' => $contentView,
        ]));
    }
}
