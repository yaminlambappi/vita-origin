<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class PublishFontAwesomePro extends Command
{
    protected $signature = 'fontawesome:publish {--force : Overwrite existing published assets}';

    protected $description = 'Publish Font Awesome Pro Plus CSS and webfonts from the local kit into public/vendor';

    public function handle(): int
    {
        $source = base_path('fontawesome-pro-plus');
        $target = public_path('vendor/fontawesome-pro');

        if (! File::isDirectory($source)) {
            $this->error('Missing kit at fontawesome-pro-plus/. Place the Font Awesome Pro Plus package there first.');

            return self::FAILURE;
        }

        if (File::exists($target) && ! $this->option('force')) {
            $this->warn('Assets already published. Re-run with --force to refresh from the kit.');

            return self::SUCCESS;
        }

        File::ensureDirectoryExists("{$target}/css");
        File::ensureDirectoryExists("{$target}/webfonts");

        foreach (['all.min.css', 'all.css', 'fontawesome.min.css', 'v4-shims.min.css'] as $file) {
            $from = "{$source}/css/{$file}";
            if (File::exists($from)) {
                File::copy($from, "{$target}/css/{$file}");
            }
        }

        foreach (File::files("{$source}/webfonts") as $font) {
            File::copy($font->getPathname(), "{$target}/webfonts/" . $font->getFilename());
        }

        $this->info('Published Font Awesome Pro to public/vendor/fontawesome-pro.');

        return self::SUCCESS;
    }
}
