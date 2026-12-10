<?php

namespace Agent1o1\Agents\Enums;

enum ReflectionApplyBehavior: string
{
    case ReviewQueue = 'review_queue';
    case AutoApply = 'auto_apply';
}
