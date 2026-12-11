<?php

declare(strict_types=1);

namespace NativePdf;

/**
 * Low-level %PDF-1.4 binary compiler.
 * Emits valid PDF objects, Standard-14 Type1 font resources, optional FlateDecode
 * stream compression, exact 10-digit byte-offset xref table, trailer, and %%EOF.
 */
final class Pdf14Compiler
{
    public function __construct(
        private readonly bool $compressStreams = true,
        private readonly TextEncoder $encoder = new TextEncoder(),
    ) {
    }

    /**
     * Compile a DocumentBuilder into a standards-compliant %PDF-1.4 binary byte string.
     */
    public function compile(DocumentBuilder $builder, bool $includePageNumbers = true): string
    {
        $pageStreams = $builder->finalizePageStreams($includePageNumbers);
        $size = $builder->getPageSize();

        $objects = [];
        // 1: Catalog, 2: Pages tree (populated after page creation), 3..5: Standard-14 Type1 fonts, 6: Info dict
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>';

        $safeTitle = $this->encoder->escapeLiteral($this->encoder->toWinAnsi($builder->getTitle()));
        $safeAuthor = $this->encoder->escapeLiteral($this->encoder->toWinAnsi($builder->getAuthor()));
        $infoEntries = [
            '/Title (' . $safeTitle . ')',
            '/Producer (php-native-pdf14-compiler/1.0)',
            '/CreationDate (D:' . gmdate('YmdHis') . 'Z)',
        ];
        if ($safeAuthor !== '') {
            $infoEntries[] = '/Author (' . $safeAuthor . ')';
        }
        $objects[6] = '<< ' . implode(' ', $infoEntries) . ' >>';

        $kids = [];
        $nextObjectId = 7;

        foreach ($pageStreams as $streamBytes) {
            $pageObjectId = $nextObjectId++;
            $contentObjectId = $nextObjectId++;
            $kids[] = $pageObjectId . ' 0 R';

            $objects[$pageObjectId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> /Contents %d 0 R >>',
                $size->width,
                $size->height,
                $contentObjectId
            );

            $objects[$contentObjectId] = $this->encodeStreamObject($streamBytes);
        }

        $objects[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', implode(' ', $kids), count($kids));

        ksort($objects);

        // Binary comment bytes (>127) per PDF 1.4 spec section 3.4.1 to signal binary transport
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        $maxObjectId = max(array_keys($objects));

        foreach ($objects as $objectId => $body) {
            $offsets[$objectId] = strlen($pdf);
            $pdf .= $objectId . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . ($maxObjectId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($id = 1; $id <= $maxObjectId; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
        }

        $pdf .= sprintf(
            "trailer\n<< /Size %d /Root 1 0 R /Info 6 0 R >>\nstartxref\n%d\n%%%%EOF\n",
            $maxObjectId + 1,
            $xrefOffset
        );

        return $pdf;
    }

    private function encodeStreamObject(string $rawStream): string
    {
        if ($this->compressStreams && function_exists('gzcompress')) {
            $compressed = gzcompress($rawStream, 6);
            if ($compressed !== false) {
                return sprintf(
                    "<< /Filter /FlateDecode /Length %d >>\nstream\n%s\nendstream",
                    strlen($compressed),
                    $compressed
                );
            }
        }

        return sprintf(
            "<< /Length %d >>\nstream\n%s\nendstream",
            strlen($rawStream),
            $rawStream
        );
    }
}
