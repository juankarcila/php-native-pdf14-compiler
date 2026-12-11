<?php

declare(strict_types=1);

namespace NativePdf;

/**
 * High-level fluent PDF page stream builder with automatic vertical cursor tracking
 * and seamless multi-page overflow pagination.
 */
final class DocumentBuilder
{
    /** @var list<string> */
    private array $pages = [];
    private string $currentStream = '';
    private int $cursorY;

    public function __construct(
        private readonly PageSize $pageSize,
        private readonly TextEncoder $encoder = new TextEncoder(),
        private string $title = 'Generated Document',
        private string $author = '',
    ) {
        $this->cursorY = $this->pageSize->topBaselineY();
    }

    public function setMetadata(string $title, string $author = ''): self
    {
        $this->title = $title;
        $this->author = $author;
        return $this;
    }

    public function addHeading(string $text, int $fontSize = 14, int $lineHeight = 20, int $maxChars = 72): self
    {
        return $this->addWrappedText($text, FontStyle::Bold, $fontSize, $lineHeight, $maxChars);
    }

    public function addParagraph(string $text, int $fontSize = 10, int $lineHeight = 14, int $maxChars = 92): self
    {
        return $this->addWrappedText($text, FontStyle::Regular, $fontSize, $lineHeight, $maxChars);
    }

    public function addMonospace(string $text, int $fontSize = 9, int $lineHeight = 13, int $maxChars = 84): self
    {
        return $this->addWrappedText($text, FontStyle::Mono, $fontSize, $lineHeight, $maxChars);
    }

    public function addSpacer(int $height = 10): self
    {
        $this->reserveVerticalSpace($height);
        $this->cursorY -= $height;
        return $this;
    }

    public function addDivider(): self
    {
        $this->reserveVerticalSpace(12);
        $y = $this->cursorY;
        $xStart = $this->pageSize->marginLeft;
        $xEnd = $this->pageSize->width - $this->pageSize->marginLeft;
        $this->currentStream .= sprintf("0.75 w 0.80 G %d %d m %d %d l S 0 G\n", $xStart, $y, $xEnd, $y);
        $this->cursorY -= 12;
        return $this;
    }

    public function addPageBreak(): self
    {
        $this->pages[] = $this->currentStream;
        $this->currentStream = '';
        $this->cursorY = $this->pageSize->topBaselineY();
        return $this;
    }

    public function addWrappedText(
        string $text,
        FontStyle $font = FontStyle::Regular,
        int $fontSize = 10,
        int $lineHeight = 14,
        int $maxChars = 92,
    ): self {
        foreach ($this->encoder->wrap($text, $maxChars) as $line) {
            $this->addLine($line, $font, $fontSize, $lineHeight);
        }

        return $this;
    }

    public function addLine(
        string $text,
        FontStyle $font = FontStyle::Regular,
        int $fontSize = 10,
        int $lineHeight = 14,
    ): self {
        $this->reserveVerticalSpace($lineHeight);

        if ($text !== '') {
            $escaped = $this->encoder->escapeLiteral($this->encoder->toWinAnsi($text));
            $this->currentStream .= sprintf(
                "BT /%s %d Tf 1 0 0 1 %d %d Tm (%s) Tj ET\n",
                $font->value,
                $fontSize,
                $this->pageSize->marginLeft,
                $this->cursorY,
                $escaped
            );
        }

        $this->cursorY -= $lineHeight;
        return $this;
    }

    /**
     * Finalize and return raw PDF content streams for every page (with page numbers).
     *
     * @return list<string>
     */
    public function finalizePageStreams(bool $includePageNumbers = true): array
    {
        $allPages = $this->pages;
        if ($this->currentStream !== '' || $allPages === []) {
            $allPages[] = $this->currentStream;
        }

        if (!$includePageNumbers) {
            return $allPages;
        }

        $total = count($allPages);
        $footerX = $this->pageSize->width - $this->pageSize->marginLeft - 68;
        $footerY = 24;

        foreach ($allPages as $idx => $stream) {
            $label = sprintf('Page %d / %d', $idx + 1, $total);
            $allPages[$idx] = $stream . sprintf(
                "BT /F1 8 Tf 0.45 g 1 0 0 1 %d %d Tm (%s) Tj 0 g ET\n",
                $footerX,
                $footerY,
                $label
            );
        }

        return $allPages;
    }

    public function getPageSize(): PageSize
    {
        return $this->pageSize;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    private function reserveVerticalSpace(int $height): void
    {
        if (($this->cursorY - $height) < $this->pageSize->marginBottom) {
            $this->addPageBreak();
        }
    }
}
