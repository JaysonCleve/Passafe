<?php
declare(strict_types=1);

// Sicherstellen, dass PHAR bauen erlaubt ist
if (ini_get('phar.readonly')) {
    @ini_set('phar.readonly', '0');
    if (ini_get('phar.readonly')) {
        fwrite(STDERR, "ERROR: phar.readonly ist aktiv. Starte mit: php -d phar.readonly=0 build-phar.php\n");
        exit(1);
    }
}

$root   = __DIR__;
$dist   = $root . '/dist';
$target = $dist . '/passafe.phar';

if (!is_dir($dist) && !mkdir($dist, 0775, true) && !is_dir($dist)) {
    fwrite(STDERR, "ERROR: Konnte dist/ nicht anlegen.\n");
    exit(1);
}

// sanity checks
if (!is_dir($root . '/bin')) {
    fwrite(STDERR, "ERROR: Verzeichnis bin/ fehlt.\n");
    exit(1);
}
if (!is_dir($root . '/src')) {
    fwrite(STDERR, "ERROR: Verzeichnis src/ fehlt.\n");
    exit(1);
}
if (!is_dir($root . '/vendor')) {
    fwrite(STDERR, "ERROR: Verzeichnis vendor/ fehlt. -> 'composer install'\n");
    exit(1);
}

@unlink($target);

// baue PHAR
$phar = new Phar($target, 0, 'passafe.phar');

// Wähle Dateien per Iterator (robust, OS-unabhängig)
$rii = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

// Was soll rein?
$include = static function (string $path) use ($root): bool {
    // Normalisiere Trenner zu '/'
    $rel = str_replace('\\', '/', substr($path, strlen($root) + 1));

    // dist/ und .git ausschließen
    if (preg_match('#^(dist/|\.git/|\.idea/|\.vscode/)#', $rel)) {
        return false;
    }

    // nur bin/, src/, vendor/
    return (bool)preg_match('#^(bin|src|vendor)/#', $rel);
};

$files = [];
foreach ($rii as $file) {
    /** @var SplFileInfo $file */
    if (!$file->isFile()) continue;
    $path = $file->getPathname();
    if ($include($path)) {
        $rel = str_replace('\\', '/', substr($path, strlen($root) + 1));
        $files[$rel] = $path;
    }
}

if (count($files) === 0) {
    fwrite(STDERR, "ERROR: Keine Dateien selektiert. Prüfe deine Struktur und Filter.\n");
    exit(1);
}

$phar->buildFromIterator(new ArrayIterator($files));

// Stub setzen
$stub = <<<'PHP'
#!/usr/bin/env php
<?php
Phar::mapPhar('passafe.phar');
require 'phar://passafe.phar/bin/passafe';
__HALT_COMPILER();
PHP;

$phar->setStub($stub);
chmod($target, 0755);

echo "Built: {$target} (".count($files)." Dateien)\n";

