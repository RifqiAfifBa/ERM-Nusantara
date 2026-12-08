<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR dibuat sebagai SVG agar tidak membutuhkan ekstensi GD/Imagick
 * dan tetap dapat disematkan pada HTML maupun DomPDF.
 */
class QrCodeService
{
    public function svg(string $payload, int $size = 360, int $margin = 4): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, $margin),
            new SvgImageBackEnd,
        );

        return (new Writer($renderer))->writeString(
            $payload,
            'UTF-8',
            ErrorCorrectionLevel::M(),
        );
    }

    public function dataUri(string $payload, int $size = 360, int $margin = 4): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->svg($payload, $size, $margin));
    }
}
