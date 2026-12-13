<?php

namespace App\Integrations\OpenAi;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * A thin wrapper around OpenAI's Responses API. The key comes from
 * config/services.php. Rate limits and server errors are retried.
 */
class OpenAiClient
{
    private const string Endpoint = 'https://api.openai.com/v1/responses';

    /**
     * Whether an API key is set.
     */
    public static function hasKey(): bool
    {
        $apiKey = config('services.openai.api_key');

        return is_string($apiKey) && $apiKey !== '';
    }

    /**
     * Send a request and wait for the whole reply. OpenAI is always told not
     * to keep it (store: false).
     *
     * @param  array<string, mixed>  $request
     * @return array<string, mixed>
     */
    public function respond(array $request, int $timeoutSeconds, string $purpose): array
    {
        if (! self::hasKey()) {
            throw new RuntimeException("OPENAI_API_KEY is not set, so {$purpose}.");
        }

        $reply = Http::withToken((string) config('services.openai.api_key'))
            ->acceptJson()
            ->connectTimeout(15)
            ->timeout($timeoutSeconds)
            ->retry(3, 2_000, fn (Throwable $exception): bool => $exception instanceof RequestException
                && ($exception->response->status() === 429 || $exception->response->serverError()))
            ->post(self::Endpoint, [...$request, 'store' => false])
            ->json();

        if (! is_array($reply)) {
            throw new RuntimeException('OpenAI returned an unexpected reply.');
        }

        /** @var array<string, mixed> $reply */
        return $reply;
    }

    /**
     * The text of the reply's messages, and whether the model refused.
     * Reasoning items are skipped.
     *
     * @param  array<string, mixed>  $reply
     * @return array{text: string, refused: bool}
     */
    public static function output(array $reply): array
    {
        $text = '';
        $refused = false;

        foreach ((array) ($reply['output'] ?? []) as $item) {
            if (! is_array($item) || ($item['type'] ?? null) !== 'message') {
                continue;
            }

            foreach ((array) ($item['content'] ?? []) as $part) {
                if (! is_array($part)) {
                    continue;
                }

                if (($part['type'] ?? null) === 'refusal') {
                    $refused = true;
                }

                if (($part['type'] ?? null) === 'output_text' && is_string($part['text'] ?? null)) {
                    $text .= $part['text'];
                }
            }
        }

        return ['text' => $text, 'refused' => $refused];
    }
}
