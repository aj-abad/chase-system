# Chase RMS

`client/` contains the Nuxt app and `server/` contains the Laravel API.

## Build the Windows executable

Run `pnpm run build:windows` from the repository root. The release build uses Node.js 24, the pnpm version in the root manifest, Composer 2, PHP 8.4 or 8.5, PowerShell 7, Git, the Windows .NET Framework compiler, and the .NET 10 SDK.

The build writes `dist/Chase.exe` and `dist/ChaseETL.exe`. The launcher contains the static Nuxt app, Laravel, and its production Composer libraries. Install PHP with `pdo_pgsql` and the extensions required by Composer for the launcher. The importer contains the compiled .NET transformation workers and a PostgreSQL schema snapshot.

## Run on Windows

1. Put `Chase.exe` in a writable folder and run `.\Chase.exe --init` in PowerShell to create `Chase-data/.env`.
2. Configure the `DB_*` values for an existing PostgreSQL database. The defaults are `127.0.0.1:5432`, database `rms`, and user `chase`. The launcher's **Database settings** button opens this file when Chase is stopped.
3. Open `Chase.exe`. The window starts the services and shows the LAN link. Use `--lan-ip 192.168.1.20` with the host's actual IPv4 address when it has several network adapters.

On startup, Chase checks TCP **3000** for the SPA, **8000** for the API, and **8090** for Reverb. The window lists unavailable ports. With `--headless`, Chase prints the diagnostic and exits with code **2**.

The launcher updates the URLs, allowed SPA origins, and session and Reverb network settings in the managed block of Laravel's `.env`. It runs the API, SPA, Reverb, and queue worker together. Use **Stop** in the window or **Ctrl+C** in headless mode. The PHP HTTP servers serve a LAN installation over HTTP.

Chase applies pending Laravel migrations before starting the HTTP servers. If the database already contains tables, the launcher first saves a PostgreSQL archive in **Chase backups**. A backup or migration failure stops startup. To move from the original launcher, replace `Chase.exe` in the existing installation once. The launcher imports the configuration and storage from `Chase-data/app/server` and extracts later packages under `Chase-data/versions`.

## Manage backups in Windows

In the launcher, **Back up now** creates a manual copy and **Open folder** opens the `Chase backups` directory next to `Chase.exe`. **Backup settings** lets you set the automatic interval, the number of automatic copies to keep, and the path to `pg_dump.exe` if it is outside PATH. The defaults are one automatic backup every eight hours while Chase runs and 20 automatic copies per database. Manual and pre-upgrade backups stay in the folder until deleted.

The launcher reads the previous backup interval, retention, and `pg_dump` path on its first run. Older archives can be found under `Chase-data/storage/app/backups`, `Chase-data/storage/app/upgrade-backups`, and `Chase-data/storage/snapshots`. The `.dump` files are PostgreSQL custom archives that can be inspected or restored with `pg_restore`.

## GitHub Releases

Push a version tag such as `v0.1.0` to GitHub to build, verify, and publish both executables. Tags such as `v0.1.0-rc.1` publish as prereleases.

Release builds check their GitHub repository for a newer stable release on startup, after the port checks. The launcher verifies the published SHA-256 digest, replaces the executable after it exits, and keeps the prior binary at `Chase-data/Chase.previous.exe`. Use `--no-update` to skip the release check for a startup. Set `CHASE_GITHUB_TOKEN` in the launcher’s environment with read access to releases for a private repository. Local builds can select a feed with `-Repository owner/repo -ReleaseTag v1.0.0` on `build.ps1`.

## Import the legacy database

**Every run erases every table and all data in the target PostgreSQL public schema.** The importer recreates the Chase schema and imports the source records. Stop Chase and any other applications writing to the target database first.

Install the x64 .NET 10 Desktop Runtime, Microsoft ODBC Driver 17 or 18 for SQL Server, and a local SQL Server instance that can restore the source backups. Put `ChaseETL.exe` beside the installation’s `Chase-data` folder. Select three full SQL Server `.bak` files for RMS, Payables (`acc`), and Credit Notes (`ar`), then confirm the PostgreSQL target read from `Chase-data/.env`.

ChaseETL uses Windows authentication and defaults to `(localdb)\MSSQLLocalDB`. Enter a different local instance if the backups need a larger or newer SQL Server engine. The Windows login needs permission to restore databases and the SQL Server service needs read access to the selected files. ChaseETL restores the backups under temporary names, checks the RMS tables, and loads temporary accounting staging before resetting `public`. The PostgreSQL login needs permission to create schemas, recreate `public`, and set `session_replication_role` for bulk loading.

The importer runs the dependency groups in order and fills each group up to the CPU, memory, and database connection limits. The window shows progress and errors. If a run stops after the reset, start a new run to recreate the target and import it again.

The legacy source has no defined mapping for `VPTS1` or `VPTS2`. If either table contains records, ChaseETL reports it before resetting the target.

Run `pnpm run build:etl` to publish just the importer. After changing the Laravel PostgreSQL migrations or the RBAC catalog, run `php artisan migrate`, `php artisan rbac:sync`, and `php artisan rbac:seed-profiles` against an empty development database. Export its public schema and seed rows with `pg_dump --schema=public --no-owner --no-privileges --no-comments --column-inserts`. Use `server/tools/windows-etl/update-schema.ps1 -DumpPath <file>` to refresh the SQL snapshot embedded in ChaseETL.
