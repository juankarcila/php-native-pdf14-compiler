<?php

declare(strict_types=1);

namespace NativePdf;

/**
 * High-level tabular/record dataset renderer producing portable %PDF-1.4 exports
 * suitable for WordPress admin panels or headless CLI workers with zero external libraries.
 */
final class ReportRenderer
{
    public function __construct(
        private readonly Pdf14Compiler $compiler = new Pdf14Compiler(),
        private readonly TextEncoder $encoder = new TextEncoder(),
    ) {
    }

    /**
     * Render a structured dataset (title, columns, rows) directly into binary %PDF-1.4 bytes.
     *
     * @param list<string>                       $columns
     * @param list<array<string, mixed>>         $rows
     */
    public function renderDataset(
        string $title,
        array $columns,
        array $rows,
        ?PageSize $pageSize = null,
        string $author = '',
    ): string {
        $builder = new DocumentBuilder($pageSize ?? PageSize::a4(), $this->encoder, $title, $author);

        $builder->addHeading($title, 15, 22, 68);
        $builder->addParagraph('Generated: ' . gmdate('Y-m-d H:i:s') . ' UTC | Records: ' . count($rows), 9, 13, 96);
        $builder->addDivider();

        if ($rows === []) {
            $builder->addParagraph('No records available for export.');
        } else {
            foreach ($rows as $index => $row) {
                $recordId = $row['id'] ?? ($index + 1);
                $builder->addHeading('Record #' . $this->encoder->normalize($recordId), 11, 16, 86);

                foreach ($columns as $column) {
                    $value = $this->encoder->normalize($row[$column] ?? '');
                    if ($value === '') {
                        continue;
                    }
                    $builder->addParagraph($column . ': ' . $value, 9, 13, 94);
                }

                $builder->addSpacer(4);
                $builder->addDivider();
            }
        }

        return $this->compiler->compile($builder);
    }
}
