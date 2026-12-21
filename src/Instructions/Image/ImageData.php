<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Image;

final readonly class ImageData
{
    private const array EXTENSIONS = [
        'image/png' => 'png',
        'image/jpeg' => 'jpeg',
        'image/gif' => 'gif',
        'image/bmp' => 'bmp',
        'image/x-wmf' => 'wmf',
        'image/x-emf' => 'emf',
    ];

    private const array ALIASES = [
        'image/wmf' => 'image/x-wmf',
        'image/emf' => 'image/x-emf',
    ];

    private function __construct(
        public string $mime,
        public string $bytes,
    ) {}

    public static function fromBytes(string $bytes): self
    {
        if ($bytes === '') {
            throw new InvalidImageData('image data is empty');
        }

        $mime = self::sniff($bytes);

        if ($mime === null) {
            throw new InvalidImageData('unrecognised image data');
        }

        return new self($mime, $bytes);
    }

    public static function fromDataUri(string $uri): self
    {
        if (preg_match('/^data:([a-z0-9.+\/-]+);base64,(.*)$/is', $uri, $matches) !== 1) {
            throw new InvalidImageData('not a base64 data URI');
        }

        $declared = strtolower($matches[1]);
        $declared = self::ALIASES[$declared] ?? $declared;

        if (! isset(self::EXTENSIONS[$declared])) {
            throw new InvalidImageData("unsupported image type {$declared}");
        }

        $bytes = base64_decode($matches[2], true);

        if ($bytes === false) {
            throw new InvalidImageData('invalid base64 payload');
        }

        $image = self::fromBytes($bytes);

        if ($image->mime !== $declared) {
            throw new InvalidImageData("image data ({$image->mime}) does not match declared type {$declared}");
        }

        return $image;
    }

    public function toDataUri(): string
    {
        return 'data:' . $this->mime . ';base64,' . base64_encode($this->bytes);
    }

    public function hash(): string
    {
        return sha1($this->bytes);
    }

    public function extension(): string
    {
        return self::EXTENSIONS[$this->mime];
    }

    public function size(): int
    {
        return strlen($this->bytes);
    }

    private static function sniff(string $bytes): ?string
    {
        return match (true) {
            str_starts_with($bytes, "\x89PNG\r\n\x1a\n") => 'image/png',
            str_starts_with($bytes, "\xFF\xD8\xFF") => 'image/jpeg',
            str_starts_with($bytes, 'GIF87a'), str_starts_with($bytes, 'GIF89a') => 'image/gif',
            str_starts_with($bytes, 'BM') => 'image/bmp',
            str_starts_with($bytes, "\xD7\xCD\xC6\x9A"),
            str_starts_with($bytes, "\x01\x00\x09\x00"),
            str_starts_with($bytes, "\x02\x00\x09\x00") => 'image/x-wmf',
            str_starts_with($bytes, "\x01\x00\x00\x00") && substr($bytes, 40, 4) === ' EMF' => 'image/x-emf',
            default => null,
        };
    }
}
