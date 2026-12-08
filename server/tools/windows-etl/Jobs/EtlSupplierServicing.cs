namespace Chase.Etl;

internal sealed class EtlSupplierServicing(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TDMS1");
    }

    protected override Value Model()
    {
        return Value.Of("servicing_orders");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.List();
    }

    protected override Value Handle()
    {
        Value customerMap = Value.Nil;
        Value itemMap = Value.Nil;
        Value now = Value.Nil;
        LoadUserMap();
        LoadSupplierMap();
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments101 =>
        {
            Value query = arguments101[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        customerMap = BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments102 =>
        {
            Value query = arguments102[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        MigrateFormal(customerMap, itemMap, now);
        return Value.Of(0);
    }

    private Value MigrateFormal(Value customerMap, Value itemMap, Value now)
    {
        Value headerMap = Value.Nil;
        Info(Value.Of("Migrating TDMS1 (formal supplier servicing headers)..."));
        MigrateTable(Value.Of("TDMS1"), Value.Of("servicing_orders"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments103 =>
        {
            Value row = arguments103[0];
            Value cancelledAt = Value.Nil;
            Value custCode = Value.Nil;
            Value customerId = Value.Nil;
            Value suppCode = Value.Nil;
            Value supplierId = Value.Nil;
            custCode = LegacyCustomerCode(row["CUSTCODE"]);
            custCode = (Value.Of(!custCode.Same(Value.Nil)).Truthy ? Fn("rtrim", custCode, Value.Of(",")) : Value.Nil);
            customerId = (custCode.Truthy ? Value.Of(customerMap[custCode].Raw ?? Value.Nil.Raw) : Value.Nil);
            if (Value.Of(Value.Of(Value.Of(customerId.Same(Value.Nil)).Truthy && Value.Of(!custCode.Same(Value.Nil)).Truthy).Truthy && Fn("preg_match", Value.Of("/^[0-9]+$/"), custCode).Truthy).Truthy)
            {
                customerId = Value.Of(customerMap[Value.Text(Value.Of("C"), custCode)].Raw ?? Value.Nil.Raw);
            }
            suppCode = TrimOrNull(row["SUPPCODE"]);
            supplierId = (suppCode.Truthy ? Value.Of(GetField("supplierMap")[suppCode].Raw ?? Value.Nil.Raw) : Value.Nil);
            if (Value.Of(Value.Of(Value.Of(supplierId.Same(Value.Nil)).Truthy && Value.Of(!suppCode.Same(Value.Nil)).Truthy).Truthy && Fn("preg_match", Value.Of("/^[0-9]+$/"), suppCode).Truthy).Truthy)
            {
                supplierId = Value.Of(GetField("supplierMap")[Value.Text(Value.Of("V"), suppCode)].Raw ?? Value.Nil.Raw);
            }
            cancelledAt = (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil);
            return Value.Row((Value.Of("source"), Value.Of("formal")),
                    (Value.Of("id"), row["DOCNO"]),
                    (Value.Of("dm_date"), LegacyDate(row["DMDATE"])),
                    (Value.Of("rr_no"), NullIfZero(row["RRNO"])),
                    (Value.Of("rr_date"), LegacyDate(row["RRDATE"])),
                    (Value.Of("rr_amount"), row["RRAMT"]),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("doc_type"), TrimOrNull(row["DOCTYPE"])),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("supplier_id"), supplierId),
                    (Value.Of("supplier_name"), TrimOrNull(row["SUPPNAME"])),
                    (Value.Of("customer_id"), customerId),
                    (Value.Of("customer_name"), TrimOrNull(row["CUSTNAME"])),
                    (Value.Of("gross_amount"), row["GROSSAMT"]),
                    (Value.Of("discount_code"), NullIfZero(row["DISCCODE"])),
                    (Value.Of("percent_discount_1"), row["PDISC1"]),
                    (Value.Of("percent_discount_2"), row["PDISC2"]),
                    (Value.Of("percent_discount_3"), row["PDISC3"]),
                    (Value.Of("percent_discount_4"), row["PDISC4"]),
                    (Value.Of("percent_discount_5"), row["PDISC5"]),
                    (Value.Of("additional_discount"), row["ADISC"]),
                    (Value.Of("item_amount"), row["ITEMAMT"]),
                    (Value.Of("dm_amount"), row["DMAMT"]),
                    (Value.Of("dm_vat"), row["DMVAT"]),
                    (Value.Of("dm_qty"), row["DMQTY"]),
                    (Value.Of("dm_cost"), row["DMCOST"]),
                    (Value.Of("discount_amount"), row["DISCAMT"]),
                    (Value.Of("item_discount_amount"), row["IDISCAMT"]),
                    (Value.Of("scan_qty"), row["SCANQTY"]),
                    (Value.Of("scan_conversion"), row["SCANCONV"]),
                    (Value.Of("scan_tag"), Value.Of(NormalizeTagBool(row["SCANTAG"]).Raw ?? Value.Of(false).Raw)),
                    (Value.Of("price_level"), NullIfZero(row["PRCLVL"])),
                    (Value.Of("posted_at"), (NullIfZero(row["POSTEDDATE"]).Truthy ? LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"]) : Value.Nil)),
                    (Value.Of("posted_by"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("printed_at"), (NullIfZero(row["PRINTEDDATE"]).Truthy ? LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"]) : Value.Nil)),
                    (Value.Of("printed_by"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("cancelled_at"), cancelledAt),
                    (Value.Of("cancelled_by"), ResolveUserId(row["CANCELLEDUSER"])),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), cancelledAt),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        headerMap = BuildMap(Value.Of("servicing_orders"), Value.Of("id"), Value.Of("id"), Value.Function(arguments104 =>
        {
            Value query = arguments104[0];
            return Member(query, "where", Value.Of("source"), Value.Of("formal"));
        }));
        Info(Value.Of("Migrating TDMS2 (formal supplier servicing lines)..."));
        MigrateTable(Value.Of("TDMS2"), Value.Of("servicing_order_lines"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments105 =>
        {
            Value row = arguments105[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("servicing_order_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("dm_date"), LegacyDate(row["DMDATE"])),
                    (Value.Of("rr_no"), NullIfZero(row["RRNO"])),
                    (Value.Of("rr_date"), LegacyDate(row["RRDATE"])),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("price"), row["PRICE"]),
                    (Value.Of("amount"), row["AMOUNT"]),
                    (Value.Of("gross"), row["GROSS"]),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("discount_code"), NullIfZero(row["DISCCODE"])),
                    (Value.Of("discount_1"), row["DISC1"]),
                    (Value.Of("discount_2"), row["DISC2"]),
                    (Value.Of("discount_3"), row["DISC3"]),
                    (Value.Of("discount_4"), row["DISC4"]),
                    (Value.Of("discount_5"), row["DISC5"]),
                    (Value.Of("discount_additional"), row["DISCA"]),
                    (Value.Of("discount_amount"), row["DISCAMT"]),
                    (Value.Of("service_code"), NullIfZero(row["SVCCODE"])),
                    (Value.Of("service_percent"), row["SVCP"]),
                    (Value.Of("service_additional"), row["SVCA"]),
                    (Value.Of("service_amount"), row["SVCAMOUNT"]),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("rr_qty"), row["RRQTY"]),
                    (Value.Of("rr_conversion"), row["RRCONV"]),
                    (Value.Of("return_type"), TrimOrNull(row["RETTYPE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("supplier_id"), ResolveSupplierId(row["SUPPCODE"])),
                    (Value.Of("supplier_cost"), row["SUPPCOST"]),
                    (Value.Of("department"), NullIfZero(row["DEPT"])),
                    (Value.Of("classification"), NullIfZero(row["CLASST"])),
                    (Value.Of("category"), NullIfZero(row["CATEGORY"])),
                    (Value.Of("sub_category"), NullIfZero(row["SUBCAT"])),
                    (Value.Of("item_type"), TrimOrNull(row["ITEMTYPE"])),
                    (Value.Of("taxable"), Value.Of(Value.Of(row["TAXABLE"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("with_serial"), Value.Of(Value.Of(row["WITHSERIAL"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("with_expiry"), Value.Of(Value.Of(row["WITHEXPIRY"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("serial_no"), TrimOrNull(row["SERIALNO"])),
                    (Value.Of("lot_no"), TrimOrNull(row["LOTNO"])),
                    (Value.Of("expiry"), LegacyDate(row["EXPIRY"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(Value.Of(row["PTAG"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("sort_order"), row["RECNO"]),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Nil;
    }

}
