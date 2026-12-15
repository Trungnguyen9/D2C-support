<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenRouterClient
{
    public function chat(array $messages, array $tools = [], float $temperature = 0.3): array
    {
        $apiKey = (string) config('ai.openrouter.api_key');
        if ($apiKey === '' && ! app()->runningUnitTests()) {
            throw new RuntimeException('OPENROUTER_API_KEY is not configured.');
        }

        $baseUrl = (string) config('ai.openrouter.base_url', 'https://openrouter.ai/api/v1');
        $model = (string) config('ai.openrouter.model', 'openai/gpt-4o-mini');
        $timeout = (int) config('ai.openrouter.timeout', 60);
        $supportsTools = (bool) config('ai.openrouter.supports_tools', true);

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
        ];

        if ($supportsTools && $tools !== []) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = 'auto';
        }

        $response = Http::baseUrl($baseUrl)
            ->timeout($timeout)
            ->retry(2, 300, throw: false)
            ->withHeaders([
                'Authorization' => 'Bearer ' . ($apiKey ?: 'test-key'),
                'HTTP-Referer' => (string) config('ai.openrouter.app_url', 'http://localhost'),
                'X-Title' => (string) config('ai.openrouter.app_name', 'D2C AI Support'),
            ])
            ->post('/chat/completions', $payload);

        if ($response->failed()) {
            throw new RuntimeException('OpenRouter API error: HTTP ' . $response->status());
        }

        $json = $response->json();
        if (! is_array($json) || empty($json['choices'][0]['message'])) {
            throw new RuntimeException('Invalid OpenRouter response structure.');
        }

        return $json;
    }
}

