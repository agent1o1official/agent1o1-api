<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSheets;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Lookup Rows', 'Finds the rows whose value in a column matches, using the first row as column names.', ActionEffect::Read)]
class GoogleSheetsLookupRowsNode extends AbstractGoogleSheetsNode
{
    protected function configFields(): array
    {
        return [
            'spreadsheet_id' => Field::required(Field::dynamic('Spreadsheet', 'google_sheets.spreadsheets', 'Pick a spreadsheet, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
            'range' => Field::required(Field::dynamic('Sheet / range', 'google_sheets.sheets', 'The tab to search. Its first row must hold the column names.', 'Sheet1', dependsOn: ['spreadsheet_id'])),
            'column' => Field::required(Field::text('Column name', 'Exactly as written in the first row.', 'Email')),
            'value' => Field::required(Field::text('Value to find', 'Matches the whole cell, ignoring upper and lower case.', 'ada@example.com')),
            'max_results' => Field::integer('Max rows', 'Stop after this many matches.', 100, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $values = array_values((array) ($this->get($run, $this->valuesPath($config), $config)['values'] ?? []));
        $header = array_map('strval', (array) array_shift($values));
        $column = array_search((string) $config['column'], $header, true);

        if ($column === false) {
            return ['rows' => [], 'count' => 0, 'column_found' => false];
        }

        $needle = mb_strtolower(trim((string) $config['value']));
        $limit = max(1, (int) ($config['max_results'] ?? 100));
        $rows = [];

        foreach ($values as $index => $cells) {
            $cells = (array) $cells;

            if (mb_strtolower(trim((string) ($cells[$column] ?? ''))) !== $needle) {
                continue;
            }

            // The header is row 1 and `$index` is zero-based after removing it.
            $row = ['_row' => $index + 2];

            foreach ($header as $position => $name) {
                $row[$name !== '' ? $name : 'column_'.($position + 1)] = $cells[$position] ?? null;
            }

            $rows[] = $row;

            if (count($rows) >= $limit) {
                break;
            }
        }

        return ['rows' => $rows, 'count' => count($rows), 'column_found' => true];
    }
}
