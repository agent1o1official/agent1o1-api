<?php

namespace Agent1o1\Toolbox\Tests\Support\Fixtures;

use Agent1o1\Toolbox\Support\ResolvesScopedRouteBindings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A parent whose `{page}` route parameter is found through a relation of
 * another name, the way the app's `{page}` is `workflowPages()`.
 *
 * @property int $id
 */
class Site extends Model
{
    use ResolvesScopedRouteBindings;

    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return HasMany<Page, $this>
     */
    public function sitePages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    /**
     * @return HasMany<Page, $this>
     */
    public function drafts(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    protected function scopedRouteBindingRelations(): array
    {
        return ['page' => 'sitePages'];
    }
}
