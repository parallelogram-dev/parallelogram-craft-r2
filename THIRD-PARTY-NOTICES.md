# Third-party notices

No third-party code is included in this plugin. Its dependencies are installed by Composer under their own licences.

## Cloudflare R2 for Craft CMS, by Jarrod D Nix

The filesystem type was written after reading [jrrdnx/craft-cloudflare-r2](https://github.com/jrrdnx/craft-cloudflare-r2) (1.2.1, MIT licence) for the R2 behaviour it had already met, and it borrows two of its findings, written anew here:

- Flysystem's S3 adapter asks for a file's ACL when copying or moving it, and R2 has no object ACLs, so the adapter's `visibility()` is overridden to answer without a request (its 1.0.1 fix).
- `craft\helpers\App::parseEnv()` returns null for an environment variable that is set but empty, so every setting goes through one helper that turns that into an empty string (its 1.2.1 fix).

No code was copied.
