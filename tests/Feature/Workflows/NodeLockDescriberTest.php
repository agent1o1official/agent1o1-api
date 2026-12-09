<?php

use Agent1o1\Toolbox\Nodes\Lock\DescribesNodes;

it('records node contracts by their short names', function () {
    $described = app(DescribesNodes::class)->describeNodes();

    expect($described['gmail_list_messages']['description']['contracts'])
        ->toBe(['DeclaresEffect', 'NodeContract', 'SupportsTriggerMode']);
});

it('keeps every built-in node matching the node lock file', function () {
    $this->artisan('nodes:check')->assertSuccessful();
});
