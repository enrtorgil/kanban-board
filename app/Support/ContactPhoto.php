<?php

namespace App\Support;

use App\Models\Contact;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Contact pictures: re-encoded as a small WebP square on the private disk and served only to the owner. */
class ContactPhoto
{
    public const SIZE = 256;

    public const MAX_PIXELS = 40_000_000;

    /** Stores the picture and replaces the previous one; false when the bytes are not a readable image. */
    public static function store(Contact $contact, string $bytes): bool
    {
        $info = @getimagesizefromstring($bytes);
        if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
            return false;
        }

        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            return false;
        }

        $source = self::orient($source, $bytes, $info[2]);
        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);

        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($square, false);
        imagesavealpha($square, true);
        imagefill($square, 0, 0, imagecolorallocatealpha($square, 0, 0, 0, 127));
        imagecopyresampled($square, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), self::SIZE, self::SIZE, $side, $side);

        ob_start();
        imagewebp($square, null, 82);
        $webp = (string) ob_get_clean();

        $previous = $contact->photo;
        $path = 'contacts/'.$contact->user_id.'/'.Str::random(24).'.webp';
        Storage::disk('local')->put($path, $webp);
        $contact->forceFill(['photo' => $path])->save();

        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return true;
    }

    public static function delete(Contact $contact): void
    {
        if ($contact->photo) {
            Storage::disk('local')->delete($contact->photo);
            $contact->forceFill(['photo' => null])->save();
        }
    }

    public static function toDataUri(Contact $contact): ?string
    {
        $bytes = $contact->photo ? Storage::disk('local')->get($contact->photo) : null;

        return $bytes ? 'data:image/webp;base64,'.base64_encode($bytes) : null;
    }

    public static function fromDataUri(Contact $contact, string $uri): bool
    {
        if (! preg_match('#^data:image/(png|jpeg|webp|gif);base64,#', $uri)) {
            return false;
        }

        $bytes = base64_decode(substr($uri, strpos($uri, ',') + 1), true);

        return $bytes !== false && self::store($contact, $bytes);
    }

    /** Phone pictures keep their rotation in EXIF instead of in the pixels. */
    private static function orient(\GdImage $image, string $bytes, int $type): \GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }
}
