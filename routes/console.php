<?php

use App\Support\ReportSignatures;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('signatures:install {--force}', function () {
    foreach (ReportSignatures::LEVELS as $level) {
        $source = database_path("signatures/{$level}.png");

        if (!file_exists($source)) {
            $this->warn("Skipping {$level}: {$source} not found.");
            continue;
        }

        if (ReportSignatures::path($level) && !$this->option('force')) {
            $this->line("Skipping {$level}: already set (use --force to replace).");
            continue;
        }

        $file = new UploadedFile($source, basename($source), 'image/png', null, true);
        $isTransparent = ReportSignatures::store($level, $file);

        $this->info("{$level}: installed, transparent=" . ($isTransparent ? 'yes' : 'NO - will print as a white box'));
    }
})->purpose('Install the initial report-card signature images from database/signatures/{nursery,primary,secondary}.png');
