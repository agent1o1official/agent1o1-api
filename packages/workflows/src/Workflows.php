<?php

namespace Agent1o1\Workflows;

use Illuminate\Database\Eloquent\Model;

/**
 * The model classes the app uses in place of this package's own: the app
 * extends `Run`, `NodeRun`, `Workflow` and `WorkflowVersion` with its own
 * relations, and says so here, so whatever this package loads or creates is
 * the app's model.
 */
final class Workflows
{
    /**
     * @var array<class-string<Model>, class-string<Model>>
     */
    private static array $models = [];

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model  one of this package's models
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
