<?php

declare(strict_types=1);

use Jaggx\DocPlan\Builder\Image;

it('loads an image from a file with sizing', function (): void {
    $image = Image::fromFile(fixture('pixel.png'), width: 120);

    expect($image->data->mime)->toBe('image/png')
        ->and($image->width)->toBe(120)
        ->and($image->height)->toBeNull()
        ->and($image->ratio)->toBeNull();
});

it('throws on a missing file', function (): void {
    Image::fromFile(__DIR__ . '/does-not-exist.png');
})->throws(InvalidArgumentException::class);

it('throws on a directory', function (): void {
    Image::fromFile(__DIR__);
})->throws(InvalidArgumentException::class);

it('loads from bytes and data URI', function (): void {
    $bytes = (string) file_get_contents(fixture('pixel.gif'));

    $fromBytes = Image::fromBytes($bytes, height: '3cm', ratio: true);
    $fromUri = Image::fromDataUri('data:image/gif;base64,' . base64_encode($bytes), width: 10);

    expect($fromBytes->data->mime)->toBe('image/gif')
        ->and($fromBytes->height)->toBe('3cm')
        ->and($fromBytes->ratio)->toBeTrue()
        ->and($fromUri->data->bytes)->toBe($bytes)
        ->and($fromUri->width)->toBe(10);
});

it('rejects non-image bytes', function (): void {
    Image::fromBytes('not an image');
})->throws(InvalidArgumentException::class);

it('loads from base64 with and without a MIME', function (): void {
    $bytes = (string) file_get_contents(fixture('pixel.png'));
    $b64 = base64_encode($bytes);

    expect(Image::fromBase64($b64, 'image/png', width: 5)->data->bytes)->toBe($bytes)
        ->and(Image::fromBase64($b64, 'image/png', width: 5)->width)->toBe(5)
        ->and(Image::fromBase64($b64)->data->mime)->toBe('image/png');
});

it('rejects a base64 MIME mismatch and invalid payloads', function (): void {
    $b64 = base64_encode((string) file_get_contents(fixture('pixel.png')));

    expect(fn() => Image::fromBase64($b64, 'image/gif'))->toThrow(InvalidArgumentException::class)
        ->and(fn() => Image::fromBase64('***not base64***'))->toThrow(InvalidArgumentException::class, 'invalid base64 payload');
});
