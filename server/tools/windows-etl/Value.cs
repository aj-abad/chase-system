using System.Collections;
using System.Globalization;
using System.Text.RegularExpressions;

namespace Chase.Etl;

internal readonly struct Value
{
    public static Value Nil => default;
    public object? Raw { get; }
    public bool IsNull => Raw is null;

    private Value(object? value) => Raw = value is DBNull ? null : value;
    public static Value Of(object? value) => value is Value existing ? existing : new(value);
    public static Value Function(Func<Value[], Value> function) => new(function);
    public Value Invoke(params Value[] arguments) => ((Func<Value[], Value>)Raw!)(arguments);
    public bool IsFunction => Raw is Func<Value[], Value>;

    public bool Truthy => Raw switch
    {
        null => false,
        bool flag => flag,
        string text => text.Length != 0 && text != "0",
        IDictionary map => map.Count != 0,
        ICollection list => list.Count != 0,
        sbyte or byte or short or ushort or int or uint or long or ulong or decimal or double or float => Number != 0,
        _ => true
    };

    public decimal Number
    {
        get
        {
            if (Raw is null) return 0;
            if (Raw is bool flag) return flag ? 1 : 0;
            if (Raw is string text)
            {
                var prefix = Regex.Match(text, @"^\s*[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:e[+-]?\d+)?", RegexOptions.IgnoreCase);
                return prefix.Success && decimal.TryParse(prefix.Value, NumberStyles.Float, CultureInfo.InvariantCulture, out var number)
                    ? number : 0;
            }
            return Raw is IConvertible numberValue ? numberValue.ToDecimal(CultureInfo.InvariantCulture) : 0;
        }
    }

    public long Integer => (long)decimal.Truncate(Number);
    public string String => Raw switch
    {
        null => "",
        bool flag => flag ? "1" : "",
        DateTime date => date.ToString("yyyy-MM-dd HH:mm:ss.FFFFFF", CultureInfo.InvariantCulture),
        DateOnly day => day.ToString("yyyy-MM-dd", CultureInfo.InvariantCulture),
        TimeOnly time => time.ToString("HH:mm:ss.FFFFFF", CultureInfo.InvariantCulture),
        byte[] bytes => System.Text.Encoding.GetEncoding(1252).GetString(bytes),
        IFormattable formatted => formatted.ToString(null, CultureInfo.InvariantCulture),
        _ => Raw.ToString() ?? ""
    };

    public bool Same(Value other)
    {
        if (Raw is sbyte or byte or short or ushort or int or uint or long or ulong
            && other.Raw is sbyte or byte or short or ushort or int or uint or long or ulong)
            return Number == other.Number;
        return Equals(Raw, other.Raw);
    }

    public Value this[string key] => this[Of(key)];
    public Value this[Value key] => Raw switch
    {
        IDictionary<string, Value> dict when dict.TryGetValue(key.String, out var value) => value,
        IList<Value> list when long.TryParse(key.String, out var index) && index >= 0 && index < list.Count => list[(int)index],
        _ => Nil
    };

    public IEnumerable<(Value Key, Value Value)> Pairs => Raw switch
    {
        IDictionary<string, Value> dict => dict.Select(pair => (Of(pair.Key), pair.Value)),
        IList<Value> list => list.Select((item, index) => (Of(index), item)),
        _ => []
    };
    public IEnumerable<Value> Items => Pairs.Select(pair => pair.Value);
    public int Count => Raw is ICollection collection ? collection.Count : 0;
    public IReadOnlyDictionary<string, Value> Columns => (IReadOnlyDictionary<string, Value>)Raw!;

    public static Value List(params Value[] values) => new(values.ToList());
    public static Value List(IEnumerable<Value> values) => new(values.ToList());
    public static Value Row(params (Value Key, Value Value)[] pairs)
    {
        var row = new Dictionary<string, Value>(StringComparer.Ordinal);
        foreach (var pair in pairs) row[pair.Key.String] = pair.Value;
        return new(row);
    }
    public static Value Record(IEnumerable<(string Key, Value Value)> pairs)
    {
        var record = new Dictionary<string, Value>(StringComparer.OrdinalIgnoreCase);
        foreach (var pair in pairs) record[pair.Key] = pair.Value;
        return new(record);
    }

    public Value With(Value key, Value value)
    {
        if (Raw is IList<Value> list && key.IsNull)
        {
            list.Add(value);
            return this;
        }
        if (Raw is IDictionary<string, Value> existing)
        {
            existing[key.IsNull ? existing.Count.ToString(CultureInfo.InvariantCulture) : key.String] = value;
            return this;
        }
        return key.IsNull && IsNull
            ? List(value)
            : Row([.. Pairs, (key, value)]);
    }

    public void Set(string key, Value value) => ((IDictionary<string, Value>)Raw!)[key] = value;
    public static Value Text(params Value[] parts) => Of(string.Concat(parts.Select(part => part.String)));
    public static Value Add(Value left, Value right)
    {
        if (left.Raw is ICollection && right.Raw is ICollection)
        {
            // Keyed transforms use array union, which keeps fields from the left record.
            var row = Row(left.Pairs.ToArray());
            foreach (var (key, value) in right.Pairs)
                if (!row.Columns.ContainsKey(key.String)) row = row.With(key, value);
            return row;
        }
        if (IsInteger(left.Raw) && IsInteger(right.Raw)) return Of(left.Integer + right.Integer);
        return Of(left.Number + right.Number);
    }

    private static bool IsInteger(object? value) => value is sbyte or byte or short or ushort or int or uint or long or ulong;
    public static Value Or(Value first, Func<Value> alternative) => first.Truthy ? first : alternative();
    public static Value Match(Value input, params (Value[] Keys, Func<Value> Result)[] arms)
    {
        foreach (var arm in arms)
            if (arm.Keys.Any(input.Same)) return arm.Result();
        foreach (var arm in arms)
            if (arm.Keys.Length == 0) return arm.Result();
        throw new InvalidDataException("An unexpected legacy status could not be mapped.");
    }

    public override string ToString() => String;
}
