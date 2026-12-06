<?php

namespace App\Enums\Assistant;

/**
 * Why a turn failed, for the app to act on (offer the model picker, say
 * credits ran out) without reading the message. Null on a turn that failed
 * for any other reason: the message then stays generic.
 */
enum AssistantTurnErrorCode: string
{
    /** The workspace is out of credits. */
    case InsufficientCredits = 'insufficient_credits';

    /** Nothing the model runs on has a key: an operator or admin must set one up. */
    case ModelNotSetUp = 'model_not_set_up';

    /** The model can't run for this member right now (paused, busy, not on the plan, needs their own key, …). */
    case ModelUnavailable = 'model_unavailable';
}
