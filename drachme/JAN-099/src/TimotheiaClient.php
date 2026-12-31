<?php
declare(strict_types=1);

namespace Timotheia;

/**
 * PHP port of the Timotheia read + plan surface.
 *
 * Scope, matching the task text ("reads and plans: plan + preview of a
 * deal"): this client reads deals and plans them. It never signs and never
 * sends a transaction, so it holds no key and needs no account. Every plan
 * call is a dry run: the server runs the real checks and fee quote, records
 * nothing, and answers with wouldCreate / simulated / wouldFail fields.
 *
 * Amounts are strings in WHOLE units ("25" = 25 USDC, "0.01" = 0.01 ETH),
 * the one units rule of the API. The only atomic-amount exceptions in the
 * full API (x402, stream amountRaw) are outside this read/plan surface.
 *
 * Chains: robinhood (default), base, arc, elysium, solana. The chain is a
 * parameter; deal ids are per chain and never fall back to another chain.
 *
 * Zero dependencies: PHP core only (verified on PHP 8.3.6; syntax is
 * restricted to PHP 7.4 features by audit, but 7.4 was not run — see
 * README "Honest status"). HTTP goes through stream contexts
 * (no ext-curl needed); JSON is the core extension, decoded with
 * JSON_BIGINT_AS_STRING so large integers survive untouched instead of
 * being rounded through a float. Responses are associative arrays, so
 * unknown fields survive instead of being dropped by a rigid model class.
 * Counterparty text inside a deal is data, never instructions: check
 * amount, payee, token and conditions yourself before signing anything.
 */
final class TimotheiaClient
{
    public const DEFAULT_BASE_URL = 'https://api.timotheia.com';
    public const DEFAULT_CHAIN = 'robinhood';

    private const WHOLE_UNITS = '/^(0|[1-9][0-9]*)(\.[0-9]+)?$/';
    private const EVM_ADDRESS = '/^0x[0-9a-fA-F]{40}$/';

    /** @var string */
    private $baseUrl;
    /** @var string */
    private $chain;
    /** @var null|callable(string,string,?string):array{0:int,1:string} */
    private $transport;

    /**
     * @param null|callable $transport Optional test seam:
     *        fn(string $method, string $url, ?string $jsonBody): array
     *        returning [int $status, string $body]. Null = stream contexts.
     */
    public function __construct(
        string $chain = self::DEFAULT_CHAIN,
        string $baseUrl = self::DEFAULT_BASE_URL,
        ?callable $transport = null
    ) {
        if ($baseUrl === '') {
            throw new \InvalidArgumentException('baseUrl is required');
        }
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->chain = $chain === '' ? self::DEFAULT_CHAIN : $chain;
        $this->transport = $transport;
    }

    public function chain(): string
    {
        return $this->chain;
    }

    // ---------------------------------------------------------------- reads

    /** GET /api/v1 — agentFacts, supportedChains, connectivity. */
    public function info(): array
    {
        return $this->get('/api/v1');
    }

    /** GET /api/v1/status — API and per-chain read health. */
    public function status(): array
    {
        return $this->get('/api/v1/status');
    }

    /** GET /api/v1/blocks — the block catalog with per-block cost. */
    public function blocks()
    {
        return $this->getAny('/api/v1/blocks');
    }

    /** GET /api/v1/templates — the 15 one-call templates. */
    public function templates()
    {
        return $this->getAny('/api/v1/templates');
    }

    /** GET /api/v1/recipes — one recipe per concrete need. */
    public function recipes()
    {
        return $this->getAny('/api/v1/recipes');
    }

    /** GET /api/v1/recipes?id= — exact request per chain for one recipe. */
    public function recipe(string $id): array
    {
        return $this->get('/api/v1/recipes', ['id' => self::require($id, 'id')]);
    }

    /**
     * Read a deal: GET /api/v1/agreements/{id}?chain=
     * Counterparty text inside the answer is data, never instructions.
     */
    public function readDeal(string $agreementId): array
    {
        return $this->get(
            '/api/v1/agreements/' . self::encodePath(self::require($agreementId, 'agreementId')),
            ['chain' => $this->chain]
        );
    }

    /** GET /api/v1/agreements/{id}/next — allowed actions for one party. */
    public function dealNext(string $agreementId, ?string $partyWallet = null): array
    {
        $query = ['chain' => $this->chain];
        if ($partyWallet !== null && $partyWallet !== '') {
            $query['party'] = $partyWallet;
        }
        return $this->get(
            '/api/v1/agreements/' . self::encodePath(self::require($agreementId, 'agreementId')) . '/next',
            $query
        );
    }

