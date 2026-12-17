<?php

// The gate's build, which scripts/gates.sh runs: every PHP file of the SDK, its specs and its
// scripts read by this PHP without a fault; composer.json loading the settings' namespace from src/;
// and every class, interface and trait of the SDK, an enum among the classes, loaded through
// Composer's autoloader. Each fault is named, and any fails the build.

declare(strict_types=1);

$root = dirname(__DIR__);
$faults = [];

// Every PHP file under a folder of the repository, sorted.
$under = static function (string $folder) use ($root): array {
    $files = [];
    $walk = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator("$root/$folder", FilesystemIterator::SKIP_DOTS),
    );
    foreach ($walk as $file) {
        if ($file->getExtension() === 'php') {
            $files[] = substr($file->getPathname(), strlen("$root/"));
        }
    }
    sort($files);

    return $files;
};

$files = array_merge($under('src'), $under('tests'), $under('scripts'));
foreach ($files as $file) {
    $said = [];
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg("$root/$file") . ' 2>&1', $said, $status);
    if ($status !== 0) {
        $faults[] = implode("\n", $said);
    }
}

$settings = (string) file_get_contents("$root/openapi-generator.yaml");
$namespace = preg_match('/^invokerPackage: (.+)$/m', $settings, $found) === 1 ? $found[1] : '';
$composer = json_decode((string) file_get_contents("$root/composer.json"), true, 512, JSON_THROW_ON_ERROR);
if ($namespace === '' || ($composer['autoload']['psr-4']["$namespace\\"] ?? null) !== 'src/') {
    $faults[] = "composer.json doesn't load the settings' invokerPackage, $namespace, from src/.";
}

if ($faults === []) {
    require "$root/vendor/autoload.php";
    foreach ($under('src') as $file) {
        $name = $namespace . '\\' . str_replace('/', '\\', substr($file, strlen('src/'), -strlen('.php')));
        if (!class_exists($name) && !interface_exists($name) && !trait_exists($name)) {
            $faults[] = "$file doesn't load as $name.";
        }
    }
}

if ($faults !== []) {
    fwrite(STDERR, implode("\n", $faults) . "\n");
    exit(1);
}
echo 'Read ', count($files), ' files and loaded ', count($under('src')), ".\n";
