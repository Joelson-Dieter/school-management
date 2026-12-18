<?php

namespace App\Console\Commands;

use App\Support\Statement\PdfRenderer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class StatementCheck extends Command
{
    protected $signature = 'statement:check';

    protected $description = 'Check that the PDF library works by making a small test PDF';

    public function handle(): int
    {
        foreach (['dom', 'mbstring', 'gd'] as $extension) {
            $this->line(str_pad("PHP extension {$extension}", 30) . (extension_loaded($extension) ? 'loaded' : ($extension === 'gd' ? 'MISSING (needed for the logo)' : 'MISSING')));
        }

        try {
            $pdf = PdfRenderer::render('<html><body style="font-family: DejaVu Sans;"><h1 style="color: #043f77;">Test statement</h1><p>Kenya shilling KES 1,234.50. Accents: é ñ ü. Swahili: Shule ya msingi.</p></body></html>');
        } catch (\Throwable $e) {
            $this->error('The PDF could not be made: ' . $e->getMessage());

            return self::FAILURE;
        }

        Storage::disk('local')->put('statements/test.pdf', $pdf);

        $this->info('A test PDF was made (' . number_format(strlen($pdf)) . ' bytes): ' . storage_path('app/private/statements/test.pdf'));
        $this->line('Open it and check the heading, the shilling amount and the accents.');

        return self::SUCCESS;
    }
}