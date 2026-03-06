<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
echo "PATHS:\n";
print_r(app('view')->getFinder()->getPaths());

echo "HINTS:\n";
print_r(app('view')->getFinder()->getHints());
