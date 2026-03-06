<?php

namespace App\Modules\Core\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ModuleListCommand extends Command
{
    protected $signature = 'module:list';
    protected $description = 'List all modules';

    public function handle(): int
    {
        $modulesPath = app_path('Modules');
        
        if (!File::exists($modulesPath)) {
            $this->warn('No modules found!');
            return Command::SUCCESS;
        }

        $modules = File::directories($modulesPath);
        
        if (empty($modules)) {
            $this->warn('No modules found!');
            return Command::SUCCESS;
        }

        $headers = ['Module', 'Status', 'Version', 'Path'];
        $rows = [];

        foreach ($modules as $module) {
            $moduleName = basename($module);
            $configPath = $module . '/Config/config.php';
            
            $status = 'Enabled';
            $version = '1.0.0';
            
            if (File::exists($configPath)) {
                $config = require $configPath;
                $status = $config['enabled'] ?? true ? 'Enabled' : 'Disabled';
                $version = $config['version'] ?? '1.0.0';
            }

            $rows[] = [
                $moduleName,
                $status,
                $version,
                str_replace(base_path() . '/', '', $module),
            ];
        }

        $this->table($headers, $rows);
        
        return Command::SUCCESS;
    }
}