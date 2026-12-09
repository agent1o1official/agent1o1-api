<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Download Attachment', 'Downloads a file attached to an issue as base64 (and as text when it is a text file).', ActionEffect::Read)]
class JiraDownloadAttachmentNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'attachment_id' => Field::required(Field::text('Attachment id', 'The "id" of an attachment from Get Issue.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->requiredString($config, 'attachment_id', 'The attachment id');
        $meta = $this->request($run, $config, 'GET', '/attachment/'.rawurlencode($id));

        if ((int) ($meta['size'] ?? 0) > self::MAX_FILE_BYTES) {
            throw new RuntimeException('The attachment is larger than 10 MB.');
        }

        $response = $this->jiraClient($run, $config)->send('GET', $this->sitePath($run, $config, '/attachment/content/'.rawurlencode($id)), headers: ['Accept' => '*/*']);
        $this->assertOk($response, 'attachment content');

        $bytes = $response->body();
        $mime = (string) ($meta['mimeType'] ?? '');

        return [
            ...$this->shapeAttachment($meta),
            'content_base64' => base64_encode($bytes),
            'content' => str_starts_with($mime, 'text/') || $mime === 'application/json' ? $bytes : null,
        ];
    }
}
