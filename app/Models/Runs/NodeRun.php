<?php

namespace App\Models\Runs;

use Agent1o1\Workflows\Models\NodeRun as BaseNodeRun;
use App\Enums\Billing\CreditTransactionType;
use App\Models\Billing\CreditTransaction;
use Database\Factories\Runs\NodeRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A step of a run as the app knows it: what it was billed.
 */
class NodeRun extends BaseNodeRun
{
    /** @use HasFactory<NodeRunFactory> */
    use HasFactory;

    /**
     * The `CreditTransaction` `RecordRunCreditUsage` billed this node run
     * under: null until the (queued) listener has run, or if the node run
     * never finished. `credit_transactions.source_type`/`source_id` isn't a
     * real Eloquent morph (it's a `CreditTransactionType` string, not a
     * class name), so this pins the type explicitly rather than using
     * `morphOne`.
     *
     * @return HasOne<CreditTransaction, $this>
     */
    public function creditTransaction(): HasOne
    {
        return $this->hasOne(CreditTransaction::class, 'source_id')
            ->where('source_type', CreditTransactionType::NodeRun);
    }

    /**
     * The app's own step for one the workflows package hands over, which is
     * always this model already (see `Workflows::useModel()`).
     */
    public static function of(BaseNodeRun $nodeRun): self
    {
        return $nodeRun instanceof self ? $nodeRun : self::query()->findOrFail($nodeRun->getKey());
    }

    /**
     * @return BelongsTo<Run, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(Run::class);
    }
}
