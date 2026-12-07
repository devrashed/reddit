<?php

namespace App\Services\Ai;

use App\Models\AiProviderConfig;

class AiProviderSettings
{
    private ?AiProviderConfig $config = null;

    private bool $resolved = false;

    public function config(): ?AiProviderConfig
    {
        if (! $this->resolved) {
            $this->config = AiProviderConfig::query()->orderBy('id')->first();
            $this->resolved = true;
        }

        return $this->config;
    }

    /**
     * @return array{provider: string, api_type: string, base_url: string, model: string, api_key_configured: bool}
     */
    public function all(): array
    {
        $row = $this->config();

        return [
            'provider' => $row?->provider ?: 'openai_compatible',
            'api_type' => $row?->api_type ?: 'chat_completions',
            'base_url' => $row?->base_url ?: (string) config('deepseek.base_url', 'https://api.deepseek.com'),
            'model' => $row?->model ?: (string) config('deepseek.model', 'deepseek-chat'),
            'api_key_configured' => $this->apiKey() !== '',
        ];
    }

    public function apiKey(): string
    {
        $row = $this->config();

        if ($row !== null && filled($row->api_key)) {
            return trim((string) $row->api_key);
        }

        return trim((string) config('deepseek.api_key'));
    }

    public function baseUrl(): string
    {
        return (string) ($this->all()['base_url'] ?: 'https://api.deepseek.com');
    }

    public function model(): string
    {
        return (string) ($this->all()['model'] ?: 'deepseek-chat');
    }

    public function provider(): string
    {
        return (string) ($this->all()['provider'] ?: 'openai_compatible');
    }

    public function apiType(): string
    {
        return (string) ($this->all()['api_type'] ?: 'chat_completions');
    }

    /**
     * Persist provider settings. A blank API key keeps the currently saved key;
     * when no database key exists, the server environment fallback remains active.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(array $data): void
    {
        $row = $this->config() ?? new AiProviderConfig;

        $apiKey = trim((string) ($data['api_key'] ?? ''));

        if ($apiKey !== '') {
            $row->api_key = $apiKey;
        }

        $row->provider = (string) $data['provider'];
        $row->api_type = (string) $data['api_type'];
        $row->base_url = trim((string) $data['base_url']);
        $row->model = trim((string) $data['model_ids']);
        $row->save();

        $this->config = $row;
        $this->resolved = true;
    }
}
