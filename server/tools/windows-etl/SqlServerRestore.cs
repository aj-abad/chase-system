using System.Collections.Concurrent;
using System.Data.Odbc;

namespace Chase.Etl;

internal sealed class SqlServerRestore(LegacySettings master)
{
    private readonly ConcurrentDictionary<string, byte> ownedDatabases = new();

    public RestorePlan[] Prepare(BackupInput[] inputs, CancellationToken token)
    {
        using var connection = Open();
        var paths = Read(connection, """
            SELECT CONVERT(nvarchar(4000), SERVERPROPERTY('InstanceDefaultDataPath')) AS data_path,
                   CONVERT(nvarchar(4000), SERVERPROPERTY('InstanceDefaultLogPath')) AS log_path,
                   (SELECT TOP (1) physical_name FROM sys.master_files WHERE database_id = 1 AND type = 0) AS master_data,
                   (SELECT TOP (1) physical_name FROM sys.master_files WHERE database_id = 1 AND type = 1) AS master_log
            """, token).Single();
        var dataPath = DirectoryFor(paths["data_path"], paths["master_data"]);
        var logPath = DirectoryFor(paths["log_path"], paths["master_log"]);
        var names = Guid.NewGuid().ToString("N");
        var plans = new List<RestorePlan>();
        foreach (var input in inputs)
        {
            token.ThrowIfCancellationRequested();
            try
            {
                var set = ReadHeader(connection, input, token);
                var name = $"chase_etl_{input.Role.ToString().ToLowerInvariant()}_{names}";
                var moved = Read(connection,
                    $"RESTORE FILELISTONLY FROM DISK = {Literal(input.Path)} WITH FILE = {set.Position}", token)
                    .Select((file, index) => PlanFile(file, name, index, dataPath, logPath)).ToArray();
                if (moved.Length == 0)
                    throw new InvalidDataException("The backup contains no database files.");
                plans.Add(new RestorePlan(set, name, moved));
            }
            catch (OdbcException error)
            {
                token.ThrowIfCancellationRequested();
                throw new InvalidDataException($"SQL Server could not read the {input.Label} backup ({input.FileName}). {master.Redact(error.Message)}", error);
            }
        }
        CheckFreeSpace(plans.SelectMany(plan => plan.Files));
        return plans.ToArray();
    }

    public void Restore(RestorePlan plan, IProgress<string> progress, CancellationToken token)
    {
        using var connection = Open();
        var expected = plan.Set;
        if (ReadHeader(connection, expected.Input, token) != expected)
            throw new InvalidDataException($"The {expected.Input.Label} backup changed after preflight. Review the selected file and start again.");
        if (Read(connection, $"SELECT DB_ID({Literal(plan.Name)}) AS existing", token).Single()["existing"].Truthy)
            throw new InvalidOperationException("The temporary SQL Server database name is already in use.");
        if (!ownedDatabases.TryAdd(plan.Name, 0))
            throw new InvalidOperationException("The temporary SQL Server database is already being restored.");

        var moves = string.Join(", ", plan.Files.Select(file => $"MOVE {Literal(file.LogicalName)} TO {Literal(file.PhysicalPath)}"));
        connection.InfoMessage += (_, args) =>
        {
            foreach (OdbcError message in args.Errors)
                if (message.NativeError == 3211)
                    progress.Report(message.Message[(message.Message.LastIndexOf(']') + 1)..].TrimStart());
        };
        progress.Report($"Restoring {expected.Input.FileName} ({expected.Database}).");
        Execute(connection, $"""
            RESTORE DATABASE {JobContext.QuoteSourcePath(plan.Name)}
            FROM DISK = {Literal(expected.Input.Path)}
            WITH FILE = {expected.Position}, {moves}, RECOVERY, STATS = 10
            """, token);
        progress.Report("Restore complete.");
    }

    public void RemoveRestoredDatabases(IProgress<string> output)
    {
        foreach (var name in ownedDatabases.Keys)
        {
            try
            {
                using var connection = Open();
                var identifier = JobContext.QuoteSourcePath(name);
                Execute(connection, $"""
                    IF DB_ID({Literal(name)}) IS NOT NULL
                    BEGIN
                        IF EXISTS (SELECT 1 FROM sys.databases WHERE name = {Literal(name)} AND state_desc = 'ONLINE')
                            ALTER DATABASE {identifier} SET SINGLE_USER WITH ROLLBACK IMMEDIATE;
                        DROP DATABASE {identifier};
                    END
                    """, CancellationToken.None);
                ownedDatabases.TryRemove(name, out _);
            }
            catch (Exception error)
            {
                output.Report($"Warning: Could not remove temporary SQL Server database {name}. {master.Redact(error.Message)}");
            }
        }
    }

