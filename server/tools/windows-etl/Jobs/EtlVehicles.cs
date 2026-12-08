namespace Chase.Etl;

internal sealed class EtlVehicles(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("VEHICLES");
    }

    protected override Value Model()
    {
        return Value.Of("vehicles");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("code"), Value.Of(TrimOrNull(row["CODE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("name"), TrimOrNull(row["DESC"])),
            (Value.Of("van_delivery_doc"), NullIfZero(row["T6DOC"])),
            (Value.Of("busy"), TrimOrNull(row["BUSY"])),
            (Value.Of("tag"), TrimOrNull(row["TAG"])),
            (Value.Of("capacity"), row["CAPACITY"]),
            (Value.Of("load"), row["LOAD"]),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"])));
    }

}
