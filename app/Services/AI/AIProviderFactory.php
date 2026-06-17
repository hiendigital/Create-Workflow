<?php

namespace App\Services\AI;

use InvalidArgumentException;

class AIProviderFactory
{
    public function make(?string $provider = null): AIProvider
    {
        $provider ??= (string) config('services.ai.provider', 'anthropic');

        return match (strtolower($provider)) {
            'anthropic' => new AnthropicProvider(),
            'openai' => new OpenAIProvider(),
            default => throw new InvalidArgumentException("Unsupported AI provider: {$provider}"),
        };
    }
}
