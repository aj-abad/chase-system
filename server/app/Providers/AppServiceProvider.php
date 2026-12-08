<?php

namespace App\Providers;

use App\Services\Reports\ReportRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Report definitions live in a flat JSON registry (prototype source of truth).
        $this->app->singleton(ReportRegistry::class, fn () => new ReportRegistry(
            base_path('storage/app/reports/registry.json'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Builder::macro('orderByNullsLast', function (string $column, string $direction = 'asc'): Builder {
            $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

            /** @var Builder $this */
            // Non-nullable PK: NULLS LAST prevents index usage for no benefit
            if ($column === 'id') {
                return $this->orderBy($column, $direction);
            }

            return $this->orderByRaw("{$column} {$direction} nulls last");
        });
    }
}
