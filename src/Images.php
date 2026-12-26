<?php
declare(strict_types=1);

namespace Pingr;

/**
 * Uploaded files are never kept. Each picture is decoded and drawn again as a fresh JPEG, which throws
 * away anything hidden in the original, including the GPS position phones put in photos.
 */
final class Images
{
    public const MAX_BYTES = 8 * 1024 * 1024;
    private const MAX_PIXELS = 25_000_000;
    private const FULL = 1600;
    private const THUMB = 240;

    /** Returns the stored file's random name. */
    public static function store(string $field): string
    {
        $upload = $_FILES[$field] ?? null;
        if (!is_array($upload) || is_array($upload['error']) || $upload['error'] === UPLOAD_ERR_NO_FILE) {
            throw new HttpError(422, 'Please choose a picture first.');
        }
        if (in_array($upload['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $upload['size'] > self::MAX_BYTES) {
            throw new HttpError(422, 'That picture is too big. The limit is 8 MB.');
        }
        if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
            throw new HttpError(422, 'The upload did not finish. Please try again.');
        }

        ini_set('memory_limit', '256M');
        $image = self::open($upload['tmp_name']);
        $name = bin2hex(random_bytes(16));
        $path = self::path($name, false);
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }
        imagejpeg($image, $path, 88);

        $side = min(imagesx($image), imagesy($image));
        $thumb = self::canvas(self::THUMB, self::THUMB);
        imagecopyresampled(
            $thumb, $image, 0, 0,
            intdiv(imagesx($image) - $side, 2), intdiv(imagesy($image) - $side, 2),
            self::THUMB, self::THUMB, $side, $side
        );
        imagejpeg($thumb, self::path($name, true), 85);
        return $name;
    }

    /** Decodes an untrusted file into an upright image no larger than FULL pixels on a side. */
    private static function open(string $file): \GdImage
    {
        $unreadable = new HttpError(422, 'We could not read that picture. Please use a JPEG, PNG, GIF or WebP file.');
        $info = @getimagesize($file);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            throw $unreadable;
        }
        // Check the size before decoding: a tiny file can claim to be an enormous picture.
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new HttpError(422, 'That picture has too many pixels. The limit is 25 megapixels.');
        }
        try {
            $source = match ($info[2]) {
                IMAGETYPE_JPEG => imagecreatefromjpeg($file),
                IMAGETYPE_PNG => imagecreatefrompng($file),
                IMAGETYPE_GIF => imagecreatefromgif($file),
                IMAGETYPE_WEBP => imagecreatefromwebp($file),
                default => false,
            };
        } catch (\ErrorException) {
            $source = false;
        }
        if ($source === false) {
            throw $unreadable;
        }
        $scale = min(1, self::FULL / max($info[0], $info[1]));
        $width = max(1, (int) round($info[0] * $scale));
        $height = max(1, (int) round($info[1] * $scale));
        $image = self::canvas($width, $height);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
        unset($source);

        // Phones store photos sideways plus a note saying so. The note is lost, so turn the picture itself.
        $orientation = 1;
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            try {
                $orientation = (int) (@exif_read_data($file)['Orientation'] ?? 1);
            } catch (\Throwable) {
            }
        }
        $angle = [3 => 180, 6 => 270, 8 => 90][$orientation] ?? 0;
        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }

    private static function canvas(int $width, int $height): \GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 255, 255, 255));
        return $image;
    }

    public static function path(string $name, bool $thumb): string
    {
        if (preg_match('/^[0-9a-f]{32}$/D', $name) !== 1) {
            throw new \InvalidArgumentException('Bad photo name');
        }
        return Config::dataDir() . '/photos/' . substr($name, 0, 2) . '/' . $name . ($thumb ? '-t' : '') . '.jpg';
    }

    public static function delete(string $name): void
    {
        foreach ([true, false] as $thumb) {
            if (is_file(self::path($name, $thumb))) {
                unlink(self::path($name, $thumb));
            }
        }
    }
}
