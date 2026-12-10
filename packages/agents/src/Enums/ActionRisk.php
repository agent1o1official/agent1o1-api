<?php

namespace Agent1o1\Agents\Enums;

/**
 * `ActionReviewerAgent`'s assessment of one call in Smart mode, only `Low`
 * runs without asking.
 */
enum ActionRisk: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
}
