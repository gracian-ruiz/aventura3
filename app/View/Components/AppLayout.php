<?php

namespace App\View\Components;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * El personal ve el menú del taller y los clientes, el suyo.
     */
    public function render(): View
    {
        return view(Auth::user()?->esPersonal() ? 'layouts.app' : 'layouts.app-cliente');
    }
}
