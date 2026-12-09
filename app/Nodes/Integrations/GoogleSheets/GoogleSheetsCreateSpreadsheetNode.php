<?php

namespace App\Nodes\Integrations\GoogleSheets;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Services\Workflows\NodeOptions\Sources\GoogleSheetsOptions;

#[Node('Create Spreadsheet', 'Creates a new spreadsheet, optionally with a header row.', ActionEffect::Write)]
class GoogleSheetsCreateSpreadsheetNode extends AbstractGoogleSheetsNode
{
    protected function configFields(): array
    {
        return [
            'title' => Field::required(Field::text('Title', 'The name of the new spreadsheet.', 'Weekly report')),
            'sheet_title' => Field::text('First tab name', 'Leave empty to use Google\'s default (Sheet1).', 'Sheet1'),
            'header' => Field::list('Header row', 'Column names written to row 1 of the first tab.', 'Column name'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $sheetTitle = trim((string) ($config['sheet_title'] ?? ''));

        $created = $this->post($run, '/spreadsheets', $config, array_filter([
            'properties' => ['title' => $config['title']],
            'sheets' => $sheetTitle !== '' ? [['properties' => ['title' => $sheetTitle]]] : null,
        ]));

        $header = array_values(array_filter((array) ($config['header'] ?? []), fn (mixed $cell): bool => $cell !== null && $cell !== ''));

        if ($header !== []) {
            $tab = self::tabName($created['sheets'][0]['properties']['title'] ?? 'Sheet1');

            $this->post($run, $this->valuesPath([
                'spreadsheet_id' => $created['spreadsheetId'],
                'range' => GoogleSheetsOptions::a1SheetName($tab).'!A1',
            ]).':append?valueInputOption=USER_ENTERED', $config, ['values' => [$header]]);
        }

        return [
            'spreadsheet_id' => $created['spreadsheetId'] ?? null,
            'url' => $created['spreadsheetUrl'] ?? null,
            'title' => $created['properties']['title'] ?? $config['title'],
        ];
    }
}
