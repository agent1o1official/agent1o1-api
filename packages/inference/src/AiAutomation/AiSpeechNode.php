<?php

namespace Agent1o1\Inference\AiAutomation;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Nodes\Support\FilePayload;
use Agent1o1\Toolbox\Runs\RunContext;
use Laravel\Ai\Audio;

/**
 * Reads text aloud as an audio file: a spoken summary, a voice message, a
 * narration. The file comes out in the shape other steps can attach.
 */
#[Node('AI Text to Speech', 'Reads text aloud and returns an audio file, for a spoken summary, a voice message or a narration.', ActionEffect::Read)]
class AiSpeechNode extends AbstractAiNode
{
    private const int MAX_CHARACTERS = 4000;

    public function icon(): string
    {
        return 'volume-high';
    }

    protected function configFields(): array
    {
        return [
            'text' => Field::required(Field::textarea('Text to speak', 'Up to '.number_format(self::MAX_CHARACTERS).' characters. Use {{templates}} to take it from an earlier step.')),
            'voice' => Field::select('Voice', ['default' => 'Default', 'female' => 'Female', 'male' => 'Male'], null, 'default'),
            'style' => Field::advanced(Field::text('Delivery', 'Optional. How it should sound, e.g. calm and warm.', 'calm and warm')),
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'file' => ['title' => 'Audio file', 'description' => 'The audio as a file: filename, mime_type, size and content_base64. Attach it with {{ nodes.speech.file }}.'],
                'size' => ['title' => 'Size', 'description' => 'The file size in bytes.'],
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $text = $this->requiredText($config, 'text', 'The text to speak');

        if (mb_strlen($text) > self::MAX_CHARACTERS) {
            throw new \InvalidArgumentException('The text is too long to speak in one go ('.number_format(mb_strlen($text)).' characters; the limit is '.number_format(self::MAX_CHARACTERS).'). Split it up.');
        }

        $pending = Audio::of($text)->timeout(120);

        $pending = match ($config['voice'] ?? 'default') {
            'female' => $pending->female(),
            'male' => $pending->male(),
            default => $pending,
        };

        if (filled($config['style'] ?? null)) {
            $pending = $pending->instructions(trim((string) $config['style']));
        }

        $response = $pending->generate($this->mediaProvider($run, 'audio'));
        $mime = $response->mimeType() ?: 'audio/mpeg';
        $file = FilePayload::make($response->content(), 'speech.'.(str_contains($mime, 'wav') ? 'wav' : (str_contains($mime, 'ogg') ? 'ogg' : 'mp3')), $mime);

        return ['file' => $file, 'size' => $file['size']];
    }
}
