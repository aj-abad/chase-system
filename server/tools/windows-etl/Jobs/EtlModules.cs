namespace Chase.Etl;

internal sealed class EtlModules(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("MODULES");
    }

    protected override Value Model()
    {
        return Value.Of("modules");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.Of("GROUP");
    }

    protected override Value LoadUserMap()
    {
        return Value.Nil;
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("group_number"), row["GROUP"]),
            (Value.Of("code_number"), row["CODE"]),
            (Value.Of("name"), TrimOrNull(row["DESC"])),
            (Value.Of("created_at"), Fn("now")),
            (Value.Of("updated_at"), Fn("now")));
    }

}
