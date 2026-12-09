<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Share File', 'Gives a person, or anyone with the link, access to a file or folder.', ActionEffect::External)]
class GoogleDriveShareFileNode extends AbstractGoogleDriveNode
{
    protected function configFields(): array
    {
        return [
            'file_id' => Field::required(Field::dynamic('File', 'google_drive.files', 'Pick a file or folder, or enter a Drive file ID.', '1AbCdEfGhIjKlMnOp')),
            'type' => Field::required(Field::select('Share with', [
                'user' => 'One person',
                'anyone' => 'Anyone with the link',
            ], null, 'user')),
            'email' => Field::text('Email address', 'Needed when sharing with one person.', 'name@example.com'),
            'role' => Field::required(Field::select('Access', [
                'reader' => 'Can view',
                'commenter' => 'Can comment',
                'writer' => 'Can edit',
            ], null, 'reader')),
            'send_notification' => Field::boolean('Email them', 'Send the person Google\'s sharing email.', true),
            'message' => Field::textarea('Message', 'Added to the sharing email.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $type = (string) ($config['type'] ?? 'user');
        $email = trim((string) ($config['email'] ?? ''));

        if ($type === 'user' && $email === '') {
            throw new \InvalidArgumentException('Google Drive: enter the email address to share with.');
        }

        $query = http_build_query([
            'supportsAllDrives' => 'true',
            'sendNotificationEmail' => $type === 'user' && ($config['send_notification'] ?? true) ? 'true' : 'false',
            ...(trim((string) ($config['message'] ?? '')) !== '' ? ['emailMessage' => $config['message']] : []),
        ]);

        return $this->post($run, '/files/'.rawurlencode((string) $config['file_id'])."/permissions?{$query}", $config, array_filter([
            'type' => $type,
            'role' => $config['role'] ?? 'reader',
            'emailAddress' => $type === 'user' ? $email : null,
        ]));
    }
}
