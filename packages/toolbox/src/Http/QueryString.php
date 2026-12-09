<?php

namespace Agent1o1\Toolbox\Http;

/**
 * Query strings written by hand, for APIs that read them differently from
 * PHP's `http_build_query()`.
 */
final class QueryString
{
    /**
     * `name=value` pairs encoded with RFC 3986, a list repeated as
     * `name[]=a&name[]=b`, booleans as `true` and `false`, nulls left out.
     *
     * @param  array<string, mixed>  $query
     */
    public static function repeatedBrackets(array $query): string
    {
        $pairs = [];

        foreach (array_filter($query, fn (mixed $value): bool => $value !== null) as $name => $value) {
            foreach (is_array($value) ? $value : [$value] as $item) {
                $pairs[] = rawurlencode(is_array($value) ? "{$name}[]" : (string) $name).'='.rawurlencode(is_bool($item) ? ($item ? 'true' : 'false') : (string) $item);
            }
        }

        return implode('&', $pairs);
    }
}
