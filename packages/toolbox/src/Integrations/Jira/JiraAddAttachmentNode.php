<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Http\BodyFormat;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Add Attachment', 'Attaches a file to an issue, from text or from base64 content (for example from a Drive or Gmail step).', ActionEffect::External)]
class JiraAddAttachmentNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'issue' => Field::required(Field::text('Issue', 'The issue key, e.g. APP-123.', 'APP-123')),
            'filename' => Field::required(Field::text('File name', null, 'report.txt')),
            'content' => Field::textarea('Text content', 'The file as text. Use this or the base64 content.'),
            'content_base64' => Field::textarea('Base64 content', 'The file as base64, e.g. from a Gmail attachment step.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $name = $this->requiredString($config, 'filename', 'The file name');
        $base64 = trim((string) ($config['content_base64'] ?? ''));

        $bytes = $base64 !== '' ? base64_decode($base64, true) : (string) ($config['content'] ?? '');

        if ($bytes === false || $bytes === '') {
            throw new InvalidArgumentException($base64 !== '' ? 'The base64 content could not be decoded.' : 'Give the file as text or base64.');
        }

        if (strlen($bytes) > self::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('The file is larger than 10 MB.');
        }

        $response = $this->jiraClient($run, $config)
            ->withBodyFormat(BodyFormat::Multipart)
            ->send('POST', $this->sitePath($run, $config, '/issue/'.rawurlencode($this->issueKey($config)).'/attachments'), body: [
                ['name' => 'file', 'contents' => $bytes, 'filename' => $name],
            ], headers: ['X-Atlassian-Token' => 'no-check']);

        $this->assertOk($response, 'attachments');

        $attachments = array_values(array_map(fn (array $file): array => $this->shapeAttachment($file), array_filter((array) $response->json(), 'is_array')));

        return ['attachments' => $attachments, 'count' => count($attachments)];
    }
}
