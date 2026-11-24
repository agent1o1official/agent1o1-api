<?php

namespace App\Enums\Ai;

/**
 * Where a member can have a model run.
 */
enum ModelSourceKind: string
{
    /** The operator's route order (the default). */
    case Automatic = 'automatic';

    /** One route on the platform's key, shown under its member label. */
    case Platform = 'platform';

    /** The workspace's (or member's) own key for one provider. */
    case OwnKey = 'own_key';
}
