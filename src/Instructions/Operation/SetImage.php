<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Operation;

use Jaggx\DocPlan\Instructions\Image\ImageData;

final readonly class SetImage implements Operation
{
    public function __construct(
        public string $name,
        public ImageData $image,
        public int|string|null $width = null,
        public int|string|null $height = null,
        public ?bool $ratio = null,
        public ?int $limit = null,
    ) {
        Guard::name($name);
        Guard::dimension('width', $width);
        Guard::dimension('height', $height);
        Guard::limit($limit);
    }

    public function toArray(): array
    {
        return ['op' => 'setImage', 'name' => $this->name, 'src' => $this->image->toDataUri()]
            + array_filter([
                'width' => $this->width,
                'height' => $this->height,
                'ratio' => $this->ratio,
                'limit' => $this->limit,
            ], static fn(int|string|bool|null $v): bool => $v !== null);
    }
}
