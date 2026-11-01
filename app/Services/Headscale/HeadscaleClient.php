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
use Carbon\CarbonInterface;

/**
 * Every operation in the headscale v1 API.
 *
 * IDs are uint64 values that headscale sends as strings, so they stay strings
 * here. Parameters named $userName take a headscale user name and $userId takes
 * a numeric ID, because the API is inconsistent about which one each call wants.
 *
 * All methods throw HeadscaleException on failure.
 */
interface HeadscaleClient
{
    /**
     * Filtering by a user name that does not exist is an error, not an empty list.
     * Pass $fresh before a read-modify-write, which must not act on a cached list.
     *
     * @return list<NodeData>
     */
    public function listNodes(?string $userName = null, bool $fresh = false): array;

    public function getNode(string $nodeId): NodeData;

    public function deleteNode(string $nodeId): void;

    public function renameNode(string $nodeId, string $newName): NodeData;

    /**
     * Replace the node's tags. This is not a patch: send the complete list.
     *
     * @param  list<string>  $tags
     */
    public function setTags(string $nodeId, array $tags): NodeData;

    /**
     * Replace the node's approved routes. This is not a patch: send the complete list.
     *
     * @param  list<string>  $routes
     */
    public function setApprovedRoutes(string $nodeId, array $routes): NodeData;

    /**
     * With no arguments the node is logged out now. Pass $expiry to set a date,
     * or $disableExpiry to make the node never expire.
     */
    public function expireNode(string $nodeId, ?CarbonInterface $expiry = null, bool $disableExpiry = false): NodeData;

    /**
     * This takes the auth ID a waiting device shows, not a node key, and does
     * the same work as authRegister().
     */
    public function registerNode(string $userName, string $authId): NodeData;

    /**
     * Assign or remove IPs to match the server's configured prefixes.
     *
     * There is no dry run: without $confirmed headscale refuses with an error
     * and reports nothing, so the changes are only known after they are made.
     */
    public function backfillNodeIps(bool $confirmed = false): BackfillResultData;

    /**
     * Headscale only queues this registration. A device appears once the auth
     * ID is registered to a user.
     *
     * @param  list<string>  $routes
     */
    public function debugCreateNode(string $userName, string $authId, string $name, array $routes = []): NodeData;

    /**
     * @return list<UserData>
     */
    public function listUsers(?string $id = null, ?string $name = null, ?string $email = null): array;

    public function createUser(string $name, string $displayName = '', string $email = '', string $pictureUrl = ''): UserData;

    public function renameUser(string $userId, string $newName): UserData;

    public function deleteUser(string $userId): void;

    /**
     * @return list<PreAuthKeyData>
     */
    public function listPreAuthKeys(): array;

    /**
     * Always pass an expiration: headscale stores a missing one as Go's zero
     * time, which makes the key already expired. With no user, the key needs
     * ACL tags and the devices it registers belong to those tags. The returned
     * key holds the full secret, which is unavailable from then on.
     *
     * @param  list<string>  $aclTags
     */
    public function createPreAuthKey(
        ?string $userId,
        bool $reusable = false,
        bool $ephemeral = false,
        ?CarbonInterface $expiration = null,
        array $aclTags = [],
    ): PreAuthKeyData;

    public function expirePreAuthKey(string $id): void;

    public function deletePreAuthKey(string $id): void;

    /**
     * @return list<ApiKeyData>
     */
    public function listApiKeys(): array;

    /**
     * The returned secret is only ever available from this one response. Always
     * pass an expiration, because headscale stores a missing one as Go's zero
     * time, as it does for pre-auth keys.
     */
    public function createApiKey(?CarbonInterface $expiration = null): CreatedApiKeyData;

    /**
     * Pass the prefix or the ID. Headscale refuses a request with both.
     */
    public function expireApiKey(?string $prefix = null, ?string $id = null): void;

    /**
     * The route needs the prefix, so the ID can't be sent as well: headscale
     * refuses a request with both.
     */
    public function deleteApiKey(string $prefix): void;

    public function getPolicy(): PolicyData;

    /**
     * Only works when headscale runs with policy.mode set to database.
     */
    public function setPolicy(string $policy): PolicyData;

    /**
     * Validates syntax only. It says nothing about what the policy allows.
     */
    public function checkPolicy(string $policy): void;

    public function authRegister(string $userName, string $authId): ?NodeData;

    public function authApprove(string $authId): void;

    public function authReject(string $authId): void;

    public function health(): HealthData;

    /**
     * Replace the tags of many nodes. Headscale has no batch endpoints, so these
     * are separate calls and each returns its own outcome, keyed by node ID, as
     * null on success or a message for the operator on failure.
     *
     * @param  array<array-key, list<string>>  $tagsByNodeId
     * @return array<array-key, string|null>
     */
    public function setTagsInBulk(array $tagsByNodeId): array;

    /**
     * Replace the approved routes of many nodes, reporting each one's outcome as
     * setTagsInBulk() does.
     *
     * @param  array<array-key, list<string>>  $routesByNodeId
     * @return array<array-key, string|null>
     */
    public function setApprovedRoutesInBulk(array $routesByNodeId): array;

    /**
     * Log out many nodes, reporting each one's outcome as setTagsInBulk() does.
     *
     * @param  list<string>  $nodeIds
     * @return array<array-key, string|null>
     */
    public function expireNodesInBulk(array $nodeIds): array;

    /**
     * Delete many nodes, reporting each one's outcome as setTagsInBulk() does.
     *
     * @param  list<string>  $nodeIds
     * @return array<array-key, string|null>
     */
    public function deleteNodesInBulk(array $nodeIds): array;
}
