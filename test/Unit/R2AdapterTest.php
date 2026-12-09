<?php

declare(strict_types=1);

namespace parallelogram\r2\test\Unit;

use Aws\Result;
use Aws\S3\S3ClientInterface;
use League\Flysystem\Config;
use League\Flysystem\FilesystemException;
use League\Flysystem\Visibility;
use parallelogram\r2\Account;
use parallelogram\r2\ClientFactory;
use parallelogram\r2\R2Adapter;
use parallelogram\r2\test\TestAsset\Factory\AccountFactory;
use parallelogram\r2\test\TestAsset\Fake\RecordingHandler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(R2Adapter::class)]
#[UsesClass(Account::class)]
#[UsesClass(ClientFactory::class)]
#[Group('unit')]
final class R2AdapterTest extends TestCase
{
    private static function adapter(RecordingHandler $handler, string $visibility = Visibility::PUBLIC): R2Adapter
    {
        return new R2Adapter(
            (new ClientFactory(['handler' => $handler]))->create(AccountFactory::make()),
            'tempo',
            'uploads/',
            $visibility,
        );
    }

    /**
     * @throws FilesystemException
     */
    #[Test]
    public function copiesWithoutAskingForOrSendingAnAcl(): void
    {
        $handler = new RecordingHandler([new Result(['ContentLength' => 5])]);

        self::adapter($handler)->copy('old.jpg', 'new.jpg', new Config());

        static::assertSame(['HeadObject', 'CopyObject'], $handler->commandNames());
        static::assertFalse($handler->lastRequest()->hasHeader('x-amz-acl'));
    }

    /**
     * @throws FilesystemException
     */
    #[Test]
    public function reportsTheFilesystemVisibilityWithoutAskingR2(): void
    {
        $client = $this->createMock(S3ClientInterface::class);
        $client->expects(static::never())->method('execute');
        $client->expects(static::never())->method('getCommand');

        $attributes = (new R2Adapter($client, 'tempo', 'uploads/', Visibility::PRIVATE))->visibility('photo.jpg');

        static::assertSame('photo.jpg', $attributes->path());
        static::assertSame(Visibility::PRIVATE, $attributes->visibility());
    }

    /**
     * @throws FilesystemException
     */
    #[Test]
    public function settingVisibilityDoesNothing(): void
    {
        $client = $this->createMock(S3ClientInterface::class);
        $client->expects(static::never())->method('execute');
        $client->expects(static::never())->method('getCommand');

        (new R2Adapter($client, 'tempo', 'uploads/', Visibility::PUBLIC))->setVisibility(
            'photo.jpg',
            Visibility::PRIVATE,
        );
    }

    /**
     * @throws FilesystemException
     */
    #[Test]
    public function writesUnderThePrefixWithoutAnAcl(): void
    {
        $handler = new RecordingHandler();

        self::adapter($handler)->write('photo.jpg', 'bytes', new Config([
            Config::OPTION_VISIBILITY => Visibility::PUBLIC,
        ]));

        static::assertSame(['PutObject'], $handler->commandNames());
        static::assertSame(
            'https://a1b2c3d4e5f6.r2.cloudflarestorage.com/tempo/uploads/photo.jpg',
            (string) $handler->lastRequest()->getUri(),
        );
        static::assertFalse($handler->lastRequest()->hasHeader('x-amz-acl'));
    }
}
