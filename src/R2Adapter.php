<?php

declare(strict_types=1);

namespace parallelogram\r2;

use Aws\S3\S3ClientInterface;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\FileAttributes;
use Override;

/**
 * The S3 adapter without object ACL calls, which R2 doesn't implement.
 *
 * Reading a file's visibility would call GetObjectAcl and changing it
 * PutObjectAcl, so every file reports the filesystem's visibility and setting
 * one does nothing. The ACL on writes is dropped by {@see ClientFactory}.
 *
 * @api
 */
final class R2Adapter extends AwsS3V3Adapter
{
    public function __construct(
        S3ClientInterface $client,
        string $bucket,
        string $prefix,
        private readonly string $fixedVisibility,
    ) {
        parent::__construct($client, $bucket, $prefix, null, null, [], false);
    }

    #[Override]
    public function setVisibility(string $path, string $visibility): void
    {
        // R2 has no PutObjectAcl, and nothing about a file changes its URL.
    }

    #[Override]
    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, $this->fixedVisibility);
    }
}
