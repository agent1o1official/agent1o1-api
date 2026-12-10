<?php

namespace App\Models\Agents;

use Agent1o1\Agents\Models\DocumentEmbedding as BaseDocumentEmbedding;
use App\Models\Workspaces\Workspace;
use Database\Factories\Agents\DocumentEmbeddingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentEmbedding extends BaseDocumentEmbedding
{
    /** @use HasFactory<DocumentEmbeddingFactory> */
    use HasFactory;

    /**
     * The app's own DocumentEmbedding for one the agents package hands over, which is
     * always this model already (see `AppModels::useModel()`).
     */
    public static function of(BaseDocumentEmbedding $documentEmbedding): self
    {
        return $documentEmbedding instanceof self ? $documentEmbedding : self::query()->findOrFail($documentEmbedding->getKey());
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
