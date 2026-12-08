namespace Chase.Etl;

internal sealed class EtlValueCards(JobContext context) : Job(context)
{
    protected override void InitializeFields()
    {
        SetField("customerMap", Value.List());
    }

    protected override Value LegacyTable()
    {
        return Value.Of("CUSTVC");
    }

    protected override Value Model()
    {
        return Value.Of("customer_value_cards");
    }

    protected override Value Handle()
    {
        SetField("customerMap", BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code")));
        return base.Handle();
    }

    protected override Value TransformRow(Value row)
    {
        Value code = Value.Nil;
        Value customerId = Value.Nil;
        Value status = Value.Nil;
        code = LegacyCustomerCode(row["CODE"]);
        customerId = (code.Truthy ? Value.Of(GetField("customerMap")[code].Raw ?? Value.Nil.Raw) : Value.Nil);
        if (Value.Of(!customerId.Truthy).Truthy)
        {
            return Value.List();
        }
        status = Value.Match(Value.Of(Value.Of(row["VCSTATUS"].Raw ?? Value.Of(0).Raw).Integer), (new Value[] { Value.Of(1) }, () => Value.Of("active")), (new Value[] { Value.Of(2) }, () => Value.Of("expired")), (new Value[] { }, () => Value.Of("inactive")));
        return Value.Row((Value.Of("customer_id"), customerId),
            (Value.Of("card_number"), Value.Of(TrimOrNull(row["VCNO"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("status"), status),
            (Value.Of("enrolled_at"), Value.Of(LegacyDate(row["VSMEMBERDATE"]).Raw ?? LegacyDate(row["VSBDATE"]).Raw)),
            (Value.Of("expires_at"), LegacyDate(row["VCEXPIRYDATE"])),
            (Value.Of("total_earned"), Value.Of(row["VCEARNED"].Raw ?? Value.Of(0).Raw)),
            (Value.Of("total_claimed"), Value.Of(row["VCCLAIMED"].Raw ?? Value.Of(0).Raw)),
            (Value.Of("created_at"), Fn("now")),
            (Value.Of("updated_at"), Fn("now")));
    }

}
