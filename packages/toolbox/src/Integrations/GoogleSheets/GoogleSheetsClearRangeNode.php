<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSheets;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Clear Range', 'Empties the values in a range. Formatting is kept.', ActionEffect::Destructive)]
class GoogleSheetsClearRangeNode extends AbstractGoogleSheetsNode
{
    protected function configFields(): array
    {
        return [
            'spreadsheet_id' => Field::required(Field::dynamic('Spreadsheet', 'google_sheets.spreadsheets', 'Pick a spreadsheet, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
            'range' => Field::required(Field::dynamic('Sheet / range', 'google_sheets.sheets', 'Pick a sheet tab to clear the whole sheet, or type an A1 range such as Sheet1!A2:D100.', 'Sheet1!A2:D100', dependsOn: ['spreadsheet_id'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, $this->valuesPath($config).':clear', $config);
    }
}
