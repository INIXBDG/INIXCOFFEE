<?php

namespace Tests\Unit;

use App\Support\JpegExifMetadata;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class JpegExifMetadataTest extends TestCase
{
    public function test_it_embeds_capture_time_and_gps_in_jpeg_exif(): void
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('exif_read_data')) {
            $this->markTestSkipped('GD and EXIF extensions are required for this test.');
        }

        $image = imagecreatetruecolor(2, 2);
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();
        imagedestroy($image);

        $withMetadata = JpegExifMetadata::embed(
            $jpeg,
            new DateTimeImmutable('2026-12-02 10:15:30+07:00'),
            -6.2,
            106.8
        );

        $path = tempnam(sys_get_temp_dir(), 'attendance-exif-');
        try {
            file_put_contents($path, $withMetadata);
            $metadata = exif_read_data($path, null, true);

            $this->assertSame('2026:12:02 10:15:30', $metadata['EXIF']['DateTimeOriginal']);
            $this->assertSame('+07:00', $metadata['EXIF']['UndefinedTag:0x9011']);
            $this->assertSame('S', $metadata['GPS']['GPSLatitudeRef']);
            $this->assertSame(['6/1', '12/1', '0/1000000'], $metadata['GPS']['GPSLatitude']);
            $this->assertSame('E', $metadata['GPS']['GPSLongitudeRef']);
            $this->assertSame(['106/1', '48/1', '0/1000000'], $metadata['GPS']['GPSLongitude']);
            $this->assertSame('2026:12:02', $metadata['GPS']['GPSDateStamp']);
        } finally {
            unlink($path);
        }
    }

    public function test_it_embeds_capture_time_without_gps_when_coordinates_are_missing(): void
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('exif_read_data')) {
            $this->markTestSkipped('GD and EXIF extensions are required for this test.');
        }

        $image = imagecreatetruecolor(2, 2);
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();
        imagedestroy($image);

        $withMetadata = JpegExifMetadata::embed(
            $jpeg,
            new DateTimeImmutable('2026-12-02 10:15:30+07:00')
        );

        $path = tempnam(sys_get_temp_dir(), 'attendance-exif-');
        try {
            file_put_contents($path, $withMetadata);
            $metadata = exif_read_data($path, null, true);

            $this->assertSame('2026:12:02 10:15:30', $metadata['EXIF']['DateTimeOriginal']);
            $this->assertArrayNotHasKey('GPS', $metadata);
        } finally {
            unlink($path);
        }
    }
}
