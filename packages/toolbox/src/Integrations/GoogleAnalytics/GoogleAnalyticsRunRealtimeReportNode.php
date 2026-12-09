<?php

namespace Agent1o1\Toolbox\Integrations\GoogleAnalytics;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Run Realtime Report', 'Who is on your site right now: activeUsers by country, device or page, for the last 30 minutes.', ActionEffect::Read)]
class GoogleAnalyticsRunRealtimeReportNode extends AbstractGoogleAnalyticsNode
{
    protected function configFields(): array
    {
        return [
            'property_id' => Field::required($this->propertyField()),
            'metrics' => Field::text('Metrics', 'Comma separated API names.', 'activeUsers'),
            'dimensions' => Field::text('Break down by', 'Comma separated API names, e.g. country, deviceCategory, unifiedScreenName.', 'country'),
            'limit' => Field::integer('Max rows', null, 50, 1, 250),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $metrics = $this->names($config['metrics'] ?? '') ?: ['activeUsers'];
        $dimensions = $this->names($config['dimensions'] ?? '');

        $report = $this->googleAnalyticsClient($run, $config)->post($this->propertyPath($config).':runRealtimeReport', array_filter([
            'metrics' => array_map(fn (string $name): array => ['name' => $name], $metrics),
            'dimensions' => array_map(fn (string $name): array => ['name' => $name], $dimensions),
            'limit' => (string) ($config['limit'] ?? 50),
        ]));

        return $this->rows($report);
    }
}