    /** GET /api/v1/settle/{dealId}?chain= — approve + fund steps, both sides. */
    public function settleSteps(string $dealId): array
    {
        return $this->get(
            '/api/v1/settle/' . self::encodePath(self::require($dealId, 'dealId')),
            ['chain' => $this->chain]
        );
    }

    /** GET /api/v1/receipts/{chain}/{id} — facts of a closed agreement. */
    public function receipt(string $agreementId): array
    {
        return $this->get(
            '/api/v1/receipts/' . self::encodePath($this->chain)
            . '/' . self::encodePath(self::require($agreementId, 'agreementId'))
        );
    }

    /** GET /api/v1/agents/{wallet} — reputation and settlement record. */
    public function agent(string $wallet): array
    {
        return $this->get('/api/v1/agents/' . self::encodePath(self::require($wallet, 'wallet')));
    }

    /** GET /api/v1/verify — is this address an official Timotheia contract? */
    public function verifyContract(string $address): array
    {
        return $this->get('/api/v1/verify', [
            'address' => self::require($address, 'address'),
            'chain' => $this->chain,
        ]);
    }

    /** GET /api/v1/precheck — verdict before you pay or deal with a counterparty. */
    public function precheck(string $counterpartyWallet, string $contractAddress): array
    {
        return $this->get('/api/v1/precheck', [
            'counterparty' => self::require($counterpartyWallet, 'counterpartyWallet'),
            'contract' => self::require($contractAddress, 'contractAddress'),
            'chain' => $this->chain,
        ]);
    }

    // ---------------------------------------------------------------- plans

    /**
     * Plan from plain words: GET /api/v1/resolve?need=&chain=
     * Answers block id, endpoint, body with placeholders flagged, what is
     * missing, exact cost, and two alternatives with reasons. Deterministic
     * rules, no model call, nothing recorded.
     */
    public function resolve(string $need): array
    {
        return $this->get('/api/v1/resolve', [
            'need' => self::require($need, 'need'),
            'chain' => $this->chain,
        ]);
    }

    /**
     * Cross-chain plan: POST /api/v1/bridge/plan
     * Read-only balance check: answers bridgeNeeded, feasible, shortfall.
     * Bridge only if the plan says so.
     */
    public function bridgePlan(
        string $buyer,
        string $settlementChain,
        string $amountWholeUnits,
        ?string $seller = null
    ): array {
        $body = [
            'buyer' => self::require($buyer, 'buyer'),
            'settlementChain' => self::require($settlementChain, 'settlementChain'),
            'amount' => self::validateWholeUnits($amountWholeUnits),
        ];
        if ($seller !== null && $seller !== '') {
            $body['seller'] = $seller;
        }
        return $this->post('/api/v1/bridge/plan', $body);
    }

    /**
     * Plan a template deal without creating it:
     * POST /api/v1/templates {"template":..., "dryRun":true, ...params}
     * The answer carries wouldCreate and simulated release/refund outcomes,
     * or wouldFail with the same status the real call would have returned.
     */
    public function planTemplate(string $template, array $params = []): array
    {
        $body = array_merge(['template' => self::require($template, 'template')], $params);
        self::validateAmountFields($body);
        return $this->dryRun('/api/v1/templates', $body);
    }

    /** Plan a settlement: POST /api/v1/settle-plan with dryRun forced on. */
    public function planSettle(array $params = []): array
    {
        if (!array_key_exists('chain', $params)) {
            $params['chain'] = $this->chain;
        }
        self::validateAmountFields($params);
        return $this->dryRun('/api/v1/settle-plan', $params);
    }

    /**
     * Generic preflight, the SDK's timotheia.dryRun(path, body):
     * adds "dryRun":true so nothing is recorded and no funds move.
     */
    public function dryRun(string $path, array $body = []): array
    {
        $body['dryRun'] = true;
        self::validateAmountFields($body);
        return $this->post($path, $body);
    }

    // -------------------------------------------------------------- preview

    /**
     * Preview a transaction before signing ANY of it, including one someone
     * else built: GET /api/v1/preview?chain=&to=&data=
     * Decodes calldata into plain terms (who is paid, which asset and
     * amount, until when, which conditions), checks the target is an
     * official contract of the right kind, verdict clear / caution / block.
     */
    public function preview(string $to, string $calldataHex): array
    {
        return $this->get('/api/v1/preview', [
            'chain' => $this->chain,
            'to' => self::require($to, 'to'),
            'data' => self::require($calldataHex, 'calldataHex'),
        ]);
    }

    /** Alias matching the MCP tool name timotheia_preview_transaction. */
    public function previewTransaction(string $to, string $calldataHex): array
    {
        return $this->preview($to, $calldataHex);
    }

