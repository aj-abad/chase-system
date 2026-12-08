namespace Chase.Etl;

internal sealed class EtlArCodes(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("ARCODE");
    }

    protected override Value Model()
    {
        return Value.Of("ar_codes");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("code"), Value.Of(TrimOrNull(row["CODE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
