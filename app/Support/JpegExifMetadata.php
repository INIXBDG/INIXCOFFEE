<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

class JpegExifMetadata
{
    public static function embed(
        string $jpeg,
        DateTimeInterface $capturedAt,
        ?float $latitude = null,
        ?float $longitude = null
    ): string {
        if (substr($jpeg, 0, 2) !== "\xFF\xD8") {
            throw new InvalidArgumentException('Data foto bukan JPEG yang valid.');
        }

        $hasGps = $latitude !== null && $longitude !== null;
        if (($latitude === null) !== ($longitude === null)) {
            throw new InvalidArgumentException('Koordinat GPS harus berpasangan.');
        }

        if ($hasGps && (abs($latitude) > 90 || abs($longitude) > 180)) {
            throw new InvalidArgumentException('Koordinat GPS berada di luar rentang valid.');
        }

        $localDateTime = $capturedAt->format('Y:m:d H:i:s')."\0";
        $offsetTime = $capturedAt->format('P')."\0";

        $ifd0EntryCount = $hasGps ? 3 : 2;
        $ifd0Size = 2 + ($ifd0EntryCount * 12) + 4;
        $ifd0Offset = 8;
        $exifIfdOffset = $ifd0Offset + $ifd0Size;
        $exifIfdSize = 2 + (5 * 12) + 4;
        $gpsIfdOffset = $exifIfdOffset + $exifIfdSize;
        $gpsIfdSize = $hasGps ? 2 + (8 * 12) + 4 : 0;
        $dataOffset = $gpsIfdOffset + $gpsIfdSize;
        $externalData = '';

        $dateTimeOffset = self::appendExternalData($externalData, $dataOffset, $localDateTime);
        $dateTimeOriginalOffset = self::appendExternalData($externalData, $dataOffset, $localDateTime);
        $dateTimeDigitizedOffset = self::appendExternalData($externalData, $dataOffset, $localDateTime);
        $offsetTimeOffset = self::appendExternalData($externalData, $dataOffset, $offsetTime);
        $offsetTimeOriginalOffset = self::appendExternalData($externalData, $dataOffset, $offsetTime);

        $ifd0Entries = [
            self::entry(0x0132, 2, strlen($localDateTime), pack('V', $dateTimeOffset)),
            self::entry(0x8769, 4, 1, pack('V', $exifIfdOffset)),
        ];

        $exifEntries = [
            self::entry(0x9000, 7, 4, '0232'),
            self::entry(0x9003, 2, strlen($localDateTime), pack('V', $dateTimeOriginalOffset)),
            self::entry(0x9004, 2, strlen($localDateTime), pack('V', $dateTimeDigitizedOffset)),
            self::entry(0x9010, 2, strlen($offsetTime), pack('V', $offsetTimeOffset)),
            self::entry(0x9011, 2, strlen($offsetTime), pack('V', $offsetTimeOriginalOffset)),
        ];

        $gpsEntries = [];
        if ($hasGps) {
            $utcDateTime = DateTimeImmutable::createFromInterface($capturedAt)
                ->setTimezone(new DateTimeZone('UTC'));
            $latitudeRationalsOffset = self::appendExternalData(
                $externalData,
                $dataOffset,
                self::coordinateRationals($latitude)
            );
            $longitudeRationalsOffset = self::appendExternalData(
                $externalData,
                $dataOffset,
                self::coordinateRationals($longitude)
            );
            $gpsTimeOffset = self::appendExternalData(
                $externalData,
                $dataOffset,
                self::rational((int) $utcDateTime->format('G'))
                    .self::rational((int) $utcDateTime->format('i'))
                    .self::rational((int) $utcDateTime->format('s'))
            );
            $gpsMapDatum = "WGS-84\0";
            $gpsMapDatumOffset = self::appendExternalData($externalData, $dataOffset, $gpsMapDatum);
            $gpsDateStamp = $utcDateTime->format('Y:m:d')."\0";
            $gpsDateStampOffset = self::appendExternalData($externalData, $dataOffset, $gpsDateStamp);

            $gpsEntries = [
                self::entry(0x0000, 1, 4, "\x02\x03\x00\x00"),
                self::entry(0x0001, 2, 2, ($latitude < 0 ? 'S' : 'N')."\0\0\0"),
                self::entry(0x0002, 5, 3, pack('V', $latitudeRationalsOffset)),
                self::entry(0x0003, 2, 2, ($longitude < 0 ? 'W' : 'E')."\0\0\0"),
                self::entry(0x0004, 5, 3, pack('V', $longitudeRationalsOffset)),
                self::entry(0x0007, 5, 3, pack('V', $gpsTimeOffset)),
                self::entry(0x0012, 2, strlen($gpsMapDatum), pack('V', $gpsMapDatumOffset)),
                self::entry(0x001D, 2, strlen($gpsDateStamp), pack('V', $gpsDateStampOffset)),
            ];
            $ifd0Entries[] = self::entry(0x8825, 4, 1, pack('V', $gpsIfdOffset));
        }

        $tiff = "II".pack('vV', 42, $ifd0Offset)
            .self::ifd($ifd0Entries)
            .self::ifd($exifEntries)
            .($hasGps ? self::ifd($gpsEntries) : '')
            .$externalData;

        $app1Payload = "Exif\0\0".$tiff;
        $segmentLength = strlen($app1Payload) + 2;
        if ($segmentLength > 0xFFFF) {
            throw new InvalidArgumentException('Metadata EXIF melebihi ukuran maksimum JPEG.');
        }

        return substr($jpeg, 0, 2)
            ."\xFF\xE1".pack('n', $segmentLength).$app1Payload
            .substr($jpeg, 2);
    }

    private static function appendExternalData(string &$data, int &$offset, string $value): int
    {
        if ($offset % 2 !== 0) {
            $data .= "\0";
            $offset++;
        }

        $valueOffset = $offset;
        $data .= $value;
        $offset += strlen($value);

        return $valueOffset;
    }

    private static function entry(int $tag, int $type, int $count, string $value): string
    {
        if (strlen($value) !== 4) {
            throw new InvalidArgumentException('Nilai EXIF inline harus berukuran 4 byte.');
        }

        return pack('v', $tag).pack('v', $type).pack('V', $count).$value;
    }

    private static function ifd(array $entries): string
    {
        return pack('v', count($entries)).implode('', $entries).pack('V', 0);
    }

    private static function coordinateRationals(float $coordinate): string
    {
        $absolute = abs($coordinate);
        $degrees = (int) floor($absolute);
        $minutesFloat = ($absolute - $degrees) * 60;
        $minutes = (int) floor($minutesFloat);
        $secondsNumerator = (int) round(($minutesFloat - $minutes) * 60 * 1000000);

        if ($secondsNumerator >= 60000000) {
            $minutes++;
            $secondsNumerator = 0;
        }
        if ($minutes >= 60) {
            $degrees++;
            $minutes = 0;
        }

        return self::rational($degrees)
            .self::rational($minutes)
            .self::rational($secondsNumerator, 1000000);
    }

    private static function rational(int $numerator, int $denominator = 1): string
    {
        return pack('V2', $numerator, $denominator);
    }
}
