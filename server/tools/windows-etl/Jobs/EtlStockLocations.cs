namespace Chase.Etl;

internal sealed class EtlStockLocations(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("STKLOC");
    }

    protected override Value Model()
    {
        return Value.Of("stock_locations");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.Of("ITEMCODE");
    }

    protected override Value LoadUserMap()
    {
        return Value.Nil;
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("legacy_item_code"), Value.Of(TrimOrNull(row["ITEMCODE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("legacy_location"), Value.Of(TrimOrNull(row["LOCATION"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("stocks"), row["STOCKS"]),
            (Value.Of("created_at"), Fn("now")),
            (Value.Of("updated_at"), Fn("now")));
    }

}
