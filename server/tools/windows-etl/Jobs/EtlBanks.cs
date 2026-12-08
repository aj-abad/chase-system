namespace Chase.Etl;

internal sealed class EtlBanks(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("BANKLIST");
    }

    protected override Value Model()
    {
        return Value.Of("banks");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("code"), Value.Of(TrimOrNull(row["CODE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("name"), TrimOrNull(row["NAME"])),
            (Value.Of("address"), TrimOrNull(row["ADDRESS"])),
            (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
