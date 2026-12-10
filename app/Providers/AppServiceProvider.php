<?php

namespace App\Providers;

use Agent1o1\Agents\Contracts\AgentBilling;
use Agent1o1\Agents\Contracts\ConversationAudience;
use Agent1o1\Agents\Contracts\MemberPermissions;
use Agent1o1\Agents\Contracts\MemberTimezone;
use Agent1o1\Agents\Contracts\ReadsKnowledgeSources;
use Agent1o1\Agents\Contracts\TurnAttachments;
use Agent1o1\Agents\Models as AgentModels;
use Agent1o1\Agents\ToolRegistry;
use Agent1o1\Agents\Tools\HistoryTools;
use Agent1o1\Agents\Tools\KnowledgeTools;
use Agent1o1\Agents\Tools\MemoryTools;
use Agent1o1\Agents\Tools\QuestionTools;
use Agent1o1\Agents\Tools\SelfUpdateTools;
use Agent1o1\Agents\Tools\SubagentTools;
use Agent1o1\Inference\Contracts\PlanGate;
use Agent1o1\Inference\Contracts\PriceEnforcementSetting;
use Agent1o1\Inference\Contracts\RedactsSecrets;
use Agent1o1\Inference\Models\AiProviderCredential;
use Agent1o1\Inference\Models\WorkspaceAiKeyPolicy;
use Agent1o1\Inference\Models\WorkspaceModelPreference;
use Agent1o1\Inference\Models\WorkspaceModelSettings;
use Agent1o1\Toolbox\Credentials\AccessTokens;
use Agent1o1\Toolbox\Credentials\ConnectorCredential as ToolboxConnectorCredential;
use Agent1o1\Toolbox\Credentials\ResolvesCredentials;
use Agent1o1\Toolbox\Runs\Run as ToolboxRun;
use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Triggers\ProviderWatch as ToolboxProviderWatch;
use Agent1o1\Toolbox\Triggers\Trigger as ToolboxTrigger;
use Agent1o1\Workflows\Contracts\ResolvesSecrets;
use Agent1o1\Workflows\Contracts\RunBudget;
use Agent1o1\Workflows\Models\NodeRun as BaseNodeRun;
use Agent1o1\Workflows\Models\Run as BaseRun;
use Agent1o1\Workflows\Models\Workflow as BaseWorkflow;
use Agent1o1\Workflows\Models\WorkflowVersion as BaseWorkflowVersion;
use App\Ai\Observability\AiActivityCard;
use App\Ai\Observability\AiCallRecorder;
use App\Authorization\AgentPermissions;
use App\Authorization\WorkspaceContext;
use App\Contracts\Triggers\RunStarter;
use App\Enums\Triggers\TriggerTargetType;
use App\Enums\Workspaces\Permission;
use App\Integrations\Observability\ProviderCallsCard;
use App\Models\Agents;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentEvalRun;
use App\Models\Agents\AgentMessage;
use App\Models\Agents\AgentSession;
use App\Models\Agents\AgentSessionEvaluation;
use App\Models\Agents\ReflectionRun;
use App\Models\Agents\WorkspaceAgentPolicy;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Auth\ApiKey;
use App\Models\Auth\PassportToken;
use App\Models\Billing\CreditPack;
use App\Models\Channels\DiscordGuild;
use App\Models\Channels\SlackAppConnection;
use App\Models\Channels\TeamsTenant;
use App\Models\Channels\TelegramBot;
use App\Models\Channels\WhatsAppNumber;
use App\Models\Connectors\ConnectorCredential;
use App\Models\Notifications\NotificationChannel;
use App\Models\Referrals\ReferralReward;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Models\Secrets\Secret;
use App\Models\Templates\AgentTemplate;
use App\Models\Templates\WorkflowTemplate;
use App\Models\Triggers\ProviderWatch;
use App\Models\Triggers\Trigger;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Models\Workflows\WorkflowVersion;
use App\Models\Workspaces\Workspace;
use App\Models\Workspaces\WorkspaceInvitation;
use App\Models\Workspaces\WorkspaceMember;
use App\Observers\AgentMessageObserver;
use App\Observers\AgentObserver;
use App\Observers\AuditObserver;
use App\Observers\ConnectorCredentialObserver;
use App\Observers\NodeRunObserver;
use App\Observers\RunObserver;
use App\Observers\WorkflowObserver;
use App\Observers\WorkspaceInvitationObserver;
use App\Observers\WorkspaceMemberObserver;
use App\Services\Agents\Knowledge\KnowledgeReaders;
use App\Services\Agents\Tools\ConnectedTools;
use App\Services\Agents\Tools\ConversationTools;
use App\Services\Agents\Tools\FollowUpTools;
use App\Services\Agents\Tools\SkillTools;
use App\Services\Artifacts\AgentTurnAttachments;
use App\Services\Assistant\Branding\BrandRepository;
use App\Services\Assistant\Branding\ConfigBrandRepository;
use App\Services\Assistant\Computer\ComputerToolProvider;
use App\Services\Assistant\Computer\E2BSandboxDriver;
use App\Services\Assistant\Computer\SandboxDriver;
use App\Services\Assistant\Tools\ConnectorToolProvider;
use App\Services\Assistant\Tools\KnowledgeToolProvider;
use App\Services\Assistant\Tools\ToolCatalog;
use App\Services\Auth\Grants\SocialExchangeGrant;
use App\Services\Billing\AgentBillingService;
use App\Services\Billing\BillingSettings;
use App\Services\Billing\Gateways\GatewayManager;
use App\Services\Billing\ModelPlanGate;
use App\Services\Billing\WorkflowRunBudget;
use App\Services\Channels\ChannelAudience;
use App\Services\Channels\ChannelAvailability;
use App\Services\Channels\ChannelSettings;
use App\Services\Connectors\ConnectorCredentialResolver;
use App\Services\Connectors\ConnectorTokens;
use App\Services\Notifications\PreferenceResolver;
use App\Services\Secrets\PlatformSecrets;
use App\Services\Secrets\SecretResolver;
use App\Services\SuperAdmin\System\ScheduledCommandRecorder;
use App\Services\Triggers\TargetRunStarter;
use App\Services\Workspaces\WorkspaceTimezones;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passport\Bridge\RefreshTokenRepository;
use Laravel\Passport\Passport;
use League\OAuth2\Server\AuthorizationServer;
use Livewire\Livewire;
use Stripe\StripeClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The packages load and create the app's own models.
        AppModels::useModel(ToolboxRun::class, Run::class);
        AppModels::useModel(BaseRun::class, Run::class);
        AppModels::useModel(BaseNodeRun::class, NodeRun::class);
        AppModels::useModel(BaseWorkflow::class, Workflow::class);
        AppModels::useModel(BaseWorkflowVersion::class, WorkflowVersion::class);
        AppModels::useModel(ToolboxTrigger::class, Trigger::class);
        AppModels::useModel(ToolboxProviderWatch::class, ProviderWatch::class);
        AppModels::useModel(ToolboxConnectorCredential::class, ConnectorCredential::class);
        AppModels::useModel(AgentModels\Agent::class, Agent::class);
        AppModels::useModel(AgentModels\AgentAction::class, Agents\AgentAction::class);
        AppModels::useModel(AgentModels\AgentEvalCase::class, Agents\AgentEvalCase::class);
        AppModels::useModel(AgentModels\AgentEvalCaseResult::class, Agents\AgentEvalCaseResult::class);
        AppModels::useModel(AgentModels\AgentEvalRun::class, AgentEvalRun::class);
        AppModels::useModel(AgentModels\AgentEvalSuite::class, Agents\AgentEvalSuite::class);
        AppModels::useModel(AgentModels\AgentEvaluationSettings::class, Agents\AgentEvaluationSettings::class);
        AppModels::useModel(AgentModels\AgentMemory::class, Agents\AgentMemory::class);
        AppModels::useModel(AgentModels\AgentMessage::class, AgentMessage::class);
        AppModels::useModel(AgentModels\AgentPlan::class, Agents\AgentPlan::class);
        AppModels::useModel(AgentModels\AgentSession::class, AgentSession::class);
        AppModels::useModel(AgentModels\AgentSessionEvaluation::class, AgentSessionEvaluation::class);
        AppModels::useModel(AgentModels\AgentVersion::class, Agents\AgentVersion::class);
        AppModels::useModel(AgentModels\DocumentEmbedding::class, Agents\DocumentEmbedding::class);
        AppModels::useModel(AgentModels\KnowledgeSource::class, Agents\KnowledgeSource::class);
        AppModels::useModel(AgentModels\Reflection::class, Agents\Reflection::class);
        AppModels::useModel(AgentModels\ReflectionRun::class, ReflectionRun::class);
        AppModels::useModel(AgentModels\ReflectionSettings::class, Agents\ReflectionSettings::class);
        AppModels::useModel(AgentModels\Skill::class, Agents\Skill::class);
        AppModels::useModel(AgentModels\SkillReference::class, Agents\SkillReference::class);
        AppModels::useModel(AgentModels\SkillScript::class, Agents\SkillScript::class);
        AppModels::useModel(AgentModels\SkillSource::class, Agents\SkillSource::class);
        AppModels::useModel(AgentModels\WorkspaceAgentPolicy::class, WorkspaceAgentPolicy::class);

        // Agents' long background work runs on the app's long-running connection.
        config(['agents.connections.background' => config('queue.long_running_connection')]);

        $this->app->bind(RunStarter::class, TargetRunStarter::class);
        $this->app->bind(ResolvesCredentials::class, ConnectorCredentialResolver::class);
        $this->app->bind(AccessTokens::class, ConnectorTokens::class);
        $this->app->bind(PlanGate::class, ModelPlanGate::class);
        $this->app->bind(ResolvesSecrets::class, SecretResolver::class);
        $this->app->bind(RunBudget::class, WorkflowRunBudget::class);
        $this->app->bind(AgentBilling::class, AgentBillingService::class);
        $this->app->bind(ReadsKnowledgeSources::class, KnowledgeReaders::class);
        $this->app->bind(MemberPermissions::class, AgentPermissions::class);
        $this->app->bind(TurnAttachments::class, AgentTurnAttachments::class);
        $this->app->bind(MemberTimezone::class, WorkspaceTimezones::class);
        $this->app->bind(ConversationAudience::class, ChannelAudience::class);

        // The agent's tool groups, in the order the model sees their tools.
        $this->app->when(ToolRegistry::class)->needs('$groups')->give(fn ($app): array => [
            $app->make(ConnectedTools::class),
            $app->make(KnowledgeTools::class),
            $app->make(SkillTools::class),
            $app->make(MemoryTools::class),
            $app->make(ConversationTools::class),
            $app->make(SelfUpdateTools::class),
            $app->make(SubagentTools::class),
            $app->make(FollowUpTools::class),
            $app->make(HistoryTools::class),
            $app->make(QuestionTools::class),
        ]);
        $this->app->bind(RedactsSecrets::class, PlatformSecrets::class);
        $this->app->bind(PriceEnforcementSetting::class, BillingSettings::class);
        $this->app->scoped(ChannelSettings::class);
        $this->app->scoped(ChannelAvailability::class);
        $this->app->scoped(PreferenceResolver::class);
        $this->app->bind(BrandRepository::class, ConfigBrandRepository::class);
        $this->app->bind(SandboxDriver::class, E2BSandboxDriver::class);
        $this->app->tag([ConnectorToolProvider::class, KnowledgeToolProvider::class, ComputerToolProvider::class], ToolCatalog::TAG);

        $this->app->singleton(GatewayManager::class);

        // One Stripe API client for the whole app, built from
        // `config/payments.php`. Bound rather than constructed inline so
        // tests can swap it for a fake that never reaches Stripe.
        $this->app->singleton(StripeClient::class, fn (): StripeClient => new StripeClient(array_filter([
            'api_key' => config('payments.gateways.stripe.secret'),
            'stripe_version' => config('payments.gateways.stripe.api_version'),
        ])));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configurePassport();
        $this->configureAuthNotificationUrls();
        $this->configureAuthNotificationMail();
        $this->configurePasswordDefaults();
        $this->configureRateLimiting();
        $this->configureGate();
        $this->configureObservers();
        $this->configurePulseCards();
        $this->configureMorphMap();
        $this->configureSchedulerRecording();
        $this->configureAiCallLedger();
        $this->configureDestructiveDatabaseCommands();
    }

    /**
     * `migrate:fresh`, `migrate:refresh`, `migrate:reset` and `db:wipe` refuse
     * to run in production, so a mistyped command on the live server cannot
     * drop the database.
     */
    private function configureDestructiveDatabaseCommands(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }

    /**
     * Writes every request sent to an AI provider to `ai_call_events`, from
     * Laravel AI's own events: see `AiCallRecorder`.
     */
    private function configureAiCallLedger(): void
    {
        if (! config('model_operations.call_ledger.enabled', true)) {
            return;
        }

        foreach (AiCallRecorder::listeners() as $event => $method) {
            Event::listen($event, [AiCallRecorder::class, $method]);
        }
    }

    /**
     * Records every scheduled command's runs for System Health. A singleton,
     * because it matches each run's start to its finish by task object.
     */
    private function configureSchedulerRecording(): void
    {
        $this->app->singleton(ScheduledCommandRecorder::class);

        $this->app->make(ScheduledCommandRecorder::class)->subscribe($this->app->make('events'));
    }

    private function configurePassport(): void
    {
        Passport::enablePasswordGrant();
        Passport::useTokenModel(PassportToken::class);

        Passport::tokensExpireIn(now()->addMinutes(60));
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::personalAccessTokensExpireIn(now()->addMonths(6));

        $this->enableSocialExchangeGrant();
    }

    /**
     * Registers the custom grant that turns a completed social sign-in into a
     * token pair (see `SocialExchangeGrant`).
     *
     * `enableGrantType()` wires the access token, client and scope repositories
     * but not the refresh token one, so that is injected here, without it the
     * grant would issue an access token with no way to renew it, which is the
     * whole reason the old implementation resorted to rotating passwords.
     */
    private function enableSocialExchangeGrant(): void
    {
        $this->app->resolving(AuthorizationServer::class, function (AuthorizationServer $server): void {
            $grant = new SocialExchangeGrant;
            $grant->setRefreshTokenRepository($this->app->make(RefreshTokenRepository::class));
            $grant->setRefreshTokenTTL(Passport::refreshTokensExpireIn());

            $server->enableGrantType($grant, Passport::tokensExpireIn());
        });
    }

    private function configureAuthNotificationUrls(): void
    {
        VerifyEmail::createUrlUsing(function (User $user) {
            return URL::temporarySignedRoute(
                'auth.verify-email',
                now()->addMinutes(60),
                [
                    'id' => $user->getKey(),
                    'hash' => sha1($user->getEmailForVerification()),
                ],
            );
        });

        ResetPassword::createUrlUsing(fn (User $user, string $token): string => $this->passwordResetUrl($user, $token));
    }

    /**
     * Laravel's own verification and password reset emails, in the product's
     * voice. The branded layout comes from the mail theme; this is the copy.
     */
    private function configureAuthNotificationMail(): void
    {
        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            $brand = config('mail.brand.name');

            return (new MailMessage)
                ->subject("Verify your email for {$brand}")
                ->greeting('Welcome to '.$brand.'!')
                ->line('Please confirm this is your email address so we can finish setting up your account.')
                ->action('Verify email address', $url)
                ->line('This link expires in 60 minutes.')
                ->line("If you didn't create an account with {$brand}, you can safely ignore this email.");
        });

        ResetPassword::toMailUsing(function (User $notifiable, string $token): MailMessage {
            $brand = config('mail.brand.name');
            $broker = config('auth.defaults.passwords');
            $expiresInMinutes = config("auth.passwords.{$broker}.expire", 60);

            return (new MailMessage)
                ->subject("Reset your {$brand} password")
                ->greeting('Reset your password')
                ->line("We received a request to reset the password for your {$brand} account.")
                ->action('Choose a new password', $this->passwordResetUrl($notifiable, $token))
                ->line("This link expires in {$expiresInMinutes} minutes.")
                ->line("If you didn't ask to reset your password, you can ignore this email. Your password won't change.");
        });
    }

    private function passwordResetUrl(User $user, string $token): string
    {
        return config('app.frontend_url').'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset());
    }

    private function configurePasswordDefaults(): void
    {
        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols());
    }

    private function configureRateLimiting(): void
    {
        // Two limits, not one: the IP limit caps how fast a single source can
        // work, and the email limit caps how fast one account can be worked on
        // no matter how many sources are spread across it. `LoginThrottle`
        // then locks the account outright once failures accumulate.
        RateLimiter::for('auth', fn (Request $request): array => array_filter([
            Limit::perMinute(10)->by($request->ip()),
            $this->authEmailLimit($request),
        ]));

        RateLimiter::for('public-api', function ($request) {
            $key = $request->attributes->get('api_key');

            return Limit::perMinute(60)->by($key->id ?? $request->ip());
        });

        // Keyed by token rather than IP: one noisy provider must not rate-limit
        // every other trigger sharing its egress IPs.
        // Personal-assistant webhook triggers: per trigger URL.
        RateLimiter::for('assistant-hooks', fn (Request $request): Limit => Limit::perMinute(
            (int) config('assistant.triggers.webhook_rate_per_minute'),
        )->by('assistant-hook:'.($request->route('token') ?? $request->ip())));

        RateLimiter::for('trigger-hooks', fn (Request $request): Limit => Limit::perMinute(
            (int) config('triggers.hook_rate_limit_per_minute'),
        )->by($request->route('token') ?? $request->ip()));

        // Every builder message and assist call is a paid model call: these
        // cap how fast one member can spend a workspace's credits by
        // accident (a stuck retry loop in the client, a held-down Enter).
        RateLimiter::for('workflow-builder-messages', fn (Request $request): Limit => Limit::perMinute(10)
            ->by($request->user()->id ?? $request->ip()));

        // Each check calls the provider's API, so a member can't hammer it.
        RateLimiter::for('connector-tests', fn (Request $request): Limit => Limit::perMinute(10)
            ->by($request->user()->id ?? $request->ip()));

        // Each trial runs a real (billed) model call.
        RateLimiter::for('model-trials', fn (Request $request): Limit => Limit::perMinute(6)
            ->by($request->user()->id ?? $request->ip()));

        // Adding, replacing or re-checking an AI provider key calls the provider.
        RateLimiter::for('ai-credential-checks', fn (Request $request): Limit => Limit::perMinute(10)
            ->by($request->user()->id ?? $request->ip()));

        RateLimiter::for('workflow-builder-assist', fn (Request $request): Limit => Limit::perMinute(20)
            ->by($request->user()->id ?? $request->ip()));

        // Super Admin email campaigns: one platform-wide budget for the mail provider.
        RateLimiter::for('broadcast-emails', fn (): Limit => Limit::perSecond(max(1, (int) config('broadcasts.rate_per_second'))));

        // Unauthenticated, so keyed by IP: a landing page may legitimately
        // record a few visits, but nothing should be spraying them.
        RateLimiter::for('referral-visits', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));

        RateLimiter::for('referral-claims', fn (Request $request): Limit => Limit::perMinute(5)
            ->by($request->user()->id ?? $request->ip()));

        // Workflow pages at their public link. Every submission is a paid
        // run on the owner's credits, so one visitor gets a handful a minute
        // per page; wrong passwords are slowed down harder still. Result
        // polls are cheap reads but still capped.
        RateLimiter::for('page-submissions', fn (Request $request): Limit => Limit::perMinute(10)
            ->by('page-submit:'.$request->route('token').'|'.$request->ip()));

        RateLimiter::for('page-unlock', fn (Request $request): Limit => Limit::perMinute(5)
            ->by('page-unlock:'.$request->route('token').'|'.$request->ip()));

        RateLimiter::for('page-reads', fn (Request $request): Limit => Limit::perMinute(120)
            ->by('page-read:'.$request->ip()));

        // Channel webhooks (Teams, Discord, Telegram, WhatsApp, an agent's
        // own Slack app): a budget of its own per endpoint, per bot, number
        // or app, and per sending address, so one busy bot can't use up
        // another's, nor a stranger the channel's own.
        RateLimiter::for('channel-hooks', function (Request $request): Limit {
            $connection = $request->route('bot') ?? $request->route('number') ?? $request->route('connection');
            $connection = $connection instanceof Model ? $connection->getKey() : $connection;

            return Limit::perMinute($request->isMethod('GET') ? 60 : 600)
                ->by('channel-hook:'.$request->route()?->getName().':'.($connection ?? 'platform').'|'.$request->ip());
        });

        // Agents' public chat pages: reads are polled while a reply is
        // written; starting chats and sending messages spend credits.
        RateLimiter::for('hosted-reads', fn (Request $request): Limit => Limit::perMinute(120)
            ->by('hosted-read:'.$request->ip()));

        RateLimiter::for('hosted-unlock', fn (Request $request): Limit => Limit::perMinute(5)
            ->by('hosted-unlock:'.$request->route('slug').'|'.$request->ip()));

        // Per minute against bursts, per day against one address quietly
        // using up a page's whole day (or filling the team's list of chats).
        RateLimiter::for('hosted-start', fn (Request $request): array => [
            Limit::perMinute(5)->by('hosted-start:'.$request->route('slug').'|'.$request->ip()),
            Limit::perDay((int) config('channels.hosted.starts_per_address_per_day'))->by('hosted-start-day:'.$request->route('slug').'|'.$request->ip()),
        ]);

        RateLimiter::for('hosted-messages', fn (Request $request): array => [
            Limit::perMinute(10)->by('hosted-message:'.$request->route('slug').'|'.$request->ip()),
            Limit::perDay((int) config('channels.hosted.messages_per_address_per_day'))->by('hosted-message-day:'.$request->route('slug').'|'.$request->ip()),
        ]);

        // The public changelog and its feeds: cheap cached reads, capped per address.
        RateLimiter::for('changelog-reads', fn (Request $request): Limit => Limit::perMinute(60)
            ->by('changelog-read:'.$request->ip()));
    }

    /**
     * Keyed on the address being signed in as, so credential stuffing spread
     * across many IPs still collides on the account it is targeting. Returns
     * null for requests that carry no email: password resets and refreshes
     * share this limiter and have nothing to key on.
     */
    private function authEmailLimit(Request $request): ?Limit
    {
        $email = $request->input('email');

        if (! is_string($email) || $email === '') {
            return null;
        }

        return Limit::perMinute(5)->by('auth-email:'.hash('sha256', mb_strtolower($email)));
    }

    private function configureGate(): void
    {
        Gate::before(function (User $user, string $ability) {
            $permission = Permission::tryFrom($ability);

            if ($permission === null) {
                return null;
            }

            if (! app()->bound(WorkspaceContext::class)) {
                return false;
            }

            return app(WorkspaceContext::class)->allows($permission) ?: null;
        });
    }

    /**
     * Pulse dashboard cards that live outside `App\Livewire`.
     */
    private function configurePulseCards(): void
    {
        Livewire::component('pulse.ai-activity', AiActivityCard::class);
        Livewire::component('pulse.provider-calls', ProviderCallsCard::class);
    }

    private function configureObservers(): void
    {
        WorkspaceMember::observe(WorkspaceMemberObserver::class);

        // Workspace audit trail: see `AuditLogger`.
        foreach ([
            Workspace::class,
            WorkspaceMember::class,
            WorkspaceInvitation::class,
            ApiKey::class,
            Secret::class,
            ConnectorCredential::class,
            AiProviderCredential::class,
            NotificationChannel::class,
            WorkspaceAgentPolicy::class,
            WorkspaceAiKeyPolicy::class,
            WorkspaceModelSettings::class,
            WorkspaceModelPreference::class,
        ] as $audited) {
            $audited::observe(AuditObserver::class);
        }

        // Product analytics: see `docs/POSTHOG.md`.
        ConnectorCredential::observe(ConnectorCredentialObserver::class);
        WorkspaceInvitation::observe(WorkspaceInvitationObserver::class);

        // Behavioral history for agents: see `AgentVersioner`.
        Agent::observe(AgentObserver::class);

        // Triggers follow their workflow into and out of the trash.
        Workflow::observe(WorkflowObserver::class);

        // Live run/chat streaming: see `App\Broadcasting\Channels`.
        Run::observe(RunObserver::class);
        NodeRun::observe(NodeRunObserver::class);
        AgentMessage::observe(AgentMessageObserver::class);
    }

    /**
     * Short aliases instead of fully-qualified class names, shared by
     * `triggers.target_type` (`Workflow`/`Agent`) and `runs.runnable_type`
     * (`Workflow`/`AgentSession`: a run's target and a trigger's target
     * happen to overlap on `Workflow`, and both need every runnable/
     * targetable model registered once `enforceMorphMap()` is on, or any
     * relation touching an unregistered one throws).
     *
     * `workflow_template`/`agent_template` back `TemplateCollectionItem`'s
     * `templatable` morph: the alias, not the FQCN, is what's stored in
     * `template_collection_items.templatable_type`.
     */
    private function configureMorphMap(): void
    {
        Relation::enforceMorphMap([
            TriggerTargetType::Workflow->value => Workflow::class,
            TriggerTargetType::Agent->value => Agent::class,
            'agent_session' => AgentSession::class,
            'agent_eval_run' => AgentEvalRun::class,
            'reflection_run' => ReflectionRun::class,
            'agent_session_evaluation' => AgentSessionEvaluation::class,
            'workflow_template' => WorkflowTemplate::class,
            'agent_template' => AgentTemplate::class,
            // Needed for Laravel\Ai\Concerns\RemembersConversations'
            // forUser()/HasConversations participant polymorphism
            // (WorkflowBuilderAgent): the conversations table's
            // participant_type column stores this alias.
            'user' => User::class,
            // `credit_grants.reference_type`: what paid for or earned a grant.
            'credit_pack' => CreditPack::class,
            'referral_reward' => ReferralReward::class,
            // `channel_*.connection_type`: the account a channel runs on.
            'slack_install' => AssistantSlackInstall::class,
            // Email addresses and hosted pages belong to the workspace itself.
            'workspace' => Workspace::class,
            'slack_app' => SlackAppConnection::class,
            'teams_tenant' => TeamsTenant::class,
            'discord_guild' => DiscordGuild::class,
            'telegram_bot' => TelegramBot::class,
            'whatsapp_number' => WhatsAppNumber::class,
        ]);
    }
}
