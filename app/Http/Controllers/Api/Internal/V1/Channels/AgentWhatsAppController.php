<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Api\Internal\V1\Channels\Concerns\ChecksChannelAvailability;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Agents\Agent;
use App\Models\Channels\WhatsAppNumber;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelApiException;
use App\Services\Channels\ChannelDeployments;
use App\Services\Channels\WhatsApp\WhatsAppApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * An agent's own WhatsApp Business number (Meta's Cloud API), set up in two
 * steps: start one here for its webhook URL and verify token (put both in
 * the Meta app's WhatsApp webhook, subscribed to `messages`), then paste the
 * number's id, an access token and the app's secret. The token is checked
 * against the number before anything is saved.
 */
class AgentWhatsAppController extends Controller
{
    use ChecksChannelAvailability;

    /**
     * The verify token is shown only to whoever may set the webhook up at Meta.
     */
    public function show(Workspace $workspace, Agent $agent): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $number = WhatsAppNumber::query()->where('agent_id', $agent->id)->first();

        $canManage = Gate::allows(Permission::AgentManage->value);

        return ApiResponse::success(['whatsapp' => $number === null ? null : $this->present($number, withVerifyToken: $canManage)]);
    }

    public function store(Request $request, Workspace $workspace, Agent $agent): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureChannelAvailable($workspace, Channel::Whatsapp);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $number = WhatsAppNumber::query()->firstOrCreate(['agent_id' => $agent->id], [
            'workspace_id' => $workspace->id,
            'verify_token' => Str::random(40),
            'created_by' => $request->user()->id,
        ]);

        return ApiResponse::created(['whatsapp' => $this->present($number)]);
    }

    public function update(Request $request, Workspace $workspace, Agent $agent, WhatsAppApi $whatsapp, ChannelDeployments $deployments): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureChannelAvailable($workspace, Channel::Whatsapp);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $validated = $request->validate([
            'phone_number_id' => ['required', 'string', 'regex:/^\d{5,30}$/'],
            'access_token' => ['required', 'string', 'max:1000'],
            'app_secret' => ['required', 'string', 'regex:/^[a-f0-9]{32}$/i'],
        ], [
            'phone_number_id.regex' => 'Use the Phone number ID from WhatsApp → API Setup (digits only).',
            'app_secret.regex' => 'Use the App Secret from App settings → Basic.',
        ]);

        $number = WhatsAppNumber::query()->where('agent_id', $agent->id)->firstOrFail();

        if (WhatsAppNumber::query()->where('phone_number_id', $validated['phone_number_id'])->whereKeyNot($number->id)->exists()) {
            throw ValidationException::withMessages(['phone_number_id' => 'That number already answers for another agent.']);
        }

        try {
            $described = $whatsapp->describe($validated['phone_number_id'], $validated['access_token']);
        } catch (ChannelApiException) {
            throw ValidationException::withMessages(['access_token' => 'Meta didn\'t accept that token for this number. Check both and try again.']);
        }

        DB::transaction(function () use ($number, $validated, $described, $agent, $request, $deployments): void {
            $number->fill([
                ...$validated,
                ...$described,
                'connected_at' => now(),
            ])->save();

            $deployments->deploy($agent, Channel::Whatsapp, $number, DeploymentScope::Default, null, null, $request->user());
        });

        return ApiResponse::success(['whatsapp' => $this->present($number)], 'The agent now answers on WhatsApp.');
    }

    /**
     * Its conversations stay in the agent's history.
     */
    /**
     * The approved template replies are sent as once someone's 24-hour
     * window has closed: one body variable (`{{1}}`) that holds the reply.
     * Empty clears it, and such replies aren't delivered.
     */
    public function template(Request $request, Workspace $workspace, Agent $agent): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $validated = $request->validate([
            'template_name' => ['present', 'nullable', 'string', 'max:512', 'regex:/^[a-z0-9_]+$/'],
            'template_language' => ['nullable', 'string', 'max:15', 'regex:/^[a-z]{2,3}(_[A-Z]{2})?$/'],
        ], ['template_name.regex' => 'Template names are lowercase letters, digits and underscores, as in Meta\'s WhatsApp Manager.']);

        $number = WhatsAppNumber::query()->where('agent_id', $agent->id)->firstOrFail();
        $number->forceFill([
            'template_name' => $validated['template_name'],
            'template_language' => $validated['template_name'] === null ? null : ($validated['template_language'] ?? 'en'),
        ])->save();

        return ApiResponse::success(['whatsapp' => $this->present($number)]);
    }

    public function destroy(Workspace $workspace, Agent $agent): Response
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $number = WhatsAppNumber::query()->where('agent_id', $agent->id)->firstOrFail();

        DB::transaction(function () use ($number): void {
            $number->deployments()->delete();
            $number->delete();
        });

        return ApiResponse::noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(WhatsAppNumber $number, bool $withVerifyToken = true): array
    {
        return [
            'id' => $number->id,
            'connected' => $number->isConnected(),
            'display_phone' => $number->display_phone,
            'verified_name' => $number->verified_name,
            'webhook_url' => route('hooks.channels.whatsapp', $number),
            'verify_token' => $withVerifyToken ? $number->verify_token : null,
            'chat_url' => $number->display_phone === null ? null : 'https://wa.me/'.preg_replace('/\D/', '', $number->display_phone),
            'connected_at' => $number->connected_at,
            'template_name' => $number->template_name,
            'template_language' => $number->template_language,
        ];
    }
}
