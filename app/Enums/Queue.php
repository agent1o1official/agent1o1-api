<?php

namespace App\Enums;

/**
 * Typed queue names: see docs/STRUCTURE.md's "Queues & Horizon" table for the
 * job-to-queue-to-supervisor mapping. Jobs declare their queue via
 * `->onQueue(Queue::WorkflowExecute->value)`, never a raw string. Dash-
 * separated (not the dot-namespaced form STRUCTURE.md sketches) to match the
 * convention `config/triggers.php`'s `triggers-event`/`triggers-poll` queue
 * names already established in this codebase.
 */
enum Queue: string
{
    case WorkflowDispatch = 'workflows-dispatch';
    case WorkflowExecute = 'workflows-execute';
    case AiAgent = 'ai-agent';
    case AiSubagent = 'ai-subagent';
    case WorkflowBuilder = 'workflow-builder';
    case TriggersPoll = 'triggers-poll';
    case TriggersEvent = 'triggers-event';
    case Billing = 'billing-webhook';
    case Maintenance = 'system-maintenance';
    case Notification = 'system-notification';
    case Broadcast = 'system-broadcast';

    /**
     * Long background syncs (knowledge and skill sources, reflections) that
     * outlive the `redis` connection's retry_after. Dispatched on the
     * `queue.long_running_connection` connection, never on `default`.
     */
    case LongRunning = 'system-long-running';

    /**
     * Messages arriving from Slack and other channels: parse, route, find
     * the sender, start the agent's turn. Short jobs; the turn itself runs
     * on `ai-agent`.
     */
    case ChannelsInbound = 'channels-inbound';

    /**
     * Replies, approvals and notices posted back to a channel. Throttled per
     * connection to stay inside the channel's rate limits.
     */
    case ChannelsOutbound = 'channels-outbound';
}
