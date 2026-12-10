<?php

namespace Agent1o1\Agents\Tools;

use Agent1o1\Agents\Contracts\MemberTimezone;
use Agent1o1\Agents\ConversationSearch;
use Agent1o1\Agents\Tools\History\ReadPastConversationTool;
use Agent1o1\Agents\Tools\History\SearchPastConversationsTool;

/**
 * For a member's turn of a top-level conversation, once there are earlier
 * conversations with the same person: searching and reading them back. A
 * visitor never reaches conversations nobody owns.
 */
class HistoryTools implements ToolGroup
{
    public function __construct(private readonly ConversationSearch $conversations) {}

    /**
     * @return array<int, SearchPastConversationsTool|ReadPastConversationTool>
     */
    public function tools(ToolScope $scope): array
    {
        $agent = $scope->agent;
        $userId = $scope->run->triggered_by;

        if ($scope->isVisitorTurn() || ! $scope->isTopLevelConversationTurn() || ! $this->conversations->hasHistory($agent, $userId, $scope->session->id)) {
            return [];
        }

        $timezone = $this->timezoneFor($scope);

        return [
            new SearchPastConversationsTool($agent, $this->conversations, $userId, $scope->session->id, $timezone),
            new ReadPastConversationTool($agent, $this->conversations, $userId, $timezone),
        ];
    }

    /**
     * The timezone of the person a turn runs for, so dates the agent reads
     * and writes are on their calendar.
     */
    private function timezoneFor(ToolScope $scope): string
    {
        return app(MemberTimezone::class)->for($scope->agent->workspace_id, $scope->run->triggered_by);
    }
}
