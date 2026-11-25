<?php

namespace App\Services\Channels\Teams;

use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * The Teams app package (`manifest.json` plus its two icons) an admin
 * uploads to Teams to add the platform's bot: Teams admin center → Teams
 * apps → Manage apps → Upload, or "Upload a custom app" in Teams itself.
 */
class TeamsAppPackage
{
    /**
     * Teams' manifest schema version this package is written for.
     */
    public const string MANIFEST_VERSION = '1.17';

    /**
     * @return array<string, mixed>
     */
    public function manifest(): array
    {
        $appId = (string) config('channels.teams.app_id');
        $name = Str::limit((string) config('channels.teams.app_name'), 30, '');
        $website = (string) config('app.frontend_url');

        return [
            '$schema' => 'https://developer.microsoft.com/en-us/json-schemas/teams/v'.self::MANIFEST_VERSION.'/MicrosoftTeams.schema.json',
            'manifestVersion' => self::MANIFEST_VERSION,
            'version' => '1.0.0',
            'id' => $appId,
            'developer' => [
                'name' => $name,
                'websiteUrl' => $website,
                'privacyUrl' => $website.'/privacy',
                'termsOfUseUrl' => $website.'/terms',
            ],
            'name' => ['short' => $name, 'full' => "{$name} agents"],
            'description' => [
                'short' => 'Ask your AI agents from Teams.',
                'full' => "Mention {$name} in a channel or chat with it directly to ask the AI agents your team set up. Replies come back in the thread, and actions wait for approval.",
            ],
            'icons' => ['color' => 'color.png', 'outline' => 'outline.png'],
            'accentColor' => (string) config('channels.teams.accent_color'),
            'bots' => [[
                'botId' => $appId,
                'scopes' => ['personal', 'team', 'groupChat'],
                'supportsFiles' => false,
                'isNotificationOnly' => false,
                'commandLists' => [[
                    'scopes' => ['team', 'groupChat'],
                    'commands' => [
                        ['title' => 'help', 'description' => 'How to ask agents here'],
                        ['title' => 'agents', 'description' => 'Which agents you can ask'],
                        ['title' => 'use', 'description' => 'Set this channel\'s agent: use <agent>'],
                        ['title' => 'clear', 'description' => 'Back to the default agent'],
                    ],
                ]],
            ]],
            'permissions' => ['identity', 'messageTeamMembers'],
            'validDomains' => array_values(array_filter([parse_url($website, PHP_URL_HOST)])),
        ];
    }

    /**
     * Writes the package to a temporary zip and returns its path.
     */
    public function zip(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'teams-app-').'.zip';
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not build the Teams app package.');
        }

        $zip->addFromString('manifest.json', (string) json_encode($this->manifest(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('color.png', $this->icon(192, (string) config('channels.teams.accent_color'), true));
        $zip->addFromString('outline.png', $this->icon(32, '#FFFFFF', false));
        $zip->close();

        return $path;
    }

    /**
     * A square icon: the accent colour filled (color.png, 192px), or a white
     * outline on transparent (outline.png, 32px), as Teams asks for.
     */
    private function icon(int $size, string $hex, bool $filled): string
    {
        $image = imagecreatetruecolor($size, $size);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        [$r, $g, $b] = sscanf(ltrim($hex, '#'), '%02x%02x%02x') ?: [79, 70, 229];
        $colour = imagecolorallocate($image, (int) $r, (int) $g, (int) $b);
        $inset = (int) round($size * 0.12);

        if ($filled) {
            imagefilledrectangle($image, 0, 0, $size - 1, $size - 1, $colour);
            $white = imagecolorallocate($image, 255, 255, 255);
            imagefilledellipse($image, intdiv($size, 2), intdiv($size, 2), $size - 4 * $inset, $size - 4 * $inset, $white);
        } else {
            imagesetthickness($image, 2);
            imageellipse($image, intdiv($size, 2), intdiv($size, 2), $size - 2 * $inset, $size - 2 * $inset, $colour);
        }

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
