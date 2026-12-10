<?php

namespace Agent1o1\Agents\Tools\Memory;

use Agent1o1\Agents\Models\Agent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Lets an agent save or update a durable fact about itself or the current
 * user across sessions: the write side of `AgentMemory`, complementing the
 * read side `SkillInjector` injects into every turn's instructions (see
 * docs/AGENTS_PLAN.md's `agent_memories` section). Auto-attached to every
 * agent by `ToolRegistry`, unlike `SearchKnowledgeTool` which is conditional
 * on the workspace having embedded chunks: there's no equivalent
 * precondition for a write tool.
 *
 * Every saved fact is put in front of the model on later turns, and a model
 * can be steered into saving by text it read, so keys, values and the number
 * of facts per scope are capped: a fact can't grow every prompt without
 * bound or fill the scope.
 */
class RememberTool implements Tool
{
    public const NAME = 'remember';

    public const int MAX_KEY_CHARS = 64;

    public const int MAX_VALUE_CHARS = 500;

    /**
     * Facts one scope (a user, or the whole workspace) can hold.
     */
    public const int MAX_MEMORIES = 200;

    public function __construct(
        private readonly Agent $agent,
        private readonly ?string $userId = null,
        private readonly ?string $sessionId = null,
    ) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): Stringable|string
    {
        return 'Saves or updates a durable fact you will recall in every future conversation with this user. '
            .'Use it whenever the user tells you something about themselves, their work or their preferences, or asks you to remember something: '
            .'their name, what to call them, their company, their ideal customer profile, a preferred tone. '
            .'Use a short, stable snake_case key (e.g. "preferred_name") so re-saving it updates the existing fact instead of duplicating it.';
    }

    public function handle(Request $request): Stringable|string
    {
        $key = Str::limit(Str::squish((string) $request['key']), self::MAX_KEY_CHARS, '');
        $value = $this->capValue(trim((string) $request['value']));
        $type = Str::limit(Str::squish((string) ($request['type'] ?? 'fact')), 32, '') ?: 'fact';

        if ($key === '' || $value === '') {
            return 'Nothing was saved: both a key and a value are needed.';
        }

        $scope = $this->agent->memories()->where('user_id', $this->userId);

        if (! (clone $scope)->where('key', $key)->exists() && (clone $scope)->count() >= self::MAX_MEMORIES) {
            return 'Nothing was saved: too many facts are already remembered. Update an existing key, or forget one first.';
        }

        $this->agent->memories()->updateOrCreate(
            ['user_id' => $this->userId, 'key' => $key],
            ['value' => $value, 'type' => $type, 'agent_session_id' => $this->sessionId],
        );

        return "Remembered {$key}.";
    }

    /**
     * Trims a value to `MAX_VALUE_CHARS`, ellipsis included, so the cap is a
     * real ceiling on what is stored and sent on every turn.
     */
    private function capValue(string $value): string
    {
        if (mb_strlen($value) <= self::MAX_VALUE_CHARS) {
            return $value;
        }

        return rtrim(mb_substr($value, 0, self::MAX_VALUE_CHARS - 1)).'…';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->required(),
            'value' => $schema->string()->required(),
            'type' => $schema->string(),
        ];
    }
}
