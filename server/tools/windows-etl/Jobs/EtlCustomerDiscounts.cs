namespace Chase.Etl;

internal sealed class EtlCustomerDiscounts(JobContext context) : Job(context)
{
    protected override void InitializeFields()
    {
        SetField("customerMap", Value.Nil);
        SetField("seen", Value.List());
        SetField("skippedOrphan", Value.Of(0));
        SetField("skippedDup", Value.Of(0));
    }

    protected override Value LegacyTable()
    {
        return Value.Of("CUSTDISC");
    }

    protected override Value Model()
    {
        return Value.Of("customer_discounts");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.List(Value.Of("CUSTCODE"), Value.Of("SUPPCODE"));
    }

    protected override Value TransformRow(Value row)
    {
        Value custCode = Value.Nil;
        Value customerId = Value.Nil;
        Value pairKey = Value.Nil;
        Value supplierId = Value.Nil;
        if (Value.Of(GetField("customerMap").Same(Value.Nil)).Truthy)
        {
            SetField("customerMap", BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments10 =>
            {
                Value query = arguments10[0];
                return Member(query, "whereNotNull", Value.Of("code"));
            })));
        }
        custCode = LegacyCustomerCode(row["CUSTCODE"]);
        custCode = (Value.Of(!custCode.Same(Value.Nil)).Truthy ? Fn("rtrim", custCode, Value.Of(",")) : Value.Nil);
        customerId = (custCode.Truthy ? Value.Of(GetField("customerMap")[custCode].Raw ?? Value.Nil.Raw) : Value.Nil);
        if (Value.Of(Value.Of(Value.Of(customerId.Same(Value.Nil)).Truthy && Value.Of(!custCode.Same(Value.Nil)).Truthy).Truthy && Fn("preg_match", Value.Of("/^[0-9]+$/"), custCode).Truthy).Truthy)
        {
            customerId = Value.Of(GetField("customerMap")[Value.Text(Value.Of("C"), custCode)].Raw ?? Value.Nil.Raw);
        }
        if (Value.Of(customerId.Same(Value.Nil)).Truthy)
        {
            SetField("skippedOrphan", Value.Of(GetField("skippedOrphan").Number + Value.Of(1).Number));
            return Value.List();
        }
        supplierId = ResolveSupplierId(row["SUPPCODE"]);
        pairKey = Value.Text(Value.Text(customerId, Value.Of(":")), Value.Of(supplierId.Raw ?? Value.Of("null").Raw));
        if (Value.Of(!GetField("seen")[pairKey].IsNull).Truthy)
        {
            SetField("skippedDup", Value.Of(GetField("skippedDup").Number + Value.Of(1).Number));
            return Value.List();
        }
        SetField("seen", GetField("seen").With(pairKey, Value.Of(true)));
        return Value.Row((Value.Of("customer_id"), customerId),
            (Value.Of("supplier_id"), supplierId),
            (Value.Of("supplier_name"), TrimOrNull(row["SUPPNAME"])),
            (Value.Of("discount_1"), row["DISC1"]),
            (Value.Of("discount_2"), row["DISC2"]),
            (Value.Of("discount_3"), row["DISC3"]),
            (Value.Of("discount_4"), row["DISC4"]),
            (Value.Of("discount_5"), row["DISC5"]),
            (Value.Of("discount_additional"), row["DISCA"]),
            (Value.Of("discount_amount"), row["DISCAMT"]),
            (Value.Of("discount_tag"), TrimOrNull(row["DISCTAG"])),
            (Value.Of("funding_source"), TrimOrNull(row["DISCSTR"])),
            (Value.Of("legacy_disc_code"), row["DISCCODE"]),
            (Value.Of("promo_tag"), row["PROMOTAG"]),
            (Value.Of("start_date"), LegacyDate(row["SDATE"])),
            (Value.Of("end_date"), LegacyDate(row["EDATE"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"])));
    }

    protected override Value AfterImport()
    {
        if (Value.Of(GetField("skippedOrphan").Number > Value.Of(0).Number).Truthy)
        {
            Warn(Value.Text(Value.Of("Skipped "), GetField("skippedOrphan"), Value.Of(" rows with unresolved customer code.")));
        }
        if (Value.Of(GetField("skippedDup").Number > Value.Of(0).Number).Truthy)
        {
            Warn(Value.Text(Value.Of("Skipped "), GetField("skippedDup"), Value.Of(" rows collapsing to a duplicate (customer, supplier) pair.")));
        }
        return Value.Nil;
    }

}
