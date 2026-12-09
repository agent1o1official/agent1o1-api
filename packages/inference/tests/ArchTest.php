<?php

arch('inference depends on neither the app nor the packages built on it')
    ->expect('Agent1o1\Inference')
    ->not->toUse(['App', 'Agent1o1\Workflows', 'Agent1o1\Agents']);
