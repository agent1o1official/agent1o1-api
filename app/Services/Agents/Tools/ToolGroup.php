<?php

namespace App\Services\Agents\Tools;

use Laravel\Ai\Contracts\Tool;

/**
 * One family of tools an agent turn may get (memory, follow-ups, skills…):
 * decides from the turn's `ToolScope` whether they apply and builds them.
 * `ToolRegistry` asks every group in a fixed order.
 */
interface ToolGroup
{
    /**
     * The group's tools for this turn, or none when they don't apply.
     *
     * @return array<int, Tool|object>
     */
    public function tools(ToolScope $scope): array;
}
