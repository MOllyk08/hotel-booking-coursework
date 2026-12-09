<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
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

        // Власний шаблон пагінації у стилі застосунку.
        Paginator::defaultView('partials.pagination');

        // @money(1234) → «1 234 ₴»
        Blade::directive('money', fn (string $expression) => "<?php echo number_format((int) ($expression), 0, ',', '&nbsp;').'&nbsp;₴'; ?>");
    }
}
