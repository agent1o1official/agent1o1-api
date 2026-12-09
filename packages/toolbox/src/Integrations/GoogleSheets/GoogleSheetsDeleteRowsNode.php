<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSheets;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Rows', 'Removes rows from a tab and shifts the rows below up.', ActionEffect::Destructive)]
class GoogleSheetsDeleteRowsNode extends AbstractGoogleSheetsNode
{
    protected function configFields(): array
    {
        return [
            'spreadsheet_id' => Field::required(Field::dynamic('Spreadsheet', 'google_sheets.spreadsheets', 'Pick a spreadsheet, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
            'range' => Field::required(Field::dynamic('Sheet', 'google_sheets.sheets', 'The tab to delete rows from.', 'Sheet1', dependsOn: ['spreadsheet_id'])),
            'start_row' => Field::required(Field::integer('First row to delete', 'Row number as shown in the sheet (row 1 is the header).', 2, 1)),
            'row_count' => Field::integer('How many rows', 'Rows removed starting at the first row.', 1, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $startRow = max(1, (int) $config['start_row']);
        $rowCount = max(1, (int) ($config['row_count'] ?? 1));

        $this->post($run, $this->spreadsheetPath($config).':batchUpdate', $config, [
            'requests' => [[
                'deleteDimension' => ['range' => [
                    'sheetId' => $this->sheetIdFor($run, $config, (string) $config['range']),
                    'dimension' => 'ROWS',
                    // The API is zero-based and the end index is exclusive.
                    'startIndex' => $startRow - 1,
                    'endIndex' => $startRow - 1 + $rowCount,
                ]],
            ]],
        ]);

        return ['deleted_rows' => $rowCount, 'start_row' => $startRow];
    }
}
