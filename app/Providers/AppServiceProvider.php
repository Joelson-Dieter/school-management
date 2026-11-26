<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->removeStaleViteHotFile();
    }

    /**
     * If "npm run dev" was closed without Ctrl+C, public/hot is left behind
     * and the pages lose their CSS. Remove it when the dev server isn't running.
     */
    private function removeStaleViteHotFile(): void
    {
        if (! $this->app->environment('local')) {
            return;
        }

        $hot = public_path('hot');

        if (! is_file($hot)) {
            return;
        }

        $parts = parse_url(trim((string) file_get_contents($hot)));
        $host  = $parts['host'] ?? 'localhost';
        $port  = $parts['port'] ?? 5173;

        $connection = @fsockopen("tcp://{$host}", $port, $errno, $errstr, 0.2);

        if ($connection) {
            fclose($connection);

            return;
        }

        @unlink($hot);
    }
}