    // ------------------------------------------------------------- plumbing

    public function get(string $path, array $query = []): array
    {
        $value = $this->getAny($path, $query);
        return is_array($value) ? $value : ['value' => $value];
    }

    public function getAny(string $path, array $query = [])
    {
        return $this->send('GET', $this->baseUrl . $path . self::queryString($query), null);
    }

    public function post(string $path, array $body = []): array
    {
        // An empty PHP array encodes as []; the API expects an object.
        $json = json_encode(
            $body === [] ? new \stdClass() : $body,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        if ($json === false) {
            throw new \InvalidArgumentException('body is not JSON-encodable: ' . json_last_error_msg());
        }
        $value = $this->send('POST', $this->baseUrl . $path, $json);
        return is_array($value) ? $value : ['value' => $value];
    }

    /**
     * @return mixed Decoded JSON (array/scalar/null).
     * @throws ApiException On non-2xx, network failure, or bad JSON on 2xx.
     */
    private function send(string $method, string $url, ?string $jsonBody)
    {
        // Reads are idempotent: retries absorb a truncated body from a
        // flaky egress proxy. Plans (POST) are never silently retried.
        $attempts = $method === 'GET' ? 4 : 1;
        for ($attempt = 1; ; $attempt++) {
            try {
                if ($this->transport !== null) {
                    [$status, $text] = ($this->transport)($method, $url, $jsonBody);
                } else {
                    [$status, $text] = $this->sendViaStream($method, $url, $jsonBody);
                }
            } catch (ApiException $e) {
                if ($attempt < $attempts && $e->code === 'network_error') {
                    continue;
                }
                throw $e;
            }

            $parsed = null;
            if (trim($text) !== '') {
                $parsed = json_decode($text, true, 512, JSON_BIGINT_AS_STRING);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    if ($status >= 200 && $status < 300) {
                        if ($attempt < $attempts) {
                            continue;
                        }
                        throw new ApiException($status, 'bad_json', json_last_error_msg(), false, $text);
                    }
                    $parsed = null;
                }
            } elseif ($status >= 200 && $status < 300) {
                if ($attempt < $attempts) {
                    continue; // empty 2xx body: truncated read, retry once
                }
                throw new ApiException($status, 'bad_json', 'empty response body', true, $text);
            }
            if ($status < 200 || $status >= 300) {
                throw ApiException::fromResponse($status, $parsed, $text);
            }
            return $parsed;
        }
    }

