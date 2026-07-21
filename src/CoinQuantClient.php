<?php

declare(strict_types=1);

namespace CoinQuant;

use CoinQuant\Exceptions\CoinQuantException;
use CoinQuant\Streaming\StreamEvent;
use CoinQuant\Streaming\StreamReader;
use CoinQuant\Streaming\StreamResult;
use Generator;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\RequestException;

class CoinQuantClient
{
    private GuzzleClient $http;
    private StreamReader $streamReader;
    private string $baseUrl;

    public function __construct(string $token, ?GuzzleClient $http = null, string $baseUrl = 'https://api.coinquant.ai')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->http = $http ?? new GuzzleClient([
            'timeout' => 30.0,
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
            ],
        ]);
        $this->streamReader = new StreamReader($this->http, $this->baseUrl, $token);
    }

    /**
     * Set a custom Guzzle client.
     */
    public function setHttpClient(GuzzleClient $http): self
    {
        $this->http = $http;
        return $this;
    }

    /**
     * Perform an HTTP request and return the 'data' key.
     */
    private function request(string $method, string $path, array $body = [], array $query = []): array
    {
        $url = $this->baseUrl . $path;
        $options = [];
        if ($method !== 'GET' && !empty($body)) {
            $options['json'] = $body;
        }
        if (!empty($query)) {
            $options['query'] = $query;
        }
        try {
            $response = $this->http->request($method, $url, $options);
            $payload = json_decode((string) $response->getBody(), true);
            if (!is_array($payload) || !isset($payload['data'])) {
                throw new CoinQuantException('Invalid API response', $response->getStatusCode(), null, null, $response);
            }
            return $payload['data'];
        } catch (RequestException $e) {
            $response = $e->getResponse();
            if ($response !== null) {
                throw CoinQuantException::fromResponse($response, (string) $response->getBody());
            }
            throw new CoinQuantException($e->getMessage(), 0, null, null, null, $e);
        }
    }

    private function get(string $path, array $query = []): array
    {
        return $this->request('GET', $path, [], $query);
    }

    private function post(string $path, array $body = []): array
    {
        return $this->request('POST', $path, $body);
    }

    private function patch(string $path, array $body = []): array
    {
        return $this->request('PATCH', $path, $body);
    }

    private function delete(string $path): array
    {
        return $this->request('DELETE', $path);
    }

    // ========================= Health =========================

    public function health(): array
    {
        $response = $this->http->get($this->baseUrl . '/health');
        $data = json_decode((string) $response->getBody(), true);
        return is_array($data) ? $data : [];
    }

    // ========================= Chats =========================

    public function listChats(array $options = []): array
    {
        return $this->get('/v1/chats', $options);
    }

    public function createChat(array $data): array
    {
        return $this->post('/v1/chats', $data);
    }

    public function getChat(string $chatId): array
    {
        return $this->get('/v1/chats/' . $chatId);
    }

    public function updateChat(string $chatId, array $data): array
    {
        return $this->patch('/v1/chats/' . $chatId, $data);
    }

    public function deleteChat(string $chatId): array
    {
        return $this->delete('/v1/chats/' . $chatId);
    }

    public function listMessages(string $chatId, array $options = []): array
    {
        return $this->get('/v1/chats/' . $chatId . '/messages', $options);
    }

    public function appendMessage(string $chatId, array $data): array
    {
        return $this->post('/v1/chats/' . $chatId . '/messages', $data);
    }

    /**
     * Stream a chat message. Yields StreamEvent objects.
     *
     * @return Generator<StreamEvent>
     */
    public function streamChatMessage(string $chatId, string $content, array $options = []): Generator
    {
        return $this->streamReader->streamChatMessage($chatId, $content, $options);
    }

    /**
     * Stream a prompt. Yields StreamEvent objects.
     *
     * @return Generator<StreamEvent>
     */
    public function streamPrompt(string $message, ?string $chatId = null, array $options = []): Generator
    {
        return $this->streamReader->streamPrompt($message, $chatId, $options);
    }

    /**
     * Aggregate a streaming prompt into a StreamResult.
     */
    public function prompt(string $message, ?string $chatId = null, array $options = []): StreamResult
    {
        return $this->streamReader->aggregate($this->streamPrompt($message, $chatId, $options));
    }

    // ========================= Strategies =========================

    public function listStrategies(array $options = []): array
    {
        return $this->get('/v1/strategies', $options);
    }

    public function createStrategy(array $data): array
    {
        return $this->post('/v1/strategies', $data);
    }

    /**
     * Materialize a schema-only chat into a backtestable strategy.
     */
    public function finalizeChat(string $chatId, ?string $name = null, ?string $description = null): array
    {
        $data = ['chat_id' => $chatId];
        if ($name !== null) {
            $data['name'] = $name;
        }
        if ($description !== null) {
            $data['description'] = $description;
        }
        return $this->createStrategy($data);
    }

    public function getStrategy(string $strategyId): array
    {
        return $this->get('/v1/strategies/' . $strategyId);
    }

    public function updateStrategy(string $strategyId, array $data): array
    {
        return $this->patch('/v1/strategies/' . $strategyId, $data);
    }

    public function listStrategyVersions(string $strategyId, array $options = []): array
    {
        return $this->get('/v1/strategies/' . $strategyId . '/versions', $options);
    }

    public function getStrategyVersion(string $strategyId, string $versionId): array
    {
        return $this->get('/v1/strategies/' . $strategyId . '/versions/' . $versionId);
    }

    public function updateStrategyVersion(string $strategyId, string $versionId, array $data): array
    {
        return $this->patch('/v1/strategies/' . $strategyId . '/versions/' . $versionId, $data);
    }

    // ========================= Backtests =========================

    public function listBacktests(array $options = []): array
    {
        return $this->get('/v1/backtests', $options);
    }

    public function createBacktest(string $strategyVersionId): array
    {
        return $this->post('/v1/backtests', ['strategy_version_id' => $strategyVersionId]);
    }

    public function getBacktest(string $backtestId): array
    {
        return $this->get('/v1/backtests/' . $backtestId);
    }

    public function getBacktestResults(string $backtestId): array
    {
        return $this->get('/v1/backtests/' . $backtestId . '/results');
    }

    public function getBacktestSummaryCsv(string $backtestId): string
    {
        $response = $this->http->get($this->baseUrl . '/v1/backtests/' . $backtestId . '/exports/summary.csv');
        return (string) $response->getBody();
    }

    public function getBacktestTradesCsv(string $backtestId): string
    {
        $response = $this->http->get($this->baseUrl . '/v1/backtests/' . $backtestId . '/exports/trades.csv');
        return (string) $response->getBody();
    }

    public function compareBacktests(array $backtestIds): array
    {
        return $this->post('/v1/backtests/compare', ['backtest_ids' => $backtestIds]);
    }

    public function duplicateBacktest(string $backtestId): array
    {
        return $this->post('/v1/backtests/' . $backtestId . '/duplicate', []);
    }

    /**
     * Create a backtest and poll until terminal status.
     */
    public function createBacktestAndWait(
        string $strategyVersionId,
        int $timeoutSeconds = 900,
        int $pollIntervalSeconds = 5
    ): array {
        $backtest = $this->createBacktest($strategyVersionId);
        $backtestId = $backtest['backtest_id'];
        $start = time();
        while ((time() - $start) < $timeoutSeconds) {
            $detail = $this->getBacktest($backtestId);
            $status = $detail['status'];
            if (in_array($status, ['completed', 'failed', 'cancelled', 'error', 'timeout'], true)) {
                $result = [
                    'detail' => $detail,
                    'results' => null,
                    'summary_csv' => null,
                    'trades_csv' => null,
                ];
                if ($status === 'completed') {
                    $result['results'] = $this->getBacktestResults($backtestId);
                    try {
                        $result['summary_csv'] = $this->getBacktestSummaryCsv($backtestId);
                    } catch (CoinQuantException $e) {
                        // export may be unavailable
                    }
                    try {
                        $result['trades_csv'] = $this->getBacktestTradesCsv($backtestId);
                    } catch (CoinQuantException $e) {
                        // export may be unavailable
                    }
                }
                return $result;
            }
            sleep($pollIntervalSeconds);
        }
        throw new CoinQuantException("Backtest polling timed out after {$timeoutSeconds} seconds", 408, null, 'timeout');
    }

    // ========================= Reports =========================

    public function listReports(array $options = []): array
    {
        return $this->get('/v1/reports', $options);
    }

    public function getReport(string $reportId): array
    {
        return $this->get('/v1/reports/' . $reportId);
    }

    // ========================= Templates =========================

    public function listTemplates(array $options = []): array
    {
        return $this->get('/v1/templates', $options);
    }

    public function getTemplate(string $templateId): array
    {
        return $this->get('/v1/templates/' . $templateId);
    }

    // ========================= Credits =========================

    public function getCredits(): array
    {
        return $this->get('/v1/credits');
    }

    public function getCreditUsage(array $options = []): array
    {
        return $this->get('/v1/credits/usage', $options);
    }

    public function listCreditTransactions(array $options = []): array
    {
        return $this->get('/v1/credits/transactions', $options);
    }

    public function estimateTickCredits(int $dataDays, int $timeframeMinutes): array
    {
        if ($dataDays <= 0 || $timeframeMinutes <= 0) {
            throw new CoinQuantException('data_days and timeframe_minutes must be positive', 422);
        }
        return $this->get('/v1/credits/estimates/tick', [
            'data_days' => $dataDays,
            'timeframe_minutes' => $timeframeMinutes,
        ]);
    }

    // ========================= Community =========================

    public function listLeaderboards(array $options = []): array
    {
        return $this->get('/v1/community/leaderboards', $options);
    }

    public function listCommunityBacktests(array $options = []): array
    {
        return $this->get('/v1/community/backtests', $options);
    }

    public function getCommunityBacktest(string $backtestId, string $include = ''): array
    {
        $query = $include !== '' ? ['include' => $include] : [];
        return $this->get('/v1/community/backtests/' . $backtestId, $query);
    }

    public function getCommunityMe(string $include = ''): array
    {
        $query = $include !== '' ? ['include' => $include] : [];
        return $this->get('/v1/community/me', $query);
    }

    public function listCommunityActivities(array $options = []): array
    {
        return $this->get('/v1/community/me/activities', $options);
    }
}
