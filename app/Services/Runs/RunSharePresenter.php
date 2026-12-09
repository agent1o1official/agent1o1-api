<?php

namespace App\Services\Runs;

use Agent1o1\Toolbox\Nodes\NodeRegistry;
use Agent1o1\Toolbox\Runs\RunStatus;
use App\Models\Agents\AgentSession;
use App\Models\Runs\NodeRun;
use App\Models\Runs\Run;
use App\Models\Runs\RunShare;
use App\Services\Referrals\ReferralCodes;
use App\Services\Referrals\ReferralSettings;
use Illuminate\Support\Str;
use Throwable;

/**
 * What a visitor to a run's public link sees, and nothing more.
 *
 * Only what the link was set to show goes out: the result, the input, and the
 * steps by name, status and time (never their data). Files in the result are
 * described, not sent: a visitor sees "report.pdf, 12 KB", not its bytes.
 * Long text is cut, deep nesting flattened, and the whole thing capped, so a
 * huge result can't make the page unusable. An error message is never shown:
 * it can quote internals, so a failed run says only that it failed.
 *
 * Step outputs were already scrubbed of the secrets they used when they were
 * stored (`SecretRedactor`), and the run's result is built from them.
 *
 * @phpstan-type PublicRun array{
 *     kind: string,
 *     title: string,
 *     workspace_name: string|null,
 *     agent: array{name: string, icon: string|null, color: string|null}|null,
 *     status: string,
 *     finished: bool,
 *     started_at: string|null,
 *     finished_at: string|null,
 *     duration_ms: int|null,
 *     input: mixed,
 *     output: mixed,
 *     output_truncated: bool,
 *     steps: list<array{name: string, type: string, status: string, duration_ms: int|null}>|null,
 *     shows: array{input: bool, output: bool, steps: bool},
 *     branding: array{show: bool, url: string|null},
 * }
 */
class RunSharePresenter
{
    public const int MAX_STRING_LENGTH = 20000;

    public const int MAX_DEPTH = 8;

    public const int MAX_ITEMS = 500;

    /**
     * The most JSON a result or input may take; past it the value is
     * replaced by a note.
     */
    public const int MAX_JSON_BYTES = 200000;

    public const int MAX_STEPS = 200;

    public const string SIGNUP_PATH = '/signup';

    public function __construct(
        private readonly NodeRegistry $nodes,
        private readonly ReferralCodes $codes,
        private readonly ReferralSettings $referrals,
    ) {}

    /**
     * @return PublicRun
     */
    public function present(RunShare $share): array
    {
        $run = $share->run;
        $isAgent = $run->runnable_type === (new AgentSession)->getMorphClass();
        $agent = $isAgent ? AgentSession::query()->with('agent')->find($run->runnable_id)?->agent : null;

        [$output, $outputTruncated] = $share->show_output && $run->status === RunStatus::Completed
            ? $this->bounded($isAgent ? ($run->output['text'] ?? null) : $run->output)
            : [null, false];

        [$input] = $share->show_input
            ? $this->bounded($isAgent ? ($run->input['message'] ?? null) : $run->input)
            : [null];

        return [
            'kind' => $isAgent ? 'agent' : 'workflow',
            'title' => $this->title($run, $agent?->name),
            'workspace_name' => $run->workspace?->name,
            'agent' => $agent !== null ? ['name' => $agent->name, 'icon' => $agent->icon, 'color' => $agent->color] : null,
            'status' => $this->publicStatus($run->status),
            'finished' => $run->status->isTerminal(),
            'started_at' => $run->started_at?->toIso8601String(),
            'finished_at' => $run->finished_at?->toIso8601String(),
            'duration_ms' => $run->durationMs(),
            'input' => $input,
            'output' => $output,
            'output_truncated' => $outputTruncated,
            'steps' => $share->show_steps && ! $isAgent ? $this->steps($run) : null,
            'shows' => ['input' => $share->show_input, 'output' => $share->show_output, 'steps' => $share->show_steps && ! $isAgent],
            'branding' => $this->branding($share),
        ];
    }

    /**
     * The link's preview card where it's pasted: what it is and who made it,
     * never the result itself. Kept out of search engines.
     *
     * @return array{title: string, description: string, site_name: string, noindex: bool}
     */
    public function meta(RunShare $share): array
    {
        $run = $share->run;
        $agentName = $run->runnable_type === (new AgentSession)->getMorphClass()
            ? AgentSession::query()->with('agent')->find($run->runnable_id)?->agent?->name
            : null;
        $workspace = $run->workspace?->name;
        $title = $this->title($run, $agentName);

        return [
            'title' => $title,
            'description' => match (true) {
                $agentName !== null => "What {$agentName} did".($workspace !== null ? " for {$workspace}" : '').'. Open the link to see the result.',
                default => 'A workflow run'.($workspace !== null ? " shared by {$workspace}" : '').'. Open the link to see the result.',
            },
            'site_name' => $workspace ?? (string) config('app.name'),
            'noindex' => true,
        ];
    }

