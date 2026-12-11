# PHP Native PDF-1.4 Compiler

[![CI](https://github.com/juankarcila/php-native-pdf14-compiler/actions/workflows/ci.yml/badge.svg)](https://github.com/juankarcila/php-native-pdf14-compiler/actions/workflows/ci.yml)
[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D8.2-777BB4?style=flat)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-MIT-blue?style=flat)](LICENSE)

Zero-dependency raw binary `%PDF-1.4` document compiler written in pure PHP 8.2+ (PSR-4). Designed for constrained WordPress hosting, lightweight microservices, and background workers where installing heavy HTML-to-PDF runtimes (Chrome/Puppeteer, Dompdf, mPDF, TCPDF) is impractical or introduces severe memory and Composer conflict overhead.

## Engineering Highlights

- **Zero External Runtime Dependencies:** Compiles standards-compliant `%PDF-1.4` bytes directly from PHP strings without third-party packages.
- **Exact Byte-Offset Cross-Reference (`xref`) Table:** Tracks real byte offsets for every indirect PDF object (`1 0 obj` .. `N 0 obj`), emitting valid `xref`, `trailer`, `startxref`, and `%%EOF` footers verified by binary structural tests.
- **Automatic Vertical Pagination (`DocumentBuilder`):** Tracks baseline coordinates against A4 (`595x842 pt`), Letter (`612x792 pt`), or custom page boxes, seamlessly flushing page streams and stamping footers (`Page X / Y`).
- **Standard-14 Type1 Font Resources (`FontStyle`):** Supports `/Helvetica` (`/F1`), `/Helvetica-Bold` (`/F2`), and `/Courier` (`/F3`) with `/WinAnsiEncoding` — zero font embedding bloat.
- **UTF-8 to WinAnsi Transliteration & Literal Escaping (`TextEncoder`):** Safely converts accented characters via `iconv`, strips control bytes, escapes `\\`, `(`, `)`, and wraps paragraphs including unbroken long tokens.
- **Optional `FlateDecode` Compression:** Compresses page content streams via `gzcompress()` when `ext-zlib` is present, reducing binary document size significantly.

## Binary Compilation Pipeline

```mermaid
flowchart LR
    Data["Tabular Dataset / Fluent Calls"] --> Builder["DocumentBuilder (Cursor Y, Word Wrap, Auto-Pagination)"]
    Builder --> Encoder["TextEncoder (UTF-8 -> WinAnsi + PDF Literal Escape)"]
    Encoder --> Streams["Per-Page PDF Content Streams (BT ... Tj ET)"]
    Streams --> Compress{"FlateDecode Enabled?"}
    Compress -- "Yes" --> Zlib["gzcompress() Stream Objects"]
    Compress -- "No" --> Raw["Uncompressed Stream Objects"]
    Zlib --> Objects["Indirect Objects (Catalog, Pages, Fonts F1-F3, Info, Pages)"]
    Raw --> Objects
    Objects --> Xref["Byte-Offset Tracker -> 10-Digit xref Table + trailer + startxref + %%EOF"]
    Xref --> Binary["Portable %PDF-1.4 Binary Output"]
```

## Usage Example

```php
<?php

use NativePdf\DocumentBuilder;
use NativePdf\PageSize;
use NativePdf\Pdf14Compiler;
use NativePdf\ReportRenderer;

// 1. Fluent multi-page document
$builder = (new DocumentBuilder(PageSize::letter()))
    ->setMetadata('Audit Report', 'Engineering Team')
    ->addHeading('Quarterly Web Performance Summary')
    ->addParagraph('Static cache HIT latency maintained below 50 ms across all landing pages.')
    ->addMonospace('X-Edge-Cache: HIT | TTFB: 24ms')
    ->addDivider();

$pdfBytes = (new Pdf14Compiler(compressStreams: true))->compile($builder);
file_put_contents('report.pdf', $pdfBytes);

// 2. One-line tabular dataset export (WordPress admin / CLI)
$datasetPdf = (new ReportRenderer())->renderDataset(
    title: 'Lead Submissions Export',
    columns: ['email', 'status', 'notes'],
    rows: [
        ['id' => 101, 'email' => 'buyer@example.com', 'status' => 'Qualified', 'notes' => 'Enterprise inquiry'],
    ]
);
```

## Local Verification

```bash
composer install
composer lint
composer test
```

The PHPUnit suite validates PDF binary headers, `FlateDecode` zlib stream decompression, multi-page `/Pages /Kids` trees, WinAnsi encoding, and exact `xref` byte-offset alignment for every emitted object.

## Author

**Juan Camilo Arcila** — Senior WordPress, PHP 8 & Web Performance Engineer  
[studiodigital.co](https://studiodigital.co) | [linkedin.com/in/juankarcila](https://www.linkedin.com/in/juankarcila) | [github.com/juankarcila](https://github.com/juankarcila)
