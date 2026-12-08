namespace Chase.Etl;

internal sealed class EtlBranches(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("BRANCH");
    }

    protected override Value Model()
    {
        return Value.Of("branches");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("code"), Value.Of(TrimOrNull(row["CODE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("name"), TrimOrNull(row["DESC"])),
            (Value.Of("address_1"), TrimOrNull(row["ADDRESS1"])),
            (Value.Of("address_2"), TrimOrNull(row["ADDRESS2"])),
            (Value.Of("phone_1"), TrimOrNull(row["PHONE1"])),
            (Value.Of("phone_2"), TrimOrNull(row["PHONE2"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
