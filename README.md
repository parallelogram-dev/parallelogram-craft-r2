# Parallelogram R2

A **Cloudflare R2** filesystem type for Craft CMS 5. Point a volume at an R2 bucket, or a folder within one, and serve its files from the bucket's custom domain. Built on `craftcms/flysystem`, Pixel & Tonic's base for Flysystem filesystem types, and the AWS SDK's S3 client.

It exists because the official Amazon S3 plugin has no custom endpoint setting, and a site that keeps its originals and its image variants in R2 wants both volumes on one bucket, each under its own folder and URL.

## Requirements

- PHP 8.3 or later
- Craft CMS 5.6 or later
- A Cloudflare account with R2 enabled

## Installation

The plugin is installed from its GitHub repository. In your project's `composer.json`, add the repository alongside the other Parallelogram plugins, then require it:

```json
"repositories": [
    {
        "name": "parallelogram-r2",
        "type": "vcs",
        "url": "git@github.com:parallelogram-dev/parallelogram-craft-r2.git",
        "no-api": true
    }
]
```

```bash
composer require parallelogram/craft-r2:^0.1
php craft plugin/install p-r2
```

Until a version is tagged, require `dev-main` instead of `^0.1`.

## Setting up R2

1. **Create a bucket.** In the Cloudflare dashboard, go to R2 → Create bucket. The name is the plugin's *Bucket* setting. Leave the location on Automatic unless you need a jurisdiction (see *Endpoint* below).
2. **Create an API token.** R2 → Manage R2 API Tokens → Create API token. Give it **Object Read & Write**, scoped to the bucket. Cloudflare shows the *Access Key ID* and *Secret Access Key* once; keep them in `.env`, not in project config.
3. **Note the account ID.** It is on the R2 overview page and in the S3 endpoint Cloudflare shows with the token, `https://<accountId>.r2.cloudflarestorage.com`.
4. **Add a custom domain** so the files have public URLs: open the bucket → Settings → Custom Domains → Connect Domain, using a hostname on a zone in the same account, for example `cdn.example.com`. Cloudflare serves the bucket at that domain over its CDN. The r2.dev development URL also works but is rate limited and not for production.

Put the values in `.env`:

```dotenv
R2_ACCOUNT_ID="…"
R2_ACCESS_KEY_ID="…"
R2_SECRET_ACCESS_KEY="…"
R2_BUCKET="example-media"
R2_PUBLIC_URL="https://cdn.example.com"
```

## Creating the filesystem

Settings → Filesystems → New filesystem, type **Cloudflare R2**. Every setting may reference an environment variable (`$R2_BUCKET`), and the form suggests them as you type.

| Setting | Meaning |
| --- | --- |
| **Account ID** | Names the account's S3 endpoint. Needed unless *Endpoint* is set. |
| **Access Key ID** / **Secret Access Key** | The API token's key pair. Required. |
| **Bucket** | The bucket name. Required. |
| **Subfolder** | A folder within the bucket to use as this filesystem's root, e.g. `uploads`. Leave blank for the whole bucket. One bucket can hold several filesystems this way. |
| **Public Base URL** | The bucket's custom domain, e.g. `https://cdn.example.com`. The subfolder is appended, so files in `uploads` are served from `https://cdn.example.com/uploads/`. Leave blank and the files have no public URLs. |
| **Endpoint** | Leave blank for `https://{accountId}.r2.cloudflarestorage.com`. Set it for a jurisdiction, e.g. `https://{accountId}.eu.r2.cloudflarestorage.com`. |
| **Region** | `auto`, which R2 expects. |

Craft's own "Files in this filesystem have public URLs" and "Base URL" settings are hidden for this type: the *Public Base URL* decides both.

Then create a volume on the filesystem as usual. For image variants made by Parallelogram Images, make a second filesystem on the same bucket with its own subfolder (for example `asset/variant`) and choose it as the variant filesystem.

## How it talks to R2

- Requests use **path-style** addressing (`https://<accountId>.r2.cloudflarestorage.com/<bucket>/<key>`), so the bucket is never a hostname.
- Integrity checksums are only calculated or checked **where S3 requires them**. Since early 2025 the AWS SDK adds a CRC checksum to every upload by default, and R2 rejects it.
- R2 has **no object ACLs**. The ACL that Flysystem and the SDK put on every upload and copy is dropped before the request is built, a file's visibility is answered without asking R2, and changing it does nothing. Whether files are public is decided by the bucket's custom domain, not per file.
- Nothing is purged from Cloudflare's cache when a file changes; the plugin only talks to the bucket. Cloudflare caches the custom domain by the zone's cache rules, so either turn on Craft's `revAssetUrls` setting, which adds the file's modification time to asset URLs so a replaced file gets a new one, or purge the domain yourself.

## Development

```bash
composer install
composer check
```

`composer check` runs `mago fmt --check`, `mago lint`, `mago analyze` and the unit tests. Check `composer.json` with `composer validate --no-plugins`: when the root package is itself a Craft plugin, `craftcms/plugin-installer` 1.6.0 fails while registering it under Composer 2.10 (`findShortestPathCode` is given a relative vendor path), before `validate` runs.

### What the unit tests cover

Everything that doesn't need a running Craft: the endpoint from the account ID or an override, the key prefix and root URL from the subfolder and base URL, resolving environment references in the settings, the S3 client configuration, and, through a recording SDK handler, that uploads and copies go to the right path-style URL with no ACL or checksum headers.

### Still to test against Craft (TODO)

There is no Craft sandbox on the development machine yet, so these are not tested and should be, in a Craft integration suite like the one Parallelogram Images runs from its sandbox project:

- The type appears under Settings → Filesystems and its settings form renders and saves, with the parsed-value checks `EnvAttributeParserBehavior` adds to validation, including a setting whose variable is unset (the behaviour assigns null, which is why the settings are nullable).
- Against a real bucket: upload (including a file over 16 MB, which the SDK sends as a multipart upload), rename (CopyObject then delete), move between folders, `deleteDirectory` (DeleteObjects), and that Craft's asset URLs come out as `https://cdn.example.com/<subfolder>/<path>`.
- Image transforms and indexing on an R2 volume.

## Licence

The Craft Licence. See [LICENSE.md](LICENSE.md).
