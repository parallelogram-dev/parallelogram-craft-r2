<?php

declare(strict_types=1);

namespace parallelogram\r2;

use function rtrim;
use function trim;

/**
 * Where a filesystem's files live: a bucket, a folder within it, and the
 * public base URL they are served from, with every environment reference
 * already resolved.
 *
 * @api
 */
final readonly class Location
{
    public function __construct(
        public string $bucket,
        public string $subfolder = '',
        public string $publicBaseUrl = '',
    ) {}

    public function hasUrls(): bool
    {
        return '' !== $this->publicBaseUrl;
    }

    /**
     * The object key prefix: the subfolder with one trailing slash, or
     * nothing for the bucket root.
     */
    public function prefix(): string
    {
        $subfolder = trim($this->subfolder, characters: '/');

        return '' === $subfolder ? '' : "{$subfolder}/";
    }

    /**
     * The base URL with the subfolder appended, or null when the files have
     * no URLs.
     */
    public function rootUrl(): ?string
    {
        $base = rtrim($this->publicBaseUrl, characters: '/');

        return '' === $base ? null : "{$base}/{$this->prefix()}";
    }
}
