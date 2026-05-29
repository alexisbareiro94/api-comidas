<?php

use App\Services\LlmService;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    // Reset configuration before each test to guarantee isolated states
    config([
        'services.llm.provider' => 'gemini',
        'services.llm.gemini.key' => 'fake-gemini-key',
        'services.llm.gemini.url' => 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent',
        'services.llm.deepseek.key' => 'fake-deepseek-key',
        'services.llm.deepseek.url' => 'https://api.deepseek.com',
    ]);
});

test('it returns empty string if active provider api key is missing', function () {
    config(['services.llm.gemini.key' => '']);

    $service = new LlmService;
    $result = $service->text('Hello');

    expect($result)->toBe('');
});

test('it can perform text completions using Google Gemini', function () {
    $expectedText = 'This is a response from Gemini.';

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $expectedText],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $service = new LlmService;
    $result = $service->text('Give me sports advice.');

    expect($result)->toBe($expectedText);

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'generativelanguage.googleapis.com')
            && str_contains($request->body(), 'Give me sports advice.');
    });
});

test('it can perform text completions using DeepSeek', function () {
    config(['services.llm.provider' => 'deepseek']);
    $expectedText = 'This is a response from DeepSeek.';

    Http::fake([
        'api.deepseek.com/*' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'role' => 'assistant',
                        'content' => $expectedText,
                    ],
                ],
            ],
        ], 200),
    ]);

    $service = new LlmService;
    $result = $service->text('Give me sports advice.');

    expect($result)->toBe($expectedText);

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'api.deepseek.com')
            && $request->header('Authorization')[0] === 'Bearer fake-deepseek-key'
            && str_contains($request->body(), 'Give me sports advice.');
    });
});

test('it can perform structured JSON completions using Google Gemini', function () {
    $schema = [
        'type' => 'OBJECT',
        'properties' => [
            'value' => ['type' => 'INTEGER'],
        ],
        'required' => ['value'],
    ];

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => '{"value": 42}'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $service = new LlmService;
    $result = $service->json('Give me the answer.', $schema);

    expect($result)->toBeArray()
        ->and($result['value'])->toBe(42);

    Http::assertSent(function ($request) {
        $body = json_decode($request->body(), true);

        return str_contains($request->url(), 'generativelanguage.googleapis.com')
            && isset($body['generationConfig']['responseSchema'])
            && $body['generationConfig']['responseMimeType'] === 'application/json';
    });
});

test('it can perform structured JSON completions using DeepSeek', function () {
    config(['services.llm.provider' => 'deepseek']);
    $schema = [
        'type' => 'OBJECT',
        'properties' => [
            'value' => ['type' => 'INTEGER'],
        ],
        'required' => ['value'],
    ];

    Http::fake([
        'api.deepseek.com/*' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'role' => 'assistant',
                        'content' => '{"value": 100}',
                    ],
                ],
            ],
        ], 200),
    ]);

    $service = new LlmService;
    $result = $service->json('Give me the answer.', $schema);

    expect($result)->toBeArray()
        ->and($result['value'])->toBe(100);

    Http::assertSent(function ($request) {
        $body = json_decode($request->body(), true);

        return str_contains($request->url(), 'api.deepseek.com')
            && isset($body['response_format'])
            && $body['response_format']['type'] === 'json_object'
            && str_contains($body['messages'][1]['content'], 'JSON');
    });
});

test('it gracefully handles failures by returning fallback structures', function () {
    // 1. Text completion failure (Gemini)
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response('Server Error', 500),
    ]);

    $service = new LlmService;
    $resultText = $service->text('Prompt');
    expect($resultText)->toBe('');

    // 2. JSON completion failure (DeepSeek)
    config(['services.llm.provider' => 'deepseek']);
    Http::fake([
        'api.deepseek.com/*' => Http::response([
            'error' => [
                'code' => 429,
                'message' => 'Quota Exceeded',
            ],
        ], 429),
    ]);

    $resultJson = $service->json('Prompt', []);
    expect($resultJson)->toBeArray()->toBeEmpty();
});
