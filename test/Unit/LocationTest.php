<?php

declare(strict_types=1);

namespace parallelogram\r2\test\Unit;

use parallelogram\r2\Location;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Location::class)]
#[Group('unit')]
final class LocationTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function prefixProvider(): array
    {
        return [
            'bucket root'         => ['', ''],
            'plain folder'        => ['uploads', 'uploads/'],
            'surrounding slashes' => ['/uploads/', 'uploads/'],
            'nested folder'       => ['asset/variant', 'asset/variant/'],
            'only slashes'        => ['/', ''],
        ];
    }

    /**
     * @return array<string, array{string, string, ?string}>
     */
    public static function rootUrlProvider(): array
    {
        return [
            'no base URL'              => ['', 'uploads', null],
            'bucket root'              => ['https://cdn.example.test', '', 'https://cdn.example.test/'],
            'subfolder appended'       => ['https://cdn.example.test', 'uploads', 'https://cdn.example.test/uploads/'],
            'base URL with its slash'  => [
                'https://cdn.example.test/',
                '/uploads/',
                'https://cdn.example.test/uploads/',
            ],
            'scheme-relative base URL' => ['//cdn.example.test', 'asset/variant', '//cdn.example.test/asset/variant/'],
        ];
    }

    #[DataProvider('rootUrlProvider')]
    #[Test]
    public function buildsTheRootUrlFromTheBaseUrlAndSubfolder(
        string $baseUrl,
        string $subfolder,
        ?string $expected,
    ): void {
        static::assertSame($expected, (new Location('bucket', $subfolder, $baseUrl))->rootUrl());
    }

    #[Test]
    public function hasUrlsOnlyWithABaseUrl(): void
    {
        static::assertFalse((new Location('bucket'))->hasUrls());
        static::assertFalse((new Location('bucket', publicBaseUrl: '/'))->hasUrls());
        static::assertTrue((new Location('bucket', publicBaseUrl: 'https://cdn.example.test'))->hasUrls());
    }

    #[DataProvider('prefixProvider')]
    #[Test]
    public function normalisesTheSubfolderIntoAKeyPrefix(string $subfolder, string $expected): void
    {
        static::assertSame($expected, (new Location('bucket', $subfolder))->prefix());
    }
}
