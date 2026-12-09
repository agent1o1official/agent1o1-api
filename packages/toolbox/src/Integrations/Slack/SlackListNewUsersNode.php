<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List People', 'Lists the people in the workspace, without bots and deactivated accounts.', ActionEffect::Read)]
#[Trigger('Slack: New person', 'Starts the flow when someone joins the workspace.', itemsPath: 'members', pollMinutes: 30)]
class SlackListNewUsersNode extends AbstractSlackNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * Pages of 200 people read at most.
     */
    private const int MAX_PAGES = 5;

    protected function configFields(): array
    {
        return [
            'include_guests' => Field::boolean('Include guests', 'Guest accounts count as people too.', true),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $people = [];
        $cursor = null;

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $response = $this->get($run, 'users.list', $config, array_filter(['limit' => 200, 'cursor' => $cursor], fn ($value) => $value !== null));

            foreach ((array) ($response['members'] ?? []) as $member) {
                if (! is_array($member) || ($member['deleted'] ?? false) || ($member['is_bot'] ?? false) || ($member['id'] ?? '') === 'USLACKBOT') {
                    continue;
                }

                if (! ($config['include_guests'] ?? true) && (($member['is_restricted'] ?? false) || ($member['is_ultra_restricted'] ?? false))) {
                    continue;
                }

                $people[] = $member;
            }

            $cursor = (string) ($response['response_metadata']['next_cursor'] ?? '');

            if ($cursor === '') {
                break;
            }
        }

        return ['members' => $people];
    }
}
