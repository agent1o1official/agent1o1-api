<?php

namespace App\Nodes\Concerns;

use Agent1o1\Toolbox\Nodes\Concerns\ReadsNodeAttributes;
use Agent1o1\Toolbox\Nodes\Schema\NodeSchema;
use App\Enums\Agents\ActionEffect;
use LogicException;

/**
 * A node described by its #[Node] attribute: type, name, description,
 * category and effect come from there, and the config schema is built from
 * configFields().
 *
 * A node of an integration that logs in with an account gets the account
 * fields (`credentialFields()`) in front of its own, unless configFields() already
 * places them.
 * A node whose effect depends on its config overrides effect().
 */
trait DescribedByAttributes
{
    use ReadsNodeAttributes;

    /**
     * @param  array<string, mixed>  $config
     */
    public function effect(array $config): ActionEffect
    {
        $effect = $this->nodeMetadata()->effect
            ?? throw new LogicException('['.static::class.'] declares no effect in #[Node].');

        return $effect instanceof ActionEffect ? $effect : ActionEffect::from($effect->value);
    }

    /**
     * @return array{type: 'object', required: list<string>, properties: array<string, array<string, mixed>>}
     */
    public function configSchema(): array
    {
        $fields = $this->configFields();

        if (method_exists($this, 'credentialFields')) {
            $accountFields = $this->credentialFields();

            if (array_intersect_key($accountFields, $fields) === []) {
                $fields = [...$accountFields, ...$fields];
            }
        }

        return NodeSchema::fromFields($fields);
    }

    /**
     * The node's own config fields, in the order the editor draws them. Mark
     * a required one with `Field::required()`.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function configFields(): array
    {
        throw new LogicException('['.static::class.'] must define configFields() or configSchema().');
    }
}
