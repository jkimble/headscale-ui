<?php

namespace App\Services\Headscale;

use App\Data\Headscale\ApiKeyData;
use App\Data\Headscale\BackfillResultData;
use App\Data\Headscale\CreatedApiKeyData;
use App\Data\Headscale\HealthData;
use App\Data\Headscale\NodeData;
use App\Data\Headscale\PolicyData;
use App\Data\Headscale\PreAuthKeyData;
use App\Data\Headscale\UserData;
use App\Exceptions\HeadscaleException;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use SensitiveParameter;
use Throwable;

class HttpHeadscaleClient implements HeadscaleClient
{
    use HydratesHeadscaleData;

    private const int CONNECT_TIMEOUT_SECONDS = 3;

    private const int TIMEOUT_SECONDS = 10;

    private const int CACHE_SECONDS = 5;

    private const int BULK_CONCURRENCY = 5;

    private const string NODES_CACHE_KEY = 'hs.nodes';

    private const string USERS_CACHE_KEY = 'hs.users';

    private const string HEALTH_CACHE_KEY = 'hs.health';

    public function __construct(
        private readonly string $url,
        #[SensitiveParameter]
        private readonly string $apiKey,
        private readonly bool $insecureTls = false,
    ) {}

    public function listNodes(?string $userName = null, bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget(self::NODES_CACHE_KEY);
        }

        if ($userName !== null) {
            return $this->hydrateList(NodeData::class, $this->read('node', ['user' => $userName])->json('nodes') ?? []);
        }

