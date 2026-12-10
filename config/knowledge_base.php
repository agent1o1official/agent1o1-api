<?php

return [

    /*
    |--------------------------------------------------------------------------
    | File ingestion
    |--------------------------------------------------------------------------
    |
    | `POST .../knowledge-base` accepts a `file` instead of raw `text` for
    | plain-text-like formats. There is no PDF/Office text-extraction
    | library in this project (CLAUDE.md: no new dependencies without
    | approval), so only formats readable as UTF-8 text directly are
    | supported: PDF/.docx/.pptx/.xlsx file sources are not.
    */

    'max_upload_kilobytes' => (int) env('KNOWLEDGE_BASE_MAX_UPLOAD_KILOBYTES', 5120),

    /*
    |--------------------------------------------------------------------------
    | Inline vs. queued ingestion
    |--------------------------------------------------------------------------
    |
    | Text up to this many characters is embedded during the request (and the
    | chunks returned); anything longer is queued as an `IngestKnowledgeJob`
    | and the request answers 202.
    */

    'sync_ingest_max_characters' => (int) env('KNOWLEDGE_BASE_SYNC_INGEST_MAX_CHARACTERS', 20000),

    'allowed_extensions' => ['txt', 'md', 'markdown', 'csv', 'json', 'xml', 'yaml', 'yml', 'html', 'htm'],

    /*
    |--------------------------------------------------------------------------
    | Synced sources
    |--------------------------------------------------------------------------
    |
    | Web pages and connected apps (Drive, Gmail, Outlook, GitHub, Slack)
    | the knowledge base keeps in sync: shared, or private to one member.
    */

    'sources' => [
        'max_per_workspace' => 200,

        'sync_every_minutes' => 60,
    ],

];
