<?php

namespace App\Support\Scribe;

use Illuminate\Support\Facades\File;
use Knuckles\Scribe\Writing\Writer;

/**
 * Scribe 5.11 strips getcwd() from the asset folder path with a case-sensitive
 * str_replace(). On Windows getcwd() reports the drive letter in lower case
 * (c:) while public_path() reports it upper case (C:), so the target folder is
 * never deleted and the final rename() fails with "Access is denied". Because
 * that step aborts the write, the Postman collection and the OpenAPI spec are
 * never produced either.
 *
 * This subclass performs the same steps but deletes the target folder with
 * Laravel's File facade, which is case-insensitive on Windows and removes the
 * folder itself. It is safe on Linux and macOS as well.
 */
class WindowsSafeWriter extends Writer
{
    protected function performFinalTasksForLaravelType(): void
    {
        if (! is_dir($this->laravelTypeOutputPath)) {
            mkdir($this->laravelTypeOutputPath, 0o777, true);
        }

        $publicDirectory = public_path();
        $assetsPath = $publicDirectory.$this->laravelAssetsPath;

        if (! is_dir($assetsPath)) {
            mkdir($assetsPath, 0o777, true);
        }

        // Transform output HTML to a Blade view.
        rename("{$this->staticTypeOutputPath}/index.html", "{$this->laravelTypeOutputPath}/index.blade.php");

        File::deleteDirectory($assetsPath);

        // Move assets from public/docs to public/vendor/scribe.
        rename("{$this->staticTypeOutputPath}/", $assetsPath);

        $contents = file_get_contents("{$this->laravelTypeOutputPath}/index.blade.php");

        // Rewrite asset links to go through Laravel.
        $contents = preg_replace('#href="\.\./docs/css/(.+?)"#', 'href="{{ asset("'.$this->laravelAssetsPath.'/css/$1") }}"', $contents);
        $contents = preg_replace('#src="\.\./docs/(js|images)/(.+?)"#', 'src="{{ asset("'.$this->laravelAssetsPath.'/$1/$2") }}"', $contents);
        $contents = str_replace('href="../docs/collection.json"', 'href="{{ route("'.$this->paths->outputPath('postman', '.').'") }}"', $contents);
        $contents = str_replace('href="../docs/openapi.yaml"', 'href="{{ route("'.$this->paths->outputPath('openapi', '.').'") }}"', $contents);
        $contents = str_replace('url="../docs/openapi.yaml"', 'url="{{ route("'.$this->paths->outputPath('openapi', '.').'") }}"', $contents);
        $contents = str_replace('Url="../docs/openapi.yaml"', 'Url="{{ route("'.$this->paths->outputPath('openapi', '.').'") }}"', $contents);

        file_put_contents("{$this->laravelTypeOutputPath}/index.blade.php", $contents);
    }
}
