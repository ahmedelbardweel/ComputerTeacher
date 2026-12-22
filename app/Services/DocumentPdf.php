<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;

class DocumentPdf
{
    public function browser(): ?string
    {
        foreach ([config('services.pdf.browser'), 'C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', '/usr/bin/chromium', '/usr/bin/google-chrome', '/usr/bin/chromium-browser'] as $path) {
            if ($path && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    public function render(string $html): ?string
    {
        if (! $browser = $this->browser()) {
            return null;
        }
        $folder = storage_path('app/private/pdf-work/'.Str::uuid());
        File::ensureDirectoryExists($folder, 0700);
        try {
            $input = $folder.'/document.html';
            $output = $folder.'/output.pdf';
            File::put($input, $html);
            $url = 'file:///'.ltrim(str_replace(['\\', ' '], ['/', '%20'], $input), '/');
            $process = new Process([$browser, '--headless', '--no-first-run', '--disable-gpu', '--disable-background-networking', '--disable-extensions', '--disable-sync',
                '--user-data-dir='.$folder.'/profile', '--no-pdf-header-footer', '--print-to-pdf='.$output, $url]);
            $process->setTimeout(40);
            $process->run();
            if (! $process->isSuccessful() || ! is_file($output)) {
                return null;
            }
            $bytes = File::get($output);

            return str_starts_with($bytes, '%PDF-') ? $bytes : null;
        } catch (ExceptionInterface) {
            return null;
        } finally {
            File::deleteDirectory($folder);
        }
    }
}
