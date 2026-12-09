<?php

namespace App\Services\Workflows\NodeOptions;

use Agent1o1\Toolbox\Integrations\ConnectorException;
use Illuminate\Validation\ValidationException;

/**
 * Loads the choices for one or more `x-options` sources (see
 * `Agent1o1\Toolbox\Nodes\Schema\Field::dynamic()`). Every class in `Sources/` that
 * implements it is discovered (see `config/toolbox.php`).
 */
interface OptionsSource
{
    /**
     * The `x-options.source` keys this class answers, e.g.
     * `google_sheets.spreadsheets`.
     *
     * @return list<string>
     */
    public function sources(): array;

    /**
     * @throws ConnectorException when the provider refuses or can't be reached
     * @throws ValidationException when a value the list depends on is malformed
     */
    public function load(string $source, NodeOptionsQuery $query): NodeOptionsPage;
}
