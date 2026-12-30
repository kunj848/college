# InfinityFree Hosting Setup (`ndnakuminstitute.ct.ws`)

- **Account:** `if0_43801930`
- **FTPS Hostname:** `ftpupload.net` (verify in Control Panel → FTP Details)
- **Port:** `21`
- **Encryption:** **Explicit FTP over TLS (`AUTH TLS`)**, Passive Mode, Strict Certificate Verification ON
- **Remote Root:** `/ndnakuminstitute.ct.ws/htdocs/` (do NOT create an extra `ND.NAKUM.clg/` subfolder)
- **Single-File Limit:** `10 MB` (automatically enforced by `sync/validator.php` and `deployment/build-public.php`)
- **SSL Certificate:** Issue & install free SSL certificate in InfinityFree dashboard under **SSL Certificates** for `ndnakuminstitute.ct.ws`.
- **Important:** Do NOT upload `admin/`, `sync/`, `realtime/`, `database/`, `scripts/`, `tests/`, `.env*`, or `storage/*.json`.
