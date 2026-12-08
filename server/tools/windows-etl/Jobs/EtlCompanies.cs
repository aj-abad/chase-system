namespace Chase.Etl;

internal sealed class EtlCompanies(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("COMSELF");
    }

    protected override Value Model()
    {
        return Value.Of("companies");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("id"), row["CODE"]),
            (Value.Of("name"), TrimOrNull(row["NAME"])),
            (Value.Of("address"), TrimOrNull(row["ADDRESS"])),
            (Value.Of("tin"), TrimOrNull(row["TIN"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDBY"])),
            (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"])));
    }

}
