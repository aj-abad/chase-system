using System.Data.Common;
using System.Data.Odbc;
using System.Globalization;
using System.Text.RegularExpressions;
using Npgsql;
using NpgsqlTypes;

namespace Chase.Etl;

internal sealed class JobContext : IDisposable
{
    private readonly OdbcConnection source;
    private readonly NpgsqlConnection target;
    private readonly IProgress<string> output;
    private readonly CancellationToken token;
    private readonly AccountingStaging? staging;
    private NpgsqlTransaction? transaction;

    public JobContext(LegacySettings legacy, TargetSettings postgres, IProgress<string> output, CancellationToken token,
        AccountingStaging? staging = null)
    {
        source = new OdbcConnection(legacy.ConnectionString);
        target = new NpgsqlConnection(postgres.ConnectionString);
        this.output = output;
        this.token = token;
        this.staging = staging;
    }

    public void Log(string text) => output.Report(text);
    public static string Quote(string name) => "\"" + name.Replace("\"", "\"\"") + "\"";
    public static string QuotePath(string name) => string.Join(".", name.Split('.').Select(Quote));
    public string TargetTable(string name) => QuotePath(staging?.RoutedTable(name) ?? name);
    private static string QuoteSource(string name) => "[" + name.Replace("]", "]]") + "]";
    public static string QuoteSourcePath(string name) => string.Join(".", name.Split('.').Select(QuoteSource));

    public bool SourceExists(string table) =>
        Scalar("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = ?", true, Value.Of(table)).Truthy;

    public void CloseSource() => source.Close();
    public void ReloadTargetTypes() => target.ReloadTypes();

    public Value Query(string sql, bool legacy = false, params Value[] args) => Value.List(Read(sql, legacy, args));

    public Value Scalar(string sql, bool legacy = false, params Value[] args)
    {
        using var command = Command(sql, legacy, args);
        using var cancel = token.Register(() => Cancel(command));
        return Value.Of(command.ExecuteScalar());
    }

    public Value Execute(string sql, params Value[] args)
    {
        using var command = Command(sql, false, args);
        using var cancel = token.Register(() => Cancel(command));
        return Value.Of(command.ExecuteNonQuery());
    }

    public IEnumerable<Value> Read(string sql, bool legacy, params Value[] args)
    {
        using var command = Command(sql, legacy, args);
        using var cancel = token.Register(() => Cancel(command));
        using var reader = command.ExecuteReader();
        var columns = Enumerable.Range(0, reader.FieldCount).Select(reader.GetName).ToArray();
        while (reader.Read())
        {
            token.ThrowIfCancellationRequested();
            yield return Value.Record(columns.Select((column, i) => (column, Value.Of(reader.GetValue(i)))));
        }
    }

    private DbCommand Command(string sql, bool legacy, Value[] args)
    {
        token.ThrowIfCancellationRequested();
        if (legacy)
        {
            if (source.State == System.Data.ConnectionState.Closed) source.Open();
            var command = new OdbcCommand(sql, source) { CommandTimeout = 0 };
            foreach (var arg in args)
                command.Parameters.AddWithValue("", arg.Raw ?? DBNull.Value);
            return command;
        }
        OpenTarget();
        int position = 0;
        var pg = new NpgsqlCommand(args.Length > 0 ? Regex.Replace(sql, @"\?", _ => "$" + (++position)) : sql, target, transaction);
        foreach (var arg in args)
            pg.Parameters.Add(new NpgsqlParameter
            {
                NpgsqlDbType = NpgsqlDbType.Unknown,
                Value = arg.Raw is bool flag ? (flag ? "true" : "false") : arg.IsNull ? DBNull.Value : arg.String
            });
        return pg;
    }

    private void OpenTarget()
    {
        if (target.State == System.Data.ConnectionState.Closed)
            target.Open();
    }

    private static void Cancel(DbCommand command)
    {
        try { command.Cancel(); }
        catch (DbException) { }
        catch (InvalidOperationException) { }
    }