        return $this->hydrateList(NodeData::class, $this->remember(self::NODES_CACHE_KEY, fn (): array => $this->read('node')->json('nodes') ?? []));
    }

    public function getNode(string $nodeId): NodeData
    {
        return NodeData::from($this->read("node/{$nodeId}")->json('node'));
    }

    public function deleteNode(string $nodeId): void
    {
        $this->write('delete', "node/{$nodeId}");
    }

    public function renameNode(string $nodeId, string $newName): NodeData
    {
        return NodeData::from($this->write('post', 'node/'.$nodeId.'/rename/'.rawurlencode($newName))->json('node'));
    }

    public function setTags(string $nodeId, array $tags): NodeData
    {
        return NodeData::from($this->write('post', "node/{$nodeId}/tags", ['tags' => $tags])->json('node'));
    }

    public function setApprovedRoutes(string $nodeId, array $routes): NodeData
    {
        return NodeData::from($this->write('post', "node/{$nodeId}/approve_routes", ['routes' => $routes])->json('node'));
    }

    public function expireNode(string $nodeId, ?CarbonInterface $expiry = null, bool $disableExpiry = false): NodeData
    {
        $query = array_filter([
            'expiry' => $expiry?->toIso8601ZuluString(),
            'disableExpiry' => $disableExpiry ? 'true' : null,
        ]);

        return NodeData::from($this->write('post', "node/{$nodeId}/expire", query: $query)->json('node'));
    }

    public function registerNode(string $userName, string $authId): NodeData
    {
        return NodeData::from($this->write('post', 'node/register', query: ['user' => $userName, 'key' => $authId])->json('node'));
    }

    public function backfillNodeIps(bool $confirmed = false): BackfillResultData
    {
        return BackfillResultData::from(
            $this->write('post', 'node/backfillips', query: ['confirmed' => $confirmed ? 'true' : 'false'])->json()
        );
    }

    public function debugCreateNode(string $userName, string $authId, string $name, array $routes = []): NodeData
    {
        return NodeData::from($this->write('post', 'debug/node', [
            'user' => $userName,
            'key' => $authId,
            'name' => $name,
            'routes' => $routes,
        ])->json('node'));
    }

    public function listUsers(?string $id = null, ?string $name = null, ?string $email = null): array
    {
        $filters = array_filter(['id' => $id, 'name' => $name, 'email' => $email], fn (?string $value): bool => $value !== null);

        if ($filters !== []) {
            return $this->hydrateList(UserData::class, $this->read('user', $filters)->json('users') ?? []);
        }

        return $this->hydrateList(UserData::class, $this->remember(self::USERS_CACHE_KEY, fn (): array => $this->read('user')->json('users') ?? []));
    }

    public function createUser(string $name, string $displayName = '', string $email = '', string $pictureUrl = ''): UserData
    {
        return UserData::from($this->write('post', 'user', [
            'name' => $name,
            'displayName' => $displayName,
            'email' => $email,
            'pictureUrl' => $pictureUrl,
        ])->json('user'));
    }

    public function renameUser(string $userId, string $newName): UserData
    {
        return UserData::from($this->write('post', 'user/'.$userId.'/rename/'.rawurlencode($newName))->json('user'));
    }

    public function deleteUser(string $userId): void
    {
        $this->write('delete', "user/{$userId}");
    }

    public function listPreAuthKeys(): array
    {
        return $this->hydrateList(PreAuthKeyData::class, $this->read('preauthkey')->json('preAuthKeys') ?? []);
    }

    public function createPreAuthKey(
        ?string $userId,
        bool $reusable = false,
        bool $ephemeral = false,
        ?CarbonInterface $expiration = null,
        array $aclTags = [],
    ): PreAuthKeyData {
        return PreAuthKeyData::from($this->write('post', 'preauthkey', array_filter([
            'user' => $userId,
            'reusable' => $reusable,
            'ephemeral' => $ephemeral,
            'expiration' => $expiration?->toIso8601ZuluString(),
            'aclTags' => $aclTags,
        ], fn (mixed $value): bool => $value !== null))->json('preAuthKey'));
    }

    public function expirePreAuthKey(string $id): void
    {
        $this->write('post', 'preauthkey/expire', ['id' => $id]);
    }

    public function deletePreAuthKey(string $id): void
    {
        $this->write('delete', 'preauthkey', query: ['id' => $id]);
    }

    public function listApiKeys(): array
    {
        return $this->hydrateList(ApiKeyData::class, $this->read('apikey')->json('apiKeys') ?? []);
    }

    public function createApiKey(?CarbonInterface $expiration = null): CreatedApiKeyData
    {
        return CreatedApiKeyData::from($this->write('post', 'apikey', array_filter([
            'expiration' => $expiration?->toIso8601ZuluString(),
        ]))->json());
    }

    public function expireApiKey(?string $prefix = null, ?string $id = null): void
    {
        $this->write('post', 'apikey/expire', array_filter(['prefix' => $prefix, 'id' => $id]));
    }

    public function deleteApiKey(string $prefix): void
    {
        $unmaskedPrefix = (string) preg_replace('/-?\*\*\*$/', '', $prefix);

        $this->write('delete', 'apikey/'.rawurlencode($unmaskedPrefix));
    }

    public function getPolicy(): PolicyData
    {
        return PolicyData::from($this->read('policy')->json());
    }

    public function setPolicy(string $policy): PolicyData
    {
        return PolicyData::from($this->write('put', 'policy', ['policy' => $policy])->json());
    }

    public function checkPolicy(string $policy): void
    {
        $this->write('post', 'policy/check', ['policy' => $policy]);
    }

    public function authRegister(string $userName, string $authId): ?NodeData
    {
        $node = $this->write('post', 'auth/register', ['user' => $userName, 'authId' => $authId])->json('node');

        return $node === null ? null : NodeData::from($node);
    }

    public function authApprove(string $authId): void
    {
        $this->write('post', 'auth/approve', ['authId' => $authId]);
    }

    public function authReject(string $authId): void
    {
        $this->write('post', 'auth/reject', ['authId' => $authId]);
    }

    public function health(): HealthData
    {
        return HealthData::from($this->remember(self::HEALTH_CACHE_KEY, fn (): array => $this->read('health')->json() ?? []));
    }

    public function setTagsInBulk(array $tagsByNodeId): array
    {
        return $this->sendInBulk(array_map(
            fn (string|int $nodeId): Closure => fn (PendingRequest $request): mixed => $request
                ->post("node/{$nodeId}/tags", ['tags' => $tagsByNodeId[$nodeId]]),
            array_combine(array_keys($tagsByNodeId), array_keys($tagsByNodeId)),
        ));
    }

    public function setApprovedRoutesInBulk(array $routesByNodeId): array
    {
        return $this->sendInBulk(array_map(
            fn (string|int $nodeId): Closure => fn (PendingRequest $request): mixed => $request
                ->post("node/{$nodeId}/approve_routes", ['routes' => $routesByNodeId[$nodeId]]),
            array_combine(array_keys($routesByNodeId), array_keys($routesByNodeId)),
        ));
    }

    public function expireNodesInBulk(array $nodeIds): array
    {
        return $this->sendInBulk(array_map(
            fn (string $nodeId): Closure => fn (PendingRequest $request): mixed => $request->post("node/{$nodeId}/expire"),
            array_combine($nodeIds, $nodeIds),
        ));
    }

    public function deleteNodesInBulk(array $nodeIds): array
    {
        return $this->sendInBulk(array_map(
            fn (string $nodeId): Closure => fn (PendingRequest $request): mixed => $request->delete("node/{$nodeId}"),
            array_combine($nodeIds, $nodeIds),
        ));
    }

    /**
     * Send one mutation per node concurrently, turning each result into its own
     * outcome so that one failure cannot hide the others.
     *
     * @param  array<array-key, Closure(PendingRequest): mixed>  $requests
     * @return array<array-key, string|null>
     */
    private function sendInBulk(array $requests): array
    {
        if ($requests === []) {
            return [];
        }

        $responses = Http::pool(function (Pool $pool) use ($requests): void {
            foreach ($requests as $nodeId => $request) {
                $request($this->configure($pool->as((string) $nodeId)));
            }
        }, concurrency: self::BULK_CONCURRENCY);

        Cache::forget(self::NODES_CACHE_KEY);

        return array_map(function (mixed $response): ?string {
            if ($response instanceof ConnectionException) {
                return HeadscaleException::fromConnectionFailure($response)->userMessage();
            }

            if (! $response instanceof Response) {
                return 'Headscale returned an unexpected response.';
            }

            return $response->failed() ? HeadscaleException::fromResponse($response)->userMessage() : null;
        }, $responses);
    }

    /**
     * Cache a read briefly so polling browser tabs cannot hammer headscale.
     *
     * Plain arrays are cached rather than Data objects because the cache
     * refuses to unserialize classes. Pre-auth and API keys are not cached, so
     * secrets are never written to the cache store.
     *
     * @param  Closure(): array<array-key, mixed>  $callback
     * @return array<array-key, mixed>
     */
    private function remember(string $key, Closure $callback): array
    {
        return Cache::remember($key, self::CACHE_SECONDS, $callback);
    }

    /**
     * Send a GET request, retrying transient failures because reads are safe to repeat.
     *
     * @param  array<string, string>  $query
     */
    private function read(string $path, array $query = []): Response
    {
        return $this->send(fn (): Response => $this->request()
            ->retry(2, 200, $this->shouldRetry(...), throw: false)
            ->get($path, $query));
    }

    /**
     * Send a mutation exactly once, because repeating one that actually succeeded
     * could mint a second key. Any cached list it may have changed is dropped.
     *
     * @param  'post'|'put'|'delete'  $method
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $query
     */
    private function write(string $method, string $path, array $body = [], array $query = []): Response
    {
        $response = $this->send(fn (): Response => $this->request()
            ->withQueryParameters($query)
            ->asJson()
            ->send(strtoupper($method), $path, $body === [] ? [] : ['json' => $body]));

        Cache::forget(self::NODES_CACHE_KEY);
        Cache::forget(self::USERS_CACHE_KEY);

        return $response;
    }

    /**
     * @param  Closure(): Response  $request
     */
    private function send(Closure $request): Response
    {
        try {
            $response = $request();
        } catch (ConnectionException $exception) {
            throw HeadscaleException::fromConnectionFailure($exception);
        }

        if ($response->failed()) {
            throw HeadscaleException::fromResponse($response);
        }

        return $response;
    }

    /**
     * Retry only failures on the way to headscale. Headscale itself reports
     * lasting errors such as "user not found" as HTTP 500, so those are final.
     */
    private function shouldRetry(Throwable $exception): bool
    {
        return $exception instanceof ConnectionException
            || ($exception instanceof RequestException && in_array($exception->response->status(), [502, 503, 504], true));
    }

    private function request(): PendingRequest
    {
        return $this->configure(Http::acceptJson());
    }

    private function configure(PendingRequest $request): PendingRequest
    {
        return $request->baseUrl($this->url.'/api/v1')
            ->acceptJson()
            ->withToken($this->apiKey)
            ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
            ->timeout(self::TIMEOUT_SECONDS)
            ->when($this->insecureTls, fn (PendingRequest $request): PendingRequest => $request->withoutVerifying());
    }
}
