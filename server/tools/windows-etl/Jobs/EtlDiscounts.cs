namespace Chase.Etl;

internal sealed class EtlDiscounts(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("DISCOUNT");
    }

    protected override Value Model()
    {
        return Value.Of("discounts");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("code"), Value.Of(TrimOrNull(row["CODE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("name"), TrimOrNull(row["DESC"])),
            (Value.Of("amount"), row["AMOUNT"]),
            (Value.Of("max_amount"), row["MAXAMT"]),
            (Value.Of("max_sales"), row["MAXSLS"]),
            (Value.Of("before_amount"), Value.Of(row["BAMT"].Truthy)),
            (Value.Of("before_vat"), Value.Of(row["BVAT"].Truthy)),
            (Value.Of("type"), TrimOrNull(row["TYPE"])),
            (Value.Of("item_type"), NullIfZero(row["ITEMTYPE"])),
            (Value.Of("taxable"), Value.Of(row["TAXABLE"].Truthy)),
            (Value.Of("tag"), TrimOrNull(row["TAG"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
