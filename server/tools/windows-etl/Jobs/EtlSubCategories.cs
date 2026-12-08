namespace Chase.Etl;

internal sealed class EtlSubCategories(JobContext context) : Job(context)
{
    protected override void InitializeFields()
    {
        SetField("categoryMap", Value.List());
    }

    protected override Value LegacyTable()
    {
        return Value.Of("SUBCAT");
    }

    protected override Value Model()
    {
        return Value.Of("sub_categories");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.Of("DEPT");
    }

    protected override Value Handle()
    {
        Member(Model("categories", "all"), "each", Value.Function(arguments99 =>
        {
            Value c = arguments99[0];
            SetField("categoryMap", GetField("categoryMap").With(c["classification_id"], GetField("categoryMap")[c["classification_id"]].With(c["legacy_code"], c["id"])));
            return Value.Nil;
        }));
        return base.Handle();
    }

    protected override Value TransformRow(Value row)
    {
        Value categoryId = Value.Nil;
        Value classificationId = Value.Nil;
        Value classifications = Value.Nil;
        classificationId = Value.Nil;
        categoryId = Value.Nil;
        classifications = Member(Member(Model("classifications", "where", Value.Of("legacy_code"), row["CLASST"]), "whereHas", Value.Of("department"), Value.Function(arguments100 =>
        {
            Value query = arguments100[0];
            return Member(query, "where", Value.Of("id"), row["DEPT"]);
        })), "first");
        if (classifications.Truthy)
        {
            classificationId = classifications["id"];
            categoryId = Value.Of(GetField("categoryMap")[classificationId][row["CATEGORY"]].Raw ?? Value.Nil.Raw);
        }
        if (Value.Of(categoryId.Same(Value.Nil)).Truthy)
        {
            Warn(Value.Text(Value.Of("Skipping SUBCAT CODE="), row["CODE"], Value.Of(": no category for DEPT="), row["DEPT"], Value.Of(", CLASST="), row["CLASST"], Value.Of(", CATEGORY="), row["CATEGORY"]));
            return Value.List();
        }
        return Value.Row((Value.Of("category_id"), categoryId),
            (Value.Of("legacy_code"), row["CODE"]),
            (Value.Of("name"), TrimOrNull(row["DESC"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
