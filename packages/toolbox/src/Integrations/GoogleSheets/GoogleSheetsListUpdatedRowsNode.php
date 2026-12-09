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

#[Node('List Rows With Changes', 'Reads the rows of a range as records keyed by the header row. As a trigger it fires when a row is added or edited.', ActionEffect::Read)]
#[Trigger('Google Sheets: Row added or updated', 'Starts the flow when a row is added to the sheet or a cell in a row is edited.', itemsPath: 'rows')]
class GoogleSheetsListUpdatedRowsNode extends AbstractGoogleSheetsNode implements SupportsTriggerMode
{
    use ActsAsTrigger;
    use ReadsRowsAsTriggerItems;

    protected function configFields(): array
    {
        return [
            'spreadsheet_id' => Field::required(Field::dynamic('Spreadsheet', 'google_sheets.spreadsheets', 'Pick a spreadsheet, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp')),
            'range' => Field::required(Field::dynamic('Sheet / range', 'google_sheets.sheets', 'Pick a sheet tab to use the whole sheet, or type an A1 range such as Sheet1!A1:D10. The first row must hold the column names.', 'Sheet1', dependsOn: ['spreadsheet_id'])),
        ];
    }

    /**
     * The rows as records, with `_row` and `_version` (a fingerprint of the
     * row's cells, which changes when any cell does).
     */
    public function execute(RunContext $run, array $config, array $context): array
    {
        $output = $this->get($run, $this->valuesPath($config), $config);

        return ['rows' => $this->versioned($this->rowItems($output, applyCap: false))];
    }

    /**
     * Only the last rows, as the trigger reads a whole sheet but acts on its tail.
     */
    public function triggerItems(array $output, array $config): array
    {
        return $this->recentRows(array_values(array_filter((array) ($output['rows'] ?? []), 'is_array')));
    }

    /**
     * A row is a new item each time its cells change: its number and version.
     */
    public function triggerItemId(array $item): string
    {
        return isset($item['_row']) ? $item['_row'].':'.($item['_version'] ?? '') : '';
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function versioned(array $rows): array
    {
        return array_map(function (array $row): array {
            $cells = array_diff_key($row, ['_row' => true]);

            return [...$row, '_version' => substr(md5(json_encode($cells, JSON_THROW_ON_ERROR)), 0, 12)];
        }, $rows);
    }
}
