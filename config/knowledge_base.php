<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Upload Limit
    |--------------------------------------------------------------------------
    |
    | The largest file, in kilobytes, that `POST .../knowledge-base` accepts
    | in place of raw `text`.
    |
    */

    'max_upload_kilobytes' => (int) env('KNOWLEDGE_BASE_MAX_UPLOAD_KILOBYTES', 5120),

    /*
    |--------------------------------------------------------------------------
    | Inline Ingestion
    |--------------------------------------------------------------------------
    |
    | Text up to this many characters is embedded during the request (and the
    | chunks returned); anything longer is queued as an `IngestKnowledgeJob`
    | and the request answers 202.
    |
    */

    'sync_ingest_max_characters' => (int) env('KNOWLEDGE_BASE_SYNC_INGEST_MAX_CHARACTERS', 20000),

    /*
    |--------------------------------------------------------------------------
    | Always-Included Knowledge Budget
    |--------------------------------------------------------------------------
    |
    | The most characters of the documents in an agent's always-included
    | collections that `SkillInjector` puts in its system prompt, summed
    | across documents. Documents past the budget are left out (and logged),
    | not truncated.
    |
    */

    'max_injected_characters' => (int) env('KNOWLEDGE_BASE_MAX_INJECTED_CHARACTERS', 100000),

    /*
    |--------------------------------------------------------------------------
    | Allowed File Types
    |--------------------------------------------------------------------------
    |
    | Only formats readable as UTF-8 text are accepted: the project has no PDF
    | or Office text-extraction library, so PDF, .docx, .pptx and .xlsx files
    | are not supported.
    |
    */

    'allowed_extensions' => ['txt', 'md', 'markdown', 'csv', 'json', 'xml', 'yaml', 'yml', 'html', 'htm'],

    /*
    |--------------------------------------------------------------------------
    | Synced Sources
    |--------------------------------------------------------------------------
    |
    | Web pages and connected apps (Drive, Gmail, Outlook, GitHub, Slack) the
    | knowledge base keeps in sync, shared or private to one member. Each sync
    | reads up to `max_documents_per_sync` documents; the rest come on the
    | next one.
    |
    */

    'sources' => [
        'max_per_workspace' => 200,

        'max_documents_per_sync' => 50,
        'max_document_chars' => 100000,

        'sync_every_minutes' => 60,
    ],

];
