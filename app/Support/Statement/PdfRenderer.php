<?php

namespace App\Support\Statement;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

class PdfRenderer
{
    /**
     * Turn the statement's HTML into a PDF, with "Page x of y" added to every page.
     */
    public static function render(string $html): string
    {
        if (! class_exists(Dompdf::class)) {
            throw new RuntimeException('The PDF library is not installed. Run: composer require dompdf/dompdf');
        }

        @ini_set('memory_limit', '256M');
        @set_time_limit(120);

        $tmp = storage_path('app/dompdf-tmp');

        if (! is_dir($tmp)) {
            @mkdir($tmp, 0775, true);
        }

        $options = new Options();
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsRemoteEnabled(false);   // the logo is embedded, nothing is fetched from the web
        $options->setIsPhpEnabled(false);
        $options->setTempDir($tmp);

        // A new Dompdf for every document, as the library requires
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $font   = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text($canvas->get_width() - 112, $canvas->get_height() - 34, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 7.5, [0.35, 0.42, 0.5]);

        return $dompdf->output();
    }
}