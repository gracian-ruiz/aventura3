<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;
use App\Models\Alquiler;
use App\Models\WhatsAppMessage;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        // Avisos del menú. Solo donde se usan: con '*' se repetían estas consultas en cada trozo de página.
        View::composer('components.app-nav', function ($view) {
            $view->with('notificaciones', Alquiler::where('notificacion', true)->count());
        });

        View::composer('layouts.navigation', function ($view) {
            $hayMensajes = Schema::hasTable('whatsapp_messages') && WhatsAppMessage::query()
                ->where('direction', 'inbound')
                ->where(function ($query) {
                    $query->where('is_read', false)
                        ->orWhereNull('is_read')
                        ->orWhereNull('read_at');
                })
                ->exists();

            $view->with('hasUnreadWhatsApp', $hayMensajes);
        });
    }
}
