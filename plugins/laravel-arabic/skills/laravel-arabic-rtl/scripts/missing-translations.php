<?php

/**
 * Lists translation keys that exist in one Laravel locale and are missing in another.
 *
 * Usage: php missing-translations.php lang/en lang/ar
 *
 * Compares every PHP file (nested arrays flattened to dot keys) and the
 * sibling JSON file (lang/en.json vs lang/ar.json). Exits with code 1 when
 * anything is missing, so it can run in CI.
 */
if ($argc < 3) {
    fwrite(STDERR, "Usage: php missing-translations.php <source-locale-dir> <target-locale-dir>\n");
    exit(2);
}

[$script, $sourceDir, $targetDir] = $argv;
$sourceDir = rtrim($sourceDir, '/');
$targetDir = rtrim($targetDir, '/');

/**
 * @param  array<array-key, mixed>  $values
 * @return array<string, mixed>
 */
function flattenKeys(array $values, string $prefix = ''): array
{
    $flat = [];

    foreach ($values as $key => $value) {
        $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

        if (is_array($value) && $value !== []) {
            $flat += flattenKeys($value, $path);
        } else {
            $flat[$path] = $value;
        }
    }

    return $flat;
}

$missing = [];

if (is_dir($sourceDir)) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sourceDir, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $relative = substr($file->getPathname(), strlen($sourceDir) + 1);
        $targetFile = $targetDir.'/'.$relative;
        $group = substr($relative, 0, -4);

        $sourceKeys = flattenKeys((array) include $file->getPathname());
        $targetKeys = is_file($targetFile) ? flattenKeys((array) include $targetFile) : [];

        foreach (array_diff_key($sourceKeys, $targetKeys) as $key => $value) {
            $missing[] = sprintf('%s.%s  (%s)', $group, $key, is_scalar($value) ? $value : json_encode($value));
        }
    }
}

$sourceJson = $sourceDir.'.json';
$targetJson = $targetDir.'.json';

if (is_file($sourceJson)) {
    $sourceStrings = json_decode((string) file_get_contents($sourceJson), true) ?: [];
    $targetStrings = is_file($targetJson) ? (json_decode((string) file_get_contents($targetJson), true) ?: []) : [];

    foreach (array_diff_key($sourceStrings, $targetStrings) as $key => $value) {
        $missing[] = sprintf('%s  (json)', $key);
    }
}

if ($missing === []) {
    echo "No missing translations.\n";
    exit(0);
}

echo count($missing)." missing in {$targetDir}:\n";

foreach ($missing as $line) {
    echo "  - {$line}\n";
}

exit(1);
