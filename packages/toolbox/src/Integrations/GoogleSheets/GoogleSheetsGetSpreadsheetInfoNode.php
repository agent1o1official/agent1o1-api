<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSheets;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Spreadsheet Info', 'Returns a spreadsheet\'s title, link and the list of its tabs.', ActionEffect::Read)]
class GoogleSheetsGetSpreadsheetInfoNode extends AbstractGoogleSheetsNode
{
    protected function configFields(): array
    {
        return [
            'spreadsheet_id' => Field::required(Field::dynamic('Spreadsheet', 'google_sheets.spreadsheets', 'Pick a spreadsheet, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $spreadsheet = $this->get($run, $this->spreadsheetPath($config), $config, [
            'fields' => 'spreadsheetId,spreadsheetUrl,properties(title,locale,timeZone),sheets.properties(sheetId,title,index,gridProperties(rowCount,columnCount))',
        ]);

        return [
            'spreadsheet_id' => $spreadsheet['spreadsheetId'] ?? $config['spreadsheet_id'],
            'title' => $spreadsheet['properties']['title'] ?? null,
            'url' => $spreadsheet['spreadsheetUrl'] ?? null,
            'locale' => $spreadsheet['properties']['locale'] ?? null,
            'time_zone' => $spreadsheet['properties']['timeZone'] ?? null,
            'sheets' => array_map(fn (array $sheet): array => [
                'sheet_id' => $sheet['properties']['sheetId'] ?? null,
                'title' => $sheet['properties']['title'] ?? null,
                'index' => $sheet['properties']['index'] ?? null,
                'row_count' => $sheet['properties']['gridProperties']['rowCount'] ?? null,
                'column_count' => $sheet['properties']['gridProperties']['columnCount'] ?? null,
            ], (array) ($spreadsheet['sheets'] ?? [])),
        ];
    }
}
