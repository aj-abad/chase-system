# Chase RMS

`client/` contains the Nuxt app and `server/` contains the Laravel API.

## Build the Windows executable

Run `pnpm run build:windows` from the repository root. The release build uses Node.js 24, the pnpm version in the root manifest, Composer 2, PHP 8.4 or 8.5, PowerShell 7, Git, the Windows .NET Framework compiler, the .NET 10 SDK, and `tar.exe` with Zstandard support.

The build writes `dist/ChaseRMS.exe` and `dist/ChaseETL.exe`. The launcher contains the static Nuxt app, Laravel, and its production Composer libraries. Install PHP with `pdo_pgsql` and the extensions required by Composer for the launcher. Enable `pdo_sqlite` if you use the SQLite SMS import. The importer contains the compiled .NET transformation workers, a PostgreSQL schema snapshot, and the Windows x64 PostgreSQL 16 backup tool.

## Run on Windows

1. Put `ChaseRMS.exe` in a writable folder and open it. On a new installation, enter the connection for an existing PostgreSQL database and choose **Test and save**. The launcher saves the validated connection in Windows Credential Manager.
2. Use the LAN link in the launcher. To change an existing connection or choose an optional SQLite SMS source, stop Chase and open **Database settings** or **SMS source**. An empty SMS source path disables import and keeps existing messages available.
3. Use `--lan-ip 192.168.1.20` with the host's actual IPv4 address when it has several network adapters.

On startup, Chase checks TCP **3000** for the SPA, **8000** for the API, and **8090** for Reverb. The window lists unavailable ports. With `--headless`, Chase prints the diagnostic and exits with code **2**.

The Windows build bundles its Laravel defaults. The launcher supplies network settings and app keys to PHP at startup and stores the keys with Windows DPAPI under the account running Chase. It runs the API, SPA, Reverb, and queue worker together over HTTP. Normal launches use a graphical window with silent subprocesses. Use **Stop** in the window or **Ctrl+C** in headless mode.

`--init` unpacks the application for scripted setup. In PowerShell, `Start-Process -Wait -PassThru` waits for the graphical executable to finish initialization. `--headless` emits diagnostic output and normally uses the saved Windows credentials. For automation, it can use a `DB_URL` or the `DB_HOST`, `DB_DATABASE`, and `DB_USERNAME` process variables with optional port, password, and SSL settings. These connection overrides last for that run.

Chase applies pending Laravel migrations before starting the HTTP servers. If the database already contains tables, the launcher first saves a PostgreSQL archive in **Chase backups**. The pre-upgrade backup uses fast compression and displays the archive size and elapsed time as it progresses. A backup or migration failure stops startup.

To upgrade an existing installation, close the launcher and put the new `ChaseRMS.exe` and `ChaseETL.exe` in the installation folder. The launcher imports the saved PostgreSQL connection, existing encryption keys, and any SMS source and backup settings from the legacy `.env`. After validating and saving the connection, it protects the old settings with DPAPI and removes the plaintext `.env`. The older `Chase-data/app/server` layout is also supported. A move to another PC or Windows account requires transferring and re-protecting any keys needed to read existing encrypted data.

## Manage backups in Windows

In the launcher, **Back up now** creates a manual copy and **Open folder** opens the `Chase backups` directory next to `ChaseRMS.exe`. **Backup settings** lets you set the automatic interval and the number of automatic copies to keep. The defaults are one automatic backup every eight hours while Chase runs and 20 automatic copies per database. The next automatic backup is due one interval after the latest automatic or pre-upgrade backup for the same database. Manual and pre-upgrade backups stay in the folder until deleted.

Keep `ChaseETL.exe` beside `ChaseRMS.exe` to use the bundled PostgreSQL backup tool. Leave the `pg_dump.exe` path blank in **Backup settings** and Chase extracts the tool from the companion executable when it needs a backup. Chase checks `PATH` when the companion bundle is unavailable. For a newer PostgreSQL server, select a `pg_dump.exe` from the server's major version. The bundled tool's license notices are extracted under `Chase-data/backup-tools/<version>/postgresql/licenses`.

The launcher reads the previous backup interval, retention, and `pg_dump` path on its first run. Older archives can be found under `Chase-data/storage/app/backups`, `Chase-data/storage/app/upgrade-backups`, and `Chase-data/storage/snapshots`. The `.dump` files are PostgreSQL custom archives that can be inspected or restored with `pg_restore`.

## GitHub Releases

Push a version tag such as `v0.1.0` to GitHub to build, verify, and publish both executables. The release also includes the launcher under the `Chase.exe` asset name for existing automatic updaters. Tags such as `v0.1.0-rc.1` publish as prereleases.

Release builds check their GitHub repository for a newer stable release after the port and database checks. The launcher verifies the published SHA-256 digest, replaces the executable after it exits, and keeps the prior binary at `Chase-data/Chase.previous.exe`. Use `--no-update` to skip the release check for a startup. Set `CHASE_GITHUB_TOKEN` in the launcher’s environment with read access to releases for a private repository. Local builds can select a feed with `-Repository owner/repo -ReleaseTag v1.0.0` on `build.ps1`.

## Import the legacy database

**Every run erases every table and all data in the target PostgreSQL public schema.** The importer recreates the Chase schema and imports the source records. Stop Chase and any other applications writing to the target database first.

Install the x64 .NET 10 Desktop Runtime, Microsoft ODBC Driver 17 or 18 for SQL Server, and a local SQL Server instance that can restore the source backups. Put `ChaseETL.exe` beside the installation’s `Chase-data` folder and run it under the Windows account that saved the connection in `ChaseRMS.exe`. Select three full SQL Server `.bak` files for RMS, Payables (`acc`), and Credit Notes (`ar`), then confirm the PostgreSQL target.

ChaseETL uses Windows authentication and defaults to `(localdb)\MSSQLLocalDB`. Enter a different local instance if the backups need a larger or newer SQL Server engine. The Windows login needs permission to restore databases and the SQL Server service needs read access to the selected files. ChaseETL restores the backups under temporary names, checks the RMS tables, and loads temporary accounting staging before resetting `public`. The PostgreSQL login needs permission to create schemas, recreate `public`, and set `session_replication_role` for bulk loading.

The importer runs the dependency groups in order and fills each group up to the CPU, memory, and database connection limits. The window shows progress and errors. If a run stops after the reset, start a new run to recreate the target and import it again.

The legacy source has no defined mapping for `VPTS1` or `VPTS2`. If either table contains records, ChaseETL reports it before resetting the target.

Run `pnpm run build:etl` to publish just the importer. After changing the Laravel PostgreSQL migrations or the RBAC catalog, run `php artisan migrate`, `php artisan rbac:sync`, and `php artisan rbac:seed-profiles` against an empty development database. Export its public schema and seed rows with `pg_dump --schema=public --no-owner --no-privileges --no-comments --column-inserts`. Use `server/tools/windows-etl/update-schema.ps1 -DumpPath <file>` to refresh the SQL snapshot embedded in ChaseETL.
