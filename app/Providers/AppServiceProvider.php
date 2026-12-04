<?php

namespace App\Providers;

use App\Services\Auth\StaffAndCustomerUserProvider;
use App\Services\Media\CloudinaryImageStorage;
use App\Services\Media\ImageStorage;
use App\Services\Media\LocalImageStorage;
use App\Services\Store\StoreSettings;
use App\Support\RecordIds;
use App\Support\WebAdminAccess;
use App\View\Composers\StoreLayoutComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Una sola lectura de la configuración por petición.
        $this->app->scoped(StoreSettings::class);

        $this->app->bind(ImageStorage::class, fn () => filled(config('services.cloudinary.url'))
            ? new CloudinaryImageStorage(config('services.cloudinary.url'))
            : new LocalImageStorage);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('traigo-users', fn ($app, $config) => new StaffAndCustomerUserProvider(
            $app['hash'], $config['model'],
        ));

        foreach ([
            'product' => 'products', 'image' => 'product_images', 'result' => 'kpi_weekly_results',
            'deliverable' => 'system_deliverables', 'order' => 'orders', 'payment' => 'payments',
            'member' => 'users', 'closing' => 'cash_closings', 'quote' => 'quote_requests',
            'promotion' => 'promotions',
        ] as $parameter => $table) {
            Route::bind($parameter, fn ($value) => RecordIds::resolve($table, $value) ?? abort(404));
        }

        $this->configureRateLimits();

        View::composer('components.layouts.store', StoreLayoutComposer::class);
    }

    private function configureRateLimits(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $code = $request->input('code');
            $code = is_string($code) ? Str::upper(trim($code)) : '';

            return [
                Limit::perMinute(config('traigo.login.attempts_per_minute'))
                    ->by("login:{$code}|{$request->ip()}"),
                Limit::perMinute(config('traigo.login.attempts_per_minute_by_ip'))
                    ->by("login-ip:{$request->ip()}"),
            ];
        });

        RateLimiter::for('customer-login', function (Request $request) {
            $login = $request->input('login', $request->input('email'));
            if (WebAdminAccess::matchesLogin($login)) {
                return Limit::perMinute(config('traigo.login.attempts_per_minute'))->by("direction:{$request->ip()}");
            }
            $email = is_string($login) ? Str::lower(trim($login)) : '';

            return [
                Limit::perMinute(config('traigo.web.logins_per_minute'))->by("customer:{$email}|{$request->ip()}"),
                Limit::perMinute(config('traigo.web.logins_per_minute_by_ip'))->by("customer-ip:{$request->ip()}"),
            ];
        });
        RateLimiter::for('customer-register', fn (Request $request) => Limit::perHour(config('traigo.web.registrations_per_hour'))
            ->by("register:{$request->ip()}"));
        RateLimiter::for('customer-registration-verify', fn (Request $request) => Limit::perMinute(10)
            ->by($request->ip()));
        RateLimiter::for('password-link', fn (Request $request) => Limit::perMinute(config('traigo.web.password_links_per_minute'))
            ->by("password-link:{$request->ip()}"));
        RateLimiter::for('password-change', fn (Request $request) => Limit::perMinute(config('traigo.web.password_changes_per_minute'))
            ->by("password-change:{$request->ip()}"));

        // El buscador pide resultados mientras se escribe.
        RateLimiter::for('catalog', fn (Request $request) => Limit::perMinute(config('traigo.web.searches_per_minute'))
            ->by("catalog:{$request->ip()}"));

        // La tienda es pública: se limita lo que aparta stock o sube archivos.
        RateLimiter::for('checkout', fn (Request $request) => [
            Limit::perMinute(config('traigo.web.checkouts_per_minute'))->by("checkout:{$request->ip()}"),
            Limit::perHour(config('traigo.web.checkouts_per_hour'))->by("checkout-hour:{$request->ip()}"),
        ]);
        RateLimiter::for('proof', fn (Request $request) => Limit::perMinute(config('traigo.web.proofs_per_minute'))
            ->by("proof:{$request->ip()}"));
        RateLimiter::for('quote', fn (Request $request) => Limit::perMinute(config('traigo.web.quotes_per_minute'))
            ->by("quote:{$request->ip()}"));

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(10)
            ->by("two-factor:{$request->ip()}"));

        RateLimiter::for('change-pin', fn (Request $request) => Limit::perMinute(5)
            ->by('change-pin:'.$request->user()->getKey()));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(config('traigo.api_requests_per_minute'))
            ->by($request->user()?->getKey() ?: $request->ip()));
    }
}
