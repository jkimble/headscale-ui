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
use App\Enums\GrpcStatus;
use App\Enums\RegisterMethod;
use App\Exceptions\HeadscaleException;
use App\Rules\Cidr;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use JsonException;

/**
 * An in-process headscale server for developing and demoing with no real one.
 *
 * Records keep the API's raw shape so they hydrate exactly like real responses.
 * The state lives in the cache so that changes survive between PHP requests.
 *
 * @phpstan-import-type Record from FakeHeadscaleFixtures
 * @phpstan-import-type State from FakeHeadscaleFixtures
 */
class FakeHeadscaleClient implements HeadscaleClient
{
    use HydratesHeadscaleData;

    private const string STATE_CACHE_KEY = 'headscale.fake.state';

    public function listNodes(?string $userName = null, bool $fresh = false): array
    {
        $state = $this->state();

        if ($userName !== null && ! collect($state['users'])->contains('name', $userName)) {
            throw new HeadscaleException('user not found', GrpcStatus::Unknown);
        }

        $nodes = collect($state['nodes'])
            ->filter(fn (array $node): bool => $userName === null || $state['users'][$node['userId']]['name'] === $userName)
            ->map(fn (array $node): array => $this->hydrateNode($node, $state))
            ->all();

        return $this->hydrateList(NodeData::class, $nodes);
    }

    public function getNode(string $nodeId): NodeData
    {
        $state = $this->state();

        return NodeData::from($this->hydrateNode($this->findNode($nodeId, $state), $state));
    }

    public function deleteNode(string $nodeId): void
    {
        $state = $this->state();

        $this->findNode($nodeId, $state);

        unset($state['nodes'][$nodeId]);

        $this->save($state);
    }

    public function renameNode(string $nodeId, string $newName): NodeData
    {
        return $this->updateNode($nodeId, fn (array $node): array => [...$node, 'givenName' => $newName]);
    }

    public function setTags(string $nodeId, array $tags): NodeData
    {
        $permittedTags = $this->tagsDeclaredIn($this->state()['policy']['policy'] ?? '{}');

        foreach ($tags as $tag) {
            if (! str_starts_with($tag, 'tag:') || ! in_array($tag, $permittedTags, true)) {
                throw new HeadscaleException("requested tag {$tag} is invalid or not permitted", GrpcStatus::InvalidArgument);
            }
        }

        return $this->updateNode($nodeId, fn (array $node): array => [...$node, 'tags' => $tags]);
    }

    public function setApprovedRoutes(string $nodeId, array $routes): NodeData
    {
        foreach ($routes as $route) {
            if (! Cidr::isValid($route)) {
                throw new HeadscaleException("parsing route: {$route} is not a valid prefix", GrpcStatus::InvalidArgument);
            }
        }

        return $this->updateNode($nodeId, fn (array $node): array => [
            ...$node,
            'approvedRoutes' => $routes,
            'subnetRoutes' => array_values(array_intersect($routes, $node['availableRoutes'])),
        ]);
    }

    public function expireNode(string $nodeId, ?CarbonInterface $expiry = null, bool $disableExpiry = false): NodeData
    {
        $newExpiry = match (true) {
            $disableExpiry => null,
            $expiry !== null => CarbonImmutable::instance($expiry),
            default => CarbonImmutable::now(),
        };

        return $this->updateNode($nodeId, fn (array $node): array => [
            ...$node,
            'expiry' => FakeHeadscaleFixtures::timestamp($newExpiry),
        ]);
    }

    public function registerNode(string $userName, string $authId): NodeData
    {
        $this->assertAuthIdIsValid($authId);

        return $this->addNode($userName, 'node-'.Str::lower(Str::random(6)), [], RegisterMethod::Cli);
    }

    public function backfillNodeIps(bool $confirmed = false): BackfillResultData
    {
        if (! $confirmed) {
            throw new HeadscaleException('not confirmed, aborting', GrpcStatus::Unknown);
        }

        $state = $this->state();

        $changes = [];

        foreach ($state['nodes'] as $id => $node) {
            if (count($node['ipAddresses']) === 2) {
                continue;
            }

            $address = "fd7a:115c:a1e0::{$id}";
            $changes[] = "{$node['givenName']}: assigned {$address}";

            $state['nodes'][$id]['ipAddresses'][] = $address;
        }

        $this->save($state);

        return new BackfillResultData($changes);
    }

