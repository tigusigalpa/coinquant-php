<?php

declare(strict_types=1);

namespace CoinQuant\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array health()
 * @method static array listChats(array $options = [])
 * @method static array createChat(array $data)
 * @method static array getChat(string $chatId)
 * @method static array updateChat(string $chatId, array $data)
 * @method static array deleteChat(string $chatId)
 * @method static array listMessages(string $chatId, array $options = [])
 * @method static array appendMessage(string $chatId, array $data)
 * @method static \Generator streamChatMessage(string $chatId, string $content, array $options = [])
 * @method static \Generator streamPrompt(string $message, ?string $chatId = null, array $options = [])
 * @method static \CoinQuant\Streaming\StreamResult prompt(string $message, ?string $chatId = null, array $options = [])
 * @method static array listStrategies(array $options = [])
 * @method static array createStrategy(array $data)
 * @method static array finalizeChat(string $chatId, ?string $name = null, ?string $description = null)
 * @method static array getStrategy(string $strategyId)
 * @method static array updateStrategy(string $strategyId, array $data)
 * @method static array listStrategyVersions(string $strategyId, array $options = [])
 * @method static array getStrategyVersion(string $strategyId, string $versionId)
 * @method static array updateStrategyVersion(string $strategyId, string $versionId, array $data)
 * @method static array listBacktests(array $options = [])
 * @method static array createBacktest(string $strategyVersionId)
 * @method static array getBacktest(string $backtestId)
 * @method static array getBacktestResults(string $backtestId)
 * @method static string getBacktestSummaryCsv(string $backtestId)
 * @method static string getBacktestTradesCsv(string $backtestId)
 * @method static array compareBacktests(array $backtestIds)
 * @method static array duplicateBacktest(string $backtestId)
 * @method static array createBacktestAndWait(string $strategyVersionId, int $timeoutSeconds = 900, int $pollIntervalSeconds = 5)
 * @method static array listReports(array $options = [])
 * @method static array getReport(string $reportId)
 * @method static array listTemplates(array $options = [])
 * @method static array getTemplate(string $templateId)
 * @method static array getCredits()
 * @method static array getCreditUsage(array $options = [])
 * @method static array listCreditTransactions(array $options = [])
 * @method static array estimateTickCredits(int $dataDays, int $timeframeMinutes)
 * @method static array listLeaderboards(array $options = [])
 * @method static array listCommunityBacktests(array $options = [])
 * @method static array getCommunityBacktest(string $backtestId, string $include = '')
 * @method static array getCommunityMe(string $include = '')
 * @method static array listCommunityActivities(array $options = [])
 *
 * @see \CoinQuant\CoinQuantClient
 */
class CoinQuant extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'coinquant';
    }
}
