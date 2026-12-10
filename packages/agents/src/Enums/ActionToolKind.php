<?php

namespace Agent1o1\Agents\Enums;

enum ActionToolKind: string
{
    /** A connector or built-in node attached through `agent_node`. */
    case Node = 'node';

    /** A workflow attached through `agent_workflow`. */
    case Workflow = 'workflow';

    /** One of the agent's own built-in tools, e.g. editing its instructions. */
    case Builtin = 'builtin';

    /**
     * A question the agent asked the person it's chatting with
     * (`AskUserTool`): answered rather than approved, never an approval.
     */
    case Question = 'question';
}
