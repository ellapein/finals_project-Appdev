<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Thin wrapper around an optional hosted language model (Gemini or Claude).
 * Every method fails soft: on any problem it returns null so the caller can fall back to local analysis.
 */
class LlmClient
{
    public function driver(): string
    {
        return (string) config('peerapirEval.ai.driver', 'local');
    }

    public function enabled(): bool
    {
        return match ($this->driver()) {
            'gemini' => filled(config('peerapirEval.ai.gemini.key')),
            'anthropic' => filled(config('peerapirEval.ai.anthropic.key')),
            default => false,
        };
    }

    /** Ask the model for a JSON object. Returns the decoded array or null. */
    public function json(string $system, string $user): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        try {
            $text = $this->driver() === 'gemini' ? $this->gemini($system, $user) : $this->anthropic($system, $user);

            return $text === null ? null : $this->decode($text);
        } catch (Throwable $e) {
            Log::warning('AI assistant call failed, using local analysis: ' . $e->getMessage());

            return null;
        }
    }

    private function gemini(string $system, string $user): ?string
    {
        $model = config('peerapirEval.ai.gemini.model');
        $response = Http::timeout((int) config('peerapirEval.ai.timeout'))
            ->withHeaders(['x-goog-api-key' => config('peerapirEval.ai.gemini.key')])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $user]]]],
                'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0.2],
            ]);

        return $response->successful() ? data_get($response->json(), 'candidates.0.content.parts.0.text') : null;
    }

    private function anthropic(string $system, string $user): ?string
    {
        $response = Http::timeout((int) config('peerapirEval.ai.timeout'))
            ->withHeaders([
                'x-api-key' => config('peerapirEval.ai.anthropic.key'),
                'anthropic-version' => '2023-06-01',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => config('peerapirEval.ai.anthropic.model'),
                'max_tokens' => 700,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $user]],
            ]);

        return $response->successful() ? data_get($response->json(), 'content.0.text') : null;
    }

    private function decode(string $text): ?array
    {
        $text = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($text)));
        $data = json_decode($text, true);

        if (! is_array($data)) {
            $start = strpos($text, '{');
            $end = strrpos($text, '}');
            $data = ($start !== false && $end !== false) ? json_decode(substr($text, $start, $end - $start + 1), true) : null;
        }

        return is_array($data) ? $data : null;
    }
}
