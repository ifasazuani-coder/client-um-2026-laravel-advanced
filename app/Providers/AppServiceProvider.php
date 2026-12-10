<?php

namespace App\Providers;

use App\Contracts\Calendar;
use App\Models\User;
use App\Services\CampusCalendar;
use App\Services\LogCalendar;
use App\Support\CurrentFaculty;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CurrentFaculty::class);

        // Code that needs the calendar asks for the contract. The config picks the class.
        $this->app->bind(Calendar::class, fn ($app) => match (config('services.calendar.driver')) {
            'log' => $app->make(LogCalendar::class),
            default => $app->make(CampusCalendar::class),
        });
    }

    public function boot(): void
    {
        Model::preventLazyLoading();

        RateLimiter::for('bookings-index', function (Request $request): Limit {
            $user = $request->user('sanctum');

            return Limit::perMinute(60)->by($user ? 'user:'.$user->getAuthIdentifier() : 'ip:'.$request->ip());
        });

        // At the end of boot()
        DB::listen(function ($query) {

            Log::info('query', ['ms' => $query->time, 'sql' => $query->sql]);

        });

        Gate::define('admin', fn (User $user) => $user->isAdmin());

        View::share('faculty', $this->app->make(CurrentFaculty::class));
    }
}
