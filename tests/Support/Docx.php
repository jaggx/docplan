<?php

declare(strict_types=1);

namespace Tests\Support;

use DOMDocument;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Read-only view of a .docx file for assertions in tests.
 */
final class Docx
{
    private const string NS_W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const string NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /** @var array<string, string> */
    private array $parts = [];

    /** @var list<string> */
    private array $entries = [];

    private function __construct(string $path)
    {
        if (! is_file($path)) {
            throw new RuntimeException("Docx file not found: {$path}");
        }

        $zip = new ZipArchive();
        $status = $zip->open($path);
        if ($status !== true) {
            throw new RuntimeException("Cannot open docx {$path} (ZipArchive error {$status})");
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false) {
                continue;
            }
            $this->entries[] = $name;
            $content = $zip->getFromIndex($i);
            if ($content !== false) {
                $this->parts[$name] = $content;
            }
        }
        $zip->close();
    }

    public static function open(string $path): self
    {
        return new self($path);
    }

    /** Raw bytes of a zip entry. */
    public function part(string $name = 'word/document.xml'): string
    {
        return $this->parts[$name] ?? throw new RuntimeException("Docx has no part {$name}");
    }

    public function xpath(string $part = 'word/document.xml'): DOMXPath
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $dom->loadXML($this->part($part));
            $errors = libxml_get_errors();
            libxml_clear_errors();
        } finally {
            libxml_use_internal_errors($previous);
        }

        if (! $loaded || $errors !== []) {
            $messages = implode('; ', array_map(static fn(\LibXMLError $e): string => trim($e->message), $errors));
            throw new RuntimeException("Part {$part} is not well-formed XML: {$messages}");
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::NS_W);
        $xpath->registerNamespace('r', self::NS_R);

        return $xpath;
    }

    /** Paragraph texts joined by newlines. */
    public function text(string $part = 'word/document.xml'): string
    {
        $xpath = $this->xpath($part);
        $isHeaderOrFooter = preg_match('#^word/(header|footer)[^/]*\.xml$#', $part) === 1;
        $paragraphs = $xpath->query($isHeaderOrFooter ? '//w:p' : '//w:body//w:p');

        $lines = [];
        foreach ($paragraphs === false ? [] : $paragraphs as $paragraph) {
            $line = '';
            $runs = $xpath->query('.//w:t', $paragraph);
            foreach ($runs === false ? [] : $runs as $t) {
                $line .= $t->textContent;
            }
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    /** @return list<string> */
    public function entries(): array
    {
        return $this->entries;
    }
}
