<?php

namespace App\Modules\Core\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register module utilities
        $this->app->singleton('module.helper', function () {
            return new \App\Modules\Core\Helpers\ModuleHelper();
        });

        // Merge module configuration
        $this->mergeConfigFrom(__DIR__ . '/../Config/modules.php', 'modules');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register module commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Modules\Core\Console\ModuleMakeCommand::class,
                \App\Modules\Core\Console\ModuleListCommand::class,
            ]);
        }

        // Register module blade directives
        $this->registerBladeDirectives();

        // Register view composers
        $this->registerViewComposers();

        // Load module helpers
        $this->loadHelpers();
    }

    /**
     * Register custom blade directives.
     */
    protected function registerBladeDirectives(): void
    {
        // @module('events')
        Blade::directive('module', function ($expression) {
            return "<?php if(config('modules.{$expression}.enabled', true)): ?>";
        });

        // @endmodule
        Blade::directive('endmodule', function () {
            return '<?php endif; ?>';
        });

        // @hasPermission('view events')
        Blade::directive('hasPermission', function ($expression) {
            return "<?php if(auth()->check() && auth()->user()->can({$expression})): ?>";
        });

        // @endhasPermission
        Blade::directive('endhasPermission', function () {
            return '<?php endif; ?>';
        });
    }

    /**
     * Register view composers.
     */
    protected function registerViewComposers(): void
    {
        // Share module information with all views
        View::composer('*', function ($view) {
            $view->with('currentModule', $this->getCurrentModule());
        });
    }

    /**
     * Load module helpers.
     */
    protected function loadHelpers(): void
    {
        $helperPath = __DIR__ . '/../Helpers/module_helpers.php';
        
        if (file_exists($helperPath)) {
            require_once $helperPath;
        }
    }

    /**
     * Get current module from request.
     */
    protected function getCurrentModule(): ?string
    {
        $request = request()->route();
        
        if (!$request) {
            return null;
        }

        $action = $request->getAction();
        
        if (!isset($action['controller'])) {
            return null;
        }

        preg_match('/Modules\\\\([^\\\\]+)/', $action['controller'], $matches);
        
        return $matches[1] ?? null;
    }
}