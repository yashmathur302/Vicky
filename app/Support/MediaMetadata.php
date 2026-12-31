<?php

namespace App\Support;

use UnexpectedValueException;

/*
 * Removes hidden data (GPS, date, device, owner, comments, embedded thumbnail) from uploaded
 * photos and MP4 videos. Nothing is re-encoded, so quality and animation stay the same.
 */
class MediaMetadata
{
    private const PNG_KEEP = ['IHDR', 'PLTE', 'IDAT', 'IEND', 'tRNS', 'cHRM', 'gAMA', 'iCCP', 'sBIT', 'sRGB', 'bKGD', 'pHYs', 'cICP', 'acTL', 'fcTL', 'fdAT'];

    private const WEBP_KEEP = ['VP8 ', 'VP8L', 'VP8X', 'ALPH', 'ANIM', 'ANMF', 'ICCP'];

    // Goes by the real content, not the file name. Throws when the file is damaged.
    public static function strip(string $path): void
    {
        $head = (string) file_get_contents($path, false, null, 0, 12);

        if (substr($head, 4, 4) === 'ftyp') {
            $file = fopen($path, 'r+b');

            try {
                self::mp4($file, 0, filesize($path));
            } finally {
                fclose($file);
            }

            return;
        }

        $cleaner = match (true) {
            str_starts_with($head, "\xFF\xD8\xFF") => 'jpeg',
            str_starts_with($head, "\x89PNG") => 'png',
            str_starts_with($head, 'RIFF') && substr($head, 8) === 'WEBP' => 'webp',
            str_starts_with($head, 'GIF8') => 'gif',
            default => null,
        };

        if ($cleaner && file_put_contents($path, self::$cleaner(file_get_contents($path))) === false) {
            throw new \RuntimeException('Could not save the cleaned file.');
        }
    }

    private static function jpeg(string $data): string
    {
        $out = '';
        $jfif = '';
        $orientation = 1;
        $pos = 2;

        while (true) {
            while (substr($data, $pos, 2) === "\xFF\xFF") {
                $pos++;
            }

            self::check(($data[$pos] ?? '') === "\xFF" && isset($data[$pos + 1]));
            $marker = ord($data[$pos + 1]);

            // End of the photo: anything after it (motion photo video, phone data) is dropped
            if ($marker === 0xD9) {
                $out .= "\xFF\xD9";
                break;
            }

            $end = $pos + 2 + self::number('n', $data, $pos + 2);
            $segment = substr($data, $pos, $end - $pos);
            self::check($end >= $pos + 4 && $end <= strlen($data));

            if ($marker === 0xE0 && str_starts_with($segment, "\xFF\xE0\x00\x10JFIF\0")) {
                $jfif = $segment;
            } elseif ($marker === 0xE1 && substr($segment, 4, 6) === "Exif\0\0") {
                $orientation = self::orientation(substr($segment, 10));
            } elseif (($marker < 0xE0 || $marker === 0xEE || substr($segment, 4, 11) === 'ICC_PROFILE') && $marker !== 0xFE) {
                $out .= $segment; // image data, Adobe colour info and colour profile
            }

            $pos = $end;

            if ($marker === 0xDA) {
                // Compressed pixels run until the next real marker
                if (! preg_match('/\xFF[^\x00\xD0-\xD7\xFF]/', $data, $next, PREG_OFFSET_CAPTURE, $pos)) {
                    $out .= substr($data, $pos);
                    break;
                }

                $out .= substr($data, $pos, $next[0][1] - $pos);
                $pos = $next[0][1];
            }
        }

        $exif = $orientation > 1 ? "\xFF\xE1\x00\x22Exif\0\0" . self::orientationTag($orientation) : '';

        return "\xFF\xD8" . $jfif . $exif . $out;
    }

    private static function png(string $data): string
    {
        $out = substr($data, 0, 8);

        for ($pos = 8, $type = ''; $type !== 'IEND'; $pos = $end) {
            $type = substr($data, $pos + 4, 4);
            $end = $pos + 12 + self::number('N', $data, $pos);
            self::check($end <= strlen($data));

            if (in_array($type, self::PNG_KEEP, true)) {
                $out .= substr($data, $pos, $end - $pos);
            } elseif ($type === 'eXIf' && ($orientation = self::orientation(substr($data, $pos + 8, $end - $pos - 12))) > 1) {
                $chunk = 'eXIf' . self::orientationTag($orientation);
                $out .= pack('N', strlen($chunk) - 4) . $chunk . pack('N', crc32($chunk));
            }
        }

        return $out;
    }

