<?php

namespace Agent1o1\Toolbox\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * The models the app uses in place of a package's own: the app extends a
 * package model (a run, a workflow) with its own relations and says so here,
 * so whatever the packages load or create is the app's model (see
 * `BecomesAppModel`).
 */
final class AppModels
{
    /**
     * @var array<class-string<Model>, class-string<Model>>
     */
    private static array $models = [];

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model  a package's model
     * @param  class-string<TModel>  $replacement  the app's model extending it
     */
    public static function useModel(string $model, string $replacement): void
    {
        self::$models[$model] = $replacement;
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @return class-string<TModel>
     */
    public static function model(string $model): string
    {
        return self::$models[$model] ?? $model;
    }
}
