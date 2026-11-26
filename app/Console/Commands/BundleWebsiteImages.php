<?php

namespace App\Console\Commands;

use App\Support\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * The original website content (seeded from frontend/app/data) points at the website's own images
 * ("/images/..."). This copies those files into public/website/ so the admin panel can show them
 * without depending on the website being deployed or reachable (see Media::forAdmin()).
 *
 * Usage: php artisan website:bundle-images --from=../frontend/public
 */
class BundleWebsiteImages extends Command
{
    protected $signature = 'website:bundle-images {--from=../frontend/public : The website\'s public folder}';

    protected $description = 'Copy the website images used by the original content into public/website for admin previews';

    public function handle(): int
    {
        $from = realpath(base_path($this->option('from'))) ?: realpath($this->option('from'));
        if (! $from || ! is_dir($from)) {
            $this->error('Website public folder not found: '.$this->option('from'));

            return self::FAILURE;
        }

        $paths = $this->websitePaths();
        $copied = $missing = 0;

        foreach ($paths as $path) {
            $source = $from.$path;
            $target = public_path(Media::BUNDLE_DIR.$path);
            if (! is_file($source)) {
                $this->warn("missing on website: {$path}");
                $missing++;

                continue;
            }
            File::ensureDirectoryExists(dirname($target));
            File::copy($source, $target);
            $copied++;
        }

        $this->info("Copied {$copied} image(s) into public/".Media::BUNDLE_DIR.($missing ? ", {$missing} missing" : '').'.');

        return $missing ? self::FAILURE : self::SUCCESS;
    }

    /** Every "/images/..." path in the seed data (admin uploads never use website paths). */
    private function websitePaths(): array
    {
        $paths = [];
        $walk = function ($value) use (&$walk, &$paths) {
            if (is_string($value) && str_starts_with($value, '/images/') && ! str_contains($value, '..')) {
                $paths[$value] = true;
            } elseif (is_array($value)) {
                array_walk($value, $walk);
            }
        };

        foreach (File::glob(database_path('seeders/data/*.json')) as $file) {
            $walk(json_decode(File::get($file), true));
        }

        ksort($paths);

        return array_keys($paths);
    }
}
