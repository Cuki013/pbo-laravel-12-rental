<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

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
    public function boot(): void
    {
        // Semua ->links() di project memakai tampilan pagination custom (tanpa Tailwind)
        Paginator::defaultView('vendor.pagination.custom');

        // @rupiah($angka) -> "Rp 350.000"
        Blade::directive('rupiah', function ($expression) {
            return "<?php echo 'Rp '.number_format((float) ($expression), 0, ',', '.'); ?>";
        });
    }
}
