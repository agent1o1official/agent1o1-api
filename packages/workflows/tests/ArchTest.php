<?php

arch('workflows depends on neither the app nor the agents package')
    ->expect('Agent1o1\Workflows')
    ->not->toUse(['App', 'Agent1o1\Agents']);
