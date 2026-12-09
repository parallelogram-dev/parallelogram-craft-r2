<?php

declare(strict_types=1);

namespace parallelogram\r2;

use function rtrim;

/**
 * How to reach an R2 account over S3: its endpoint and an API token's key
 * pair, with every environment reference already resolved.
 *
 * @api
 */
final readonly class Account
{
    public const string DEFAULT_REGION = 'auto';

    public function __construct(
        public string $accountId,
        public string $accessKeyId,
        public string $secretAccessKey,
        public string $endpoint = '',
        public string $region = self::DEFAULT_REGION,
    ) {}

    /**
     * Options for the AWS SDK's S3 client.
     *
     * Path-style addressing keeps the bucket out of the hostname, and
     * checksums are only calculated or checked where S3 requires them: R2
     * rejects the integrity checksums newer SDKs add to every upload by
     * default.
     *
     * @return array{
     *     version: string,
     *     region: string,
     *     endpoint: string,
     *     credentials: array{key: string, secret: string},
     *     use_path_style_endpoint: bool,
     *     request_checksum_calculation: string,
     *     response_checksum_validation: string,
     * }
     */
    public function clientConfig(): array
    {
        return [
            'version'                      => 'latest',
            'region'                       => '' === $this->region ? self::DEFAULT_REGION : $this->region,
            'endpoint'                     => $this->endpoint(),
            'credentials'                  => [
                'key'    => $this->accessKeyId,
                'secret' => $this->secretAccessKey,
            ],
            'use_path_style_endpoint'      => true,
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
        ];
    }

    /**
     * The S3 endpoint: the override when one is set, otherwise the account's
     * own R2 endpoint.
     */
    public function endpoint(): string
    {
        $endpoint = rtrim($this->endpoint, characters: '/');

        return '' === $endpoint ? "https://{$this->accountId}.r2.cloudflarestorage.com" : $endpoint;
    }
}
