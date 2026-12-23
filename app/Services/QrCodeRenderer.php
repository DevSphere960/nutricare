<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;

/** Print-ready QR images. Error correction "Quartile" survives scuffed or partly covered table cards. */
class QrCodeRenderer
{
    public function svg(string $url, int $size = 600): string
    {
        return (new Builder(
            writer: new SvgWriter,
            writerOptions: [SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true],
            data: $url,
            errorCorrectionLevel: ErrorCorrectionLevel::Quartile,
            size: $size,
            margin: 16,
        ))->build()->getString();
    }

    public function png(string $url, int $size = 1200): string
    {
        return (new Builder(
            writer: new PngWriter,
            data: $url,
            errorCorrectionLevel: ErrorCorrectionLevel::Quartile,
            size: $size,
            margin: 32,
        ))->build()->getString();
    }
}
