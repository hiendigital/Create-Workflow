<?php

namespace App\Services\AI;

use App\Exceptions\WorkflowGenerationException;
use Illuminate\Support\Facades\Http;

class AnthropicProvider extends AbstractAIProvider
{
    protected function complete(string $systemPrompt, string $userPrompt): string
    {
        $apiKey = (string) config('services.anthropic.key');
        if ($apiKey === '') {
            throw new WorkflowGenerationException('Anthropic API key is not configured.');
        }

        $response = Http::timeout(120)
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => config('services.anthropic.model'),
                'max_tokens' => 8000,
                'system' => $systemPrompt,
                'messages' => [
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if ($response->failed()) {
            throw new WorkflowGenerationException('Anthropic API request failed: ' . $response->status());
        }

        // content is an array of blocks; collect text from text blocks.
        $text = collect($response->json('content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        if ($text === '') {
            throw new WorkflowGenerationException('Anthropic API returned an empty response.');
        }

        return $text;
    }
}
