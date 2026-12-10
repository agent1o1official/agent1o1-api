<?php

namespace App\Rules;

use Agent1o1\Inference\Models\ModelCatalog;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A model members may pick: an active, public catalog entry. Internal
 * entries (`ModelCatalog::is_internal`, the operator's own models such as
 * the workflow builder's) are never offered in the picker and must not be
 * reachable by sending their id either. Pair with `AllowedModel` for the
 * workspace's own allow-list and plan.
 *
 * Takes a catalog id, or with `bySlug` a catalog slug, where a value that
 * matches no catalog entry (a raw model id) isn't this rule's business.
 * `$current` is the value already saved: sending it back unchanged always
 * passes, so a record whose model was retired since can still be saved.
 */
class PublicModel implements ValidationRule
{
    public function __construct(
        private readonly bool $bySlug = false,
        private readonly ?string $current = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '' || $value === $this->current) {
            return;
        }

        $model = ModelCatalog::query()->where($this->bySlug ? 'slug' : 'id', $value)->first();

        if ($model === null) {
            if (! $this->bySlug) {
                $fail('This model doesn\'t exist. Pick another model.');
            }

            return;
        }

        if ($model->is_internal || ! ($model->is_active || $model->hasHandedOver())) {
            $fail('This model isn\'t available. Pick another model.');
        }
    }
}
