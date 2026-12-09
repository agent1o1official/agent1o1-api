<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSheets;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Integrations\GoogleSheets\Concerns\ReadsRowsAsTriggerItems;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Values', 'Reads a range of cell values from a spreadsheet.', ActionEffect::Read)]
#[Trigger('Google Sheets: New row', 'Starts the flow when a new row is added to the sheet.', pollMinutes: 1)]
class GoogleSheetsGetValuesNode extends AbstractGoogleSheetsNode implements SupportsTriggerMode
{
    use ActsAsTrigger;
    use ReadsRowsAsTriggerItems;

    protected function configFields(): array
    {
        return [
            'spreadsheet_id' => Field::required(Field::dynamic('Spreadsheet', 'google_sheets.spreadsheets', 'Pick a spreadsheet, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
            'range' => Field::required(Field::dynamic('Sheet / range', 'google_sheets.sheets', 'Pick a sheet tab to use the whole sheet, or type an A1 range such as Sheet1!A1:D10.', 'Sheet1!A1:D10', dependsOn: ['spreadsheet_id'])),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->get(
            $run,
            $this->valuesPath($config),
            $config,
        );
    }

    /**
     * One item per data row, keyed by the header row, with `_row` (its row
     * number in the sheet) as its id: a trigger here fires on new rows.
     */
    public function triggerItems(array $output, array $config): array
    {
        return $this->rowItems($output);
    }

    /**
     * An item's stable id when used as a trigger.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['_row'] ?? '');
    }
}
