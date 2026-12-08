using System.Globalization;
using System.Text.RegularExpressions;

namespace Chase.Etl;

internal abstract partial class Job(JobContext context)
{
    protected JobContext DatabaseContext => context;
    private readonly Dictionary<string, Value> fields = new(StringComparer.Ordinal);
    private readonly Dictionary<(string Table, string Value, string Key), Value> lookups = new();
    private readonly Dictionary<string, long> lookupMisses = new();

    public void Run()
    {
        SetField("legacyConnection", Value.Of("legacy"));
        InitializeFields();
        if (Handle().Integer != 0)
            throw new InvalidOperationException("The job reported a migration failure.");
        foreach (var (lookup, count) in lookupMisses)
            Warn(Value.Of($"{count:N0} rows had an unresolved {lookup} value and were written as NULL."));
    }

    protected virtual void InitializeFields() { }
    protected virtual Value LegacyTable() => Value.Nil;
    protected virtual Value Model() => Value.Nil;
    protected virtual Value LegacyOrderColumn() => Value.Of("CODE");
    protected virtual Value TransformRow(Value row) => Value.Nil;
    protected virtual Value AfterImport() => Value.Nil;
    protected virtual Value LoadUserMap() => Value.Nil;
    protected virtual int ChunkSize => 50_000;

    protected virtual Value Handle()
    {
        LoadUserMap();
        var written = MigrateTable(LegacyTable(), Model(), LegacyOrderColumn(), Value.Of(ChunkSize), Value.Function(values => TransformRow(values[0])));
        if (written.Integer != 0) AfterImport();
        return Value.Of(0);
    }

    protected Value GetField(string name) => fields.GetValueOrDefault(name);
    protected void SetField(string name, Value value) => fields[name] = value;
    protected Value Info(Value message) { context.Log(message.String); return Value.Nil; }
    protected Value Warn(Value message) { context.Log("Warning: " + message.String); return Value.Nil; }

    protected Value MigrateTable(Value source, Value target, Value ordering, Value batchSize, Value transform)
    {
        var order = ordering.Raw is string ? new[] { ordering.String } : ordering.Items.Select(column => column.String).ToArray();
        return Value.Of(context.Transfer(source.String, target.String, order, (int)batchSize.Integer, row => transform.Invoke(row)));
    }

    protected Value BuildMap(Value table, Value valueColumn, Value keyColumn, Value filter = default)
    {
        var query = new TableQuery(context, table.String);
        if (filter.IsFunction) filter.Invoke(Value.Of(query));
        return query.Pluck(valueColumn.String, keyColumn.String);
    }

    private Value LookupMap(string table, string value, string column)
    {
        var lookup = (table, value, column);
        if (!lookups.TryGetValue(lookup, out var values))
        {
            values = new TableQuery(context, table).Pluck(value, column);
            lookups.Add(lookup, values);
        }
        return values;
    }

    private Value Lookup(string table, string value, string column, Value key)
    {
        var name = Trim(key.String);
        return name.Length == 0 ? Value.Nil : LookupMap(table, value, column)[name];
    }

    protected Value LoadSupplierMap() => LookupMap("suppliers", "id", "code");
    protected Value LoadSalesmanMap() => LookupMap("salesmen", "id", "code");
    protected Value LoadCustomerGroupMap() => LookupMap("customer_groups", "id", "code");
    protected Value LoadBranchMap() => LookupMap("branches", "id", "code");

    protected Value ResolveUserId(Value key) => Lookup("users", "id", "code", key);
    protected Value ResolveSupplierId(Value key) => Lookup("suppliers", "id", "code", key);
    protected Value ResolveSalesmanId(Value key) => Lookup("salesmen", "id", "code", key);
    protected Value ResolveBranchId(Value key) => Lookup("branches", "id", "code", key);
    protected Value ResolveCustomerGroupId(Value key) => Lookup("customer_groups", "id", "code", key);
    protected Value ResolveRouteId(Value key) => Value.Of(Lookup("routes", "id", "code", key).Raw ?? Lookup("routes", "id", "name", key).Raw);
    protected Value ResolveTeamLeadId(Value key) => Lookup("team_leaders", "id", "code", key);
    protected Value ResolveTeamLeadName(Value key) => Lookup("team_leaders", "name", "code", key);
    protected Value ResolveDocStatusId(Value key) => Lookup("doc_statuses", "id", "name", key);
    protected Value ResolvePayStatusId(Value key) => Lookup("pay_statuses", "id", "name", key);
    protected Value ResolveMovementTypeId(Value key) => TrackLookupMiss("TRTYPE", key, Lookup("movement_types", "id", "code", key));
    protected Value ResolveDiscountTagId(Value key) => TrackLookupMiss("DISCTAG", key, Lookup("discount_tags", "id", "code", key));

