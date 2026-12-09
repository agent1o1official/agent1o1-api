<?php

arch('the toolbox depends on neither the app nor the packages built on it')
    ->expect('Agent1o1\Toolbox')
    ->not->toUse(['App', 'Agent1o1\Inference', 'Agent1o1\Workflows', 'Agent1o1\Agents']);