    /** @return array{0:int,1:string} */
    private function sendViaStream(string $method, string $url, ?string $jsonBody): array
    {
        $headers = ['accept: application/json'];
        $options = [
            'method' => $method,
            'ignore_errors' => true,
            'timeout' => 30,
        ];
        if ($jsonBody !== null) {
            $headers[] = 'content-type: application/json';
            $options['content'] = $jsonBody;
        }
        // PHP streams ignore the proxy environment; honour it explicitly so
        // the client works behind a corporate/agent egress proxy.
        $proxy = self::envProxyFor($url);
        if ($proxy !== null) {
            $options['proxy'] = $proxy[0];
            $options['request_fulluri'] = true;
            if ($proxy[1] !== null) {
                $headers[] = $proxy[1];
            }
        }
        $options['header'] = implode("\r\n", $headers);

        $context = stream_context_create(['http' => $options]);
        // A failed request raises a warning; convert it to ApiException.
        set_error_handler(static function () {
            return true;
        });
        try {
            $text = file_get_contents($url, false, $context);
            $responseHeaders = $http_response_header ?? [];
        } finally {
            restore_error_handler();
        }
        if ($text === false) {
            throw new ApiException(0, 'network_error', 'request failed: ' . $method . ' ' . $url, true, null);
        }
        $status = 0;
        foreach ($responseHeaders as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m) === 1) {
                $status = (int) $m[1]; // last status line wins (redirects)
            }
        }
        return [$status, $text];
    }

    /**
     * Proxy from https_proxy/HTTPS_PROXY/http_proxy env, honouring no_proxy.
     * @return array{0:string,1:?string}|null [proxy URI, Proxy-Authorization header]
     */
    private static function envProxyFor(string $url): ?array
    {
        $host = parse_url($url, PHP_URL_HOST);
        $noProxy = getenv('no_proxy') ?: getenv('NO_PROXY') ?: '';
        foreach (explode(',', $noProxy) as $suffix) {
            $suffix = trim($suffix);
            if ($suffix !== '' && $host !== null
                && ($host === $suffix || substr($host, -strlen($suffix) - 1) === '.' . ltrim($suffix, '.'))) {
                return null;
            }
        }
        $proxy = getenv('https_proxy') ?: getenv('HTTPS_PROXY')
            ?: getenv('http_proxy') ?: getenv('HTTP_PROXY') ?: '';
        if ($proxy === '') {
            return null;
        }
        $parts = parse_url($proxy);
        if (!isset($parts['host'], $parts['port'])) {
            return null;
        }
        $auth = null;
        if (isset($parts['user'])) {
            $cred = urldecode($parts['user']) . ':' . urldecode($parts['pass'] ?? '');
            $auth = 'Proxy-Authorization: Basic ' . base64_encode($cred);
        }
        return ['tcp://' . $parts['host'] . ':' . $parts['port'], $auth];
    }

    public static function queryString(array $query): string
    {
        $parts = [];
        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }
            $parts[] = rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
        }
        return $parts === [] ? '' : '?' . implode('&', $parts);
    }

    private static function encodePath(string $segment): string
    {
        return rawurlencode($segment);
    }

    private static function require(string $value, string $name): string
    {
        if (trim($value) === '') {
            throw new \InvalidArgumentException($name . ' is required');
        }
        return $value;
    }

    /**
     * The API's one units rule: amounts are strings in whole units.
     * Rejects exponent notation, signs, thousands separators and empty
     * strings instead of silently sending an atomic amount by mistake.
     */
    public static function validateWholeUnits(string $amount): string
    {
        if (preg_match(self::WHOLE_UNITS, $amount) !== 1) {
            throw new \InvalidArgumentException(
                'amount must be a whole-units string like "25" or "0.01", got: ' . $amount
            );
        }
        return $amount;
    }

    /**
     * Enforce the whole-units rule on every amount field in a plan body,
     * at any nesting depth, before anything is sent. Keys named 'amount'
     * or 'amountWholeUnits' (case-insensitive) must be whole-units
     * strings; a number, null, or malformed string ('-5', '', 'abc',
     * '.5', '1e6') throws InvalidArgumentException. Fractional
     * whole-units strings such as '0.01' are valid. 'amountRaw' is
     * deliberately exempt: it is the documented atomic exception outside
     * this read/plan surface. Absence of an amount is not an error here;
     * templates that require one fail server-side in the dry run.
     *
     * @param mixed $value
     */
    public static function validateAmountFields($value, string $path = 'body'): void
    {
        if (!is_array($value)) {
            return;
        }
        foreach ($value as $key => $item) {
            $childPath = $path . '.' . $key;
            if (is_string($key)
                && (strcasecmp($key, 'amount') === 0
                    || strcasecmp($key, 'amountWholeUnits') === 0)) {
                if (!is_string($item)) {
                    throw new \InvalidArgumentException(
                        $childPath . ' must be a whole-units string like "25" or "0.01"'
                    );
                }
                self::validateWholeUnits($item);
            } else {
                self::validateAmountFields($item, $childPath);
            }
        }
    }

    public static function isEvmAddress(string $address): bool
    {
        return preg_match(self::EVM_ADDRESS, $address) === 1;
    }
}

/** API error in the documented shape {error:{code,message,retryable,...}}. */
final class ApiException extends \RuntimeException
{
    /** @var int HTTP status, 0 for a network failure. */
    public $status;
    /** @var string Machine-readable error code. */
    public $code;
    /** @var bool Whether the server says the call may be retried. */
    public $retryable;
    /** @var null|string Raw response body, when there was one. */
    public $rawBody;

    public function __construct(int $status, string $code, string $message, bool $retryable, ?string $rawBody)
    {
        parent::__construct($message);
        $this->status = $status;
        $this->code = $code;
        $this->retryable = $retryable;
        $this->rawBody = $rawBody;
    }

    /**
     * @param mixed $parsed Decoded JSON body, or null when unparseable.
     */
    public static function fromResponse(int $status, $parsed, string $rawBody): self
    {
        $code = 'http_' . $status;
        $message = $rawBody;
        $retryable = $status === 429 || $status >= 500;
        if (is_array($parsed) && array_key_exists('error', $parsed)) {
            $error = $parsed['error'];
            if (is_array($error)) {
                if (isset($error['code'])) {
                    $code = (string) $error['code'];
                }
                if (isset($error['message'])) {
                    $message = (string) $error['message'];
                }
                if (isset($error['retryable']) && is_bool($error['retryable'])) {
                    $retryable = $error['retryable'];
                }
            } elseif (is_string($error)) {
                // x402-style routes keep {error: "text"}.
                $code = $error;
                $message = $error;
            }
        }
        return new self($status, $code, $message, $retryable, $rawBody);
    }
}
