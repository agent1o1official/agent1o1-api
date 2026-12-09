<?php

namespace Agent1o1\Toolbox\Nodes\Metadata;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Illuminate\Support\Str;

/**
 * Works out a node's type string from its class name.
 *
 * The `Node` suffix is dropped. In an integration, so is the integration's
 * own folder name, and the integration's type prefix is put in front:
 * `Slack\SlackAddReactionNode` is `slack_add_reaction`. Outside one, the
 * rest is the type: `AskAiNode` is `ask_ai`.
 */
final class TypeNamer
{
    /**
     * @param  class-string  $class
     */
    public static function typeFor(string $class, ?Integration $integration): string
    {
        $name = Str::beforeLast(class_basename($class), 'Node');

        if ($integration === null) {
            return Str::snake($name);
        }

        $folder = class_basename(Str::beforeLast($class, '\\'));

        if ($folder !== '' && str_starts_with($name, $folder)) {
            $name = substr($name, strlen($folder));
        }

        return $integration->typePrefix().'_'.Str::snake($name);
    }
}
