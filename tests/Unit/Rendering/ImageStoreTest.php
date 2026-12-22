<?php

declare(strict_types=1);

use Jaggx\DocPlan\Instructions\Image\ImageData;
use Jaggx\DocPlan\Rendering\ImageStore;

it('throws when an image cannot be written', function (): void {
    $store = new ImageStore();
    rmdir($store->directory());

    expect(fn() => $store->pathFor(ImageData::fromBytes("\x89PNG\r\n\x1a\n" . 'pixels')))
        ->toThrow(RuntimeException::class, 'Cannot write temporary image');
});
