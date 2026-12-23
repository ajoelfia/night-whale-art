<?php
declare(strict_types=1);

/**
 * Command-line smoke entry point. Read and plan only: nothing here signs,
 * sends, or moves funds.
 *
 *   php bin/timotheia.php info
 *   php bin/timotheia.php templates
 *   php bin/timotheia.php read <agreementId> [chain]
 *   php bin/timotheia.php plan <plain words...>
 *   php bin/timotheia.php preview <to> <calldataHex> [chain]
 *   php bin/timotheia.php plan-template <template> <payer> <payee> <amount> [chain]
 */

require __DIR__ . '/../src/TimotheiaClient.php';

use Timotheia\ApiException;
use Timotheia\TimotheiaClient;

function printJson($value): void
{
    echo json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
}

$args = array_slice($argv, 1);
if ($args === []) {
    fwrite(STDERR, 'usage: info | templates | read <id> [chain] | plan <words...> | '
        . 'preview <to> <data> [chain] | plan-template <template> <payer> <payee> <amount> [chain]' . PHP_EOL);
    exit(2);
}

$command = $args[0];
$needed = [
    'read' => 2,
    'plan' => 2,
    'preview' => 3,
    'plan-template' => 5,
][$command] ?? 1;
if (count($args) < $needed) {
    fwrite(STDERR, 'missing arguments for: ' . $command . PHP_EOL);
    exit(2);
}

try {
    switch ($command) {
        case 'info':
            printJson((new TimotheiaClient())->info());
            break;
        case 'templates':
            printJson((new TimotheiaClient())->templates());
            break;
        case 'read':
            $chain = $args[2] ?? TimotheiaClient::DEFAULT_CHAIN;
            printJson((new TimotheiaClient($chain))->readDeal($args[1]));
            break;
        case 'plan':
            $need = implode(' ', array_slice($args, 1));
            printJson((new TimotheiaClient())->resolve($need));
            break;
        case 'preview':
            $chain = $args[3] ?? TimotheiaClient::DEFAULT_CHAIN;
            printJson((new TimotheiaClient($chain))->preview($args[1], $args[2]));
            break;
        case 'plan-template':
            $chain = $args[5] ?? TimotheiaClient::DEFAULT_CHAIN;
            printJson((new TimotheiaClient($chain))->planTemplate($args[1], [
                'chain' => $chain,
                'payer' => $args[2],
                'payee' => $args[3],
                'amount' => TimotheiaClient::validateWholeUnits($args[4]),
            ]));
            break;
        default:
            fwrite(STDERR, 'unknown command: ' . $command . PHP_EOL);
            exit(2);
    }
} catch (ApiException $e) {
    fwrite(STDERR, 'API error ' . $e->status . ' ' . $e->code . ': ' . $e->getMessage()
        . ($e->retryable ? ' (retryable)' : '') . PHP_EOL);
    exit(1);
}
