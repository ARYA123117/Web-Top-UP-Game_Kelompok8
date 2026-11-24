<?php

namespace App\Providers;

use App\Support\Site;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Site::class);
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('vendor.pagination.suki');

        // @rp($angka) -> "Rp 79.000"
        Blade::directive('rp', function (string $expression) {
            return "<?php echo 'Rp ' . number_format((int) ({$expression}), 0, ',', '.'); ?>";
        });

        View::share('site', $this->app->make(Site::class));
    }
}
