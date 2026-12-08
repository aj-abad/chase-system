using System.Data.Common;
using System.Security.Cryptography;
using System.Text;

namespace Chase.Etl;

internal sealed class ImportRunner(LegacySettings master, TargetSettings target, BackupInputs inputs, IProgress<string> output, IProgress<int> completion)
{
    private readonly SqlServerRestore restore = new(master);
    private int completed;
    public bool ResetStarted { get; private set; }

    public Task<ImportPlan> Preflight(CancellationToken token) => Task.Run(() =>
    {
        try
        {
            var backups = inputs.Files;
            using var database = new JobContext(master, target, output, token);
            var (name, fingerprint) = Identify(database);
            TargetSchema.Verify(database);
            var restorations = restore.Prepare(backups, token);
            var capacity = ImportPlan.Capacity(TargetConnections(database), restore.AvailableConnections(token));
            if (capacity < 1)
                throw new InvalidOperationException("The source or target has no spare database connections for migration.");
            return new ImportPlan(name, fingerprint, restorations, capacity);
        }
        catch (Exception error)
        {
            token.ThrowIfCancellationRequested();
            throw new InvalidOperationException(Redact(ErrorText(error)), error);
        }
    }, token);

    public async Task Migrate(ImportPlan plan, CancellationToken token)
    {
        try
        {
            await Task.Run(() => RunPhases(plan, token), token).ConfigureAwait(false);
        }
        catch (Exception error)
        {
            token.ThrowIfCancellationRequested();
            throw new InvalidOperationException(Redact(ErrorText(error)), error);
        }
    }

    private async Task RunPhases(ImportPlan plan, CancellationToken token)
    {
        using var database = new JobContext(master, target, output, token);
        VerifyTarget(database, plan);
        if (!database.Scalar("SELECT pg_try_advisory_lock(15042026, 8050)").Truthy)
            throw new InvalidOperationException("Another Chase process is changing this database.");
        var owner = database.Scalar("SELECT pg_backend_pid()");
        TargetSchema.Verify(database);

        var sqlConnections = restore.AvailableConnections(token);
        if (sqlConnections < 1) throw new InvalidOperationException("SQL Server has no spare connections for restoring the backups.");
        AccountingStaging? staging = null;
        try
        {
            await RestoreBackups(plan.Backups, ImportPlan.Capacity(int.MaxValue, sqlConnections), token).ConfigureAwait(false);
            var source = master.ForDatabase(plan.Backups.Single(backup => backup.Set.Input.Role == BackupRole.Rms).Name);
            using (var restoredRms = new JobContext(source, target, output, token))
                ValidateSource(restoredRms);

            var capacity = Math.Min(plan.WorkerCapacity, ImportPlan.Capacity(TargetConnections(database), restore.AvailableConnections(token)));
            if (capacity < 1)
                throw new InvalidOperationException("The source or target has no spare database connections for migration.");

            staging = new AccountingStaging();
            staging.Create(database);
            await StageAccounting(staging, plan, owner, capacity, token).ConfigureAwait(false);
            await ImportApplication(source, staging, database, plan, owner, capacity, token).ConfigureAwait(false);
        }
        finally
        {
            if (staging is not null) RemoveStaging(staging, plan);
            restore.RemoveRestoredDatabases(output);
        }
    }

    private async Task RestoreBackups(RestorePlan[] backups, int capacity, CancellationToken token)
    {
        var workers = Math.Min(backups.Length, capacity);
        output.Report($"Restoring SQL Server backups · {backups.Length} files · {workers} concurrent");
        await Parallel.ForEachAsync(backups, new ParallelOptions
        {
            MaxDegreeOfParallelism = workers,
            CancellationToken = token
        }, (backup, workerToken) =>
        {
            var label = backup.Set.Input.Label;
            try
            {
                restore.Restore(backup, new JobProgress(output, label, Redact), workerToken);
                Advance();
                return ValueTask.CompletedTask;
            }
            catch (Exception error)
            {
                workerToken.ThrowIfCancellationRequested();
                throw new InvalidOperationException($"{label} backup restore failed. {Redact(ErrorText(error))}", error);
            }
        }).ConfigureAwait(false);
    }

