<?php
declare(strict_types=1);


$distDir = __DIR__ . '/dist';
if (!is_dir($distDir)) {
mkdir($distDir, 0775, true);
}


$pharPath = $distDir . '/passafe.phar';
@unlink($pharPath);


$phar = new Phar($pharPath, 0, 'passafe.phar');
$phar->buildFromDirectory(__DIR__, '/^(bin|src|vendor)\/.+/');
$stub = <<<'PHP'
#!/usr/bin/env php
<?php
Phar::mapPhar('passafe.phar');
require 'phar://passafe.phar/bin/passafe';
__HALT_COMPILER();
PHP;
$phar->setStub($stub);
chmod($pharPath, 0755);


fwrite(STDOUT, "Built: {$pharPath}\n");
