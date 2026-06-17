<?php

namespace App\Services\AI;

use App\Exceptions\WorkflowGenerationException;
use Illuminate\Support\Facades\Http;

class OpenAIProvider extends AbstractAIProvider
{
    protected function complete(string $systemPrompt, string $userPrompt): string
    {
        $apiKey = (string) config('services.openai.key');
        if ($apiKey === '') {
            throw new WorkflowGenerationException('OpenAI API key is not configured.');
        }

        $response = Http::timeout(120)
            ->withToken($apiKey)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => config('services.openai.model'),
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if ($response->failed()) {
            throw new WorkflowGenerationException('OpenAI API request failed: ' . $response->status());
        }

        $text = (string) $response->json('choices.0.message.content', '');

        if ($text === '') {
            throw new WorkflowGenerationException('OpenAI API returned an empty response.');
        }

        return $text;
    }
}