    private async Task StageAccounting(AccountingStaging staging, ImportPlan plan,
        Value owner, int capacity, CancellationToken token)
    {
        var sources = AccountingSource.All;
        var workers = Math.Min(sources.Length, capacity);
        output.Report($"Loading restored accounting data · {sources.Length} databases · {workers} concurrent");
        await Parallel.ForEachAsync(sources, new ParallelOptions
        {
            MaxDegreeOfParallelism = workers,
            CancellationToken = token
        }, (accounting, workerToken) =>
        {
            try
            {
                var restored = plan.Backups.Single(backup => backup.Set.Input.Role == accounting.Role);
                var source = master.ForDatabase(restored.Name);
                var progress = new JobProgress(output, accounting.Label, Redact);
                using var database = new JobContext(source, target, progress, workerToken);
                VerifyTarget(database, plan);
                EnsureOwner(database, owner);
                AccountingStageLoader.Load(accounting, staging, database);
                Advance();
                return ValueTask.CompletedTask;
            }
            catch (Exception error)
            {
                workerToken.ThrowIfCancellationRequested();
                throw new InvalidOperationException($"{accounting.Label} staging failed. {Redact(ErrorText(error))}", error);
            }
        }).ConfigureAwait(false);
    }

    private void RemoveStaging(AccountingStaging staging, ImportPlan plan)
    {
        try
        {
            using var cleanup = new JobContext(master, target, output, CancellationToken.None);
            VerifyTarget(cleanup, plan);
            staging.Drop(cleanup);
        }
        catch (Exception error)
        {
            output.Report("Warning: Could not remove the temporary accounting staging data. " + Redact(ErrorText(error)));
        }
    }

    private async Task ImportApplication(LegacySettings source, AccountingStaging staging, JobContext database, ImportPlan plan,
        Value owner, int capacity, CancellationToken token)
    {
        output.Report("Recreating the target public schema.");
        TargetSchema.Clear(database);
        ResetStarted = true;
        TargetSchema.Apply(database);
        database.ReloadTargetTypes();
        Advance();

        var phaseNumber = 0;
        foreach (var phase in JobCatalog.Phases)
        {
            var phaseLabel = $"Phase {++phaseNumber} of {JobCatalog.Phases.Length}";
            foreach (var group in phase)
            {
                var workers = Math.Min(group.Length, capacity);
                output.Report($"{phaseLabel} · {group.Length} jobs · {workers} concurrent");
                await Parallel.ForEachAsync(group, new ParallelOptions
                {
                    MaxDegreeOfParallelism = workers,
                    CancellationToken = token
                }, (name, workerToken) =>
                {
                    RunJob(name, source, staging, plan, owner, workerToken);
                    return ValueTask.CompletedTask;
                }).ConfigureAwait(false);
            }
        }

        output.Report("Assigning user roles and synchronizing PostgreSQL sequences.");
        TargetSchema.Finalize(database);
        Advance();
    }

    private void RunJob(string name, LegacySettings source, AccountingStaging staging, ImportPlan plan, Value owner, CancellationToken token)
    {
        var label = name["etl:".Length..];
        try
        {
            var progress = new JobProgress(output, label, Redact);
            using var database = new JobContext(source, target, progress, token, staging);
            VerifyTarget(database, plan);
            EnsureOwner(database, owner);
            progress.Report("Started.");
            JobCatalog.Create(name, database).Run();
            progress.Report("Completed.");
            Advance();
        }
        catch (Exception error)
        {
            token.ThrowIfCancellationRequested();
            throw new InvalidOperationException($"{label} failed. {Redact(ErrorText(error))}", error);
        }
    }

