<?php

namespace App\View\Components;

use Illuminate\View\Component;

class Footer extends Component
{
    /**
     * Use the dark footer variant (used on auth/guest pages with a primary background).
     *
     * @var bool
     */
    public $dark;

    /**
     * Show the logout confirmation modal when the visitor is authenticated.
     *
     * @var bool
     */
    public $modal;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct($dark = false, $modal = true)
    {
        $this->dark = (bool) $dark;
        $this->modal = (bool) $modal;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('layouts.footer');
    }
}
