<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSheets;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Append Values', 'Appends a row of values to a spreadsheet range.', ActionEffect::Write)]
class GoogleSheetsAppendValuesNode extends AbstractGoogleSheetsNode
{
    protected function configFields(): array
    {
        return [
            'spreadsheet_id' => Field::required(Field::dynamic('Spreadsheet', 'google_sheets.spreadsheets', 'Pick a spreadsheet, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
            'range' => Field::required(Field::dynamic('Sheet / range', 'google_sheets.sheets', 'Pick a sheet tab to use the whole sheet, or type an A1 range such as Sheet1!A1:D10.', 'Sheet1!A1:D10', dependsOn: ['spreadsheet_id'])),
            'values' => Field::required(Field::list('Row values', 'One row of cell values, left to right (column A first).', 'Value')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $endpoint = $this->valuesPath($config).':append'
            .'?valueInputOption=USER_ENTERED';

        return $this->post($run, $endpoint, $config, [
            'values' => [$config['values']],
        ]);
    }
}