    public int AvailableConnections(CancellationToken token)
    {
        using var connection = Open();
        return (int)Read(connection, """
            SELECT (CASE WHEN CONVERT(int, value_in_use) = 0 THEN @@MAX_CONNECTIONS
                ELSE CONVERT(int, value_in_use) END)
                - (SELECT COUNT(*) FROM sys.dm_exec_sessions WHERE is_user_process = 1 AND session_id <> @@SPID) AS available
            FROM sys.configurations WHERE name = 'user connections'
            """, token).Single()["available"].Integer;
    }

    private OdbcConnection Open()
    {
        var connection = new OdbcConnection(master.ConnectionString);
        try
        {
            connection.Open();
            return connection;
        }
        catch
        {
            connection.Dispose();
            throw;
        }
    }

    private static BackupSet ReadHeader(OdbcConnection connection, BackupInput input, CancellationToken token)
    {
        var header = Read(connection, $"RESTORE HEADERONLY FROM DISK = {Literal(input.Path)}", token)
            .Where(row => row["BackupType"].Integer == 1 && row["Position"].Integer > 0)
            .OrderByDescending(row => row["BackupFinishDate"].Raw as DateTime?)
            .ThenByDescending(row => row["Position"].Integer)
            .FirstOrDefault();
        if (header.IsNull)
            throw new InvalidDataException($"{input.FileName} does not contain a full {input.Label} database backup.");
        if (header["IsDamaged"].Truthy)
            throw new InvalidDataException($"{input.FileName} contains a damaged SQL Server backup.");
        return new BackupSet(input, (int)header["Position"].Integer, header["DatabaseName"].String,
            header["BackupSetGUID"].String, header["BackupFinishDate"].Raw as DateTime? ?? DateTime.MinValue);
    }

    private static RestoreFile PlanFile(Value row, string database, int index, string dataPath, string logPath)
    {
        var type = row["Type"].String.Trim();
        var (directory, extension) = type switch
        {
            "D" => (dataPath, index == 0 ? ".mdf" : ".ndf"),
            "L" => (logPath, ".ldf"),
            "S" => (dataPath, ""),
            _ => throw new InvalidDataException($"The backup contains an unsupported SQL Server file type ({type}).")
        };
        return new RestoreFile(row["LogicalName"].String, Path.Combine(directory, $"{database}_{index + 1}{extension}"),
            row["Size"].Integer);
    }

    private static string DirectoryFor(Value configured, Value fallback)
    {
        var path = configured.String;
        if (path.Length == 0) path = Path.GetDirectoryName(fallback.String) ?? "";
        if (!Path.IsPathFullyQualified(path))
            throw new InvalidOperationException("SQL Server did not provide a default database file directory.");
        return path;
    }

    private static void CheckFreeSpace(IEnumerable<RestoreFile> files)
    {
        foreach (var drive in files.GroupBy(file => Path.GetPathRoot(file.PhysicalPath) ?? "", StringComparer.OrdinalIgnoreCase))
        {
            if (drive.Key.Length != 3 || drive.Key[1] != ':') continue;
            var disk = new DriveInfo(drive.Key);
            if (disk.IsReady && disk.AvailableFreeSpace < drive.Sum(file => file.Bytes))
                throw new IOException($"Drive {disk.Name} does not have enough free space to restore the three backups.");
        }
    }

    private static List<Value> Read(OdbcConnection connection, string sql, CancellationToken token)
    {
        token.ThrowIfCancellationRequested();
        using var command = new OdbcCommand(sql, connection) { CommandTimeout = 0 };
        using var cancel = token.Register(() => Cancel(command));
        using var reader = command.ExecuteReader();
        var result = new List<Value>();
        var names = Enumerable.Range(0, reader.FieldCount).Select(reader.GetName).ToArray();
        while (reader.Read())
        {
            token.ThrowIfCancellationRequested();
            result.Add(Value.Record(names.Select((name, index) => (name, Value.Of(reader.GetValue(index))))));
        }
        return result;
    }

    private static void Execute(OdbcConnection connection, string sql, CancellationToken token)
    {
        token.ThrowIfCancellationRequested();
        using var command = new OdbcCommand(sql, connection) { CommandTimeout = 0 };
        using var cancel = token.Register(() => Cancel(command));
        command.ExecuteNonQuery();
        token.ThrowIfCancellationRequested();
    }

    private static void Cancel(OdbcCommand command)
    {
        try { command.Cancel(); }
        catch (OdbcException) { }
        catch (InvalidOperationException) { }
    }

    private static string Literal(string text) => "N'" + text.Replace("'", "''") + "'";
}
