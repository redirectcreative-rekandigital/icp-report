<?php

/*
 * Ekstraktor deploy sekali pakai (dipakai oleh .github/workflows/deploy.yml).
 *
 * Workflow menyalin file ini ke public/ dengan nama acak dan token acak per run,
 * memanggilnya sekali lewat POST, lalu menghapusnya. File ini juga menghapus
 * dirinya sendiri begitu token cocok, jadi tidak bisa dipanggil dua kali.
 *
 * Isi zip (.deploy-release.zip di root aplikasi) diekstrak menimpa root aplikasi.
 * Zip tidak pernah berisi .env, storage/ atau bootstrap/cache/.
 */

declare(strict_types=1);

$token = '__DEPLOY_TOKEN__';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

$given = $_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || strlen($token) < 32 || ! hash_equals($token, $given)) {
    http_response_code(404);
    exit;
}

@unlink(__FILE__);
ignore_user_abort(true);
set_time_limit(600);

$root = dirname(__DIR__);
$zipPath = $root.'/.deploy-release.zip';

function fail(string $msg): never
{
    http_response_code(500);
    exit("ERR {$msg}\n");
}

if (! class_exists(ZipArchive::class)) {
    fail('ekstensi zip PHP tidak aktif');
}

$zip = new ZipArchive;
if ($zip->open($zipPath) !== true) {
    fail('zip tidak bisa dibuka');
}

for ($i = 0; $i < $zip->numFiles; $i++) {
    $name = (string) $zip->getNameIndex($i);
    if ($name === '' || $name[0] === '/' || str_contains($name, '\\') || preg_match('#(^|/)\.\.(/|$)#', $name)
        || preg_match('#^(\.env|storage/|bootstrap/cache/)#', $name)) {
        $zip->close();
        fail("entri zip ditolak: {$name}");
    }
}

$count = $zip->numFiles;
if (! $zip->extractTo($root)) {
    $zip->close();
    fail('ekstrak gagal');
}
$zip->close();
@unlink($zipPath);

foreach (['config.php', 'routes-v7.php', 'events.php', 'packages.php', 'services.php'] as $f) {
    @unlink("{$root}/bootstrap/cache/{$f}");
}

if (function_exists('opcache_reset')) {
    @opcache_reset();
}

echo "OK {$count}\n";
