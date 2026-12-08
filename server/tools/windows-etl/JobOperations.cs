using System.Globalization;
using System.Text;
using System.Text.Json;
using System.Text.RegularExpressions;

namespace Chase.Etl;

internal abstract partial class Job
{
    private readonly record struct DatabaseOperations(bool Legacy);

    protected Value Model(string table, string method, params Value[] args)
    {
        if (method == "idFor") return Lookup(table, "id", "name", args[0]);
        if (method == "create" && table == "sms_messages")
            args[0] = args[0].With(Value.Of("created_at"), Value.Of(DateTime.UtcNow)).With(Value.Of("updated_at"), Value.Of(DateTime.UtcNow));
        var query = new TableQuery(context, table);
        return method == "query" ? Value.Of(query) : query.Call(method, args);
    }

    protected Value Static(string owner, string method, params Value[] args) => (owner, method) switch
    {
        ("DB", "connection") => Value.Of(new DatabaseOperations(args.Length != 0 && args[0].String == "legacy")),
        ("DB", _) => Database(false, method, args),
        ("LegacyDate", "toDate") => ClarionDate(args[0]),
        ("LegacyDate", "toDateTime") => ClarionDate(args[0], args.Length > 1 ? args[1] : Value.Nil),
        ("ArInvoiceLinker", "linkLedgerItems") => context.Execute("""
            UPDATE ar_ledger_items AS ali SET sales_invoice_id = si.id FROM sales_invoices AS si
            WHERE si.id = ali.si_number AND ali.si_number IS NOT NULL AND ali.sales_invoice_id IS DISTINCT FROM si.id
            """),
        ("ArInvoiceLinker", "linkPaymentItems") => context.Execute("""
            UPDATE ar_payment_items AS api SET sales_invoice_id = si.id FROM sales_invoices AS si
            WHERE si.id = NULLIF(regexp_replace(api.si_number, '[^0-9]', '', 'g'), '')::int
                AND api.si_number IS NOT NULL AND api.si_number <> '' AND api.sales_invoice_id IS DISTINCT FROM si.id
            """),
        _ => throw new InvalidOperationException($"Unknown migration operation {owner}.{method}.")
    };

    private Value Database(bool legacy, string method, Value[] args)
    {
        var bindings = args.Length < 2 ? [] : args[1].Items.ToArray();
        return method switch
        {
            "table" => Value.Of(new TableQuery(context, args[0].String, legacy)),
            "select" => context.Query(args[0].String, legacy, bindings),
            "selectOne" => context.Read(args[0].String, legacy, bindings).FirstOrDefault(),
            "statement" or "update" or "affectingStatement" when !legacy => context.Execute(args[0].String, bindings),
            _ => throw new InvalidOperationException("Unknown database operation " + method)
        };
    }

    protected Value MemberOrNull(Value receiver, string method, params Value[] args) => receiver.IsNull ? Value.Nil : Member(receiver, method, args);

    protected Value Member(Value receiver, string method, params Value[] args)
    {
        if (receiver.Raw is TableQuery query) return query.Call(method, args);
        if (receiver.Raw is DatabaseOperations db) return Database(db.Legacy, method, args);
        if (receiver.Raw is Exception error && method == "getMessage") return Value.Of(error.Message);
        return method switch
        {
            "toDateString" => FormatDate(receiver, "yyyy-MM-dd"),
            "toDateTimeString" => FormatDate(receiver, "yyyy-MM-dd HH:mm:ss"),
            "all" or "toArray" => receiver,
            "count" => Value.Of(receiver.Count),
            "flip" => Value.Row(receiver.Pairs.Select(pair => (pair.Value, pair.Key)).ToArray()),
            "map" => Value.List(receiver.Pairs.Select(pair => args[0].Invoke(pair.Value, pair.Key))),
            "each" => Each(receiver, args[0]),
            _ => throw new InvalidOperationException("Unknown migration operation " + method)
        };
    }

    private static Value Each(Value rows, Value callback)
    {
        foreach (var (key, row) in rows.Pairs)
            if (callback.Invoke(row, key).Raw is false) break;
        return rows;
    }

    private static readonly char[] TrimCharacters = [' ', '\t', '\n', '\r', '\0', '\v'];
    private static string Trim(string value) => value.Trim(TrimCharacters);

