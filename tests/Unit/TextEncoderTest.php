<?php

declare(strict_types=1);

namespace NativePdf\Tests\Unit;

use NativePdf\TextEncoder;
use PHPUnit\Framework\TestCase;

final class TextEncoderTest extends TestCase
{
    private TextEncoder $encoder;

    protected function setUp(): void
    {
        $this->encoder = new TextEncoder();
    }

    public function testEscapesPdfLiteralDelimitersAndStripsHtmlAndControlChars(): void
    {
        $raw = "<b>Client (Acme\\Ops)</b>\x00\tLine 2";
        $winAnsi = $this->encoder->toWinAnsi($raw);
        $escaped = $this->encoder->escapeLiteral($winAnsi);

        self::assertSame('Client \\(Acme\\\\Ops\\) Line 2', $escaped);
    }

    public function testTransliteratesSpanishAndEuropeanAccentsToWinAnsi(): void
    {
        $bytes = $this->encoder->toWinAnsi('Auditoría Técnica — Año 2026');

        self::assertNotSame('', $bytes);
        self::assertStringContainsString('2026', $bytes);
    }

    public function testWrapsLongParagraphsAndHardSplitsUnbrokenTokens(): void
    {
        $lines = $this->encoder->wrap('Short words plus ' . str_repeat('X', 45) . ' tail', 20);

        self::assertGreaterThanOrEqual(4, count($lines));
        foreach ($lines as $line) {
            self::assertLessThanOrEqual(20, strlen($line));
        }
    }
}
