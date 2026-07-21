<?php

declare(strict_types=1);

namespace CoinQuant\Exceptions;

use Exception;
use Psr\Http\Message\ResponseInterface;

class CoinQuantException extends Exception
{
    protected ?string $requestId = null;
    protected ?string $errorCode = null;
    protected ?ResponseInterface $response = null;

    public function __construct(
        string $message = '',
        int $status = 0,
        ?string $requestId = null,
        ?string $errorCode = null,
        ?ResponseInterface $response = null,
        ?Exception $previous = null
    ) {
        parent::__construct($message, $status, $previous);
        $this->requestId = $requestId;
        $this->errorCode = $errorCode;
        $this->response = $response;
    }

    public static function fromResponse(ResponseInterface $response, ?string $body = null): self
    {
        $status = $response->getStatusCode();
        $requestId = $response->getHeaderLine('X-Request-Id') ?: $response->getHeaderLine('X-Request-ID');
        $payload = [];
        if ($body !== null) {
            $decoded = json_decode($body, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $message = "CoinQuant API error {$status}";
        $code = null;
        $errorNode = $payload['error'] ?? null;

        if (is_array($errorNode)) {
            // Standard envelope: {"error": {"code": ..., "message": ..., "request_id": ...}}
            $message = $errorNode['message'] ?? $message;
            $code = $errorNode['code'] ?? null;
            $requestId = $errorNode['request_id'] ?? $requestId;
        } elseif (is_string($errorNode) && $errorNode !== '') {
            $message = $errorNode;
        } elseif (isset($payload['message']) && is_string($payload['message'])) {
            $message = $payload['message'];
            $code = $payload['code'] ?? null;
        }

        return new self((string) $message, $status, $requestId, $code, $response);
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    public function getResponse(): ?ResponseInterface
    {
        return $this->response;
    }

    public function getHttpStatus(): int
    {
        return $this->getCode();
    }
}
