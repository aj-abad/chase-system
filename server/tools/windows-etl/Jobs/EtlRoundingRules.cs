namespace Chase.Etl;

internal sealed class EtlRoundingRules(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("ROUNDING");
    }

    protected override Value Model()
    {
        return Value.Of("rounding_rules");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.Of("CONTROLNO");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("id"), row["CONTROLNO"]),
            (Value.Of("range_from"), row["NFROM"]),
            (Value.Of("range_to"), row["NTO"]),
            (Value.Of("value"), row["NVAL"]),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"])));
    }

}
