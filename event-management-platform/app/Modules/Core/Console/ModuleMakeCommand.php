<?php

namespace App\Modules\Core\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ModuleMakeCommand extends Command
{
    protected $signature = 'make:module {name} {--force}';
    protected $description = 'Create a new module';

    public function handle(): int
    {
        $name = $this->argument('name');
        $modulePath = app_path("Modules/{$name}");

        if (File::exists($modulePath) && !$this->option('force')) {
            $this->error("Module {$name} already exists!");
            return Command::FAILURE;
        }

        // Create module structure
        $this->createModuleStructure($name, $modulePath);
        
        // Create module files
        $this->createModuleFiles($name, $modulePath);

        $this->info("Module {$name} created successfully!");
        
        return Command::SUCCESS;
    }

    protected function createModuleStructure(string $name, string $path): void
    {
        $directories = [
            'Config',
            'Database/Migrations',
            'Database/Seeders',
            'Http/Controllers',
            'Http/Middleware',
            'Http/Requests',
            'Models',
            'Providers',
            'Repositories',
            'Resources/views',
            'Resources/Lang/en',
            'Routes',
            'Services',
            'Tests/Feature',
            'Tests/Unit',
        ];

        foreach ($directories as $directory) {
            File::makeDirectory($path . '/' . $directory, 0755, true, true);
        }

        $this->info("Module structure created for {$name}");
    }

    protected function createModuleFiles(string $name, string $path): void
    {
        // Create module service provider
        $providerStub = $this->getProviderStub($name);
        File::put($path . "/Providers/{$name}ServiceProvider.php", $providerStub);

        // Create config file
        $configStub = $this->getConfigStub($name);
        File::put($path . "/Config/config.php", $configStub);

        // Create web routes
        $webRoutesStub = $this->getWebRoutesStub($name);
        File::put($path . "/Routes/web.php", $webRoutesStub);

        // Create api routes
        $apiRoutesStub = $this->getApiRoutesStub($name);
        File::put($path . "/Routes/api.php", $apiRoutesStub);

        // Create helper file
        File::put($path . "/helpers.php", "<?php\n\n// Module helper functions\n");

        $this->info("Module files created for {$name}");
    }

    protected function getProviderStub(string $name): string
    {
        return <<<PHP
<?php

namespace App\Modules\\{$name}\Providers;

use Illuminate\Support\ServiceProvider;

class {$name}ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \$this->loadMigrationsFrom(__DIR__ . '/../../Database/Migrations');
        \$this->loadRoutesFrom(__DIR__ . '/../../Routes/web.php');
        \$this->loadRoutesFrom(__DIR__ . '/../../Routes/api.php');
        \$this->loadViewsFrom(__DIR__ . '/../../Resources/views', '{$name}');
        \$this->loadTranslationsFrom(__DIR__ . '/../../Resources/Lang', '{$name}');
    }
}
PHP;
    }

    protected function getConfigStub(string $name): string
    {
        return <<<PHP
<?php

return [
    'enabled' => true,
    'name' => '{$name}',
    'version' => '1.0.0',
];
PHP;
    }

    protected function getWebRoutesStub(string $name): string
    {
        $lowerName = strtolower($name);
        return <<<PHP
<?php

use Illuminate\Support\Facades\Route;

Route::group(['prefix' => '{$lowerName}', 'as' => '{$lowerName}.', 'middleware' => ['web']], function () {
    // Web routes here
});
PHP;
    }

    protected function getApiRoutesStub(string $name): string
    {
        $lowerName = strtolower($name);
        return <<<PHP
<?php

use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'api/v1/{$lowerName}', 'as' => 'api.{$lowerName}.', 'middleware' => ['api']], function () {
    // API routes here
});
PHP;
    }
}