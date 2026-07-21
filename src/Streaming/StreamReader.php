<?php

declare(strict_types=1);

namespace CoinQuant\Streaming;

use CoinQuant\Exceptions\CoinQuantException;
use Generator;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\RequestException;
use Psr\Http\Message\ResponseInterface;

class StreamReader
{
    private GuzzleClient $http;
    private string $baseUrl;
    private string $token;

    public function __construct(GuzzleClient $http, string $baseUrl, string $token)
    {
        $this->http = $http;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->token = $token;
    }

    /**
     * Send a streaming prompt and yield StreamEvent objects.
     *
     * @return Generator<StreamEvent>
     */
    public function streamPrompt(string $message, ?string $chatId = null, array $options = []): Generator
    {
        $body = array_merge($options, ['message' => $message]);
        if ($chatId !== null) {
            $body['chat_id'] = $chatId;
        }
        return $this->readStream($this->baseUrl . '/v1/prompts/stream', $body);
    }

    /**
     * Stream a chat message and yield StreamEvent objects.
     *
     * @return Generator<StreamEvent>
     */
    public function streamChatMessage(string $chatId, string $content, array $options = []): Generator
    {
        $body = array_merge($options, ['content' => $content]);
        return $this->readStream($this->baseUrl . '/v1/chats/' . $chatId . '/messages:stream', $body);
    }

    /**
     * @return Generator<StreamEvent>
     */
    private function readStream(string $url, array $body): Generator
    {
        $requestId = null;
        try {
            $response = $this->http->post($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->token,
                    'Content-Type' => 'application/json',
                    'Accept' => 'text/event-stream',
                ],
                'json' => $body,
                'stream' => true,
            ]);
            $requestId = $response->getHeaderLine('X-Request-Id') ?: $response->getHeaderLine('X-Request-ID');
            yield from $this->parseEvents($response, $requestId);
        } catch (RequestException $e) {
            $response = $e->getResponse();
            if ($response !== null) {
                throw CoinQuantException::fromResponse($response, (string) $response->getBody());
            }
            throw new CoinQuantException($e->getMessage(), 0, $requestId, null, $response, $e);
        }
    }

    /**
     * @return Generator<StreamEvent>
     */
    private function parseEvents(ResponseInterface $response, ?string $requestId): Generator
    {
        $body = $response->getBody();
        $buffer = '';
        $currentEvent = '';

        while (!$body->eof()) {
            $buffer .= $body->read(1024);
            while (($pos = strpos($buffer, "\n\n")) !== false) {
                $block = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 2);

                $eventName = $currentEvent;
                $data = '';

                foreach (explode("\n", $block) as $line) {
                    $line = rtrim($line, "\r");
                    if (strpos($line, 'event:') === 0) {
                        $eventName = trim(substr($line, 6));
                    } elseif (strpos($line, 'data:') === 0) {
                        $data .= trim(substr($line, 5));
                    }
                }

                $decoded = [];
                if ($data !== '') {
                    if ($eventName === 'chunk') {
                        // "chunk" carries plain text, never JSON — do not attempt to decode it.
                        $decoded = ['text' => $data];
                    } else {
                        $parsed = json_decode($data, true);
                        $decoded = (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) ? $parsed : [];
                    }
                }

                $event = new StreamEvent(['event' => $eventName, 'data' => $decoded]);
                if ($event->requestId === null) {
                    $event->requestId = $requestId;
                }
                yield $event;
                $currentEvent = '';
            }
        }
    }

    /**
     * Aggregate a generator into a StreamResult.
     */
    public function aggregate(Generator $events): StreamResult
    {
        $result = new StreamResult();
        foreach ($events as $event) {
            $result->events[] = $event;
            $this->applyEvent($result, $event);
        }
        $result->type = $this->classify($result);
        return $result;
    }

    private function applyEvent(StreamResult $result, StreamEvent $event): void
    {
        if ($event->event === 'meta') {
            $result->requestId ??= $event->requestId;
            $result->chatId ??= $event->chatId;
        } elseif ($event->event === 'chunk') {
            $result->text .= $event->text;
        } elseif ($event->event === 'result') {
            $result->chatId ??= $event->chatId;
            $result->strategyId ??= $event->strategyId;
            $result->strategyVersionId ??= $event->strategyVersionId;
            $result->reportId ??= $event->reportId;
            if ($event->schema !== null) {
                $result->schema = $event->schema;
            }
        } elseif ($event->event === 'error') {
            $result->error = new CoinQuantException(
                $event->errorMessage ?? 'Stream error',
                0,
                $event->requestId,
                $event->errorCode
            );
        }
    }

    private function classify(StreamResult $result): string
    {
        $sawReportEvent = false;
        foreach ($result->events as $event) {
            if ($event->type === StreamEvent::TYPE_ERROR) {
                return StreamEvent::TYPE_ERROR;
            }
            if ($event->event === 'report_block' || $event->event === 'report') {
                $sawReportEvent = true;
            }
        }
        if ($result->strategyVersionId !== null || $result->strategyId !== null || $result->schema !== null) {
            return StreamEvent::TYPE_STRATEGY;
        }
        if ($result->reportId !== null || $sawReportEvent) {
            return StreamEvent::TYPE_REPORT;
        }
        if ($result->text !== '') {
            return StreamEvent::TYPE_CHAT;
        }
        return StreamEvent::TYPE_UNKNOWN;
    }
}
