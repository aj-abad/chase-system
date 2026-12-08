namespace Chase.Etl;

internal sealed class EtlUnitsOfMeasure(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("UOM");
    }

    protected override Value Model()
    {
        return Value.Of("units_of_measure");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.Of("UOM");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("code"), Value.Of(TrimOrNull(row["UOM"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("conversion"), row["CONV"]),
            (Value.Of("alt_description"), TrimOrNull(row["ALTDESC"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
