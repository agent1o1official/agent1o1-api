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

    /*
    |--------------------------------------------------------------------------
    | Connections
    |--------------------------------------------------------------------------
    |
    | The queue connection for the background queue's work. Its retry_after
    | must exceed those jobs' timeouts (900s). Null keeps the default
    | connection.
    |
    */

    'connections' => [
        'background' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Knowledge
    |--------------------------------------------------------------------------
    |
    | max_injected_characters: the most characters of an agent's
    | always-included documents put in its system prompt, summed across
    | documents. Documents past it are left out (and logged), not truncated.
    | max_documents_per_sync and max_document_chars: how much one sync of a
    | knowledge source reads; the rest comes on the next sync.
    |
    */

    'knowledge' => [
        'max_injected_characters' => (int) env('KNOWLEDGE_BASE_MAX_INJECTED_CHARACTERS', 100000),
        'max_documents_per_sync' => 50,
        'max_document_chars' => 100000,
    ],

];
