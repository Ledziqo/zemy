<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class QrCardBackground
{
    private const TYPES = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg'];

    public static function store(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;
        $content = $file->get();
        if ($extension === 'svg') {
            $content = self::staticSvg($content);
        } else {
            $image = @getimagesizefromstring($content);
            if (! isset(self::TYPES[$extension]) || ($image['mime'] ?? null) !== self::TYPES[$extension]) {
                throw ValidationException::withMessages(['qr_background' => 'Upload a valid PNG or JPG image, or a static SVG.']);
            }
            if ($image[0] * $image[1] > 24_000_000) {
                throw ValidationException::withMessages(['qr_background' => 'Use a background image no larger than 24 megapixels.']);
            }
        }

        $id = (string) Str::uuid();
        if (! Storage::disk('local')->put(self::path($id, $extension), $content)) {
            throw ValidationException::withMessages(['qr_background' => 'The background could not be saved. Try again.']);
        }

        return $id;
    }

    private static function staticSvg(string $content): string
    {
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

    public static function response(string $id)
    {
        $disk = Storage::disk('local');
        foreach (self::TYPES as $extension => $mime) {
            $path = self::path($id, $extension);
            if ($disk->exists($path)) {
                return $disk->response($path, null, [
                    'Content-Type' => $mime,
                    'Content-Security-Policy' => "sandbox; default-src 'none'; style-src 'unsafe-inline'; img-src data:",
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'public, max-age=86400',
                ]);
            }
        }

        abort(404);
    }

    public static function delete(string $id): void
    {
        Storage::disk('local')->delete(array_map(fn ($extension) => self::path($id, $extension), array_keys(self::TYPES)));
    }

    private static function path(string $id, string $extension): string
    {
        return 'qr-card-backgrounds/'.$id.'.'.$extension;
    }
}
