<?php

namespace Agent1o1\Toolbox\Integrations\GoogleAnalytics;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Run Report', 'Runs a GA4 report: pick metrics (sessions, totalUsers...) and dimensions (date, country...) for a date range.', ActionEffect::Read)]
class GoogleAnalyticsRunReportNode extends AbstractGoogleAnalyticsNode
{
    protected function configFields(): array
    {
        return [
            'property_id' => Field::required($this->propertyField()),
            'start_date' => Field::text('From', 'A date such as 2026-01-31, or 7daysAgo, 30daysAgo, yesterday, today.', '7daysAgo'),
            'end_date' => Field::text('To', 'A date such as 2026-01-31, or yesterday, today.', 'yesterday'),
            'metrics' => Field::required(Field::text('Metrics', 'Comma separated API names, e.g. sessions, totalUsers, screenPageViews.', 'sessions, totalUsers')),
            'dimensions' => Field::text('Break down by', 'Comma separated API names, e.g. date, country, sessionSource. Leave empty for totals.', 'date'),
            'order_by' => Field::text('Sort by', 'A metric or dimension name from above.', 'sessions'),
            'descending' => Field::boolean('Sort high to low', null, true),
            'limit' => Field::integer('Max rows', null, 100, 1, 10000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $metrics = $this->names($config['metrics'] ?? '');

        if ($metrics === []) {
            throw new InvalidArgumentException('Google Analytics: choose at least one metric.');
        }

        $orderBy = trim((string) ($config['order_by'] ?? ''));
        $dimensions = $this->names($config['dimensions'] ?? '');

        $report = $this->googleAnalyticsClient($run, $config)->post($this->propertyPath($config).':runReport', array_filter([
            'dateRanges' => [[
                'startDate' => trim((string) ($config['start_date'] ?? '')) ?: '7daysAgo',
                'endDate' => trim((string) ($config['end_date'] ?? '')) ?: 'yesterday',
            ]],
            'metrics' => array_map(fn (string $name): array => ['name' => $name], $metrics),
            'dimensions' => array_map(fn (string $name): array => ['name' => $name], $dimensions),
            'orderBys' => $orderBy === '' ? null : [in_array($orderBy, $metrics, true)
                ? ['metric' => ['metricName' => $orderBy], 'desc' => (bool) ($config['descending'] ?? true)]
                : ['dimension' => ['dimensionName' => $orderBy], 'desc' => (bool) ($config['descending'] ?? true)]],
            'limit' => (string) ($config['limit'] ?? 100),
        ]));

        return $this->rows($report);
    }
}
