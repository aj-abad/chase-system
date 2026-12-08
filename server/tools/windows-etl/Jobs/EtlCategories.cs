namespace Chase.Etl;

internal sealed class EtlCategories(JobContext context) : Job(context)
{
    protected override void InitializeFields()
    {
        SetField("classificationMap", Value.List());
    }

    protected override Value LegacyTable()
    {
        return Value.Of("CATEGORY");
    }

    protected override Value Model()
    {
        return Value.Of("categories");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.Of("DEPT");
    }

    protected override Value Handle()
    {
        Member(Member(Model("classifications", "with", Value.Of("department")), "get"), "each", Value.Function(arguments5 =>
        {
            Value c = arguments5[0];
            Value deptCode = Value.Nil;
            deptCode = c["department"]["id"];
            SetField("classificationMap", GetField("classificationMap").With(deptCode, GetField("classificationMap")[deptCode].With(c["legacy_code"], c["id"])));
            return Value.Nil;
        }));
        return base.Handle();
    }

    protected override Value TransformRow(Value row)
    {
        Value classificationId = Value.Nil;
        classificationId = Value.Of(GetField("classificationMap")[row["DEPT"]][row["CLASST"]].Raw ?? Value.Nil.Raw);
        if (Value.Of(classificationId.Same(Value.Nil)).Truthy)
        {
            Warn(Value.Text(Value.Of("Skipping CATEGORY CODE="), row["CODE"], Value.Of(": no classification for DEPT="), row["DEPT"], Value.Of(", CLASST="), row["CLASST"]));
            return Value.List();
        }
        return Value.Row((Value.Of("classification_id"), classificationId),
            (Value.Of("legacy_code"), row["CODE"]),
            (Value.Of("name"), TrimOrNull(row["DESC"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
