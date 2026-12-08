namespace Chase.Etl;

internal sealed class EtlUsers(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("USER");
    }

    protected override Value Model()
    {
        return Value.Of("users");
    }

    protected override Value LoadUserMap()
    {
        return Value.Nil;
    }

    protected override Value AfterImport()
    {
        Value original = Value.Nil;
        Value code = Value.Nil;
        Value data = Value.Nil;
        Value existingCodes = Value.Nil;
        Value inserted = Value.Nil;
        Value now = Value.Nil;
        Value row = Value.Nil;
        Value rows = Value.Nil;
        Value suffix = Value.Nil;
        Info(Value.Of("Importing archived users from USER@..."));
        existingCodes = Member(Member(Member(Member(Static("DB", "table", Value.Of("users")), "whereNotNull", Value.Of("code")), "pluck", Value.Of("code")), "flip"), "toArray");
        now = Fn("now");
        inserted = Value.Of(0);
        rows = Member(Static("DB", "connection", GetField("legacyConnection")), "select", Value.Of("SELECT * FROM [USER@]"));
        foreach (var entry142 in rows.Pairs)
        {
            row = entry142.Value;
            data = TransformRow(row);
            code = data[Value.Of("code")];
            if (Value.Of(Value.Of(code.Same(Value.Of(""))).Truthy || Value.Of(!existingCodes[code].IsNull).Truthy).Truthy)
            {
                continue;
            }
            data = data.With(Value.Of("is_active"), Value.Of(false));
            data = data.With(Value.Of("password"), Fn("bcrypt", Value.Of("disabled")));
            original = data[Value.Of("email")];
            suffix = Value.Of(2);
            while (Member(Member(Static("DB", "table", Value.Of("users")), "where", Value.Of("email"), data[Value.Of("email")]), "exists").Truthy)
            {
                data = data.With(Value.Of("email"), Fn("str_replace", Value.Of("@"), Value.Text(suffix, Value.Of("@")), original));
                suffix = Value.Of(suffix.Number + Value.Of(1).Number);
            }
            Member(Static("DB", "table", Value.Of("users")), "insert", data);
            existingCodes = existingCodes.With(code, Value.Of(true));
            inserted = Value.Of(inserted.Number + Value.Of(1).Number);
        }
        Info(Value.Text(Value.Of("  Inserted "), inserted, Value.Of(" archived users (is_active = false).")));
        SeedSystemUsers(existingCodes, now);
        return Value.Nil;
    }

    private Value SeedSystemUsers(Value existingCodes, Value now)
    {
        Value code = Value.Nil;
        Value inserted = Value.Nil;
        Value systemCodes = Value.Nil;
        systemCodes = Value.List(Value.Of("SMS"));
        inserted = Value.Of(0);
        foreach (var entry143 in systemCodes.Pairs)
        {
            code = entry143.Value;
            if (Value.Of(!existingCodes[code].IsNull).Truthy)
            {
                continue;
            }
            Member(Static("DB", "table", Value.Of("users")), "insert", Value.Row((Value.Of("code"), code),
            (Value.Of("name"), Value.Text(code, Value.Of(" (system)"))),
            (Value.Of("email"), CodeToEmail(code)),
            (Value.Of("password"), Fn("bcrypt", Value.Of("disabled"))),
            (Value.Of("level"), Value.Of("SYSTEM")),
            (Value.Of("permissions"), Fn("json_encode", Value.List())),
            (Value.Of("rate"), Value.Of(0)),
            (Value.Of("is_active"), Value.Of(false)),
            (Value.Of("created_at"), now),
            (Value.Of("updated_at"), now)));
            inserted = Value.Of(inserted.Number + Value.Of(1).Number);
        }
        if (Value.Of(inserted.Number > Value.Of(0).Number).Truthy)
        {
            Info(Value.Text(Value.Of("  Inserted "), inserted, Value.Of(" synthetic system user(s).")));
        }
        return Value.Nil;
    }

    private Value CodeToEmail(Value code)
    {
        Value ascii = Value.Nil;
        Value local = Value.Nil;
        ascii = Value.Or(Fn("iconv", Value.Of("UTF-8"), Value.Of("ASCII//TRANSLIT//IGNORE"), code), () => code);
        local = Fn("strtolower", Fn("preg_replace", Value.Of("/[^a-z0-9]/i"), Value.Of(""), ascii));
        return Value.Text(local, Value.Of("@chase.inc"));
    }

    protected override Value TransformRow(Value row)
    {
        Value code = Value.Nil;
        code = Value.Of(TrimOrNull(row["CODE"]).Raw ?? Value.Of("").Raw);
        return Value.Row((Value.Of("code"), code),
            (Value.Of("name"), Value.Or(TrimOrNull(row["NAME"]), () => code)),
            (Value.Of("email"), CodeToEmail(code)),
            (Value.Of("password"), Fn("bcrypt", Value.Of("changeme"))),
            (Value.Of("legacy_password"), TrimOrNull(row["PASSWORD"])),
            (Value.Of("level"), TrimOrNull(row["LEVEL"])),
            (Value.Of("permissions"), Fn("json_encode", Value.Row((Value.Of("allow"), TrimOrNull(row["ALLOW"])),
            (Value.Of("insert"), TrimOrNull(row["INSERT"])),
            (Value.Of("change"), TrimOrNull(row["CHANGE"])),
            (Value.Of("delete"), TrimOrNull(row["DELETE"])),
            (Value.Of("print"), TrimOrNull(row["PRINT"])),
            (Value.Of("post"), TrimOrNull(row["POST"])),
            (Value.Of("unpost"), TrimOrNull(row["UNPOST"])),
            (Value.Of("cancel"), TrimOrNull(row["CANCEL"])),
            (Value.Of("pos"), TrimOrNull(row["POS"])),
            (Value.Of("system"), TrimOrNull(row["SYSTEM"])),
            (Value.Of("reports"), TrimOrNull(row["REPORTS"]))))),
            (Value.Of("rate"), row["RATE"]),
            (Value.Of("is_active"), Value.Of(true)),
            (Value.Of("must_change_password"), Value.Of(true)),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
