<?php

/**
 * The workflow and agent engines are the workflows and agents packages, and
 * the app is where they meet (an agent step in a workflow, a workflow as an
 * agent's tool). Neither package may use the other; each one's own
 * architecture test also forbids it the app.
 */
arch('the workflows package does not use the agents package')
    ->expect('Agent1o1\Workflows')
    ->not->toUse('Agent1o1\Agents');

arch('the agents package does not use the workflows package')
    ->expect('Agent1o1\Agents')
    ->not->toUse('Agent1o1\Workflows');

/**
 * The node code still in the app. The nodes in the toolbox package are covered
 * by its own architecture test, which forbids every use of the app.
 */
arch('node code does not use either engine')
    ->expect(['App\Nodes\DataTransform', 'App\Integrations'])
    ->not->toUse(['Agent1o1\Agents', 'Agent1o1\Workflows']);
