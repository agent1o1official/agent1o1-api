<?php

use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Nodes\Schema\NodeSchema;

it('lists required fields in field order and removes the marker', function () {
    $schema = NodeSchema::fromFields([
        'channel' => Field::required(Field::text('Channel')),
        'thread' => Field::advanced(Field::text('Thread')),
        'text' => Field::advanced(Field::required(Field::textarea('Message'))),
    ]);

    expect($schema['type'])->toBe('object')
        ->and($schema['required'])->toBe(['channel', 'text'])
        ->and(array_keys($schema['properties']))->toBe(['channel', 'thread', 'text'])
        ->and($schema['properties']['channel'])->toBe(Field::text('Channel'))
        ->and($schema['properties']['text'])->toBe(Field::advanced(Field::textarea('Message')));
});

it('builds an empty object schema from no fields', function () {
    expect(NodeSchema::fromFields([]))->toBe(['type' => 'object', 'required' => [], 'properties' => []]);
});