    private static function webp(string $data): string
    {
        $out = '';
        $orientation = 1;
        $total = min(strlen($data), 8 + self::number('V', $data, 4));

        for ($pos = 12; $pos + 8 <= $total; $pos = $end + ($end & 1)) {
            $type = substr($data, $pos, 4);
            $end = $pos + 8 + self::number('V', $data, $pos + 4);
            self::check($end <= strlen($data));
            $body = substr($data, $pos + 8, $end - $pos - 8);

            if (in_array($type, self::WEBP_KEEP, true)) {
                $out .= substr($data, $pos, 8) . $body . ($end & 1 ? "\0" : '');
            } elseif ($type === 'EXIF') {
                $orientation = self::orientation(str_starts_with($body, "Exif\0\0") ? substr($body, 6) : $body);
            }
        }

        if (str_starts_with($out, 'VP8X')) {
            // 0x08 = has EXIF, 0x04 = has XMP
            $out[8] = chr((ord($out[8]) & ~0x0C) | ($orientation > 1 ? 0x08 : 0));
            $out .= $orientation > 1 ? "EXIF\x1A\0\0\0" . self::orientationTag($orientation) : '';
        }

        return 'RIFF' . pack('V', strlen($out) + 4) . 'WEBP' . $out;
    }

    private static function gif(string $data): string
    {
        $colorTable = fn (int $flags) => $flags & 0x80 ? 3 * (2 << ($flags & 7)) : 0;
        $pos = 13 + $colorTable(self::number('C', $data, 10));
        $out = substr($data, 0, $pos);

        while (($block = $data[$pos] ?? ';') !== ';') {
            self::check($block === ',' || $block === '!');
            $start = $pos;
            $pos += $block === ',' ? 11 + $colorTable(self::number('C', $data, $pos + 9)) : 2;

            while ($size = self::number('C', $data, $pos)) {
                $pos += $size + 1;
            }
            $pos++;

            // Only frames, frame timing, text and the loop setting stay
            if ($block === ',' || in_array($data[$start + 1], ["\xF9", "\x01"], true)
                || in_array(substr($data, $start + 3, 11), ['NETSCAPE2.0', 'ANIMEXTS1.0'], true)) {
                $out .= substr($data, $start, $pos - $start);
            }
        }

        return $out . ';';
    }

    // Blanks the info boxes in place, so the video data does not move
    private static function mp4($file, int $pos, int $end): void
    {
        while ($pos + 8 <= $end) {
            fseek($file, $pos);
            $head = str_pad((string) fread($file, 16), 16, "\0");
            $type = substr($head, 4, 4);
            $size = self::number('N', $head, 0);
            $body = $pos + 8;

            if ($size === 1) {
                $size = self::number('J', $head, 8);
                $body = $pos + 16;
            } elseif ($size === 0) {
                $size = $end - $pos;
            }

            self::check($size >= $body - $pos);
            $next = min($pos + $size, $end);

            if (in_array($type, ['moov', 'trak', 'mdia'], true)) {
                self::mp4($file, $body, $next);
            } elseif (in_array($type, ['mvhd', 'tkhd', 'mdhd'], true)) {
                // created / modified time
                fseek($file, $body);
                $wide = fread($file, 1) === "\1";
                self::blank($file, $body + 4, min($next, $body + ($wide ? 20 : 12)));
            } elseif (in_array($type, ['udta', 'meta', 'uuid', 'free', 'skip'], true)) {
                fseek($file, $pos + 4);
                fwrite($file, 'free');
                self::blank($file, $body, $next);
            }

            $pos = $next;
        }
    }

    private static function blank($file, int $from, int $to): void
    {
        fseek($file, $from);

        for (; $from < $to; $from += 65536) {
            fwrite($file, str_repeat("\0", min(65536, $to - $from)));
        }
    }

    // Phones save photos sideways and note the turn in EXIF, so this one value must stay
    private static function orientation(string $tiff): int
    {
        [$short, $long] = str_starts_with($tiff, 'II') ? ['v', 'V'] : ['n', 'N'];

        try {
            $pos = self::number($long, $tiff, 4);

            for ($left = self::number($short, $tiff, $pos), $pos += 2; $left > 0; $left--, $pos += 12) {
                if (self::number($short, $tiff, $pos) === 0x0112) {
                    $value = self::number($short, $tiff, $pos + 8);

                    return $value <= 8 ? $value : 1;
                }
            }
        } catch (UnexpectedValueException) {
            // broken EXIF is removed anyway
        }

        return 1;
    }

    private static function orientationTag(int $value): string
    {
        return "MM\0\x2A\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0" . chr($value) . "\0\0\0\0\0\0";
    }

    private static function number(string $format, string $data, int $pos): int
    {
        self::check($pos >= 0 && $pos + ['C' => 1, 'n' => 2, 'v' => 2, 'N' => 4, 'V' => 4, 'J' => 8][$format] <= strlen($data));
        return unpack($format, $data, $pos)[1];
    }

    private static function check(bool $ok): void
    {
        if (! $ok) {
            throw new UnexpectedValueException('Damaged media file.');
        }
    }
}
