<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\File;

class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (File::exists(app_path('Modules'))) {
            foreach (File::directories(app_path('Modules')) as $module) {
                $routesFile = $module . '/routes.php';
                if (File::exists($routesFile)) {
                    $this->loadRoutesFrom($routesFile);
                }
            }
        }
    }
}
