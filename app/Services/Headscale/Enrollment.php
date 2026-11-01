<?php

namespace App\Services\Headscale;

use App\Data\Headscale\EnrollmentData;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class Enrollment
{
    private const int QR_CODE_SIZE = 240;

    /**
     * Build what a new device needs to join with a freshly created key.
     */
    public function forKey(string $key): EnrollmentData
    {
        $loginServer = config()->string('headscale.url');
        $command = "tailscale up --login-server {$loginServer} --authkey {$key}";

        return new EnrollmentData($key, $loginServer, $command, $this->qrCodeSvg($command));
    }

    private function qrCodeSvg(string $content): string
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle(self::QR_CODE_SIZE, 1, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(0, 0, 0))),
            new SvgImageBackEnd,
        ));

        $svg = $writer->writeString($content);

        return trim(substr($svg, (int) strpos($svg, "\n") + 1));
    }
}
