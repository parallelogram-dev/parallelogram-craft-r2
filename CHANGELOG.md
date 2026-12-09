# Release Notes for Parallelogram R2

## 0.1.0 - 2026-12-09

### Added
- A **Cloudflare R2** filesystem type for Craft CMS 5 volumes, built on `craftcms/flysystem` and the AWS SDK's S3 client. Settings: account ID, access key ID, secret access key, bucket, subfolder, public base URL, endpoint and region, every one of which may reference an environment variable.
- The public base URL is the bucket's custom domain. Files have URLs only while it is set, and the subfolder is appended to it, so one bucket can hold several filesystems. Craft's own "Base URL" settings are hidden in its favour.
- The endpoint defaults to `https://{accountId}.r2.cloudflarestorage.com`; set it for a jurisdiction endpoint such as `https://{accountId}.eu.r2.cloudflarestorage.com`. The region defaults to `auto`, which R2 expects.
- Requests use path-style addressing and calculate or check integrity checksums only where S3 requires them, because R2 rejects the checksums newer AWS SDKs add to every upload by default.
- R2 has no object ACLs: the ACL is dropped from every PutObject, CopyObject and multipart upload, a file's visibility is reported without asking R2, and changing it does nothing.
