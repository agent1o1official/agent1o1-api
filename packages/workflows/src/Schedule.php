<?php

namespace Agent1o1\Workflows;

use Agent1o1\Toolbox\Support\Timezones;
use Carbon\CarbonInterface;
use Cron\CronExpression;
use Illuminate\Support\Carbon;

/**
 * When a schedule trigger's config (`cron` or `run_once_at`, and `timezone`)
 * is next due.
 */
final class Schedule
{
    /**
     * When a schedule config is next due at or after `$from`, in UTC.
     *
     * The cron is read in the config's timezone, or `$defaultTimezone` when it
     * has none or an unknown one. Returns null for a missing or invalid cron,
     * which is then never due.
     *
     * @param  array<string, mixed>  $config
     * @param  bool  $allowCurrentMinute  count `$from`'s own minute: true for a trigger just set up or switched on (one made at 09:00 for "0 9 * * *" fires now), false when moving past a slot that just fired
     */
    public static function nextRunFor(array $config, CarbonInterface $from, bool $allowCurrentMinute = false, string $defaultTimezone = Timezones::DEFAULT): ?Carbon
    {
        $timezone = Timezones::resolve($config['timezone'] ?? null, $defaultTimezone);

        if (filled($config['run_once_at'] ?? null)) {
            return self::onceRunFor((string) $config['run_once_at'], $from, $allowCurrentMinute, $timezone);
        }

        $cron = $config['cron'] ?? null;

        if (! is_string($cron) || ! CronExpression::isValidExpression($cron)) {
            return null;
        }

        $next = (new CronExpression($cron))->getNextRunDate($from->toDateTimeImmutable(), 0, $allowCurrentMinute, $timezone);

        return Carbon::instance($next)->utc()->startOfMinute();
    }

    /**
     * The one slot of a one-time schedule, in UTC, or null once it has passed
     * (or when the date can't be read).
     *
     * A date with no offset is read in `$timezone`.
     */
    private static function onceRunFor(string $runOnceAt, CarbonInterface $from, bool $allowCurrentMinute, string $timezone): ?Carbon
    {
        try {
            $slot = Carbon::parse($runOnceAt, $timezone)->utc()->startOfMinute();
        } catch (\Throwable) {
            return null;
        }

        $floor = Carbon::instance($from->toDateTimeImmutable())->utc()->startOfMinute();

        return ($allowCurrentMinute ? $slot->gte($floor) : $slot->gt($floor)) ? $slot : null;
    }
}
