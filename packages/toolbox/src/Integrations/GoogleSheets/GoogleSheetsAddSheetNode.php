<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSheets;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Sheet Tab', 'Adds a new tab to an existing spreadsheet.', ActionEffect::Write)]
class GoogleSheetsAddSheetNode extends AbstractGoogleSheetsNode
{
    protected function configFields(): array
    {
        return [
            'spreadsheet_id' => Field::required(Field::dynamic('Spreadsheet', 'google_sheets.spreadsheets', 'Pick a spreadsheet, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
            'title' => Field::required(Field::text('Tab name', 'Must not match an existing tab.', 'April')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->post($run, $this->spreadsheetPath($config).':batchUpdate', $config, [
            'requests' => [['addSheet' => ['properties' => ['title' => $config['title']]]]],
        ]);

        $properties = $response['replies'][0]['addSheet']['properties'] ?? [];

        return [
            'sheet_id' => $properties['sheetId'] ?? null,
            'title' => $properties['title'] ?? $config['title'],
            'index' => $properties['index'] ?? null,
        ];
    }
}