    private function title(Run $run, ?string $agentName): string
    {
        if ($agentName !== null) {
            return $agentName;
        }

        return $run->workflow->name ?? 'Workflow run';
    }

    /**
     * The statuses a visitor can tell apart. Waiting for an approval or a
     * callback reads as still running: who it waits on is the workspace's
     * business.
     */
    private function publicStatus(RunStatus $status): string
    {
        return match ($status) {
            RunStatus::Completed => 'completed',
            RunStatus::Failed => 'failed',
            RunStatus::Cancelled => 'cancelled',
            RunStatus::Pending => 'pending',
            default => 'running',
        };
    }

    /**
     * @return list<array{name: string, type: string, status: string, duration_ms: int|null}>
     */
    private function steps(Run $run): array
    {
        return $run->nodeRuns()
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit(self::MAX_STEPS)
            ->get(['id', 'key', 'type', 'status', 'started_at', 'finished_at'])
            ->map(fn (NodeRun $nodeRun): array => [
                'name' => $this->stepName($nodeRun),
                'type' => $nodeRun->type,
                'status' => $nodeRun->status->value,
                'duration_ms' => $nodeRun->started_at !== null && $nodeRun->finished_at !== null
                    ? (int) $nodeRun->started_at->diffInMilliseconds($nodeRun->finished_at)
                    : null,
            ])
            ->values()
            ->all();
    }

    private function stepName(NodeRun $nodeRun): string
    {
        try {
            if ($this->nodes->has($nodeRun->type)) {
                return $this->nodes->resolve($nodeRun->type)->name();
            }
        } catch (Throwable) {
            // An unknown or broken step type falls back to its key.
        }

        return Str::headline($nodeRun->key);
    }

    /**
     * `$value` made safe to send, and whether anything was cut.
     *
     * @return array{0: mixed, 1: bool}
     */
    private function bounded(mixed $value): array
    {
        $truncated = false;
        $clean = $this->clean($value, 0, $truncated);
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

        if ($json === false || strlen($json) > self::MAX_JSON_BYTES) {
            return ['This result is too large to show here.', true];
        }

        return [$clean, $truncated];
    }

    private function clean(mixed $value, int $depth, bool &$truncated): mixed
    {
        if (is_string($value)) {
            if (mb_strlen($value) > self::MAX_STRING_LENGTH) {
                $truncated = true;

                return mb_substr($value, 0, self::MAX_STRING_LENGTH).'…';
            }

            return $value;
        }

        if (! is_array($value)) {
            return is_scalar($value) || $value === null ? $value : null;
        }

        // A file a step made: described, never sent.
        if (array_key_exists('content_base64', $value)) {
            return array_filter([
                'file' => true,
                'filename' => is_string($value['filename'] ?? null) ? $value['filename'] : 'file',
                'mime_type' => is_string($value['mime_type'] ?? null) ? $value['mime_type'] : null,
                'size' => is_int($value['size'] ?? null) ? $value['size'] : null,
            ], fn (mixed $item): bool => $item !== null);
        }

        if ($depth >= self::MAX_DEPTH) {
            $truncated = true;

            return '…';
        }

        if (count($value) > self::MAX_ITEMS) {
            $truncated = true;
            $value = array_slice($value, 0, self::MAX_ITEMS, true);
        }

        return array_map(fn (mixed $item): mixed => $this->clean($item, $depth + 1, $truncated), $value);
    }

    /**
     * The "Made with Agent1o1" badge: on unless the link turned it off on a
     * plan that may, linking to signup with the sharer's referral code.
     *
     * @return array{show: bool, url: string|null}
     */
    private function branding(RunShare $share): array
    {
        $show = $share->show_branding || ! app(RunShares::class)->canRemoveBranding($share->run);

        if (! $show) {
            return ['show' => false, 'url' => null];
        }

        $query = array_filter([
            'ref' => $this->referralCode($share),
            'utm_source' => 'run_share_badge',
            'utm_medium' => 'referral',
            'utm_campaign' => 'run_share',
        ]);

        return ['show' => true, 'url' => rtrim((string) config('app.frontend_url'), '/').self::SIGNUP_PATH.'?'.http_build_query($query)];
    }

    private function referralCode(RunShare $share): ?string
    {
        $creator = $share->creator;

        if ($creator === null || ! $this->referrals->enabled()) {
            return null;
        }

        $code = $this->codes->forUser($creator);

        return $code->isUsable() ? $code->code : null;
    }
}
