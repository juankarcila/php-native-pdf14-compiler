<?php

declare(strict_types=1);

namespace NativePdf\Tests\Unit;

use NativePdf\PageSize;
use NativePdf\Pdf14Compiler;
use NativePdf\ReportRenderer;
use PHPUnit\Framework\TestCase;

final class ReportRendererTest extends TestCase
{
    public function testPaginatesLargeDatasetAcrossMultiplePages(): void
    {
        $rows = [];
        for ($i = 1; $i <= 35; $i++) {
            $rows[] = [
                'id' => $i,
                'email' => "user{$i}@example.com",
                'status' => $i % 2 === 0 ? 'Delivered' : 'Queued',
                'notes' => 'Automated binary PDF export validation record for multi-page overflow.',
            ];
        }

        $renderer = new ReportRenderer(new Pdf14Compiler(compressStreams: false));
        $pdf = $renderer->renderDataset(
            title: 'Form Submissions Export',
            columns: ['email', 'status', 'notes'],
            rows: $rows,
            pageSize: PageSize::a4(),
            author: 'Engineering QA'
        );

        self::assertStringStartsWith("%PDF-1.4\n", $pdf);
        preg_match('/\/Count (\d+)/', $pdf, $match);
        self::assertCount(2, $match);
        self::assertGreaterThanOrEqual(3, (int) $match[1]);
        self::assertStringContainsString('user35@example.com', $pdf);
    }
}
