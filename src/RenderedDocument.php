<?php

declare(strict_types=1);

namespace Jaggx\DocPlan;

use LogicException;
use RuntimeException;
use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Rendering\ImageStore;

final class RenderedDocument
{
    private bool $saved = false;

    public function __construct(
        private readonly TemplateProcessor $processor,
        private readonly ImageStore $store,
    ) {}

    public function __destruct()
    {
        $this->store->cleanup();
    }

    public function processor(): TemplateProcessor
    {
        return $this->processor;
    }

    public function saveAs(string $path): void
    {
        $this->markSaved();
        try {
            $temp = $this->processor->save();
            try {
                if (! @copy($temp, $path)) {
                    throw new RuntimeException("Could not write document to {$path}");
                }
            } finally {
                @unlink($temp);
            }
        } finally {
            $this->store->cleanup();
        }
    }

    /**
     * Saves to a PHPWord temporary file and returns its path.
     */
    public function save(): string
    {
        $this->markSaved();
        try {
            return $this->processor->save();
        } finally {
            $this->store->cleanup();
        }
    }

    /**
     * @internal for tests
     */
    public function tempDirectory(): string
    {
        return $this->store->directory();
    }

    private function markSaved(): void
    {
        if ($this->saved) {
            throw new LogicException('Document already saved');
        }
        $this->saved = true;
    }
}
