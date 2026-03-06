<?php

namespace App\Modules\Core\Traits;

use Illuminate\Support\Facades\Module;

trait HasModuleHelpers
{
    /**
     * Get module name from class.
     */
    protected function getModuleName(): string
    {
        $class = get_class($this);
        preg_match('/Modules\\\\([^\\\\]+)/', $class, $matches);
        
        return $matches[1] ?? 'Core';
    }

    /**
     * Get module config.
     */
    protected function moduleConfig(string $key, $default = null)
    {
        $module = strtolower($this->getModuleName());
        return config("modules.{$module}.{$key}", $default);
    }

    /**
     * Check if module is enabled.
     */
    protected function moduleEnabled(): bool
    {
        $module = $this->getModuleName();
        return config("modules.{$module}.enabled", true);
    }

    /**
     * Get module path.
     */
    protected function modulePath(string $path = ''): string
    {
        $module = $this->getModuleName();
        return app_path("Modules/{$module}/" . ltrim($path, '/'));
    }

    /**
     * Get module resource.
     */
    protected function moduleResource(string $type, string $name): string
    {
        return "{$this->getModuleName()}::{$type}.{$name}";
    }
}