<?php

arch('agents depends on neither the app nor the workflows package')
    ->expect('Agent1o1\Agents')
    ->not->toUse(['App', 'Agent1o1\Workflows']);
