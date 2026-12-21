<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Rendering;

use RuntimeException;
use Jaggx\DocPlan\Instructions\Image\ImageData;

/**
 * Temp files holding decoded images until the document is saved.
 *
 * @internal
 */
final class ImageStore
{
    private string $directory;

    /** @var array<string, string> hash.ext => path */
    private array $files = [];

    public function __construct(?string $baseDirectory = null)
    {
        $baseDirectory ??= sys_get_temp_dir();
        if (! is_dir($baseDirectory) || ! is_writable($baseDirectory)) {
            throw new RuntimeException("Temporary directory {$baseDirectory} is not a writable directory");
        }
        $directory = $baseDirectory . DIRECTORY_SEPARATOR . 'docplan-' . bin2hex(random_bytes(8));
        if (! @mkdir($directory, 0700) && ! is_dir($directory)) {
            throw new RuntimeException("Cannot create temporary directory {$directory}");
        }
        $this->directory = $directory;
    }

    public function directory(): string
    {
        return $this->directory;
    }

    public function pathFor(ImageData $image): string
    {
        $name = $image->hash() . '.' . $image->extension();
        if (! isset($this->files[$name])) {
            $path = $this->directory . DIRECTORY_SEPARATOR . $name;
            if (@file_put_contents($path, $image->bytes) === false) {
                throw new RuntimeException("Cannot write temporary image {$path}");
            }
            $this->files[$name] = $path;
        }

        return $this->files[$name];
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return array_values($this->files);
    }

    public function cleanup(): void
    {
        foreach ($this->files as $path) {
            @unlink($path);
        }
        $this->files = [];
        if (is_dir($this->directory)) {
            @rmdir($this->directory);
        }
    }
}
