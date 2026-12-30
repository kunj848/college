# Security Checklist

- [x] Old domain (`ndnakumcollege.rf.gd`) untouched; FTPS root guard blocks accidental uploads to `rf.gd`.
- [x] Zero hardcoded hosting passwords, webhook secrets, or `localhost` URLs in deployable files.
- [x] Secrets stored outside every public webroot (`..\ndnakum-secrets\sync.env`) with NTFS ACL lock.
- [x] Explicit FTPS (`CURLUSESSL_ALL`, `CURLFTPAUTH_TLS`, strict TLS certificate verification) — never silently downgrades to unencrypted FTP.
- [x] Webhook signed with HMAC-SHA256 + `±300s` replay protection + event deduplication + constant-time compare.
- [x] WebSocket strictly read-only with `Origin` allowlist (`https://ndnakuminstitute.ct.ws`).
- [x] Private files excluded from public build (`admin/`, `sync/`, `realtime/`, `database/`, `scripts/`, `tests/`, `docs/`, `backups/`, `.env*`, `storage/*.json`, logs, SQL dumps).
- [x] Faculty confidential fields (mobile, CGPA, nursing registration) stripped prior to public export.
- [x] CSRF, RBAC, session auth, and CLI-only guards enforced on all sync endpoints and workers.
- [x] InfinityFree 10 MB per-file cap enforced prior to upload and ZIP build.
- [x] Secret redaction applied to all sync logs, errors, and admin UI responses.
