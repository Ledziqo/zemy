<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use Illuminate\Contracts\Filesystem\FileNotFoundException;

final class QrCardBackground
{
    // Older cards may still reference PNG or JPEG backgrounds.
    private const TYPES = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg'];

    public static function store(UploadedFile $file): string
    {
        if (strtolower($file->getClientOriginalExtension()) !== 'svg') {
            self::invalid();
        }

        try {
            $content = $file->get();
        } catch (FileNotFoundException $exception) {
            report($exception);
            throw ValidationException::withMessages(['qr_background' => 'The uploaded file could not be read. Select it and try again.']);
        }
        $content = self::staticSvg($content);

        $id = (string) Str::uuid();
        try {
            if (Storage::disk('local')->put(self::path($id, 'svg'), $content)) {
                return $id;
            }
        } catch (FilesystemException $exception) {
            report($exception);
        }

        throw ValidationException::withMessages(['qr_background' => 'ZemTab could not write the background to server storage. Please contact support if this continues.']);
    }

    private static function staticSvg(string $content): string
    {
        if (! class_exists(DOMDocument::class)) {
            throw ValidationException::withMessages(['qr_background' => 'SVG processing is unavailable on this server. Please contact support.']);
        }
        $svg = new DOMDocument();
        if ($content === '' || ! @$svg->loadXML($content, LIBXML_NONET) || $svg->doctype !== null) {
            self::invalid();
        }

        $root = $svg->documentElement;
        if ($root?->localName !== 'svg' || $root->namespaceURI !== 'http://www.w3.org/2000/svg') {
            self::invalid();
        }

        foreach ($root->getElementsByTagName('*') as $element) {
            if (in_array(strtolower($element->localName), ['script', 'foreignobject', 'a', 'animate', 'animatemotion', 'animatetransform', 'set', 'discard'], true)) {
                self::invalid();
            }
            self::validateAttributes($element);
        }
        self::validateAttributes($root);

        // Serialize only the root to discard document-level processing instructions.
        return $svg->saveXML($root);
    }

    private static function validateAttributes(DOMElement $element): void
    {
        foreach ($element->attributes as $attribute) {
            $name = strtolower($attribute->localName);
            if (str_starts_with($name, 'on') || ($name === 'href' && ! preg_match('/\A(?:#[^\s]+|data:image\/(?:png|jpeg|webp);base64,[a-z0-9+\/=\s]+)\z/i', $attribute->value))) {
                self::invalid();
            }
        }
    }

    private static function invalid(): never
    {
        throw ValidationException::withMessages(['qr_background' => 'Upload a static SVG. Embed images when exporting from Illustrator and remove links or interactive elements.']);
    }

    // Replace only solid paint values, never IDs, URLs or embedded image data.
    public static function recolor(string $svg, string $palette): string
    {
        $colors = [];
        foreach (explode(',', $palette) as $pair) {
            $colors[substr($pair, 0, 6)] = substr($pair, 6);
        }
        return preg_replace_callback(
            '~(\b(?:fill|stroke|stop-color)\s*(?:=\s*["\x27]|:)\s*#)([a-f0-9]{6}|[a-f0-9]{3})(?![a-f0-9])~i',
            static function ($match) use ($colors) {
                $hex = strtolower($match[2]);
                if (strlen($hex) === 3) {
                    $hex = preg_replace('/(.)/', '$1$1', $hex);
                }
                return $match[1].($colors[$hex] ?? $match[2]);
            },
            $svg
        );
    }

    public static function response(string $id)
    {
        $disk = Storage::disk('local');
        foreach (self::TYPES as $extension => $mime) {
            $path = self::path($id, $extension);
            if ($disk->exists($path)) {
                $headers = [
                    'Content-Type' => $mime,
                    'Content-Security-Policy' => "sandbox; default-src 'none'; style-src 'unsafe-inline'; img-src data:",
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'public, max-age=86400',
                ];
                $palette = request()->query('palette');
                if ($extension === 'svg' && is_string($palette) && preg_match('/\A[a-f0-9]{12}(?:,[a-f0-9]{12}){0,31}\z/', $palette)) {
                    return response(self::recolor($disk->get($path), $palette), 200, $headers);
                }
                return $disk->response($path, null, $headers);
            }
        }

        abort(404);
    }

    public static function delete(string $id): void
    {
        try {
            Storage::disk('local')->delete(array_map(fn ($extension) => self::path($id, $extension), array_keys(self::TYPES)));
        } catch (FilesystemException $exception) {
            report($exception);
        }
    }

    private static function path(string $id, string $extension): string
    {
        return 'qr-card-backgrounds/'.$id.'.'.$extension;
    }
}
