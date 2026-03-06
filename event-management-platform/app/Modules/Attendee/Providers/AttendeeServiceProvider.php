<?php

namespace App\Modules\Attendee\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Routing\Router;
use App\Modules\Attendee\Models\Booking;
use App\Modules\Attendee\Observers\BookingObserver;

class AttendeeServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/attendee.php', 'attendee');
    }

    public function boot()
    {
        $this->registerMiddleware();
        Booking::observe(BookingObserver::class);
        $this->loadRoutes();
        $this->loadViews();
        $this->loadMigrations();
    }

    protected function registerMiddleware(): void
    {
        /** @var Router $router */
        $router = $this->app['router'];

        $router->aliasMiddleware('attendee.booking.access', \App\Modules\Attendee\Http\Middleware\CheckBookingAccess::class);
    }

    protected function loadRoutes()
    {
        // Web Routes
        if (file_exists(__DIR__.'/../Routes/web.php')) {
            Route::middleware('web')
                ->group(__DIR__.'/../Routes/web.php');
        }

        // API Routes
        if (file_exists(__DIR__.'/../Routes/api.php')) {
            Route::prefix('api')
                ->middleware('api')
                ->group(__DIR__.'/../Routes/api.php');
        }
    }

    protected function loadViews()
    {
        if (is_dir(__DIR__.'/../Resources/views')) {
            $this->loadViewsFrom(__DIR__.'/../Resources/views', 'attendee');
        }
    }

    protected function loadMigrations()
    {
        if (is_dir(__DIR__.'/../Database/Migrations')) {
            $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        }
    }
}
