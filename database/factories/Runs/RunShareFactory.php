<?php

namespace Database\Factories\Runs;

use App\Models\Runs\Run;
use App\Models\Runs\RunShare;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RunShare>
 */
class RunShareFactory extends Factory
{
    protected $model = RunShare::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'run_id' => Run::factory(),
            'workspace_id' => fn (array $attributes): string => Run::query()->findOrFail($attributes['run_id'])->workspace_id,
            'token' => Str::random(40),
        ];
    }

    public function forRun(Run $run): static
    {
        return $this->state(fn (): array => ['run_id' => $run->id, 'workspace_id' => $run->workspace_id]);
    }

    public function revoked(?string $reason = null): static
    {
        return $this->state(fn (): array => ['revoked_at' => now(), 'revoked_reason' => $reason]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subMinute()]);
    }
}
