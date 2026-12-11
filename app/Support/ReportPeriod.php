<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Throwable;

/**
 * The date range and grouping of a seller report, read from the query string:
 * ?range=7d|30d|90d|12m|custom&from=Y-m-d&to=Y-m-d&group=day|week|month
 * Anything invalid falls back to the last 30 days, grouped by day.
 */
final class ReportPeriod
{
    public const PRESETS = [
        '7d' => 'Last 7 days',
        '30d' => 'Last 30 days',
        '90d' => 'Last 90 days',
        '12m' => 'Last 12 months',
        'custom' => 'Custom range',
    ];

    public const GROUPINGS = ['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'];

    /** Longest custom range, and the most daily points one chart shows. */
    public const MAX_DAYS = 731;

    public const MAX_DAILY_POINTS = 186;

    private function __construct(
        public readonly string $preset,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly string $grouping,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $today = CarbonImmutable::today();
        $preset = $request->query('range');
        $preset = is_string($preset) && isset(self::PRESETS[$preset]) ? $preset : '30d';

        $range = match ($preset) {
            '7d' => [$today->subDays(6), $today],
            '90d' => [$today->subDays(89), $today],
            '12m' => [$today->subMonthsNoOverflow(11)->startOfMonth(), $today],
            'custom' => self::customRange($request, $today),
            default => [$today->subDays(29), $today],
        };

        if ($range === null) {
            [$preset, $range] = ['30d', [$today->subDays(29), $today]];
        }

        [$from, $to] = [$range[0]->startOfDay(), $range[1]->endOfDay()];
        $days = (int) $from->diffInDays($to->startOfDay()) + 1;

        $grouping = $request->query('group');
        if (! is_string($grouping) || ! isset(self::GROUPINGS[$grouping])) {
            $grouping = $days <= 31 ? 'day' : ($days <= 120 ? 'week' : 'month');
        }
        if ($grouping === 'day' && $days > self::MAX_DAILY_POINTS) {
            $grouping = 'week';
        }

        return new self($preset, $from, $to, $grouping);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable}|null */
    private static function customRange(Request $request, CarbonImmutable $today): ?array
    {
        $parse = function (mixed $value): ?CarbonImmutable {
            if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return null;
            }
            try {
                $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
            } catch (Throwable) {
                return null;
            }

            // Rejects dates that roll over, such as 2026-02-31.
            return $date && $date->format('Y-m-d') === $value ? $date : null;
        };

        $from = $parse($request->query('from'));
        $to = $parse($request->query('to'));

        if (! $from || ! $to) {
            return null;
        }
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }
        if ($to->greaterThan($today)) {
            $to = $today;
        }
        if ($from->greaterThan($to)) {
            $from = $to;
        }
        if ($from->diffInDays($to) >= self::MAX_DAYS) {
            $from = $to->subDays(self::MAX_DAYS - 1);
        }

        return [$from, $to];
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to->startOfDay()) + 1;
    }

    /** The equal-length period just before this one, for "vs previous period". */
    public function previous(): array
    {
        if ($this->preset === '12m') {
            return [$this->from->subYear(), $this->from->subSecond()];
        }

        return [$this->from->subDays($this->days()), $this->from->subSecond()];
    }

    public function label(): string
    {
        return $this->preset === 'custom'
            ? Format::date($this->from).' – '.Format::date($this->to)
            : self::PRESETS[$this->preset];
    }

    /** Query string that reproduces this period, for links and exports. */
    public function query(): array
    {
        $query = ['range' => $this->preset, 'group' => $this->grouping];

        if ($this->preset === 'custom') {
            $query['from'] = $this->from->format('Y-m-d');
            $query['to'] = $this->to->format('Y-m-d');
        }

        return $query;
    }

    /**
     * The chart buckets, in order: key => label. Keys are what bucketOf() returns.
     *
     * @return array<string, string>
     */
    public function buckets(): array
    {
        $buckets = [];
        $cursor = $this->bucketStart($this->from);

        while ($cursor->lessThanOrEqualTo($this->to)) {
            // The first bucket can start before the range; label it with the range start.
            $shown = $cursor->lessThan($this->from) ? $this->from : $cursor;
            $buckets[$cursor->format('Y-m-d')] = match ($this->grouping) {
                'month' => $shown->format('M Y'),
                'week' => 'Wk of '.$shown->format('j M'),
                default => $shown->format('j M'),
            };
            $cursor = match ($this->grouping) {
                'month' => $cursor->addMonthNoOverflow(),
                'week' => $cursor->addWeek(),
                default => $cursor->addDay(),
            };
        }

        return $buckets;
    }

    /** Bucket key of a calendar day given as Y-m-d. */
    public function bucketOf(string $day): string
    {
        return $this->bucketStart(CarbonImmutable::createFromFormat('!Y-m-d', substr($day, 0, 10)))->format('Y-m-d');
    }

    private function bucketStart(CarbonImmutable $day): CarbonImmutable
    {
        return match ($this->grouping) {
            'month' => $day->startOfMonth(),
            'week' => $day->startOfWeek(CarbonImmutable::MONDAY),
            default => $day->startOfDay(),
        };
    }
}
