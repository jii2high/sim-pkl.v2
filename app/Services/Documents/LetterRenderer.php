<?php

namespace App\Services\Documents;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

/**
 * Blade -> PDF for the letter templates (TRD §11.1–11.2). All dompdf
 * configuration stays here: the school font, A4 portrait, the optional page
 * footer for multi-page documents, and the bundled logo. Actions pass plain
 * data and receive bytes; they never touch dompdf.
 */
final class LetterRenderer
{
    private const PAGE_FOOTER = 'Halaman {PAGE_NUM} dari {PAGE_COUNT}';

    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     *
     * @throws RuntimeException
     */
    public function render(string $view, array $data): string
    {
        $html = view($view, $data + $this->sharedAssets())->render();

        $options = new Options;
        $options->setChroot(base_path());
        $options->setDefaultFont('Liberation Serif');
        $options->setIsRemoteEnabled(false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('a4', 'portrait');
        $dompdf->render();

        $this->writeFooter($dompdf);

        $pdf = $dompdf->output();

        if ($pdf === '') {
            throw new RuntimeException('PDF surat kosong.');
        }

        return $pdf;
    }

    /**
     * The logo is embedded once from the bundled asset, so a PDF never depends
     * on the web root or a second request (TRD §11.3).
     *
     * @return array{logoDataUri: string}
     */
    private function sharedAssets(): array
    {
        return [
            'logoDataUri' => 'data:image/png;base64,'.base64_encode(
                (string) file_get_contents(resource_path('images/logo-smkn1-kota-bekasi.png')),
            ),
        ];
    }

    /**
     * DESIGN -> Dokumen Cetak: only documents longer than one page are
     * numbered.
     */
    private function writeFooter(Dompdf $dompdf): void
    {
        $canvas = $dompdf->getCanvas();

        if ($canvas->get_page_count() <= 1) {
            return;
        }

        $canvas->page_text(
            $canvas->get_width() - 120,
            $canvas->get_height() - 30,
            self::PAGE_FOOTER,
            $dompdf->getFontMetrics()->getFont('Liberation Serif'),
            9,
        );
    }
}
