namespace Chase.Etl;

internal sealed class EtlCustomerTypes(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("CUSTTYPE");
    }

    protected override Value Model()
    {
        return Value.Of("customer_types");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.Of("DESC");
    }

    protected override Value TransformRow(Value row)
    {
        Value desc = Value.Nil;
        desc = Value.Of(TrimOrNull(row["DESC"]).Raw ?? Value.Of("").Raw);
        return Value.Row((Value.Of("code"), desc),
            (Value.Of("name"), desc),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
