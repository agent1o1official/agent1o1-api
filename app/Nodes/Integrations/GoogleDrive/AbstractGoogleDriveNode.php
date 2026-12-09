<?php

namespace App\Nodes\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\GoogleDrive\GoogleDriveClient;
use App\Nodes\Integrations\Concerns\ChecksGoogleCredential;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;
use Carbon\CarbonImmutable;

/**
 * Shared request/error-handling for the Google Drive node family. Resolves
 * the access token via `ResolvesConnectorCredential`: the same
 * workspace-scoped `ConnectorCredential` (`gmail` connector, whose OAuth
 * scopes cover every Google product node) used by `AbstractGmailNode`.
 */
#[Integration(key: 'google_drive', name: 'Google Drive')]
abstract class AbstractGoogleDriveNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use ChecksGoogleCredential;
    use DescribedByAttributes;
    use ResolvesConnectorCredential;

    private const string UPLOAD_URL = 'https://www.googleapis.com/upload/drive/v3/files';

    /**
     * The fields of each file in a list: enough to act on a file without a
     * second call. Drive returns only an id and a name unless told.
     */
    protected const string LIST_FIELDS = 'nextPageToken,files(id,name,mimeType,createdTime,modifiedTime,parents,webViewLink,size,trashed,owners(displayName,emailAddress))';

    /**
     * The Drive types a file can be filtered to.
     */
    protected const array FILE_TYPES = [
        'application/vnd.google-apps.folder' => 'Folders',
        'application/vnd.google-apps.document' => 'Google Docs',
        'application/vnd.google-apps.spreadsheet' => 'Google Sheets',
        'application/vnd.google-apps.presentation' => 'Google Slides',
        'application/vnd.google-apps.form' => 'Google Forms',
        'application/pdf' => 'PDFs',
        'image/*' => 'Images',
    ];

    /**
     * The file fields node outputs share.
     */
    protected const string FILE_FIELDS = 'id,name,mimeType,parents,webViewLink,modifiedTime,size';

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function get(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'get', $endpoint, $config, $params);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function post(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'post', $endpoint, $config, $params);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function patch(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'patch', $endpoint, $config, $params);
    }

    /**
     * Create a file with its content in one request (Drive's multipart
     * upload): a JSON part with the metadata, then the content.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    protected function upload(RunContext $run, array $config, array $metadata, string $content, string $mimeType): array
    {
        $boundary = 'drive_'.bin2hex(random_bytes(8));
        $body = "--{$boundary}\r\nContent-Type: application/json; charset=UTF-8\r\n\r\n"
            .json_encode($metadata, JSON_THROW_ON_ERROR)
            ."\r\n--{$boundary}\r\nContent-Type: {$mimeType}\r\n\r\n{$content}\r\n--{$boundary}--";

        $client = $this->googleDriveClient($run, $config);
        $response = $client->sendBody('POST', self::UPLOAD_URL.'?uploadType=multipart&supportsAllDrives=true&fields='.rawurlencode(self::FILE_FIELDS), $body, "multipart/related; boundary={$boundary}");

        return $client->ensureSuccessful($response, 'upload')->json() ?? [];
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function delete(RunContext $run, string $endpoint, array $config, array $params = []): array
    {
        return $this->call($run, 'delete', $endpoint, $config, $params);
    }

    /**
     * The fields that narrow a file list: a folder, a type, a search. Shared
     * by every node that lists files.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function fileFilterFields(): array
    {
        return [
            'query' => Field::text('Search query', 'Drive search syntax.', "name contains 'report'"),
            'folder_id' => Field::dynamic('In folder', 'google_drive.folders', 'Only files directly inside this folder. Leave empty for all of Drive.', '1AbCdEfGhIjKlMnOp'),
            'file_type' => Field::select('File type', self::FILE_TYPES, 'Leave empty for every type.'),
            'include_trashed' => Field::advanced(Field::boolean('Include trashed files')),
        ];
    }

    /**
     * Drive's search for the filter fields, plus an optional "changed after"
     * time. Trashed files are left out unless asked for (or unless the user's
     * own query already says something about trash).
     *
     * @param  array<string, mixed>  $config
     */
    protected function fileQuery(array $config, ?string $modifiedAfter = null): string
    {
        $query = trim((string) ($config['query'] ?? ''));
        $parts = $query === '' ? [] : [$query];

        $folder = trim((string) ($config['folder_id'] ?? ''));

        if ($folder !== '') {
            $parts[] = "'".addcslashes($folder, "\\'")."' in parents";
        }

        $type = trim((string) ($config['file_type'] ?? ''));

        if ($type !== '') {
            $parts[] = str_ends_with($type, '/*')
                ? "mimeType contains '".addcslashes(substr($type, 0, -1), "\\'")."'"
                : "mimeType = '".addcslashes($type, "\\'")."'";
        }

        if ($modifiedAfter !== null) {
            $parts[] = "modifiedTime > '{$modifiedAfter}'";
        }

        if (! ($config['include_trashed'] ?? false) && ! str_contains(strtolower($query), 'trashed')) {
            $parts[] = 'trashed = false';
        }

        // The user's own query may hold an `or`: group it before adding to it.
        if (count($parts) > 1 && $query !== '') {
            $parts[0] = "({$query})";
        }

        return implode(' and ', $parts);
    }

    /**
     * Files matching the filter fields, in the order asked, with the fields
     * a flow needs.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    protected function listFiles(RunContext $run, array $config, string $orderBy, ?string $modifiedAfter = null): array
    {
        return $this->get($run, '/files', $config, [
            'q' => $this->fileQuery($config, $modifiedAfter),
            'pageSize' => $config['page_size'] ?? 10,
            'orderBy' => $orderBy,
            'fields' => self::LIST_FIELDS,
            'supportsAllDrives' => 'true',
            'includeItemsFromAllDrives' => 'true',
        ]);
    }

    /**
     * Seconds between a file's creation and its last change: how long it has
     * been edited since it was made. A new file has about none.
     *
     * @param  array<string, mixed>  $file
     */
    protected function secondsEdited(array $file): int
    {
        if (! isset($file['createdTime'], $file['modifiedTime'])) {
            return 0;
        }

        return max(0, CarbonImmutable::parse((string) $file['createdTime'])->diffInSeconds(CarbonImmutable::parse((string) $file['modifiedTime']), true));
    }

    /**
     * A file's bytes (or a Google Docs export) as text rather than JSON.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     */
    protected function getText(RunContext $run, string $endpoint, array $config, array $params = []): string
    {
        return $this->googleDriveClient($run, $config)->text($endpoint, $params);
    }

    /**
     * The GoogleDrive client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function googleDriveClient(RunContext $run, array $config): GoogleDriveClient
    {
        return GoogleDriveClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * Failures are worded by the client, naming the endpoint.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function call(RunContext $run, string $method, string $endpoint, array $config, array $params): array
    {
        $client = $this->googleDriveClient($run, $config);

        // A delete sends its options as a body, as it always has.
        return match ($method) {
            'get' => $client->get($endpoint, $params),
            'delete' => $client->delete($endpoint, body: $params === [] ? null : $params),
            'patch' => $client->patch($endpoint, $params),
            default => $client->post($endpoint, $params),
        };
    }
}
