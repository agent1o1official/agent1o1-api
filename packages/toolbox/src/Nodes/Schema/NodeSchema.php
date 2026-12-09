<?php

namespace Agent1o1\Toolbox\Nodes\Schema;

/**
 * Builds a node's config schema from its fields: an object schema whose
 * `required` lists the fields marked with `Field::required()`, in field order.
 */
final class NodeSchema
{
    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @return array{type: 'object', required: list<string>, properties: array<string, array<string, mixed>>}
     */
    public static function fromFields(array $fields): array
    {
        $required = [];

        foreach ($fields as $key => $field) {
            if (($field[Field::REQUIRED] ?? false) === true) {
                $required[] = (string) $key;
            }

            unset($fields[$key][Field::REQUIRED]);
        }

        return [
            'type' => 'object',
            'required' => $required,
            'properties' => $fields,
        ];
    }
}