    public function debugCreateNode(string $userName, string $authId, string $name, array $routes = []): NodeData
    {
        return $this->addNode($userName, $name, $routes, RegisterMethod::Cli);
    }

    public function listUsers(?string $id = null, ?string $name = null, ?string $email = null): array
    {
        $users = collect($this->state()['users'])
            ->filter(fn (array $user): bool => ($id === null || $user['id'] === $id)
                && ($name === null || $user['name'] === $name)
                && ($email === null || $user['email'] === $email))
            ->all();

        return $this->hydrateList(UserData::class, $users);
    }

    public function createUser(string $name, string $displayName = '', string $email = '', string $pictureUrl = ''): UserData
    {
        $state = $this->state();

        $this->assertUserNameIsFree($name, $state);

        $id = $this->nextId($state);

        $state['users'][$id] = FakeHeadscaleFixtures::user($id, $name, $displayName, $email, CarbonImmutable::now(), $pictureUrl);

        $this->save($state);

        return UserData::from($state['users'][$id]);
    }

    public function renameUser(string $userId, string $newName): UserData
    {
        $state = $this->state();

        if ($this->findUser($userId, $state)['provider'] === 'oidc') {
            throw new HeadscaleException('cannot edit OIDC user', GrpcStatus::Unknown);
        }

        $this->assertUserNameIsFree($newName, $state);

        $state['users'][$userId]['name'] = $newName;

        $this->save($state);

        return UserData::from($state['users'][$userId]);
    }

    public function deleteUser(string $userId): void
    {
        $state = $this->state();

        $this->findUser($userId, $state);

        if (collect($state['nodes'])->contains('userId', $userId)) {
            throw new HeadscaleException('user not empty: node(s) found', GrpcStatus::Unknown);
        }

        unset($state['users'][$userId]);

        $state['preAuthKeys'] = array_filter($state['preAuthKeys'], fn (array $key): bool => $key['userId'] !== $userId);

        $this->save($state);
    }

    public function listPreAuthKeys(): array
    {
        $state = $this->state();

        return $this->hydrateList(PreAuthKeyData::class, array_map(
            fn (array $key): array => $this->hydratePreAuthKey($key, $state),
            $state['preAuthKeys'],
        ));
    }

    public function createPreAuthKey(
        ?string $userId,
        bool $reusable = false,
        bool $ephemeral = false,
        ?CarbonInterface $expiration = null,
        array $aclTags = [],
    ): PreAuthKeyData {
        $state = $this->state();

        if ($userId === null && $aclTags === []) {
            throw new HeadscaleException('auth-key must be either tagged or owned by user', GrpcStatus::Unknown);
        }

        if ($userId !== null) {
            $this->findUser($userId, $state);
        }

        $id = $this->nextId($state);

        $state['preAuthKeys'][$id] = FakeHeadscaleFixtures::preAuthKey(
            $id,
            $userId,
            CarbonImmutable::now(),
            $expiration === null ? null : CarbonImmutable::instance($expiration),
            ['reusable' => $reusable, 'ephemeral' => $ephemeral, 'aclTags' => $aclTags],
        );

        $this->save($state);

        return PreAuthKeyData::from([
            ...$this->hydratePreAuthKey($state['preAuthKeys'][$id], $state),
            'key' => FakeHeadscaleFixtures::secret('auth'),
        ]);
    }

    public function expirePreAuthKey(string $id): void
    {
        $state = $this->state();

        $this->findRecord($state['preAuthKeys'], $id, 'pre-auth key');

        $state['preAuthKeys'][$id]['expiration'] = FakeHeadscaleFixtures::timestamp(CarbonImmutable::now());

        $this->save($state);
    }

    public function deletePreAuthKey(string $id): void
    {
        $state = $this->state();

        $this->findRecord($state['preAuthKeys'], $id, 'pre-auth key');

        unset($state['preAuthKeys'][$id]);

        $this->save($state);
    }

    public function listApiKeys(): array
    {
        return $this->hydrateList(ApiKeyData::class, $this->state()['apiKeys']);
    }

    public function createApiKey(?CarbonInterface $expiration = null): CreatedApiKeyData
    {
        $state = $this->state();

        $id = $this->nextId($state);
        $secret = FakeHeadscaleFixtures::secret('api');

        $state['apiKeys'][$id] = FakeHeadscaleFixtures::apiKey(
            $id,
            Str::of($secret)->beforeLast('-')->append('-***')->toString(),
            CarbonImmutable::now(),
            $expiration === null ? null : CarbonImmutable::instance($expiration),
        );

        $this->save($state);

        return new CreatedApiKeyData($secret);
    }

