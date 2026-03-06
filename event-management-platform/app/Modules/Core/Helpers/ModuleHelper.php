<?php

namespace App\Modules\Core\Helpers;

use Illuminate\Support\Facades\File;

class ModuleHelper
{
    /**
     * Get all modules.
     */
    public function getModules(): array
    {
        $modules = [];
        $modulesPath = app_path('Modules');
        
        if (!File::exists($modulesPath)) {
            return [];
        }

        foreach (File::directories($modulesPath) as $module) {
            $modules[] = basename($module);
        }

        return $modules;
    }

    /**
     * Check if module exists.
     */
    public function moduleExists(string $module): bool
    {
        return File::exists(app_path("Modules/{$module}"));
    }

    /**
     * Get module info.
     */
    public function getModuleInfo(string $module): ?array
    {
        $configPath = app_path("Modules/{$module}/Config/config.php");
        
        if (!File::exists($configPath)) {
            return null;
        }

        return [
            'name' => $module,
            'config' => require $configPath,
            'has_migrations' => $this->hasMigrations($module),
            'has_views' => $this->hasViews($module),
            'has_translations' => $this->hasTranslations($module),
            'has_api' => $this->hasApiRoutes($module),
        ];
    }

    /**
     * Check if module has migrations.
     */
    protected function hasMigrations(string $module): bool
    {
        return File::exists(app_path("Modules/{$module}/Database/Migrations"));
    }

    /**
     * Check if module has views.
     */
    protected function hasViews(string $module): bool
    {
        return File::exists(app_path("Modules/{$module}/Resources/views"));
    }

    /**
     * Check if module has translations.
     */
    protected function hasTranslations(string $module): bool
    {
        return File::exists(app_path("Modules/{$module}/Resources/Lang"));
    }

    /**
     * Check if module has API routes.
     */
    protected function hasApiRoutes(string $module): bool
    {
        return File::exists(app_path("Modules/{$module}/Routes/api.php"));
    }

    /**
     * Enable module.
     */
    public function enableModule(string $module): bool
    {
        $config = config('modules', []);
        $config[$module]['enabled'] = true;
        
        // Save to config file
        $this->updateModuleConfig($config);
        
        return true;
    }

    /**
     * Disable module.
     */
    public function disableModule(string $module): bool
    {
        $config = config('modules', []);
        $config[$module]['enabled'] = false;
        
        // Save to config file
        $this->updateModuleConfig($config);
        
        return true;
    }

    /**
     * Update module config.
     */
    protected function updateModuleConfig(array $config): void
    {
        $configPath = config_path('modules.php');
        
        $content = '<?php' . PHP_EOL . PHP_EOL . 'return ' . var_export($config, true) . ';' . PHP_EOL;
        
        File::put($configPath, $content);
    }
}