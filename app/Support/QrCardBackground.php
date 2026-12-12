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
    public static function store(UploadedFile $file): string
    {
        $svg = new DOMDocument();
        if (! @$svg->loadXML($file->get(), LIBXML_NONET) || $svg->doctype !== null) {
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

        $id = (string) Str::uuid();
        // Serialize only the root to discard document-level processing instructions.
        if (! Storage::disk('local')->put(self::path($id), $svg->saveXML($root))) {
            throw ValidationException::withMessages(['qr_background' => 'The background could not be saved. Try again.']);
        }

        return $id;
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

    public static function path(string $id): string
    {
        return 'qr-card-backgrounds/'.$id.'.svg';
    }
}
