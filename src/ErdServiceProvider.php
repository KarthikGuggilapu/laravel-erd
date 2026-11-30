<?php

namespace KarthikGuggilapu\LaravelErd;

use Illuminate\Support\ServiceProvider;
use KarthikGuggilapu\LaravelErd\Commands\InstallCommand;
use KarthikGuggilapu\LaravelErd\Commands\RefreshCommand;
use KarthikGuggilapu\LaravelErd\Commands\UninstallCommand;
use KarthikGuggilapu\LaravelErd\Services\MigrationScanner;
use KarthikGuggilapu\LaravelErd\Services\ModelScanner;
use KarthikGuggilapu\LaravelErd\Services\RegistryManager;
use KarthikGuggilapu\LaravelErd\Services\RelationScanner;
use KarthikGuggilapu\LaravelErd\Services\SchemaAnalyzer;

class ErdServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/erd.php',
            'erd'
        );

        $this->app->singleton(
            RegistryManager::class,
            fn () => new RegistryManager()
        );

        $this->app->singleton(MigrationScanner::class);
        $this->app->singleton(ModelScanner::class);
        $this->app->singleton(RelationScanner::class);
        $this->app->singleton(SchemaAnalyzer::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/erd.php' => config_path('erd.php'),
        ], 'erd-config');

        $this->loadViewsFrom(
            __DIR__ . '/../resources/views',
            'erd'
        );

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
                RefreshCommand::class,
                UninstallCommand::class,
            ]);
        }

        if (config('erd.enabled')) {
            $this->loadRoutesFrom(
                __DIR__ . '/../routes/web.php'
            );
        }
    }
}
