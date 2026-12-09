<?php

declare(strict_types=1);

namespace parallelogram\r2\test\Unit;

use parallelogram\r2\Account;
use parallelogram\r2\test\TestAsset\Factory\AccountFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Account::class)]
#[Group('unit')]
final class AccountTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function endpointProvider(): array
    {
        return [
            'account endpoint by default' => ['', 'https://a1b2c3d4e5f6.r2.cloudflarestorage.com'],
            'override'                    => [
                'https://a1b2c3d4e5f6.eu.r2.cloudflarestorage.com',
                'https://a1b2c3d4e5f6.eu.r2.cloudflarestorage.com',
            ],
            'override without its slash'  => ['https://r2.example.test/', 'https://r2.example.test'],
        ];
    }

    #[DataProvider('endpointProvider')]
    #[Test]
    public function buildsTheEndpointFromTheAccountUnlessOverridden(string $override, string $expected): void
    {
        static::assertSame(
            $expected,
            AccountFactory::make(
                endpoint: $override,
            )->endpoint(),
        );
    }

    #[Test]
    public function configuresTheClientForR2(): void
    {
        static::assertSame(
            [
                'version'                      => 'latest',
                'region'                       => 'auto',
                'endpoint'                     => 'https://a1b2c3d4e5f6.r2.cloudflarestorage.com',
                'credentials'                  => [
                    'key'    => 'AKIAEXAMPLE',
                    'secret' => 'secret',
                ],
                'use_path_style_endpoint'      => true,
                'request_checksum_calculation' => 'when_required',
                'response_checksum_validation' => 'when_required',
            ],
            AccountFactory::make()->clientConfig(),
        );
    }

    #[Test]
    public function fallsBackToTheAutoRegionWhenNoneIsSet(): void
    {
        static::assertSame(
            'auto',
            AccountFactory::make(
                region: '',
            )->clientConfig()['region'],
        );
    }

    #[Test]
    public function keepsARegionThatIsSet(): void
    {
        static::assertSame(
            'wnam',
            AccountFactory::make(
                region: 'wnam',
            )->clientConfig()['region'],
        );
    }
}
