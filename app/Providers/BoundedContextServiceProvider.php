<?php

namespace App\Providers;

use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class BoundedContextServiceProvider extends ServiceProvider
{
    /**
     * @var array<int, string>
     */
    protected array $contexts = [
        'Auth',
        'Usuario',
        'Cliente',
        'Equipo',
        'Producto',
        'OrdenServicio',
        'Venta',
    ];

    public function boot(): void
    {
        $this->loadBoundedContextRoutes();
        $this->loadBoundedContextApiRoutes();
        $this->loadBoundedContextMigrations();
    }

    protected function loadBoundedContextRoutes(): void
    {
        foreach ($this->contexts as $context) {
            $webRoutes = base_path("src/{$context}/web.php");

            if (file_exists($webRoutes)) {
                Route::middleware('web')->group($webRoutes);
            }
        }
    }

    protected function loadBoundedContextApiRoutes(): void
    {
        foreach ($this->contexts as $context) {
            $apiRoutes = base_path("src/{$context}/api.php");

            if (file_exists($apiRoutes)) {
                Route::prefix('api/v1')
                    ->middleware(['throttle:120,1', SubstituteBindings::class])
                    ->group($apiRoutes);
            }
        }
    }

    protected function loadBoundedContextMigrations(): void
    {
        foreach ($this->contexts as $context) {
            $migrations = base_path("src/{$context}/Infrastructure/Migrations");

            if (is_dir($migrations)) {
                $this->loadMigrationsFrom($migrations);
            }
        }
    }
}
