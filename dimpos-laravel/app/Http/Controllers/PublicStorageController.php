<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicStorageController extends Controller
{
    public function __invoke(string $path): BinaryFileResponse
    {
        if ($path === '' || str_contains($path, "\0")) {
            abort(404);
        }

        $base = realpath(storage_path('app/public'));
        if ($base === false) {
            abort(404);
        }

        $relative = ltrim(str_replace('\\', '/', $path), '/');
        if ($relative === '') {
            abort(404);
        }

        foreach (explode('/', $relative) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || str_starts_with($segment, '.')) {
                abort(404);
            }
        }

        $candidate = realpath($base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative));
        if ($candidate === false || ! is_file($candidate)) {
            abort(404);
        }

        $prefix = rtrim($base, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $inside = PHP_OS_FAMILY === 'Windows'
            ? str_starts_with(strtolower($candidate), strtolower($prefix))
            : str_starts_with($candidate, $prefix);

        if (! $inside) {
            abort(404);
        }

        return response()->file($candidate, [
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
