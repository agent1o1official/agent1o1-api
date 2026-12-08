<?php

namespace App\Services\Channels\Slack;

use RuntimeException;

/**
 * A Slack Workflow Builder step that can't start: its message is what
 * Slack shows the workflow's owner (`functions.completeError`).
 */
class SlackStepRefused extends RuntimeException {}
