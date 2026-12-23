<?php
declare(strict_types=1);

/**
 * Offline checks, no network and no test framework: run the script, it
 * exits non-zero on the first failed assertion.
 *
 *   php tests/OfflineTest.php
 */

require __DIR__ . '/../src/TimotheiaClient.php';

use Timotheia\ApiException;
use Timotheia\TimotheiaClient;

$checks = 0;

function check(bool $condition, string $label): void
{
    global $checks;
    $checks++;
    if (!$condition) {
        fwrite(STDERR, 'FAILED: ' . $label . PHP_EOL);
        exit(1);
    }
}

function throwsInvalidArgument(callable $fn): bool
{
    try {
        $fn();
        return false;
    } catch (InvalidArgumentException $expected) {
        return true;
    }
}

// Units rule: whole-units strings only.
check(TimotheiaClient::validateWholeUnits('25') === '25', 'whole amount ok');
check(TimotheiaClient::validateWholeUnits('0.01') === '0.01', 'fractional amount ok');
check(throwsInvalidArgument(static function () {
    TimotheiaClient::validateWholeUnits('1e6');
}), 'exponent amount rejected');
check(throwsInvalidArgument(static function () {
    TimotheiaClient::validateWholeUnits('-5');
}), 'negative amount rejected');
check(throwsInvalidArgument(static function () {
    TimotheiaClient::validateWholeUnits('');
}), 'empty amount rejected');
check(throwsInvalidArgument(static function () {
    TimotheiaClient::validateWholeUnits('1,000');
}), 'separator amount rejected');

// Address shape.
check(TimotheiaClient::isEvmAddress('0x09B8a527BB6a9F1bee5f5334ACD849011e9067BF'), 'evm address ok');
check(!TimotheiaClient::isEvmAddress('0x1234'), 'short address rejected');

// Query encoding: spaces and reserved characters cannot break out.
$qs = TimotheiaClient::queryString(['need' => 'pay 0xB 5 USDC, 0xC confirms', 'chain' => 'base']);
check($qs === '?need=pay%200xB%205%20USDC%2C%200xC%20confirms&chain=base', 'query encoded: ' . $qs);
check(TimotheiaClient::queryString([]) === '', 'empty query');
check(TimotheiaClient::queryString(['a' => null]) === '', 'null query value skipped');

// Error shape: {error:{code,message,retryable}} and {error:"text"}.
$e1 = ApiException::fromResponse(422, json_decode(
    '{"error":{"code":"template_not_supported","message":"not on solana","retryable":false}}',
    true
), 'raw');
check($e1->status === 422 && $e1->code === 'template_not_supported' && $e1->retryable === false,
    'structured error parsed');
$e2 = ApiException::fromResponse(409, json_decode('{"error":"in_progress"}', true), 'raw');
check($e2->code === 'in_progress', 'string error parsed');
$e3 = ApiException::fromResponse(503, null, 'down');
check($e3->code === 'http_503' && $e3->retryable === true, 'bare 5xx is retryable');

// Request building through the transport seam: method, URL, JSON body.
$captured = [];
$transport = static function (string $method, string $url, ?string $body) use (&$captured): array {
    $captured[] = [$method, $url, $body];
    return [200, '{"wouldCreate":true,"simulated":{},"big":123456789012345678901234567890}'];
};
$client = new TimotheiaClient('base', 'https://api.timotheia.com', $transport);

$plan = $client->planTemplate('arbiter_escrow', [
    'chain' => 'base',
    'payer' => '0x1111111111111111111111111111111111111111',
    'payee' => '0x2222222222222222222222222222222222222222',
    'amount' => '25',
]);
check($plan['wouldCreate'] === true, 'plan answer decoded');
check($plan['big'] === '123456789012345678901234567890', 'bigint preserved as string');
[$method, $url, $body] = $captured[0];
check($method === 'POST' && $url === 'https://api.timotheia.com/api/v1/templates', 'plan URL');
$sent = json_decode((string) $body, true);
check($sent['template'] === 'arbiter_escrow' && $sent['dryRun'] === true, 'dryRun forced on');
check($sent['amount'] === '25', 'amount stays a whole-units string');

$client->resolve('pay 0xB 5 USDC, 0xC confirms, I can object 24h');
check($captured[1][0] === 'GET'
    && strpos($captured[1][1], '/api/v1/resolve?need=pay%200xB%205%20USDC') === 0 + strlen('https://api.timotheia.com'),
    'resolve URL encoded: ' . $captured[1][1]);
check(strpos($captured[1][1], '&chain=base') !== false, 'resolve carries chain');

$client->preview('0x09B8a527BB6a9F1bee5f5334ACD849011e9067BF', '0xdeadbeef');
check(strpos($captured[2][1], '/api/v1/preview?chain=base&to=0x09B8') !== false, 'preview URL');
check(strpos($captured[2][1], '&data=0xdeadbeef') !== false, 'preview calldata');

$client->readDeal('deal/42');
check(strpos($captured[3][1], '/api/v1/agreements/deal%2F42?chain=base') !== false,
    'deal id path-encoded: ' . $captured[3][1]);

$client->planSettle(['payer' => '0x1111111111111111111111111111111111111111']);
$sentSettle = json_decode((string) $captured[4][2], true);
check($sentSettle['chain'] === 'base' && $sentSettle['dryRun'] === true, 'settle plan defaults chain + dryRun');

$client->bridgePlan('0x1111111111111111111111111111111111111111', 'base', '10');
$sentBridge = json_decode((string) $captured[5][2], true);
check($sentBridge['amount'] === '10' && !isset($sentBridge['seller']), 'bridge plan body');
check(throwsInvalidArgument(static function () use ($client) {
    $client->bridgePlan('0x1111111111111111111111111111111111111111', 'base', '1e6');
}), 'bridge amount validated before sending');

// Non-2xx through the seam throws ApiException with fields preserved.
$failing = new TimotheiaClient('solana', 'https://api.timotheia.com', static function (): array {
    return [422, '{"error":{"code":"template_not_supported","message":"not on solana","retryable":false}}'];
});
try {
    $failing->planTemplate('price_trigger', ['chain' => 'solana']);
    check(false, 'non-2xx throws');
} catch (ApiException $e) {
    check($e->status === 422 && $e->code === 'template_not_supported', 'non-2xx throws ApiException');
}

echo 'OfflineTest: ' . $checks . ' checks passed' . PHP_EOL;