    public function expireApiKey(?string $prefix = null, ?string $id = null): void
    {
        $state = $this->state();

        $key = $this->findApiKey($prefix, $id, $state);

        $state['apiKeys'][$key['id']]['expiration'] = FakeHeadscaleFixtures::timestamp(CarbonImmutable::now());

        $this->save($state);
    }

    public function deleteApiKey(string $prefix): void
    {
        $state = $this->state();

        $key = $this->findApiKey($prefix, null, $state);

        unset($state['apiKeys'][$key['id']]);

        $this->save($state);
    }

    public function getPolicy(): PolicyData
    {
        $mode = $this->policyMode();

        if ($mode === 'no-file') {
            throw new HeadscaleException('reading policy from path "": open : no such file or directory', GrpcStatus::Unknown);
        }

        $policy = $this->state()['policy'];

        if ($policy === null) {
            throw new HeadscaleException('loading ACL from database: acl policy not found', GrpcStatus::Unknown);
        }

        return PolicyData::from($mode === 'file' ? [...$policy, 'updatedAt' => null] : $policy);
    }

    public function setPolicy(string $policy): PolicyData
    {
        if (in_array($this->policyMode(), ['file', 'no-file'], true)) {
            throw new HeadscaleException("update is disabled for modes other than 'database'", GrpcStatus::Unknown);
        }

        $this->checkPolicy($policy);

        $state = $this->state();

        $state['policy'] = [
            'policy' => $policy,
            'updatedAt' => FakeHeadscaleFixtures::timestamp(CarbonImmutable::now()),
        ];

        $this->save($state);

        return PolicyData::from($state['policy']);
    }

    public function checkPolicy(string $policy): void
    {
        try {
            HuJson::decode($policy);
        } catch (JsonException $exception) {
            throw new HeadscaleException('parsing HuJSON: '.$exception->getMessage(), GrpcStatus::InvalidArgument);
        }
    }

    public function authRegister(string $userName, string $authId): ?NodeData
    {
        $this->assertAuthIdIsValid($authId);

        return $this->addNode($userName, 'node-'.Str::lower(Str::random(6)), [], RegisterMethod::Cli);
    }

    public function authApprove(string $authId): void
    {
        $this->assertAuthIdIsValid($authId);
    }

    public function authReject(string $authId): void
    {
        $this->assertAuthIdIsValid($authId);
    }

    public function health(): HealthData
    {
        return new HealthData(databaseConnectivity: true);
    }

    public function setTagsInBulk(array $tagsByNodeId): array
    {
        $outcomes = [];

        foreach ($tagsByNodeId as $nodeId => $tags) {
            $outcomes[$nodeId] = $this->outcomeOf(fn () => $this->setTags((string) $nodeId, $tags));
        }

        return $outcomes;
    }

    public function setApprovedRoutesInBulk(array $routesByNodeId): array
    {
        $outcomes = [];

        foreach ($routesByNodeId as $nodeId => $routes) {
            $outcomes[$nodeId] = $this->outcomeOf(fn () => $this->setApprovedRoutes((string) $nodeId, $routes));
        }

        return $outcomes;
    }

    public function expireNodesInBulk(array $nodeIds): array
    {
        return collect($nodeIds)
            ->mapWithKeys(fn (string $nodeId): array => [$nodeId => $this->outcomeOf(fn () => $this->expireNode($nodeId))])
            ->all();
    }

    public function deleteNodesInBulk(array $nodeIds): array
    {
        return collect($nodeIds)
            ->mapWithKeys(fn (string $nodeId): array => [$nodeId => $this->outcomeOf(fn () => $this->deleteNode($nodeId))])
            ->all();
    }

    /**
     * Run a call, returning null on success or the operator's message on failure.
     */
    private function outcomeOf(Closure $call): ?string
    {
        try {
            $call();

            return null;
        } catch (HeadscaleException $exception) {
            return $exception->userMessage();
        }
    }

    /**
     * @return State
     */
    private function state(): array
    {
        return Cache::rememberForever($this->stateCacheKey(), fn (): array => FakeHeadscaleFixtures::state($this->policyMode() !== 'unset'));
    }

