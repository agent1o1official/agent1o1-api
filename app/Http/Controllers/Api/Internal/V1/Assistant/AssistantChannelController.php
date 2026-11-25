<?php

namespace App\Http\Controllers\Api\Internal\V1\Assistant;

use App\Enums\Billing\Feature;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Assistant\ConfirmSmsVerificationRequest;
use App\Http\Requests\Api\Internal\V1\Assistant\StartSmsVerificationRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Assistant\AssistantPhoneNumber;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Workspaces\Workspace;
use App\Services\Assistant\Branding\BrandRepository;
use App\Services\Assistant\Channels\PhoneVerification;
use App\Services\Assistant\Channels\TwilioSms;
use App\Services\Channels\Slack\SlackInstallLinks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Where else the owner can reach the assistant: its email address and the
 * Slack app (installed per Slack workspace by an admin).
 */
class AssistantChannelController extends Controller
{
    public function index(Request $request, Workspace $workspace, BrandRepository $brands, TwilioSms $twilio): JsonResponse
    {
        $this->requirePermission(Permission::AssistantUse);

        $install = AssistantSlackInstall::query()->where('workspace_id', $workspace->id)->first();

        return ApiResponse::success([
            'email' => [
                'address' => $brands->current($workspace)->email(),
                'enabled' => filled(config('assistant.channels.email.inbound_token')),
            ],
            'slack' => [
                'available' => app(SlackInstallLinks::class)->configured(),
                'installed' => $install !== null,
                'team_name' => $install?->team_name,
                'team_id' => $install?->slack_team_id,
            ],
            'sms' => [
                'available' => $twilio->configured(),
                'plan' => (bool) $workspace->currentPlan()?->hasFeature(Feature::AssistantSms),
                'number' => config('assistant.channels.sms.from'),
                'phone' => AssistantPhoneNumber::query()->where('user_id', $request->user()->id)->whereNotNull('verified_at')->value('phone'),
            ],
        ]);
    }

    public function smsStart(StartSmsVerificationRequest $request, Workspace $workspace, PhoneVerification $verification, TwilioSms $twilio): JsonResponse
    {
        $this->requirePermission(Permission::AssistantUse);
        abort_unless($twilio->configured(), 404, 'Texting is not set up on this server.');
        abort_unless((bool) $workspace->currentPlan()?->hasFeature(Feature::AssistantSms), 402, 'Texting needs a plan that includes it.');

        $verification->start($request->user(), $request->validated('phone'));

        return ApiResponse::success([], 'Code sent.');
    }

    public function smsConfirm(ConfirmSmsVerificationRequest $request, Workspace $workspace, PhoneVerification $verification): JsonResponse
    {
        $this->requirePermission(Permission::AssistantUse);

        $number = $verification->confirm($request->user(), $request->validated('code'));

        return ApiResponse::success(['phone' => $number->phone], 'Number verified.');
    }

    public function smsRemove(Request $request, Workspace $workspace): JsonResponse
    {
        $this->requirePermission(Permission::AssistantUse);

        AssistantPhoneNumber::query()->where('user_id', $request->user()->id)->delete();

        return ApiResponse::success([], 'Number removed.');
    }

    /**
     * Installing the app connects a whole Slack workspace, so it needs an
     * admin of this one.
     */
    public function slackInstallUrl(Request $request, Workspace $workspace, SlackInstallLinks $links): JsonResponse
    {
        $this->requirePermission(Permission::ConnectorManage);
        abort_unless($links->configured(), 404, 'Slack is not set up on this server.');

        return ApiResponse::success(['url' => $links->url($workspace, $request->user())]);
    }
}
