namespace Chase.Etl;

internal sealed class TableQuery(JobContext context, string table, bool legacy = false)
{
    private readonly List<string> filters = [];
    private readonly List<Value> bindings = [];
    private readonly List<string> order = [];
    private string? relation;
    private string From => legacy ? JobContext.QuoteSourcePath(table) : context.TargetTable(table);
    private string Column(string name) => legacy ? JobContext.QuoteSourcePath(name) : JobContext.QuotePath(name);
    private string WhereSql => filters.Count == 0 ? "" : " WHERE " + string.Join(" AND ", filters);
    private string OrderSql => order.Count == 0 ? "" : " ORDER BY " + string.Join(", ", order);

    public Value Call(string method, Value[] args) => method switch
    {
        "where" => Where(args[0].String, args.Length == 2 ? "=" : args[1].String, args[^1]),
        "whereNull" => Filter(Column(args[0].String) + " IS NULL"),
        "whereNotNull" => Filter(Column(args[0].String) + " IS NOT NULL"),
        "whereDate" => Filter(Column(args[0].String) + "::date = ?::date", args[^1]),
        "whereHas" => WhereHas(args[0].String, args[1]),
        "when" => args[0].Truthy ? args[1].Invoke(Value.Of(this), args[0]) : Value.Of(this),
        "orderBy" => OrderBy(args[0].String, args.Length <= 1 || args[1].String != "desc"),
        "with" => With(args[0].String),
        "pluck" => Pluck(args[0].String, args.Length == 2 ? args[1].String : null),
        "get" or "all" => Get(args.Length == 0 ? Value.Nil : args[0]),
        "first" => Rows("*", take: 1).FirstOrDefault(),
        "value" => Rows(Column(args[0].String), take: 1).FirstOrDefault()[args[0]],
        "count" => context.Scalar($"SELECT COUNT(*) FROM {From}{WhereSql}", legacy, bindings.ToArray()),
        "exists" => Value.Of(Rows("1", take: 1).Any()),
        "chunk" => Chunk((int)args[0].Integer, args[1]),
        "insert" => Insert(args[0]),
        "create" => context.Insert(table, args[0]),
        "update" => Update(args[0]),
        _ => throw new InvalidOperationException($"Unknown table operation {method} on {table}.")
    };

    private Value Filter(string sql, params Value[] args)
    {
        filters.Add(sql);
        bindings.AddRange(args);
        return Value.Of(this);
    }

    private Value Where(string field, string operation, Value value)
    {
        if (operation is not ("=" or "<>" or "!=" or ">" or "<" or ">=" or "<=" or "like"))
            throw new InvalidOperationException("Unknown SQL comparison " + operation);
        return value.IsNull && operation == "=" ? Filter(Column(field) + " IS NULL") : Filter($"{Column(field)} {operation} ?", value);
    }

    private Value WhereHas(string name, Value configure)
    {
        // These are the relationships used by the ported legacy jobs.
        var (related, foreignKey) = name switch
        {
            "department" => ("departments", "department_id"),
            "salesInvoice" => ("sales_invoices", "sales_invoice_id"),
            _ => throw new InvalidOperationException("Unknown relationship " + name)
        };
        var nested = new TableQuery(context, related);
        nested.Filter($"{nested.From}.id = {From}.{Column(foreignKey)}");
        configure.Invoke(Value.Of(nested));
        return Filter($"EXISTS (SELECT 1 FROM {nested.From}{nested.WhereSql})", nested.bindings.ToArray());
    }

    private Value OrderBy(string field, bool ascending)
    {
        order.Add(Column(field) + (ascending ? " ASC" : " DESC"));
        return Value.Of(this);
    }

    private Value With(string name)
    {
        if (table != "classifications" || name != "department")
            throw new InvalidOperationException($"Unknown relationship {table}.{name}.");
        relation = name;
        return Value.Of(this);
    }

    private IEnumerable<Value> Rows(string projection, int? take = null, long skip = 0)
    {
        var prefix = legacy && take.HasValue ? $"TOP ({take.Value}) " : "";
        var limit = !legacy && take.HasValue ? $" LIMIT {take.Value} OFFSET {skip}" : "";
        return context.Read($"SELECT {prefix}{projection} FROM {From}{WhereSql}{OrderSql}{limit}", legacy, bindings.ToArray());
    }

    private Value Get(Value columns)
    {
        var projection = columns.Count == 0 ? "*" : string.Join(", ", columns.Items.Select(value => Column(value.String)));
        var rows = Value.List(Rows(projection));
        if (relation is not null)
        {
            var departments = context.Read("SELECT id FROM departments", false).ToDictionary(row => row["id"].String);
            foreach (var row in rows.Items)
                row.Set(relation, departments.GetValueOrDefault(row["department_id"].String));
        }
        return rows;
    }

    public Value Pluck(string value, string? key)
    {
        if (key is null) return Value.List(Rows(Column(value)).Select(row => row[value]));
        var projection = key == value ? Column(value) : $"{Column(value)}, {Column(key)}";
        var result = Value.Row();
        foreach (var row in Rows(projection)) result = result.With(row[key], row[value]);
        return result;
    }

    private Value Chunk(int size, Value callback)
    {
        if (legacy || order.Count == 0) throw new InvalidOperationException("Chunking requires ordered PostgreSQL rows.");
        for (long offset = 0; ; offset += size)
        {
            var items = Value.List(Rows("*", size, offset));
            if (items.Count == 0) break;
            if (callback.Invoke(items).Raw is false || items.Count < size) break;
        }
        return Value.Of(true);
    }

    private Value Insert(Value rows)
    {
        if (legacy) throw new InvalidOperationException("Legacy records are read-only.");
        if (rows.Count == 0) return Value.Of(true);
        var records = rows.Raw is IReadOnlyDictionary<string, Value> ? new[] { rows } : rows.Items;
        context.Copy(table, records);
        return Value.Of(true);
    }

    private Value Update(Value record)
    {
        if (legacy) throw new InvalidOperationException("Legacy records are read-only.");
        var assignments = string.Join(", ", record.Columns.Keys.Select(column => $"{Column(column)} = ?"));
        return context.Execute($"UPDATE {From} SET {assignments}{WhereSql}", [.. record.Columns.Values, .. bindings]);
    }
}
