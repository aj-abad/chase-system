namespace Chase.Etl;

internal sealed class EtlAddOns(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("ADDON");
    }

    protected override Value Model()
    {
        return Value.Of("add_ons");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("code"), Value.Of(TrimOrNull(row["CODE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("name"), TrimOrNull(row["DESC"])),
            (Value.Of("amount"), row["AMOUNT"]),
            (Value.Of("max_amount"), row["MAXAMT"]),
            (Value.Of("before_amount"), Value.Of(row["BAMT"].Truthy)),
            (Value.Of("before_vat"), Value.Of(row["BVAT"].Truthy)),
            (Value.Of("type"), TrimOrNull(row["TYPE"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
