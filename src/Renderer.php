<?php

declare(strict_types=1);

namespace Jaggx\DocPlan;

use LogicException;
use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Exception\InvalidInstructions;
use Jaggx\DocPlan\Instructions\Instructions;
use Jaggx\DocPlan\Instructions\Operation\CloneBlock;
use Jaggx\DocPlan\Instructions\Operation\DeleteBlock;
use Jaggx\DocPlan\Instructions\Operation\SetImage;
use Jaggx\DocPlan\Instructions\Operation\SetTable;
use Jaggx\DocPlan\Instructions\Operation\SetValue;
use Jaggx\DocPlan\Rendering\GlobalState;
use Jaggx\DocPlan\Rendering\Handler\CloneBlockHandler;
use Jaggx\DocPlan\Rendering\Handler\DeleteBlockHandler;
use Jaggx\DocPlan\Rendering\Handler\SetImageHandler;
use Jaggx\DocPlan\Rendering\Handler\SetTableHandler;
use Jaggx\DocPlan\Rendering\Handler\SetValueHandler;
use Jaggx\DocPlan\Rendering\ImageStore;
use Jaggx\DocPlan\Rendering\TableFactory;
use Throwable;

final class Renderer
{
    /**
     * @param  int|null  $maxImageBytes  per-image size cap, checked in a pre-flight pass before any operation runs (null = no limit)
     * @param  string|null  $tempDirectory  base directory for temporary image files (null = system temp dir)
     */
    public function __construct(
        private readonly ?int $maxImageBytes = null,
        private readonly ?string $tempDirectory = null,
    ) {}

    /**
     * @param  string|array<mixed>|Instructions  $instructions
     */
    public function apply(TemplateProcessor $tp, string|array|Instructions $instructions): RenderedDocument
    {
        if (is_string($instructions)) {
            $instructions = Instructions::fromJson($instructions);
        } elseif (is_array($instructions)) {
            $instructions = Instructions::fromArray($instructions);
        }

        $this->assertImageSizes($instructions);

        $state = GlobalState::capture();
        $store = new ImageStore($this->tempDirectory);

        try {
            $state->apply($instructions->options);
            foreach ($instructions->operations as $op) {
                match (true) {
                    $op instanceof SetValue => (new SetValueHandler())->apply($tp, $op),
                    $op instanceof CloneBlock => (new CloneBlockHandler())->apply($tp, $op),
                    $op instanceof DeleteBlock => (new DeleteBlockHandler())->apply($tp, $op),
                    $op instanceof SetImage => (new SetImageHandler($store))->apply($tp, $op),
                    $op instanceof SetTable => (new SetTableHandler(new TableFactory()))->apply($tp, $op),
                    default => throw new LogicException('Unknown operation ' . $op::class),
                };
            }
        } catch (Throwable $e) {
            $store->cleanup();

            throw $e;
        } finally {
            $state->restore();
        }

        return new RenderedDocument($tp, $store);
    }

    private function assertImageSizes(Instructions $instructions): void
    {
        if ($this->maxImageBytes === null) {
            return;
        }
        foreach ($instructions->operations as $i => $op) {
            if ($op instanceof SetImage && $op->image->size() > $this->maxImageBytes) {
                throw InvalidInstructions::at("operations[{$i}].src", "image exceeds {$this->maxImageBytes} bytes");
            }
        }
    }

    /**
     * @param  string|array<mixed>|Instructions  $instructions
     */
    public static function render(
        string $templatePath,
        string|array|Instructions $instructions,
        string $outputPath,
        ?int $maxImageBytes = null,
        ?string $tempDirectory = null,
    ): void {
        (new self($maxImageBytes, $tempDirectory))
            ->apply(new TemplateProcessor($templatePath), $instructions)
            ->saveAs($outputPath);
    }
}
