<?php

namespace App\Services\Documents;

use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

/**
 * QR as a PNG data URI for the letter PDF (TRD §11.4). The writer stays inside
 * this seam so `endroid/qr-code` never leaks into actions or Blade templates.
 */
final class QrGenerator
{
    public function dataUri(string $url): string
    {
        $qrCode = new QrCode(
            data: $url,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 240,
            margin: 0,
        );

        return (new PngWriter)->write($qrCode)->getDataUri();
    }
}
