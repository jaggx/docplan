<?php

declare(strict_types=1);

use Jaggx\DocPlan\Instructions\Image\ImageData;
use Jaggx\DocPlan\Instructions\Image\InvalidImageData;

const PNG_BYTES = "\x89PNG\r\n\x1a\n" . '........';
const JPEG_BYTES = "\xFF\xD8\xFF\xE0";
const GIF_BYTES = 'GIF89a....';
const BMP_BYTES = 'BM......';
const WMF_BYTES = "\xD7\xCD\xC6\x9A....";
define("EMF_BYTES", "\x01\x00\x00\x00" . str_repeat("\0", 36) . " EMF");

it('sniffs each supported type', function (string $bytes, string $mime, string $extension): void {
    $image = ImageData::fromBytes($bytes);

    expect($image->mime)->toBe($mime)
        ->and($image->extension())->toBe($extension)
        ->and($image->size())->toBe(strlen($bytes));
})->with([
    'png' => [PNG_BYTES, 'image/png', 'png'],
    'jpeg' => [JPEG_BYTES, 'image/jpeg', 'jpeg'],
    'gif' => [GIF_BYTES, 'image/gif', 'gif'],
    'bmp' => [BMP_BYTES, 'image/bmp', 'bmp'],
    'wmf' => [WMF_BYTES, 'image/x-wmf', 'wmf'],
    'wmf standard' => ["\x01\x00\x09\x00....", 'image/x-wmf', 'wmf'],
    'emf' => [EMF_BYTES, 'image/x-emf', 'emf'],
]);

it('round-trips through a data URI', function (): void {
    $uri = ImageData::fromBytes(PNG_BYTES)->toDataUri();

    expect($uri)->toStartWith('data:image/png;base64,')
        ->and(ImageData::fromDataUri($uri)->bytes)->toBe(PNG_BYTES);
});

it('accepts wmf/emf aliases', function (): void {
    expect(ImageData::fromDataUri('data:image/emf;base64,' . base64_encode(EMF_BYTES))->mime)->toBe('image/x-emf')
        ->and(ImageData::fromDataUri('data:image/wmf;base64,' . base64_encode(WMF_BYTES))->mime)->toBe('image/x-wmf');
});

it('rejects', function (callable $make, string $message): void {
    expect($make)->toThrow(InvalidImageData::class, $message);
})->with([
    'not a uri' => [fn() => ImageData::fromDataUri('not-a-uri'), 'not a base64 data URI'],
    'not base64' => [fn() => ImageData::fromDataUri('data:image/png,abc'), 'not a base64 data URI'],
    'bad base64' => [fn() => ImageData::fromDataUri('data:image/png;base64,@@@'), 'invalid base64'],
    'unsupported type' => [fn() => ImageData::fromDataUri('data:image/webp;base64,' . base64_encode('RIFF')), 'unsupported image type image/webp'],
    'mismatch' => [fn() => ImageData::fromDataUri('data:image/png;base64,' . base64_encode(JPEG_BYTES)), 'does not match declared type image/png'],
    'empty' => [fn() => ImageData::fromBytes(''), 'empty'],
    'unrecognised' => [fn() => ImageData::fromBytes('hello'), 'unrecognised image data'],
]);

it('hashes by content', function (): void {
    expect(ImageData::fromBytes(PNG_BYTES)->hash())->toBe(ImageData::fromBytes(PNG_BYTES)->hash())
        ->and(ImageData::fromBytes(PNG_BYTES)->hash())->not->toBe(ImageData::fromBytes(GIF_BYTES)->hash());
});
