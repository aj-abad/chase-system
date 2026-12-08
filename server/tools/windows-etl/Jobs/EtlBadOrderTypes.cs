namespace Chase.Etl;

internal sealed class EtlBadOrderTypes(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("BOTYPE");
    }

    protected override Value Model()
    {
        return Value.Of("bad_order_types");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.Of("ITYPE");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("code"), Value.Of(TrimOrNull(row["ITYPE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("sms_code"), NullIfZero(row["SMSCODE"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