    /**
     * @param  State  $state
     */
    private function save(array $state): void
    {
        Cache::forever($this->stateCacheKey(), $state);
    }

    private function stateCacheKey(): string
    {
        return self::STATE_CACHE_KEY.'.'.$this->policyMode();
    }

    private function policyMode(): string
    {
        return config()->string('headscale.fake_policy');
    }

    /**
     * @param  State  $state
     *
     * @param-out State  $state
     */
    private function nextId(array &$state): string
    {
        return (string) $state['nextId']++;
    }

    /**
     * @param  callable(Record): Record  $change
     */
    private function updateNode(string $nodeId, callable $change): NodeData
    {
        $state = $this->state();

        $state['nodes'][$nodeId] = $change($this->findNode($nodeId, $state));

        $this->save($state);

        return NodeData::from($this->hydrateNode($state['nodes'][$nodeId], $state));
    }

    /**
     * @param  list<string>  $routes
     */
    private function addNode(string $userName, string $name, array $routes, RegisterMethod $registerMethod): NodeData
    {
        $state = $this->state();

        $user = collect($state['users'])->firstWhere('name', $userName)
            ?? throw new HeadscaleException('user not found', GrpcStatus::NotFound);

        $id = $this->nextId($state);

        $state['nodes'][$id] = FakeHeadscaleFixtures::node($id, $name, $user['id'], CarbonImmutable::now(), [
            'availableRoutes' => $routes,
            'registerMethod' => $registerMethod,
        ]);

        $this->save($state);

        return NodeData::from($this->hydrateNode($state['nodes'][$id], $state));
    }

    /**
     * Join a stored node to its owner and pre-auth key, as the API does.
     *
     * @param  Record  $node
     * @param  State  $state
     * @return Record
     */
    private function hydrateNode(array $node, array $state): array
    {
        $preAuthKey = $state['preAuthKeys'][$node['preAuthKeyId']] ?? null;

        return [
            ...Arr::except($node, ['userId', 'preAuthKeyId']),
            'user' => $state['users'][$node['userId']],
            'preAuthKey' => $preAuthKey === null ? null : $this->hydratePreAuthKey($preAuthKey, $state),
        ];
    }

    /**
     * @param  Record  $key
     * @param  State  $state
     * @return Record
     */
    private function hydratePreAuthKey(array $key, array $state): array
    {
        return [
            ...Arr::except($key, ['userId']),
            'user' => $key['userId'] === null ? null : ($state['users'][$key['userId']] ?? null),
        ];
    }

    /**
     * @param  State  $state
     * @return Record
     */
    private function findNode(string $nodeId, array $state): array
    {
        return $this->findRecord($state['nodes'], $nodeId, 'node');
    }

    /**
     * @param  State  $state
     * @return Record
     */
    private function findUser(string $userId, array $state): array
    {
        return $this->findRecord($state['users'], $userId, 'user');
    }

    /**
     * @param  array<array-key, Record>  $records
     * @return Record
     */
    private function findRecord(array $records, string $id, string $label): array
    {
        return $records[$id] ?? throw new HeadscaleException("{$label} not found", GrpcStatus::NotFound);
    }

    /**
     * @param  State  $state
     * @return Record
     */
    private function findApiKey(?string $prefix, ?string $id, array $state): array
    {
        $key = collect($state['apiKeys'])->first(
            fn (array $key): bool => ($id !== null && $key['id'] === $id) || ($prefix !== null && $key['prefix'] === $prefix),
        );

        return $key ?? throw new HeadscaleException('API key not found', GrpcStatus::NotFound);
    }

    /**
     * @param  State  $state
     */
    private function assertUserNameIsFree(string $name, array $state): void
    {
        if (collect($state['users'])->contains('name', $name)) {
            throw new HeadscaleException('creating user: user already exists', GrpcStatus::Internal);
        }
    }

    private function assertAuthIdIsValid(string $authId): void
    {
        if (! str_starts_with($authId, 'hskey-authreq-')) {
            throw new HeadscaleException('auth ID has invalid prefix: expected prefix "hskey-authreq-"', GrpcStatus::Unknown);
        }
    }

    /**
     * List the tags declared in a policy's tagOwners block.
     *
     * @return list<string>
     */
    private function tagsDeclaredIn(string $policy): array
    {
        return array_map(strval(...), array_keys(HuJson::decode($policy)['tagOwners'] ?? []));
    }
}
