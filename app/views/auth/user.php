<?php
header('Content-Type: application/x-yaml');
$filename = isset($download_filename) ? (string) $download_filename : 'user.yml';
// Header-safe: strip quotes/CRLF; basename already constrained by controller.
$filename = str_replace(['"', "\r", "\n", '\\'], '', basename($filename));
if ($filename === '') {
    $filename = 'user.yml';
}
header('Content-Disposition: attachment; filename="'.$filename.'"');
echo "password_hash: $password_hash\n";
