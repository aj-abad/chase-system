namespace Chase.Etl;

internal static class AccountingStageLoader
{
    public static void Load(AccountingSource source, AccountingStaging staging, JobContext database)
    {
        var tables = database.Query("""
            SELECT t.object_id, t.name AS table_name, s.name AS schema_name
            FROM sys.tables t JOIN sys.schemas s ON s.schema_id = t.schema_id
            """, legacy: true).Items.ToArray();

        var selected = source.Tables.Select(entry => (entry.Key, entry.Value, Table: FindTable(tables, source.Schema, entry.Key))).ToArray();
        var missing = selected.Where(entry => entry.Table.IsNull).Select(entry => entry.Key).ToArray();
        if (missing.Length > 0)
            throw new InvalidDataException($"The restored {source.Label} database is missing tables {string.Join(", ", missing)}.");

        foreach (var (name, order, table) in selected)
        {
            var sourcePath = table["schema_name"].String + "." + table["table_name"].String;
            var stagePath = staging.RoutedTable(source.Schema + "." + name);
            LoadTable(database, sourcePath, stagePath, name, table["object_id"], order);
        }
    }

    private static Value FindTable(IEnumerable<Value> tables, string preferredSchema, string name)
    {
        var matches = tables.Where(table => name.Equals(table["table_name"].String, StringComparison.OrdinalIgnoreCase)).ToArray();
        foreach (var schema in new[] { preferredSchema, "dbo" })
        {
            var preferred = matches.Where(table => schema.Equals(table["schema_name"].String, StringComparison.OrdinalIgnoreCase)).ToArray();
            if (preferred.Length == 1) return preferred[0];
        }
        if (matches.Length == 1) return matches[0];
        if (matches.Length > 1)
            throw new InvalidDataException($"The backup has several tables named {name}. Use the {preferredSchema} or dbo schema for the converted accounting tables.");
        return Value.Nil;
    }

    private static void LoadTable(JobContext database, string sourcePath, string stagePath, string tableName, Value objectId, string[] order)
    {
        var columns = database.Query("""
            SELECT c.name AS column_name, TYPE_NAME(c.system_type_id) AS data_type
            FROM sys.columns c
            WHERE c.object_id = ?
            ORDER BY c.column_id
            """, true, objectId).Items.Select(row => new StageColumn(row["column_name"].String, row["data_type"].String)).ToArray();
        var names = columns.Select(column => column.Name).ToArray();
        if (names.Distinct(StringComparer.Ordinal).Count() != names.Length)
            throw new InvalidDataException($"{sourcePath} has duplicate column names when compared without case.");
        var missing = order.Except(names).ToArray();
        if (missing.Length > 0)
            throw new InvalidDataException($"{sourcePath} is missing columns {string.Join(", ", missing)}.");

        var definition = string.Join(", ", columns.Select(column => JobContext.Quote(column.Name) + " " + column.PostgresType));
        database.Execute($"CREATE TABLE {JobContext.QuotePath(stagePath)} ({definition})");
        database.Transfer(sourcePath, stagePath, [], 10_000, row =>
            Value.Record(columns.Select(column => (column.Name, column.CopyValue(row[column.SourceName])))), progressName: tableName);
        var keys = string.Join(", ", order.Select(JobContext.Quote));
        database.Execute($"CREATE INDEX ON {JobContext.QuotePath(stagePath)} ({keys})");
        database.Execute($"ANALYZE {JobContext.QuotePath(stagePath)}");
    }

    private sealed record StageColumn(string SourceName, string SqlServerType)
    {
        public string Name => SourceName.ToLowerInvariant();
        public string PostgresType => SqlServerType switch
        {
            "bit" or "smallint" or "tinyint" => "smallint",
            "int" => "integer",
            "bigint" => "bigint",
            "money" or "smallmoney" or "decimal" or "numeric" => "numeric",
            "float" or "real" => "double precision",
            "date" => "date",
            "time" => "time",
            "datetime" or "datetime2" or "smalldatetime" => "timestamp",
            "datetimeoffset" => "timestamp with time zone",
            "binary" or "varbinary" or "image" or "timestamp" => "bytea",
            "uniqueidentifier" => "uuid",
            _ => "text"
        };

        public Value CopyValue(Value value) => value.Raw switch
        {
            bool flag => Value.Of(flag ? 1 : 0),
            byte[] bytes when PostgresType == "bytea" => Value.Of(@"\x" + Convert.ToHexString(bytes)),
            _ => value
        };
    }
}
