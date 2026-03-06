<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$hints = app('view')->getFinder()->getHints();
if (isset($hints['events'])) {
    foreach ($hints['events'] as $p) {
        echo "HINT: [$p]\n";
        echo "file_exists: " . (file_exists($p) ? 'true' : 'false') . "\n";
        echo "is_dir: " . (is_dir($p) ? 'true' : 'false') . "\n";
        echo "realpath: " . var_export(realpath($p), true) . "\n";
        echo "CHARS (index:ord:char):\n";
        $len = strlen($p);
        for ($i=0;$i<$len;$i++) {
            $o = ord($p[$i]);
            $ch = ($o >= 32 && $o <= 126) ? $p[$i] : '';
            printf("%03d:%03d:%s\n", $i, $o, $ch);
        }
    }
} else {
    echo "No events hint present\n";
}