    protected static Value Fn(string name, params Value[] args) => name switch
    {
        "array_filter" => Value.List(args[0].Items.Where(item => args.Length < 2 ? item.Truthy : args[1].Invoke(item).Truthy)),
        "bcrypt" => Value.Of(BCrypt.Net.BCrypt.HashPassword(args[0].String, workFactor: 12)),
        "count" => Value.Of(args[0].Count),
        "iconv" => Value.Of(Transliterate(args[2].String)),
        "in_array" => Value.Of(args[1].Items.Any(candidate => args[0].Same(candidate))),
        "json_encode" => Value.Of(JsonSerializer.Serialize(ToJsonValue(args[0]))),
        "mb_check_encoding" => Value.Of(true),
        "mb_convert_encoding" => args[0],
        "mb_substr" => Value.Of(SliceCharacters(args[0].String, (int)args[1].Integer, args.Length > 2 ? (int)args[2].Integer : int.MaxValue)),
        "now" => Value.Of(DateTime.UtcNow),
        "preg_match" => Value.Of(Pattern(args[0].String).IsMatch(args[1].String) ? 1 : 0),
        "preg_replace" => Value.Of(Pattern(args[0].String).Replace(args[2].String, args[1].String)),
        "rtrim" => Value.Of(args[0].String.TrimEnd(args.Length == 2 ? args[1].String.ToCharArray() : TrimCharacters)),
        "sha1" => Value.Of(Convert.ToHexString(System.Security.Cryptography.SHA1.HashData(Encoding.UTF8.GetBytes(args[0].String))).ToLowerInvariant()),
        "str_replace" => Value.Of(Replace(args[0], args[1], args[2].String)),
        "str_starts_with" => Value.Of(args[0].String.StartsWith(args[1].String, StringComparison.Ordinal)),
        "strlen" => Value.Of(Encoding.UTF8.GetByteCount(args[0].String)),
        "strtolower" => Value.Of(args[0].String.ToLowerInvariant()),
        "strtoupper" => Value.Of(args[0].String.ToUpperInvariant()),
        "substr" => Value.Of(SliceBytes(args[0].String, (int)args[1].Integer, args.Length > 2 ? (int)args[2].Integer : int.MaxValue)),
        "trim" => Value.Of(Trim(args[0].String)),
        _ => throw new InvalidOperationException("Unknown transformation " + name)
    };

    private static Regex Pattern(string value)
    {
        var end = value.LastIndexOf(value[0]);
        var options = RegexOptions.CultureInvariant;
        if (value[(end + 1)..].Contains('i')) options |= RegexOptions.IgnoreCase;
        var expression = Regex.Replace(value[1..end], @"\\x\{([0-9A-Fa-f]{4})\}", @"\u$1");
        return new Regex(expression, options, TimeSpan.FromSeconds(5));
    }

    private static object? ToJsonValue(Value value) => value.Raw switch
    {
        IReadOnlyDictionary<string, Value> columns => columns.ToDictionary(pair => pair.Key, pair => ToJsonValue(pair.Value)),
        IList<Value> list => list.Select(ToJsonValue).ToArray(),
        _ => value.Raw
    };

    private static string Replace(Value find, Value replacement, string value)
    {
        if (find.Raw is string) return value.Replace(find.String, replacement.String, StringComparison.Ordinal);
        foreach (var (key, token) in find.Pairs)
            value = value.Replace(token.String, replacement.Raw is string ? replacement.String : replacement[key].String, StringComparison.Ordinal);
        return value;
    }

    private static (int Start, int Length) SliceBounds(int size, int offset, int length)
    {
        var start = offset < 0 ? Math.Max(0, size + offset) : Math.Min(offset, size);
        return (start, length < 0 ? Math.Max(0, size + length - start) : Math.Min(length, size - start));
    }

    private static string SliceBytes(string text, int offset, int length)
    {
        var bytes = Encoding.UTF8.GetBytes(text);
        var (start, count) = SliceBounds(bytes.Length, offset, length);
        while (count > 0 && start + count < bytes.Length && (bytes[start + count] & 0xc0) == 0x80) count--;
        return Encoding.UTF8.GetString(bytes, start, count);
    }

    private static string SliceCharacters(string text, int offset, int length)
    {
        var runes = text.EnumerateRunes().ToArray();
        var (start, count) = SliceBounds(runes.Length, offset, length);
        return string.Concat(runes.AsSpan(start, count).ToArray().Select(rune => rune.ToString()));
    }

    private static string Transliterate(string text) => string.Concat(text.Normalize(NormalizationForm.FormKD).Select(character => character switch
    {
        <= '\x7f' => character.ToString(),
        'ß' => "ss",
        'Æ' => "AE",
        'æ' => "ae",
        'Ø' => "O",
        'ø' => "o",
        'Œ' => "OE",
        'œ' => "oe",
        _ => ""
    }));
}
