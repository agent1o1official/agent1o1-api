<?php

namespace App\Enums\Channels;

/**
 * Inbound rows are `Received` (then `Handled` or `Ignored`); outbound rows
 * start `Pending` and end `Sent` or `Failed`.
 */
enum ChannelMessageStatus: string
{
    case Received = 'received';
    case Handled = 'handled';
    case Ignored = 'ignored';
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
}
