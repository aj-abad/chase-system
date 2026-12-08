namespace Chase.Etl;

internal sealed class EtlClassifications(JobContext context) : Job(context)
{
    protected override void InitializeFields()
    {
        SetField("departmentMap", Value.List());
    }

    protected override Value LegacyTable()
    {
        return Value.Of("CLASST");
    }

    protected override Value Model()
    {
        return Value.Of("classifications");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.Of("DEPT");
    }

    protected override Value Handle()
    {
        SetField("departmentMap", Member(Model("departments", "pluck", Value.Of("id"), Value.Of("id")), "toArray"));
        return base.Handle();
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("department_id"), Value.Of(GetField("departmentMap")[row["DEPT"]].Raw ?? Value.Nil.Raw)),
            (Value.Of("legacy_code"), row["CODE"]),
            (Value.Of("name"), TrimOrNull(row["DESC"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
