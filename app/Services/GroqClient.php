<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GroqClient
{
    /** Sends a prompt and returns decoded JSON. Tries each configured model until one works. */
    public function json(string $system, string $user, int $maxTokens = 2000): array
    {
        $key = config('services.groq.key');
        if (! $key) {
            throw new RuntimeException('AI is not configured on the server.');
        }

        $models = config('services.groq.models');
        shuffle($models); // spreads load across models when many students finish together

        $last = null;
        foreach ($models as $model) {
            try {
                return $this->request($key, $model, $system, $user, $maxTokens);
            } catch (RuntimeException $e) {
                $last = $e;
            }
        }

        throw $last ?? new RuntimeException('No AI model is configured.');
    }

    private function request(string $key, string $model, string $system, string $user, int $maxTokens): array
    {
        $payload = [
            'model'           => $model,
            'messages'        => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'temperature'     => 0.1,
            'max_tokens'      => $maxTokens,
            'response_format' => ['type' => 'json_object'],
        ];

        if (str_starts_with($model, 'openai/gpt-oss')) {
            $payload['reasoning_effort'] = 'low';
        }

        try {
            $response = Http::withToken($key)->acceptJson()->timeout(60)
                ->post(config('services.groq.url'), $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Could not reach the AI service.');
        }

        if ($response->status() === 429) {
            throw new RuntimeException('The AI is busy (rate limit).');
        }

        if ($response->failed()) {
            Log::warning('Groq request failed', ['model' => $model, 'status' => $response->status(), 'body' => $response->body()]);
            throw new RuntimeException('The AI service returned an error.');
        }

        $content = (string) $response->json('choices.0.message.content');
        $start = strpos($content, '{');
        $end = strrpos($content, '}');
        $data = ($start !== false && $end !== false)
            ? json_decode(substr($content, $start, $end - $start + 1), true)
            : null;

        if (! is_array($data)) {
            throw new RuntimeException('The AI reply was not valid JSON.');
        }

        return $data;
    }
}