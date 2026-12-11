<?php

declare(strict_types=1);

namespace NativePdf\Tests\Unit;

use NativePdf\DocumentBuilder;
use NativePdf\PageSize;
use NativePdf\Pdf14Compiler;
use PHPUnit\Framework\TestCase;

final class Pdf14CompilerTest extends TestCase
{
    public function testCompilesValidPdf14BinaryWithExactXrefByteOffsets(): void
    {
        $builder = new DocumentBuilder(PageSize::letter());
        $builder->setMetadata('Engineering Specification', 'Juan Camilo Arcila')
            ->addHeading('System Architecture Report')
            ->addParagraph('Compiled directly into raw %PDF-1.4 bytes without external dependencies.')
            ->addMonospace('GET /api/v1/health HTTP/1.1 -> 200 OK')
            ->addDivider()
            ->addPageBreak()
            ->addHeading('Page Two Telemetry')
            ->addParagraph('Verifying multi-page /Pages /Kids object graph and xref byte alignment.');

        $compiler = new Pdf14Compiler(compressStreams: false);
        $pdf = $compiler->compile($builder);

        self::assertStringStartsWith("%PDF-1.4\n", $pdf);
        self::assertStringEndsWith("%%EOF\n", $pdf);
        self::assertStringContainsString('/Count 2', $pdf);
        self::assertStringContainsString('/MediaBox [0 0 612 792]', $pdf);
        self::assertStringContainsString('(Page 1 / 2)', $pdf);
        self::assertStringContainsString('(Page 2 / 2)', $pdf);

        $this->assertXrefIntegrity($pdf);
    }

    public function testSupportsFlateDecodeCompressionWithValidZlibStreams(): void
    {
        $builder = new DocumentBuilder(PageSize::a4());
        $builder->addHeading('Compressed PDF Test')
            ->addParagraph(str_repeat('Deterministic FlateDecode stream payload. ', 15));

        $compressedPdf = (new Pdf14Compiler(compressStreams: true))->compile($builder);
        $rawPdf = (new Pdf14Compiler(compressStreams: false))->compile($builder);

        self::assertStringContainsString('/Filter /FlateDecode', $compressedPdf);
        self::assertLessThan(strlen($rawPdf), strlen($compressedPdf));

        $this->assertXrefIntegrity($compressedPdf);

        preg_match('/<< \/Filter \/FlateDecode \/Length (\d+) >>\nstream\n(.*?)\nendstream/s', $compressedPdf, $match);
        self::assertCount(3, $match);
        self::assertSame((int) $match[1], strlen($match[2]));

        $inflated = gzuncompress($match[2]);
        self::assertIsString($inflated);
        self::assertStringContainsString('Compressed PDF Test', $inflated);
    }

    private function assertXrefIntegrity(string $pdf): void
    {
        preg_match('/startxref\n(\d+)\n%%EOF/', $pdf, $startMatch);
        self::assertCount(2, $startMatch, 'Missing startxref pointer');

        $xrefPos = (int) $startMatch[1];
        self::assertSame("xref\n", substr($pdf, $xrefPos, 5), 'startxref does not point to xref header');

        preg_match('/xref\n0 (\d+)\n(.*?)trailer\n/s', substr($pdf, $xrefPos), $xrefMatch);
        self::assertCount(3, $xrefMatch);

        $objectCount = (int) $xrefMatch[1];
        $entries = explode("\n", trim($xrefMatch[2]));
        self::assertCount($objectCount, $entries);

        for ($id = 1; $id < $objectCount; $id++) {
            $offset = (int) substr($entries[$id], 0, 10);
            $expectedPrefix = $id . " 0 obj\n";
            self::assertSame(
                $expectedPrefix,
                substr($pdf, $offset, strlen($expectedPrefix)),
                "xref byte offset mismatch for object {$id}"
            );
        }
    }
}
