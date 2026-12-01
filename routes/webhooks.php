<?php

use App\Http\Controllers\Webhooks\AssistantEmailWebhookController;
use App\Http\Controllers\Webhooks\AssistantSlackEventsController;
use App\Http\Controllers\Webhooks\AssistantSlackOAuthController;
use App\Http\Controllers\Webhooks\AssistantSmsWebhookController;
use App\Http\Controllers\Webhooks\AssistantWebhookController;
use App\Http\Controllers\Webhooks\BillingWebhookController;
use App\Http\Controllers\Webhooks\DiscordInteractionsController;
use App\Http\Controllers\Webhooks\DiscordOAuthController;
use App\Http\Controllers\Webhooks\ProviderIngressController;
use App\Http\Controllers\Webhooks\SlackAgentActionController;
use App\Http\Controllers\Webhooks\SlackAppWebhookController;
use App\Http\Controllers\Webhooks\SlackCommandController;
use App\Http\Controllers\Webhooks\SlackInteractionsController;
use App\Http\Controllers\Webhooks\TeamsMessagesController;
use App\Http\Controllers\Webhooks\TelegramWebhookController;
use App\Http\Controllers\Webhooks\WaitCallbackController;
use App\Http\Controllers\Webhooks\WebhookController;
use App\Http\Controllers\Webhooks\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Inbound Webhooks
|--------------------------------------------------------------------------
|
| Every route here is public: each one authenticates itself (a URL token,
| a provider signature, or an OAuth `state`) rather than through a session
| or API key. They live outside routes/api/{internal,public}/ so they don't
| inherit those middleware groups. See docs/TRIGGERS_PLAN.md.
|
*/

Route::prefix('hooks')->name('hooks.')->group(function (): void {
    // Workflow trigger: the token in the URL is the credential.
    Route::post('{token}', WebhookController::class)
        ->middleware('throttle:trigger-hooks')
        ->name('trigger');

    // Events a provider pushes for every connected account (Slack's Events
    // API): checked by the provider's own signature, not a URL token.
    Route::post('apps/{provider}', ProviderIngressController::class)
        ->middleware('throttle:1200,1')
        ->name('apps');

    // A provider confirming a subscription with a GET (YouTube's WebSub hub):
    // answered only for a channel we are watching, by the provider's ingress.
    Route::get('apps/{provider}', ProviderIngressController::class)
        ->middleware('throttle:1200,1')
        ->name('apps.verify');

    // A provider confirming it has the right URL with a GET (Meta's
    // hub.challenge). Answered only for a webhook with a secret set.
    Route::get('{token}', WebhookController::class)
        ->middleware('throttle:trigger-hooks')
        ->name('trigger.verify');

    // A Wait node's one-time callback token. Reuses the 'trigger-hooks'
    // limiter, which is keyed generically by the {token} route param.
    Route::post('wait/{token}', WaitCallbackController::class)
        ->middleware('throttle:trigger-hooks')
        ->name('wait-callback');

    Route::prefix('assistant')->name('assistant.')->group(function (): void {
        // The assistant's own channels. Declared before assistant/{token}
        // so these fixed paths are never read as a trigger token.
        Route::post('email', AssistantEmailWebhookController::class)
            ->middleware('throttle:120,1')
            ->name('email');

        Route::post('sms', AssistantSmsWebhookController::class)
            ->middleware('throttle:300,1')
            ->name('sms');

        Route::post('slack/events', AssistantSlackEventsController::class)
            ->name('slack.events');

        Route::get('slack/oauth', AssistantSlackOAuthController::class)
            ->name('slack.oauth');

        // The same Slack app's buttons (Interactivity Request URL) and its
        // `/agent1o1` command, for agents answering in Slack.
        Route::post('slack/interactions', SlackInteractionsController::class)
            ->name('slack.interactions');

        Route::post('slack/commands', SlackCommandController::class)
            ->name('slack.commands');
    });

    // The platform's Microsoft Teams bot: Bot Framework's messaging endpoint.
    Route::post('channels/teams', TeamsMessagesController::class)
        ->middleware('throttle:channel-hooks')
        ->name('channels.teams');

    // The platform's Discord app: its interactions endpoint, and where
    // "Add to Discord" comes back to.
    Route::post('channels/discord', DiscordInteractionsController::class)
        ->middleware('throttle:channel-hooks')
        ->name('channels.discord');

    Route::get('channels/discord/oauth', DiscordOAuthController::class)
        ->name('channels.discord.oauth');

    // An agent's own Telegram bot and WhatsApp number, by id: each checks
    // its own secret or signature.
    Route::post('channels/telegram/{bot}', TelegramWebhookController::class)
        ->middleware('throttle:channel-hooks')
        ->name('channels.telegram');

    Route::get('channels/whatsapp/{number}', [WhatsAppWebhookController::class, 'verify'])
        ->middleware('throttle:channel-hooks')
        ->name('channels.whatsapp.verify');

    Route::post('channels/whatsapp/{number}', [WhatsAppWebhookController::class, 'receive'])
        ->middleware('throttle:channel-hooks')
        ->name('channels.whatsapp');

    // An agent's own Slack app: its Events and Interactivity URLs, by
    // connection id, verified with that app's signing secret.
    Route::post('slack-apps/{connection}/events', [SlackAppWebhookController::class, 'events'])
        ->middleware('throttle:channel-hooks')
        ->name('slack-apps.events');

    Route::post('slack-apps/{connection}/interactions', [SlackAppWebhookController::class, 'interactions'])
        ->middleware('throttle:channel-hooks')
        ->name('slack-apps.interactions');

    // A personal assistant's webhook trigger: the token in the URL is the
    // credential. Answers at once; the assistant runs on the queue.
    Route::post('assistant/{token}', AssistantWebhookController::class)
        ->middleware('throttle:assistant-hooks')
        ->name('assistant');
});

/*
|--------------------------------------------------------------------------
| Slack Interactivity
|--------------------------------------------------------------------------
|
| Approve/reject buttons on agent approval messages. Authenticated by
| Slack's request signature and the button's encrypted value: see
| SlackAgentActionController.
|
*/

Route::post('slack/agent-actions', SlackAgentActionController::class)
    ->middleware('throttle:trigger-hooks')
    ->name('slack.agent-actions');

/*
|--------------------------------------------------------------------------
| Payment Gateways
|--------------------------------------------------------------------------
|
| One controller for every gateway's billing webhooks; each verifies its
| own signature (`Stripe-Signature`, `X-Razorpay-Signature`). Point the
| Stripe and Razorpay dashboards at these URLs.
|
*/

Route::post('stripe/webhook', BillingWebhookController::class)
    ->defaults('gateway', 'stripe')
    ->name('billing.webhooks.stripe');

Route::post('razorpay/webhook', BillingWebhookController::class)
    ->defaults('gateway', 'razorpay')
    ->name('billing.webhooks.razorpay');