    private Value TrackLookupMiss(string lookup, Value key, Value result)
    {
        if (result.IsNull && Trim(key.String).Length > 0)
            lookupMisses[lookup] = lookupMisses.GetValueOrDefault(lookup) + 1;
        return result;
    }

    protected Value ResolveTransferParty(Value key)
    {
        var code = Trim(key.String);
        var supplier = code.Length == 0 ? Value.Nil : Value.Of(ResolveSupplierId(key).Raw ?? ResolveSupplierId(Value.Of("V" + code)).Raw);
        return Value.Row((Value.Of("supplier_id"), supplier), (Value.Of("branch_id"), supplier.Truthy ? Value.Nil : ResolveBranchId(key)));
    }

    protected Value UpsertTeamLeadersFromLegacy()
    {
        var rows = context.Query("""
            SELECT TLEADCODE, TLEADNAME, COUNT(*) AS C FROM WRR1
            WHERE TLEADCODE IS NOT NULL AND LEN(LTRIM(RTRIM(TLEADCODE))) > 0
            GROUP BY TLEADCODE, TLEADNAME
            """, legacy: true);
        var count = 0L;
        foreach (var group in rows.Items.GroupBy(row => Trim(row["TLEADCODE"].String)).OrderBy(group => group.Key, StringComparer.Ordinal))
        {
            var name = group.OrderByDescending(row => row["C"].Integer)
                .Select(row => Trim(row["TLEADNAME"].String)).FirstOrDefault(text => text.Length > 0);
            count += context.Execute("""
                INSERT INTO team_leaders (code, name, created_at, updated_at)
                VALUES (?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP) ON CONFLICT DO NOTHING
                """, Value.Of(SliceCharacters(group.Key, 0, 50)), Value.Of(SliceCharacters(name ?? group.Key, 0, 50))).Integer;
        }
        lookups.Remove(("team_leaders", "id", "code"));
        lookups.Remove(("team_leaders", "name", "code"));
        Info(Value.Of($"Team leaders upserted ({count:N0} added)."));
        return Value.Nil;
    }

    protected static Value NormalizePersonName(Value name) => Value.Of(string.Join(' ', Regex.Split(Regex.Replace(name.String.ToUpperInvariant(), @"[^A-Z0-9 ]+", " "), @"\s+")
        .Where(word => word.Length > 0).Order(StringComparer.Ordinal)));

    protected static Value TrimOrNull(Value value)
    {
        var text = Trim(Regex.Replace(value.String, @"[\u0080-\u009f]", ""));
        return text.Length == 0 ? Value.Nil : Value.Of(text);
    }

    protected static Value LegacyCustomerCode(Value value)
    {
        var code = TrimOrNull(value);
        return !code.IsNull && Regex.IsMatch(value.String, @"[\u0081\u008d\u008f\u0090\u009d]") ? Value.Of(code.String + "-X") : code;
    }

    protected static Value NullIfZero(Value value) => value.Raw is not (null or string or bool) && value.Number == 0 ? Value.Nil : value;
    protected static Value NormalizeTagBool(Value value) => value.IsNull ? Value.Nil : Value.Of(Value.Of(Trim(value.String)).Truthy);

    private static readonly DateTime Epoch = new(1800, 12, 28);
    private static Value ClarionDate(Value days, Value centiseconds = default)
    {
        var day = days.Integer;
        if (day < (new DateTime(1900, 1, 1) - Epoch).Days || day >= (new DateTime(2101, 1, 1) - Epoch).Days)
            return Value.Nil;
        return Value.Of(Epoch.AddDays(day).AddSeconds(Math.Max(0, centiseconds.Integer) / 100));
    }

    protected static Value LegacyDate(Value date) => FormatDate(ClarionDate(date), "yyyy-MM-dd");
    protected static Value LegacyDateTime(Value date, Value time = default) => FormatDate(ClarionDate(date, time), "yyyy-MM-dd HH:mm:ss");
    private static Value FormatDate(Value date, string format) => date.Raw is DateTime time ? Value.Of(time.ToString(format, CultureInfo.InvariantCulture)) : Value.Nil;
}
