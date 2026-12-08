namespace Chase.Etl;

internal sealed class EtlDepartments(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("DEPTS");
    }

    protected override Value Model()
    {
        return Value.Of("departments");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("id"), row["CODE"]),
            (Value.Of("name"), TrimOrNull(row["DESC"])),
            (Value.Of("tag"), TrimOrNull(row["TAG"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
