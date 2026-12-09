<?php

declare(strict_types=1);

namespace parallelogram\r2\test\Unit;

use parallelogram\r2\Account;
use parallelogram\r2\ClientFactory;
use parallelogram\r2\test\TestAsset\Factory\AccountFactory;
use parallelogram\r2\test\TestAsset\Fake\RecordingHandler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

use function array_keys;
use function str_starts_with;
use function strtolower;

/**
 * @internal
 */
#[CoversClass(ClientFactory::class)]
#[UsesClass(Account::class)]
#[Group('unit')]
final class ClientFactoryTest extends TestCase
{
    /**
     * @return list<string>
     */
    private static function checksumHeaders(RequestInterface $request): array
    {
        $found = [];

        foreach (array_keys($request->getHeaders()) as $name) {
            $lower = strtolower((string) $name);

            if (str_starts_with($lower, 'x-amz-checksum-') || 'x-amz-sdk-checksum-algorithm' === $lower) {
                $found[] = $lower;
            }
        }

        return $found;
    }

    #[Test]
    public function addressesTheBucketByPathOnTheAccountEndpoint(): void
    {
        $handler = new RecordingHandler();
        $client  = (new ClientFactory(['handler' => $handler]))->create(AccountFactory::make());

        $client->putObject([
            'Bucket' => 'tempo',
            'Key'    => 'uploads/photo.jpg',
            'Body'   => 'bytes',
        ]);

        static::assertSame(
            'https://a1b2c3d4e5f6.r2.cloudflarestorage.com/tempo/uploads/photo.jpg',
            (string) $handler->lastRequest()->getUri(),
        );
    }

    #[Test]
    public function dropsTheAclFromCopies(): void
    {
        $handler = new RecordingHandler();
        $client  = (new ClientFactory(['handler' => $handler]))->create(AccountFactory::make());

        $client->copyObject([
            'Bucket'     => 'tempo',
            'Key'        => 'uploads/new.jpg',
            'CopySource' => '/tempo/uploads/old.jpg',
            'ACL'        => 'public-read',
        ]);

        static::assertFalse($handler->lastRequest()->hasHeader('x-amz-acl'));
    }

    #[Test]
    public function dropsTheAclFromUploads(): void
    {
        $handler = new RecordingHandler();
        $client  = (new ClientFactory(['handler' => $handler]))->create(AccountFactory::make());

        $client->putObject([
            'Bucket' => 'tempo',
            'Key'    => 'uploads/photo.jpg',
            'Body'   => 'bytes',
            'ACL'    => 'public-read',
        ]);

        static::assertFalse($handler->lastRequest()->hasHeader('x-amz-acl'));
    }

    #[Test]
    public function sendsNoIntegrityChecksumsUnlessRequired(): void
    {
        $handler = new RecordingHandler();
        $client  = (new ClientFactory(['handler' => $handler]))->create(AccountFactory::make());

        $client->putObject([
            'Bucket' => 'tempo',
            'Key'    => 'uploads/photo.jpg',
            'Body'   => 'bytes',
        ]);

        static::assertSame([], self::checksumHeaders($handler->lastRequest()));
    }

    #[Test]
    public function usesAnEndpointOverride(): void
    {
        $handler = new RecordingHandler();
        $client  = (new ClientFactory(['handler' => $handler]))->create(
            AccountFactory::make(
                endpoint: 'https://a1b2c3d4e5f6.eu.r2.cloudflarestorage.com',
            ),
        );

        $client->headObject([
            'Bucket' => 'tempo',
            'Key'    => 'uploads/photo.jpg',
        ]);

        static::assertSame(
            'https://a1b2c3d4e5f6.eu.r2.cloudflarestorage.com/tempo/uploads/photo.jpg',
            (string) $handler->lastRequest()->getUri(),
        );
    }

    /**
     * The SDK's default would add the checksum R2 rejects, so the test above
     * is checking something.
     */
    #[Test]
    public function wouldSendAChecksumWithTheSdkDefault(): void
    {
        $handler = new RecordingHandler();
        $client  = (new ClientFactory([
            'handler'                      => $handler,
            'request_checksum_calculation' => 'when_supported',
        ]))->create(AccountFactory::make());

        $client->putObject([
            'Bucket' => 'tempo',
            'Key'    => 'uploads/photo.jpg',
            'Body'   => 'bytes',
        ]);

        static::assertNotSame([], self::checksumHeaders($handler->lastRequest()));
    }
}
