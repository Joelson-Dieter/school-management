<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EvidenceImages
{
    /**
     * Save an uploaded photo or PDF on the private disk.
     * Photos are resized, get a thumbnail, and lose their embedded location data.
     *
     * @return array{path: string, thumb_path: ?string, original_name: string, mime: string, size: int}
     */
    public static function store(UploadedFile $file, string $dir): array
    {
        $disk = Storage::disk('local');
        $ext  = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $base = (string) Str::uuid();
        $name = Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 80, '');

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && function_exists('imagecreatetruecolor')) {
            $processed = self::process($file->getRealPath(), $ext);

            if ($processed) {
                $disk->put("{$dir}/{$base}.jpg", $processed['full']);
                $disk->put("{$dir}/{$base}-t.jpg", $processed['thumb']);

                return [
                    'path'          => "{$dir}/{$base}.jpg",
                    'thumb_path'    => "{$dir}/{$base}-t.jpg",
                    'original_name' => $name . '.jpg',
                    'mime'          => 'image/jpeg',
                    'size'          => strlen($processed['full']),
                ];
            }
        }

        $size = $file->getSize();
        $mime = $file->getMimeType() ?: 'application/octet-stream';

        return [
            'path'          => $disk->putFileAs($dir, $file, "{$base}.{$ext}"),
            'thumb_path'    => null,
            'original_name' => $name . '.' . $ext,
            'mime'          => $mime,
            'size'          => (int) $size,
        ];
    }

    public static function delete(?string $path, ?string $thumb = null): void
    {
        foreach (array_filter([$path, $thumb]) as $p) {
            Storage::disk('local')->delete($p);
        }
    }

    /**
     * @return array{full: string, thumb: string}|null
     */
    private static function process(string $path, string $ext): ?array
    {
        $image = match ($ext) {
            'png'   => @imagecreatefrompng($path),
            'webp'  => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => @imagecreatefromjpeg($path),
        };

        if (! $image) {
            return null;
        }

        // Phones store the rotation in the file instead of turning the pixels
        if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
            $exif        = @exif_read_data($path);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $turn        = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

            if ($turn !== 0) {
                $image = imagerotate($image, $turn, 0) ?: $image;
            }
        }

        $w = imagesx($image);
        $h = imagesy($image);

        return [
            'full'  => self::resample($image, $w, $h, 1600),
            'thumb' => self::resample($image, $w, $h, 420),
        ];
    }

    private static function resample($image, int $w, int $h, int $max): string
    {
        $scale = min(1, $max / max($w, $h));
        $nw    = max(1, (int) round($w * $scale));
        $nh    = max(1, (int) round($h * $scale));

        $canvas = imagecreatetruecolor($nw, $nh);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($canvas, null, 82);

        return (string) ob_get_clean();
    }
}