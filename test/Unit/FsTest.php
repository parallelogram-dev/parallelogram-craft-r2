<?php

declare(strict_types=1);

namespace parallelogram\r2\test\Unit;

use Closure;
use craft\behaviors\EnvAttributeParserBehavior;
use Override;
use parallelogram\r2\Account;
use parallelogram\r2\Fs;
use parallelogram\r2\Location;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function array_keys;
use function is_array;
use function putenv;

/**
 * Fs with its environment references resolved. What needs a running Craft
 * (validation, the settings form, the live adapter) is covered by the Craft
 * suite the README describes.
 *
 * @internal
 */
#[CoversClass(Fs::class)]
#[UsesClass(Account::class)]
#[UsesClass(Location::class)]
#[Group('unit')]
final class FsTest extends TestCase
{
    private const array ENV = [
        'P_R2_TEST_ACCOUNT_ID' => 'a1b2c3d4e5f6',
        'P_R2_TEST_ACCESS_KEY' => 'AKIAEXAMPLE',
        'P_R2_TEST_SECRET'     => 'secret',
        'P_R2_TEST_BUCKET'     => 'tempo',
        'P_R2_TEST_BASE_URL'   => 'https://cdn.example.test/',
        'P_R2_TEST_EMPTY'      => '',
    ];

    /**
     * The condition under which the account ID is required.
     */
    private static function accountIdCondition(): Closure
    {
        foreach (self::fs()->rules() as $rule) {
            if (! is_array($rule) || 'accountId' !== ($rule[0] ?? null)) {
                continue;
            }

            static::assertSame('required', $rule[1] ?? null);
            static::assertInstanceOf(Closure::class, $rule['when'] ?? null);

            return $rule['when'];
        }

        static::fail('The account ID has no rule of its own.');
    }

    /**
     * @param array<string, string> $settings
     */
    private static function fs(array $settings = []): Fs
    {
        return new Fs([
            'accountId'       => '$P_R2_TEST_ACCOUNT_ID',
            'accessKeyId'     => '$P_R2_TEST_ACCESS_KEY',
            'secretAccessKey' => '$P_R2_TEST_SECRET',
            'bucket'          => '$P_R2_TEST_BUCKET',
            'subfolder'       => 'uploads',
            'publicBaseUrl'   => '$P_R2_TEST_BASE_URL',
            ...$settings,
        ]);
    }

    /**
     * Craft's environment parser assigns the variable's value, null when it
     * is unset, back to the setting while validating.
     */
    #[Test]
    public function acceptsNullWhileValidating(): void
    {
        $fs         = self::fs();
        $fs->bucket = null;

        static::assertSame('', $fs->location()->bucket);
    }

    #[Test]
    public function checksRequiredSettingsAfterResolvingReferences(): void
    {
        $parser = self::fs()->behaviors()['parser'] ?? null;

        static::assertIsArray($parser);
        static::assertSame(EnvAttributeParserBehavior::class, $parser['class']);
        static::assertSame(
            [
                'accessKeyId',
                'accountId',
                'bucket',
                'endpoint',
                'publicBaseUrl',
                'region',
                'secretAccessKey',
                'subfolder',
            ],
            $parser['attributes'] ?? null,
        );
    }

    #[Test]
    public function hasNoUrlsWhenTheBaseUrlIsAnEmptyOrMissingVariable(): void
    {
        static::assertFalse(self::fs(['publicBaseUrl' => '$P_R2_TEST_EMPTY'])->hasUrls);
        static::assertFalse(self::fs(['publicBaseUrl' => '$P_R2_TEST_UNDEFINED'])->hasUrls);
        static::assertNull(self::fs(['publicBaseUrl' => ''])->getRootUrl());
    }

    #[Test]
    public function hasUrlsAndARootUrlWhenABaseUrlIsSet(): void
    {
        $fs = self::fs();

        static::assertTrue($fs->hasUrls);
        static::assertSame('https://cdn.example.test/uploads/', $fs->getRootUrl());
    }

    #[Test]
    public function hidesCraftsOwnUrlSettings(): void
    {
        $fs = self::fs();

        static::assertFalse($fs->getShowHasUrlSetting());
        static::assertFalse($fs->getShowUrlSetting());
    }

    #[Test]
    public function isNamedCloudflareR2(): void
    {
        static::assertSame('Cloudflare R2', Fs::displayName());
    }

    #[Test]
    public function requiresAnAccountIdOnlyWithoutAnEndpoint(): void
    {
        $when = self::accountIdCondition();

        static::assertTrue($when(self::fs()));
        static::assertFalse($when(self::fs(['endpoint' => 'https://r2.example.test'])));
    }

    #[Test]
    public function requiresTheKeyPairAndBucket(): void
    {
        static::assertContains([['accessKeyId', 'secretAccessKey', 'bucket'], 'required'], self::fs()->rules());
    }

    #[Test]
    public function resolvesEnvironmentReferencesInTheAccount(): void
    {
        $account = self::fs(['endpoint' => ' https://r2.example.test '])->account();

        static::assertSame('a1b2c3d4e5f6', $account->accountId);
        static::assertSame('AKIAEXAMPLE', $account->accessKeyId);
        static::assertSame('secret', $account->secretAccessKey);
        static::assertSame('https://r2.example.test', $account->endpoint);
        static::assertSame('auto', $account->region);
    }

    #[Test]
    public function resolvesEnvironmentReferencesInTheLocation(): void
    {
        $location = self::fs()->location();

        static::assertSame('tempo', $location->bucket);
        static::assertSame('uploads', $location->subfolder);
        static::assertSame('https://cdn.example.test/', $location->publicBaseUrl);
    }

    #[Test]
    public function treatsAMissingVariableAsBlank(): void
    {
        static::assertSame('', self::fs(['bucket' => '$P_R2_TEST_UNDEFINED'])->location()->bucket);
    }

    #[Override]
    protected function setUp(): void
    {
        foreach (self::ENV as $name => $value) {
            putenv("{$name}={$value}");
        }
    }

    #[Override]
    protected function tearDown(): void
    {
        foreach (array_keys(self::ENV) as $name) {
            putenv($name);
        }
    }
}
