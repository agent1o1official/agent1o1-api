<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Queues
    |--------------------------------------------------------------------------
    |
    | dispatch: the queue that works out which steps come next after one
    | settles. execute: the queue that runs each step. Kept apart so a slow
    | step never holds up the traversal of other runs.
    |
    */

    'queues' => [
        'dispatch' => 'workflows-dispatch',
        'execute' => 'workflows-execute',
    ],

];
