<?php

declare(strict_types=1);

namespace CoinQuant\Streaming;

class StreamEvent
{
    public const TYPE_ERROR = 'error';
    public const TYPE_STRATEGY = 'strategy';
    public const TYPE_REPORT = 'report';
    public const TYPE_CHAT = 'chat';
    public const TYPE_UNKNOWN = 'unknown';

    public string $event = '';
    public string $type = self::TYPE_UNKNOWN;
    public ?string $requestId = null;
    public ?string $chatId = null;
    public ?string $strategyId = null;
    public ?string $strategyVersionId = null;
    public ?string $reportId = null;
    public ?array $schema = null;
    public string $text = '';
    public ?string $errorCode = null;
    public ?string $errorMessage = null;
    public array $data = [];

    public function __construct(array $raw = [])
    {
        $this->event = $raw['event'] ?? '';
        $this->data = $raw['data'] ?? [];
        $this->hydrate();
    }

    private function hydrate(): void
    {
        $data = $this->data;
        $this->requestId = $data['request_id'] ?? null;
        $this->chatId = $data['chat_id'] ?? null;
        $this->strategyId = $data['strategy_id'] ?? null;
        $this->strategyVersionId = $data['strategy_version_id'] ?? null;
        $this->reportId = $data['report_id'] ?? null;
        $this->schema = $data['schema'] ?? null;

        switch ($this->event) {
            case 'chunk':
                $this->text = $data['text'] ?? '';
                $this->type = self::TYPE_CHAT;
                break;
            case 'report_block':
            case 'report':
                $this->type = self::TYPE_REPORT;
                break;
            case 'result':
                if (!empty($this->strategyId) || !empty($this->strategyVersionId) || !empty($this->schema)) {
                    $this->type = self::TYPE_STRATEGY;
                }
                break;
            case 'error':
                $this->errorCode = $data['code'] ?? null;
                $this->errorMessage = $data['message'] ?? null;
                $this->type = self::TYPE_ERROR;
                break;
        }
    }

    public function toArray(): array
    {
        return [
            'event' => $this->event,
            'type' => $this->type,
            'request_id' => $this->requestId,
            'chat_id' => $this->chatId,
            'strategy_id' => $this->strategyId,
            'strategy_version_id' => $this->strategyVersionId,
            'report_id' => $this->reportId,
            'schema' => $this->schema,
            'text' => $this->text,
            'error_code' => $this->errorCode,
            'error_message' => $this->errorMessage,
            'data' => $this->data,
        ];
    }
}
