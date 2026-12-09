<?php

declare(strict_types=1);

namespace parallelogram\r2\test\TestAsset\Factory;

use parallelogram\r2\Account;

/**
 * @internal
 */
final class AccountFactory
{
    public const string ACCOUNT_ID = 'a1b2c3d4e5f6';

    public static function make(string $endpoint = '', string $region = Account::DEFAULT_REGION): Account
    {
        return new Account(
            accountId: self::ACCOUNT_ID,
            accessKeyId: 'AKIAEXAMPLE',
            secretAccessKey: 'secret',
            endpoint: $endpoint,
            region: $region,
        );
    }
}
