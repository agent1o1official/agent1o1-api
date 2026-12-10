<?php

namespace Agent1o1\Agents\Enums;

enum KnowledgeSourceStatus: string
{
    case Pending = 'pending';
    case Syncing = 'syncing';
    case Ready = 'ready';
    case Failed = 'failed';
}
