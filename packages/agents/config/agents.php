<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Queues
    |--------------------------------------------------------------------------
    |
    | turns: an agent's turns, approved plans, evals and session grading.
    | subagents: the tasks an agent hands to a subagent, kept apart so a
    | parent waiting on them never blocks them. background: long work that
    | is not a conversation (reflections, knowledge and skill syncing).
    |
    */

    'queues' => [
        'turns' => 'ai-agent',
        'subagents' => 'ai-subagent',
        'background' => 'system-long-running',
    ],

];
