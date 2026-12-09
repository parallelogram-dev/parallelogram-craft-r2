<?php

declare(strict_types=1);

namespace parallelogram\r2;

use Aws\CommandInterface;
use Aws\Middleware;
use Aws\S3\S3Client;

/**
 * Makes S3 clients for R2 that never send an object ACL.
 *
 * R2 has no object ACLs, yet the Flysystem adapter and the SDK's uploader put
 * one on every PutObject, CopyObject and multipart upload. A middleware on
 * the client drops the parameter before each command is built.
 *
 * @api
 */
final readonly class ClientFactory
{
    public const string STRIP_ACL_STEP = 'p-r2.strip-acl';

    /**
     * @param array<string, mixed> $options Client options merged over the account's, e.g. a `handler` for tests.
     */
    public function __construct(
        private array $options = [],
    ) {}

    private static function withoutAcl(CommandInterface $command): CommandInterface
    {
        unset($command['ACL']);

        return $command;
    }

    public function create(Account $account): S3Client
    {
        $client = new S3Client([...$account->clientConfig(), ...$this->options]);
        $client->getHandlerList()->appendInit(Middleware::mapCommand(self::withoutAcl(...)), self::STRIP_ACL_STEP);

        return $client;
    }
}