    public void InTransaction(Action action)
    {
        OpenTarget();
        using var work = target.BeginTransaction();
        transaction = work;
        try
        {
            action();
            token.ThrowIfCancellationRequested();
            work.Commit();
        }
        finally
        {
            transaction = null;
        }
    }

    public int Transfer(string from, string to, string[] orderBy, int batchSize, Func<Value, Value> transform, string? progressName = null)
    {
        var order = orderBy.Length == 0 ? "" : " ORDER BY " + string.Join(", ", orderBy.Select(QuoteSource));
        var batch = new List<Value>(batchSize);
        var written = 0;
        InTransaction(() =>
        {
            Execute("SET LOCAL session_replication_role = replica");
            // Fresh Laravel migrations seed fallback companies in these tables.
            var withFallbackRows = to is "branches" or "suppliers";
            if (withFallbackRows) Execute($"CREATE TEMP TABLE import_lookup ON COMMIT DROP AS SELECT * FROM {QuotePath(to)} WITH NO DATA");
            string[]? columns = null;
            foreach (var sourceRow in Read("SELECT * FROM " + QuoteSourcePath(from) + order, true))
            {
                var mapped = transform(sourceRow);
                if (mapped.IsNull || mapped.Count == 0) continue;
                columns ??= mapped.Columns.Keys.ToArray();
                batch.Add(mapped);
                if (batch.Count < batchSize) continue;
                written += Copy(withFallbackRows ? "pg_temp.import_lookup" : to, batch);
                batch.Clear();
                Log($"{progressName ?? to}: {written:N0} rows loaded");
            }
            written += Copy(withFallbackRows ? "pg_temp.import_lookup" : to, batch);
            if (withFallbackRows && columns is not null)
            {
                var projection = string.Join(", ", columns.Select(Quote));
                var updates = string.Join(", ", columns.Where(column => column != "code")
                    .Select(column => $"{Quote(column)} = excluded.{Quote(column)}"));
                Execute($"INSERT INTO {QuotePath(to)} ({projection}) SELECT {projection} FROM pg_temp.import_lookup "
                    + $"ON CONFLICT (code) DO UPDATE SET {updates}");
            }
        });
        Log($"{progressName ?? to}: {written:N0} rows imported");
        return written;
    }

    public int Copy(string table, IEnumerable<Value> records)
    {
        using var rows = records.GetEnumerator();
        if (!rows.MoveNext()) return 0;
        token.ThrowIfCancellationRequested();
        OpenTarget();
        var columns = rows.Current.Columns.Keys.ToArray();
        using var writer = target.BeginTextImport($"COPY {QuotePath(table)} ({string.Join(", ", columns.Select(Quote))}) FROM STDIN");
        var written = 0;
        do
        {
            token.ThrowIfCancellationRequested();
            // Use the first row's named columns throughout the batch.
            writer.WriteLine(string.Join("\t", columns.Select(column => AsCopyField(rows.Current[column]))));
            written++;
        } while (rows.MoveNext());
        return written;
    }

    public Value Insert(string table, Value row)
    {
        var fields = row.Columns.ToArray();
        var values = string.Join(", ", Enumerable.Repeat("?", fields.Length));
        return Query($"INSERT INTO {QuotePath(table)} ({string.Join(", ", fields.Select(pair => Quote(pair.Key)))}) "
            + $"VALUES ({values}) RETURNING *", false, fields.Select(pair => pair.Value).ToArray()).Items.First();
    }

    private static string AsCopyField(Value value)
    {
        if (value.IsNull) return @"\N";
        if (value.Raw is bool flag) return flag ? "t" : "f";
        var text = value.Raw is double or float
            ? value.Number.ToString("0.######", CultureInfo.InvariantCulture)
            : value.String;
        return text.Replace("\\", "\\\\").Replace("\t", "\\t").Replace("\n", "\\n").Replace("\r", "\\r");
    }

    public void Dispose()
    {
        source.Dispose();
        target.Dispose();
    }
}
