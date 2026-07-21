<?php

declare(strict_types=1);

namespace CoinQuant\Streaming;

class StreamResult
{
    public string $type = StreamEvent::TYPE_UNKNOWN;
    public ?string $requestId = null;
    public ?string $chatId = null;
    public ?string $strategyId = null;
    public ?string $strategyVersionId = null;
    public ?string $reportId = null;
    public ?array $schema = null;
    public string $text = '';
    public array $events = [];
    public ?\Throwable $error = null;

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'request_id' => $this->requestId,
            'chat_id' => $this->chatId,
            'strategy_id' => $this->strategyId,
            'strategy_version_id' => $this->strategyVersionId,
            'report_id' => $this->reportId,
            'schema' => $this->schema,
            'text' => $this->text,
            'events' => array_map(static fn(StreamEvent $e) => $e->toArray(), $this->events),
            'error' => $this->error ? $this->error->getMessage() : null,
        ];
    }
}
