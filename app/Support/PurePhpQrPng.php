<?php

declare(strict_types=1);

namespace App\Support;

use Endroid\QrCode\Bacon\MatrixFactory;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

final class PurePhpQrPng
{
    public static function generate(string $payload, int $size = 300, int $margin = 10): string
    {
        if (trim($payload) === '' || ! class_exists(QrCode::class)) {
            return '';
        }

        if (extension_loaded('gd')) {
            try {
                $qr = self::buildQrCode($payload, $size, $margin);
                $writer = new PngWriter();

                return $writer->write($qr)->getString();
            } catch (\Throwable) {
                // Fall through to pure-PHP PNG encoder when GD fails.
            }
        }

        return self::generatePurePhp($payload, $size, $margin);
    }

    public static function generatePurePhp(string $payload, int $size = 300, int $margin = 10): string
    {
        if (trim($payload) === '' || ! class_exists(QrCode::class) || ! class_exists(MatrixFactory::class)) {
            return '';
        }

        $qr = self::buildQrCode($payload, $size, $margin);
        $matrix = (new MatrixFactory())->create($qr);
        $blockCount = max(1, $matrix->getBlockCount());

        $usableSize = max($blockCount, $size - (2 * max(0, $margin)));
        $scale = max(2, (int) floor($usableSize / $blockCount));
        $quietModules = max(2, (int) round(max(0, $margin) / $scale));
        $dimension = ($blockCount + (2 * $quietModules)) * $scale;

        $marginPixels = $quietModules * $scale;
        $whiteMargin = str_repeat("\xFF", $marginPixels);
        $whiteScanline = "\x00" . str_repeat("\xFF", $dimension);

        $rawScanlines = str_repeat($whiteScanline, $marginPixels);

        for ($row = 0; $row < $blockCount; $row++) {
            $scanline = "\x00" . $whiteMargin;
            for ($col = 0; $col < $blockCount; $col++) {
                $byte = $matrix->getBlockValue($row, $col) === 1 ? "\x00" : "\xFF";
                $scanline .= str_repeat($byte, $scale);
            }
            $scanline .= $whiteMargin;
            $rawScanlines .= str_repeat($scanline, $scale);
        }

        $rawScanlines .= str_repeat($whiteScanline, $marginPixels);

        $ihdr = pack('NNCCCCC', $dimension, $dimension, 8, 0, 0, 0, 0);
        $idat = gzcompress($rawScanlines, 6);
        if ($idat === false) {
            return '';
        }

        return "\x89PNG\r\n\x1a\n"
            . self::chunk('IHDR', $ihdr)
            . self::chunk('IDAT', $idat)
            . self::chunk('IEND', '');
    }

    private static function buildQrCode(string $payload, int $size, int $margin): QrCode
    {
        return QrCode::create($payload)
            ->setEncoding(new Encoding('UTF-8'))
            ->setErrorCorrectionLevel(new ErrorCorrectionLevelHigh())
            ->setSize(max(64, $size))
            ->setMargin(max(0, $margin))
            ->setForegroundColor(new Color(0, 0, 0))
            ->setBackgroundColor(new Color(255, 255, 255));
    }

    private static function chunk(string $type, string $data): string
    {
        $crc = crc32($type . $data);

        return pack('N', strlen($data)) . $type . $data . pack('N', $crc);
    }
}
