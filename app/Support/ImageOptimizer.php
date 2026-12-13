<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ImageOptimizer
{
    /** Trim empty padding for QR logos without changing the source upload. */
    public static function qrLogoUrl(?string $path): ?string
    {
        if (!$path) return null;
        if (Str::startsWith($path, ['http://', 'https://'])) return $path;
        $relative = Str::startsWith($path, ['uploads/', 'logo/']) ? $path : 'storage/'.$path;
        $fallback = asset($relative);
        if (!function_exists('imagecreatefromstring') || !function_exists('imagepng')) return $fallback;
        $source = public_path($relative);
        $resolved = realpath($source);
        $publicRoot = realpath(public_path()).DIRECTORY_SEPARATOR;
        if (!$resolved || !str_starts_with($resolved, $publicRoot) || !is_file($source)) return $fallback;
        $directory = public_path('uploads/qr-logo-trimmed');
        $name = sha1($relative.'|'.filemtime($source).'|'.filesize($source).'|v1').'.png';
        $output = $directory.DIRECTORY_SEPARATOR.$name;
        if (is_file($output)) return asset('uploads/qr-logo-trimmed/'.$name);
        $image = @imagecreatefromstring(file_get_contents($source));
        if (!$image) return $fallback;
        if (!imageistruecolor($image)) imagepalettetotruecolor($image);
        $width = imagesx($image); $height = imagesy($image);
        if ($width*$height>16000000) { imagedestroy($image); return $fallback; }
        // Alpha padding and a plain white canvas are both common in supplied logos.
        $corners = [imagecolorat($image,0,0), imagecolorat($image,$width-1,0), imagecolorat($image,0,$height-1), imagecolorat($image,$width-1,$height-1)];
        $transparent = false;
        foreach ($corners as $pixel) if ((($pixel >> 24) & 127) > 100) $transparent = true;
        $whiteCanvas = !$transparent;
        foreach ($corners as $pixel) if (($pixel & 255)<245 || (($pixel>>8)&255)<245 || (($pixel>>16)&255)<245) $whiteCanvas = false;
        if (!$transparent && !$whiteCanvas) { imagedestroy($image); return $fallback; }
        $left=$width; $right=-1; $top=$height; $bottom=-1;
        for ($y=0;$y<$height;$y++) for ($x=0;$x<$width;$x++) {
            $pixel=imagecolorat($image,$x,$y);
            $visible=$transparent ? (($pixel>>24)&127)<112 : (($pixel&255)<245 || (($pixel>>8)&255)<245 || (($pixel>>16)&255)<245);
            if ($visible) { $left=min($left,$x);$right=max($right,$x);$top=min($top,$y);$bottom=max($bottom,$y); }
        }
        if ($right<$left || $bottom<$top) { imagedestroy($image); return $fallback; }
        $padding=2; $left=max(0,$left-$padding);$top=max(0,$top-$padding);$right=min($width-1,$right+$padding);$bottom=min($height-1,$bottom+$padding);
        $cropped=imagecreatetruecolor($right-$left+1,$bottom-$top+1);
        imagealphablending($cropped,false);imagesavealpha($cropped,true);
        imagecopy($cropped,$image,0,0,$left,$top,$right-$left+1,$bottom-$top+1);
        if (!is_dir($directory)) @mkdir($directory,0755,true);
        $saved=@imagepng($cropped,$output);
        imagedestroy($cropped);imagedestroy($image);
        return $saved ? asset('uploads/qr-logo-trimmed/'.$name) : $fallback;
    }

    public static function createMenuDerivatives(string $sourcePath, string $filename, int $maxDimension = 480, int $quality = 65): bool
    {
        if (! is_file($sourcePath) || ! function_exists('imagecreatefromstring')) {
            return false;
        }

        $source = @file_get_contents($sourcePath);
        $image = $source !== false ? @imagecreatefromstring($source) : false;
        unset($source);
        if (! $image) {
            return false;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxDimension / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        // Keep the alpha channel while resizing transparent logos and menu art.
        // Blending onto the new canvas first can turn transparent pixels into
        // a solid black/white block when the result is saved as WebP.
        imagealphablending($target, false);
        imagesavealpha($target, true);
        $white = imagecolorallocate($target, 255, 255, 255);
        imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, $white);
        imagecopyresampled($target, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        $directory = public_path('uploads/menu-items/optimized');
        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        $base = pathinfo($filename, PATHINFO_FILENAME);
        $savedWebp = ! function_exists('imagewebp') || imagewebp($target, $directory.DIRECTORY_SEPARATOR.$base.'.webp', $quality);
        $savedJpeg = ! function_exists('imagejpeg') || imagejpeg($target, $directory.DIRECTORY_SEPARATOR.$base.'.jpg', 82);

        imagedestroy($image);
        imagedestroy($target);

        return is_dir($directory) && $savedWebp && $savedJpeg;
    }

    public static function storeUpload(UploadedFile $file, string $folder, int $maxDimension = 1200, int $quality = 82): string
    {
        $directory = public_path('uploads/'.$folder);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $source = @file_get_contents($file->getRealPath());
        $image = $source !== false && function_exists('imagecreatefromstring') ? @imagecreatefromstring($source) : false;

        unset($source);
        if (! $image) {
            $filename = Str::uuid().'.'.$file->getClientOriginalExtension();
            $file->move($directory, $filename);
            return 'uploads/'.$folder.'/'.$filename;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxDimension / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        // QR logos may be transparent PNGs. Keep the destination canvas in
        // alpha mode while resampling so saving the uploaded logo does not
        // turn its transparent area into a black or white rectangle.
        imagealphablending($target, false);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 255, 255, 255, 127);
        imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, $transparent);

        imagecopyresampled($target, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagesavealpha($target, true);

        unset($image);
        $filename = Str::uuid().'.webp';
        $path = $directory.DIRECTORY_SEPARATOR.$filename;
        $saved = function_exists('imagewebp') && imagewebp($target, $path, $quality);

        if ($saved && $folder === 'menu-items') {
            $fallbackDirectory = $directory.DIRECTORY_SEPARATOR.'optimized';
            if (! is_dir($fallbackDirectory)) {
                @mkdir($fallbackDirectory, 0755, true);
            }
            if (is_dir($fallbackDirectory) && function_exists('imagejpeg')) {
                imagejpeg($target, $fallbackDirectory.DIRECTORY_SEPARATOR.pathinfo($filename, PATHINFO_FILENAME).'.jpg', 75);
            }
        }

        unset($target);

        if (! $saved) {
            $filename = Str::uuid().'.'.$file->getClientOriginalExtension();
            $file->move($directory, $filename);
        }

        return 'uploads/'.$folder.'/'.$filename;
    }

    public static function storeDataUrl(string $dataUrl, string $folder, int $maxDimension = 1200, int $quality = 82): ?string
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,/', $dataUrl)) {
            return null;
        }

        $base64 = substr($dataUrl, strpos($dataUrl, ',') + 1);
        $binary = base64_decode($base64, true);

        if ($binary === false || strlen($binary) > 4 * 1024 * 1024 || @getimagesizefromstring($binary) === false) {
            return null;
        }

        $temp = tempnam(sys_get_temp_dir(), 'zemtab-image-');
        file_put_contents($temp, $binary);

        $upload = new UploadedFile($temp, 'image.png', null, null, true);
        $path = self::storeUpload($upload, $folder, $maxDimension, $quality);
        @unlink($temp);

        return $path;
    }
}
