<?php

namespace Agent1o1\Toolbox\Support;

/**
 * Every instance Eloquent makes of this model (a query result, a related
 * model, a new record) is the app's model extending it, when the app named
 * one (`AppModels::useModel()`), so the app's own relations, events and
 * observers apply to it.
 */
trait BecomesAppModel
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  bool  $exists
     * @return static
     */
    public function newInstance($attributes = [], $exists = false)
    {
        $model = AppModels::model(self::class);

        if ($model !== static::class && is_subclass_of($model, static::class)) {
            return (new $model)->newInstance($attributes, $exists);
        }

        return parent::newInstance($attributes, $exists);
    }
}
