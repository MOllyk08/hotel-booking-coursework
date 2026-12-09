<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Українська локаль для дат (назви місяців, днів тижня).
        Carbon::setLocale(config('app.locale'));

        // Обмеження спроб входу: 10 на хвилину для пари «email + IP».
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)
            ->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()));

        // Власний шаблон пагінації у стилі застосунку.
        Paginator::defaultView('partials.pagination');

        // @money(1234) → «1 234 ₴»
        Blade::directive('money', fn (string $expression) => "<?php echo number_format((int) ($expression), 0, ',', '&nbsp;').'&nbsp;₴'; ?>");
    }
}
