<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LlmService
{
    /**
     * Send a text completion request to the active LLM provider.
     */
    public function text(string $prompt): string
    {
        $provider = config('services.llm.provider', 'gemini');
        $url = config("services.llm.{$provider}.url");
        $key = config("services.llm.{$provider}.key");

        if (empty($key)) {
            Log::warning("LLM API key for provider [{$provider}] is not set.");

            return '';
        }

        try {
            if ($provider === 'deepseek') {
                $response = Http::timeout(60)
                    ->connectTimeout(5)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Bearer '.$key,
                    ])
                    ->post($url.'/chat/completions', [
                        'model' => config('services.llm.deepseek.model', 'deepseek-chat'),
                        'messages' => [
                            ['role' => 'user', 'content' => $prompt],
                        ],
                        'temperature' => 0.5,
                    ]);

                if ($response->failed()) {
                    Log::error('DeepSeek API request failed: '.$response->body());

                    return '';
                }

                $result = $response->json();

                return trim($result['choices'][0]['message']['content'] ?? '');
            }

            // Default: Gemini
            $response = Http::timeout(60)
                ->connectTimeout(5)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                ])
                ->post($url.'?key='.$key, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                ]);

            if ($response->failed()) {
                Log::error('Gemini API request failed: '.$response->body());

                return '';
            }

            $result = $response->json();

            return trim(strip_tags($result['candidates'][0]['content']['parts'][0]['text'] ?? ''));

        } catch (\Exception $e) {
            Log::error("Exception in LlmService text completion for [{$provider}]: ".$e->getMessage());

            return '';
        }
    }

    /**
     * Send a structured JSON completion request to the active LLM provider.
     */
    public function json(string $prompt, array $schema): array
    {
        $provider = config('services.llm.provider', 'gemini');
        $url = config("services.llm.{$provider}.url");
        $key = config("services.llm.{$provider}.key");

        if (empty($key)) {
            Log::warning("LLM API key for JSON provider [{$provider}] is not set.");

            return [];
        }

        try {
            if ($provider === 'deepseek') {
                $instruction = "\n\nCRITICAL: You MUST respond ONLY with a raw JSON object strictly matching this schema:\n".json_encode($schema);

                $response = Http::timeout(60)
                    ->connectTimeout(5)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Bearer '.$key,
                    ])
                    ->post($url.'/chat/completions', [
                        'model' => config('services.llm.deepseek.model', 'deepseek-chat'),
                        'messages' => [
                            ['role' => 'system', 'content' => 'You are a helpful assistant designed to output raw JSON matching a strict schema.'],
                            ['role' => 'user', 'content' => $prompt.$instruction],
                        ],
                        'response_format' => [
                            'type' => 'json_object',
                        ],
                        'temperature' => 0.2,
                    ]);

                if ($response->failed()) {
                    Log::error('DeepSeek JSON API request failed: '.$response->body());

                    return [];
                }

                $result = $response->json();
                $text = trim($result['choices'][0]['message']['content'] ?? '');

                if (empty($text)) {
                    return [];
                }

                return json_decode($text, true) ?: [];
            }

            // Default: Gemini
            $response = Http::timeout(60)
                ->connectTimeout(5)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                ])
                ->post($url.'?key='.$key, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'responseSchema' => $schema,
                    ],
                ]);

            if ($response->failed()) {
                Log::error('Gemini JSON API request failed: '.$response->body());

                return [];
            }

            $result = $response->json();
            $text = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';

            if (empty($text)) {
                return [];
            }

            return json_decode($text, true) ?: [];

        } catch (\Exception $e) {
            Log::error("Exception in LlmService JSON completion for [{$provider}]: ".$e->getMessage());

            return [];
        }
    }
}
