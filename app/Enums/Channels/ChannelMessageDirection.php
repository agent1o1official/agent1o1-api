<?php

namespace App\Enums\Channels;

enum ChannelMessageDirection: string
{
    case Inbound = 'inbound';
    case Outbound = 'outbound';
}
