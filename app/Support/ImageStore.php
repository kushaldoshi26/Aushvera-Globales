<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Uploaded images are kept in the database because hosts like Render wipe the
 * local disk on every deploy/restart, which used to leave broken images.
 */
class ImageStore
{
    public static function put(UploadedFile $file, int $maxSide = 1200): string
    {
        $source = @imagecreatefromstring($file->get());
        if (!$source) {
            throw new RuntimeException('Image could not be read');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxSide / max($width, $height));
        $w = max(1, (int) round($width * $scale));
        $h = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($w, $h);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 82);
        $jpeg = ob_get_clean();

        $id = DB::table('media')->insertGetId([
            'mime' => 'image/jpeg',
            'data' => base64_encode($jpeg),
            'created_at' => now(),
        ]);

        return "media/{$id}";
    }
}
