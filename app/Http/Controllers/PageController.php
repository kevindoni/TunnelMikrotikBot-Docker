<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function guide()
    {
        return view('pages.guide');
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
        if (auth()->check()) {
            return view('pages.legal', [
                'title' => $title,
                'icon' => $contentView === 'pages.partials.privacy' ? 'lock' : 'file-text',
                'contentView' => $contentView,
            ]);
        }

        return view('layouts.public', [
            'title' => $title,
            'contentView' => $contentView,
        ]);
    }
}
