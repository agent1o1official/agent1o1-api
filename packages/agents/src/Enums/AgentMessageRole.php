<?php

namespace Agent1o1\Agents\Enums;

/**
 * Values match `Laravel\Ai\Messages\MessageRole` exactly, so an
 * `AgentMessage` row converts to an SDK `Message` with no translation layer:
 * see `App\Ai\Agents\Workspace\WorkspaceAgent::messages()`.
 */
enum AgentMessageRole: string
{
    case User = 'user';
    case Assistant = 'assistant';
    case ToolResult = 'tool_result';
}
