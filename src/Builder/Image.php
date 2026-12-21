<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Builder;

use InvalidArgumentException;
use Jaggx\DocPlan\Instructions\Image\ImageData;

final readonly class Image
{
    public function __construct(
        public ImageData $data,
        public int|string|null $width = null,
        public int|string|null $height = null,
        public ?bool $ratio = null,
    ) {}

    public static function fromFile(
        string $path,
        int|string|null $width = null,
        int|string|null $height = null,
        ?bool $ratio = null,
    ): self {
        $bytes = is_file($path) && is_readable($path) ? file_get_contents($path) : false;

        if ($bytes === false) {
            throw new InvalidArgumentException("cannot read image file {$path}");
        }

        return self::fromBytes($bytes, $width, $height, $ratio);
    }

    public static function fromBytes(
        string $bytes,
        int|string|null $width = null,
        int|string|null $height = null,
        ?bool $ratio = null,
    ): self {
        return new self(ImageData::fromBytes($bytes), $width, $height, $ratio);
    }

    public static function fromDataUri(
        string $uri,
        int|string|null $width = null,
        int|string|null $height = null,
        ?bool $ratio = null,
    ): self {
        return new self(ImageData::fromDataUri($uri), $width, $height, $ratio);
    }

    /**
     * With a MIME the payload is validated like a data URI; without one the
     * type is sniffed from the decoded bytes.
     */
    public static function fromBase64(
        string $base64,
        ?string $mime = null,
        int|string|null $width = null,
        int|string|null $height = null,
        ?bool $ratio = null,
    ): self {
        if ($mime !== null) {
            return self::fromDataUri("data:{$mime};base64,{$base64}", $width, $height, $ratio);
        }

        $bytes = base64_decode($base64, true);

        if ($bytes === false) {
            throw new InvalidArgumentException('invalid base64 payload');
        }

        return self::fromBytes($bytes, $width, $height, $ratio);
    }
}
