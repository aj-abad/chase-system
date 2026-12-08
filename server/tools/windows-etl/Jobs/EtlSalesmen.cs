namespace Chase.Etl;

internal sealed class EtlSalesmen(JobContext context) : Job(context)
{
    protected override void InitializeFields()
    {
        SetField("groupMap", Value.List());
    }

    protected override Value LegacyTable()
    {
        return Value.Of("SALESMAN");
    }

    protected override Value Model()
    {
        return Value.Of("salesmen");
    }

    protected override Value Handle()
    {
        SetField("groupMap", Member(Model("salesman_groups", "pluck", Value.Of("id"), Value.Of("code")), "toArray"));
        return base.Handle();
    }

    protected override Value AfterImport()
    {
        Value code = Value.Nil;
        Value existingCodes = Value.Nil;
        Value inserted = Value.Nil;
        Value now = Value.Nil;
        Value row = Value.Nil;
        Value rows = Value.Nil;
        Info(Value.Of("Importing archived salesmen from SALESMAN@..."));
        existingCodes = Member(Member(Member(Member(Static("DB", "table", Value.Of("salesmen")), "whereNotNull", Value.Of("code")), "pluck", Value.Of("code")), "flip"), "toArray");
        now = Fn("now");
        inserted = Value.Of(0);
        rows = Member(Static("DB", "connection", GetField("legacyConnection")), "select", Value.Of("SELECT * FROM [SALESMAN@]"));
        foreach (var entry65 in rows.Pairs)
        {
            row = entry65.Value;
            code = Value.Of(TrimOrNull(row["CODE"]).Raw ?? Value.Of("").Raw);
            if (Value.Of(Value.Of(code.Same(Value.Of(""))).Truthy || Value.Of(!existingCodes[code].IsNull).Truthy).Truthy)
            {
                continue;
            }
            Member(Static("DB", "table", Value.Of("salesmen")), "insert", Value.Row((Value.Of("code"), code),
            (Value.Of("name"), Value.Or(TrimOrNull(row["DESC"]), () => code)),
            (Value.Of("price_level"), NullIfZero(row["PRCLVL"])),
            (Value.Of("nature"), TrimOrNull(row["NATURE"])),
            (Value.Of("commission"), row["COMM"]),
            (Value.Of("quota"), row["QUOTA"]),
            (Value.Of("created_at"), now),
            (Value.Of("updated_at"), now)));
            existingCodes = existingCodes.With(code, Value.Of(true));
            inserted = Value.Of(inserted.Number + Value.Of(1).Number);
        }
        Info(Value.Text(Value.Of("  Inserted "), inserted, Value.Of(" archived salesmen.")));
        SeedSalesmanPhones();
        return Value.Nil;
    }

    private Value SeedSalesmanPhones()
    {
        Value digits = Value.Nil;
        Value idByCode = Value.Nil;
        Value last10 = Value.Nil;
        Value now = Value.Nil;
        Value phone = Value.Nil;
        Value row = Value.Nil;
        Value rows = Value.Nil;
        Value salesmanId = Value.Nil;
        Value seeded = Value.Nil;
        Value skipped = Value.Nil;
        idByCode = Member(Member(Static("DB", "table", Value.Of("salesmen")), "whereNotNull", Value.Of("code")), "pluck", Value.Of("id"), Value.Of("code"));
        now = Fn("now");
        seeded = Value.Of(0);
        skipped = Value.Of(0);
        rows = Member(Static("DB", "connection", GetField("legacyConnection")), "select", Value.Of("SELECT CODE, NATURE FROM SALESMAN"));
        foreach (var entry66 in rows.Pairs)
        {
            row = entry66.Value;
            digits = Fn("preg_replace", Value.Of("/\\D/"), Value.Of(""), Value.Of(row["NATURE"].String));
            last10 = Fn("substr", digits, Value.Of(-Value.Of(10).Number));
            if (Value.Of(Value.Of(Fn("strlen", digits).Number < Value.Of(10).Number).Truthy || Value.Of(!Fn("str_starts_with", last10, Value.Of("9")).Truthy).Truthy).Truthy)
            {
                continue;
            }
            phone = Value.Text(Value.Of("+63"), last10);
            salesmanId = Value.Of(idByCode[Value.Of(TrimOrNull(row["CODE"]).Raw ?? Value.Of("").Raw)].Raw ?? Value.Nil.Raw);
            if (Value.Of(salesmanId.Same(Value.Nil)).Truthy)
            {
                continue;
            }
            if (Member(Member(Static("DB", "table", Value.Of("salesman_phones")), "where", Value.Of("phone"), phone), "exists").Truthy)
            {
                skipped = Value.Of(skipped.Number + Value.Of(1).Number);
                continue;
            }
            Member(Static("DB", "table", Value.Of("salesman_phones")), "insert", Value.Row((Value.Of("salesman_id"), salesmanId),
            (Value.Of("phone"), phone),
            (Value.Of("label"), Value.Of("legacy NATURE")),
            (Value.Of("is_active"), Value.Of(true)),
            (Value.Of("created_at"), now),
            (Value.Of("updated_at"), now)));
            seeded = Value.Of(seeded.Number + Value.Of(1).Number);
        }
        Info(Value.Text(Value.Of("  Seeded "), seeded, Value.Of(" salesman phones from SALESMAN.NATURE ("), skipped, Value.Of(" already registered).")));
        return Value.Nil;
    }

    protected override Value TransformRow(Value row)
    {
        Value groupId = Value.Nil;
        Value groupName = Value.Nil;
        groupName = TrimOrNull(row["GROUP"]);
        groupId = (groupName.Truthy ? Value.Of(GetField("groupMap")[groupName].Raw ?? Value.Nil.Raw) : Value.Nil);
        return Value.Row((Value.Of("code"), Value.Of(TrimOrNull(row["CODE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("name"), TrimOrNull(row["DESC"])),
            (Value.Of("type"), TrimOrNull(row["TYPE"])),
            (Value.Of("price_level"), NullIfZero(row["PRCLVL"])),
            (Value.Of("nature"), TrimOrNull(row["NATURE"])),
            (Value.Of("salesman_group_id"), groupId),
            (Value.Of("commission"), row["COMM"]),
            (Value.Of("quota"), row["QUOTA"]),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