    private static void EnsureOwner(JobContext database, Value owner)
    {
        if (!database.Scalar("""
            SELECT EXISTS (
                SELECT 1 FROM pg_locks
                WHERE locktype = 'advisory' AND database = (SELECT oid FROM pg_database WHERE datname = current_database())
                    AND classid = 15042026 AND objid = 8050 AND objsubid = 2 AND granted AND pid = ?
            )
            """, false, owner).Truthy)
            throw new InvalidOperationException("The migration lost its database maintenance lock.");
    }

    private void Advance() => completion.Report(Interlocked.Increment(ref completed));
    private string Redact(string text) => target.Redact(master.Redact(text));
    private static string ErrorText(Exception error) =>
        error is Npgsql.PostgresException { Hint: { Length: > 0 } hint } ? error.Message + Environment.NewLine + hint : error.Message;

    private static void VerifyTarget(JobContext database, ImportPlan plan)
    {
        if (Identify(database).Fingerprint != plan.Fingerprint)
            throw new InvalidOperationException("The PostgreSQL target changed after preflight. Review it and start again.");
    }

    private static (string Name, string Fingerprint) Identify(JobContext database)
    {
        var row = database.Query("""
            SELECT datname AS database, oid::text AS oid,
                   COALESCE(host(inet_server_addr()), 'local') AS address,
                   COALESCE(inet_server_port()::text, current_setting('port')) AS port
            FROM pg_database WHERE datname = current_database()
            """).Items.Single();
        var address = row["address"].String;
        if (address.Contains(':')) address = "[" + address + "]";
        var display = $"{row["database"]} at {address}:{row["port"]}";
        var key = string.Join('\0', row.Items.Select(value => value.String));
        return (display, Convert.ToHexString(SHA256.HashData(Encoding.UTF8.GetBytes(key))));
    }

    private static void ValidateSource(JobContext database)
    {
        var inaccessible = new List<string>();
        foreach (var table in JobCatalog.LegacyTables)
        {
            try { database.Query("SELECT TOP (0) * FROM " + JobContext.QuoteSourcePath(table), legacy: true); }
            catch (DbException error) when (error is System.Data.Odbc.OdbcException odbc
                && odbc.Errors.Cast<System.Data.Odbc.OdbcError>().Any(entry => entry.NativeError is 208 or 229))
            {
                inaccessible.Add(table);
            }
        }
        if (inaccessible.Count > 0)
            throw new InvalidOperationException("Missing or unreadable legacy tables: " + string.Join(", ", inaccessible) + ".");

        database.Query("SELECT TOP (0) DOCNO, T6DOC, SITYPE FROM [TSIX3]", legacy: true);
        database.Query("SELECT TOP (0) TLEADCODE, TLEADNAME FROM [WRR1]", legacy: true);
        EtlValuePoints.ValidateSource(database);
    }

    private static int TargetConnections(JobContext database) => (int)database.Scalar("""
            WITH active AS (
                SELECT count(*) AS total, count(*) FILTER (WHERE datname = current_database()) AS database,
                       count(*) FILTER (WHERE usename = current_user) AS role
                FROM pg_stat_activity WHERE backend_type = 'client backend'
            ), limits AS (
                SELECT datconnlimit AS database, rolconnlimit AS role
                FROM pg_database, pg_roles WHERE datname = current_database() AND rolname = current_user
            )
            SELECT greatest(0, least(
                current_setting('max_connections')::int - current_setting('superuser_reserved_connections')::int
                    - coalesce(current_setting('reserved_connections', true)::int, 0) - active.total,
                CASE WHEN limits.database < 0 THEN 2147483647 ELSE limits.database - active.database END,
                CASE WHEN limits.role < 0 THEN 2147483647 ELSE limits.role - active.role END
            ))::int FROM active, limits
            """).Integer;

    private sealed class JobProgress(IProgress<string> output, string name, Func<string, string> redact) : IProgress<string>
    {
        public void Report(string message) => output.Report($"[{name}] {redact(message)}");
    }
}
