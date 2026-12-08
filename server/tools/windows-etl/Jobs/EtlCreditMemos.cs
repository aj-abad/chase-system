namespace Chase.Etl;

internal sealed class EtlCreditMemos(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TCM1");
    }

    protected override Value Model()
    {
        return Value.Of("credit_memos");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.List();
    }

    protected override Value Handle()
    {
        Value customerMap = Value.Nil;
        Value headerMap = Value.Nil;
        Value itemMap = Value.Nil;
        Value now = Value.Nil;
        LoadUserMap();
        customerMap = BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments6 =>
        {
            Value query = arguments6[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TCM1 (credit memos)..."));
        MigrateTable(Value.Of("TCM1"), Value.Of("credit_memos"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments7 =>
        {
            Value row = arguments7[0];
            Value custCode = Value.Nil;
            custCode = LegacyCustomerCode(row["CUSTCODE"]);
            custCode = (Value.Of(!custCode.Same(Value.Nil)).Truthy ? Fn("rtrim", custCode, Value.Of(",")) : Value.Nil);
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("cm_date"), LegacyDate(row["CMDATE"])),
                    (Value.Of("si_number"), row["SINO"]),
                    (Value.Of("si_date"), LegacyDate(row["SIDATE"])),
                    (Value.Of("si_amount"), row["SIAMT"]),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("customer_id"), (custCode.Truthy ? Value.Of(customerMap[custCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("company"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("customer_group_id"), ResolveCustomerGroupId(row["CUSTGRP"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                    (Value.Of("due_date"), LegacyDate(row["DUEDATE"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("gross_amount"), row["GROSSAMT"]),
                    (Value.Of("discount_code"), row["DISCCODE"]),
                    (Value.Of("percent_discount_1"), row["PDISC1"]),
                    (Value.Of("percent_discount_2"), row["PDISC2"]),
                    (Value.Of("percent_discount_3"), row["PDISC3"]),
                    (Value.Of("percent_discount_4"), row["PDISC4"]),
                    (Value.Of("percent_discount_5"), row["PDISC5"]),
                    (Value.Of("additional_discount"), row["ADISC"]),
                    (Value.Of("item_amount"), row["ITEMAMT"]),
                    (Value.Of("cm_amount"), row["CMAMT"]),
                    (Value.Of("cm_vat"), row["CMVAT"]),
                    (Value.Of("cm_qty"), row["CMQTY"]),
                    (Value.Of("cm_cost"), row["CMCOST"]),
                    (Value.Of("total_charge"), row["TLCHARGE"]),
                    (Value.Of("discount_amount"), row["DISCAMT"]),
                    (Value.Of("item_discount_amount"), row["IDISCAMT"]),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("doc_type"), TrimOrNull(row["DOCTYPE"])),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("scan_tag"), NormalizeTagBool(row["SCANTAG"])),
                    (Value.Of("van_delivery_doc"), NullIfZero(row["T6DOC"])),
                    (Value.Of("volume"), row["VOLUME"]),
                    (Value.Of("volume_uom"), TrimOrNull(row["UOMVOL"])),
                    (Value.Of("weight"), row["WEIGHT"]),
                    (Value.Of("weight_uom"), TrimOrNull(row["UOMWGT"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        headerMap = BuildMap(Value.Of("credit_memos"), Value.Of("id"), Value.Of("id"));
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments8 =>
        {
            Value query = arguments8[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        Info(Value.Of("Migrating TCM2 (credit memo items)..."));
        MigrateTable(Value.Of("TCM2"), Value.Of("credit_memo_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(2000), Value.Function(arguments9 =>
        {
            Value row = arguments9[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("credit_memo_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("price_level"), row["PRICELEVEL"]),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("price"), row["PRICE"]),
                    (Value.Of("amount"), row["AMOUNT"]),
                    (Value.Of("gross"), row["GROSS"]),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("discount_code"), row["DISCCODE"]),
                    (Value.Of("discount_1"), row["DISC1"]),
                    (Value.Of("discount_2"), row["DISC2"]),
                    (Value.Of("discount_3"), row["DISC3"]),
                    (Value.Of("discount_4"), row["DISC4"]),
                    (Value.Of("discount_5"), row["DISC5"]),
                    (Value.Of("discount_additional"), row["DISCA"]),
                    (Value.Of("discount_amount"), row["DISCAMT"]),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("si_qty"), row["SIQTY"]),
                    (Value.Of("si_conversion"), row["SICONV"]),
                    (Value.Of("return_type"), TrimOrNull(row["RETTYPE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("supplier_id"), ResolveSupplierId(row["SUPPCODE"])),
                    (Value.Of("supplier_cost"), row["SUPPCOST"]),
                    (Value.Of("item_type"), TrimOrNull(row["ITEMTYPE"])),
                    (Value.Of("taxable"), row["TAXABLE"]),
                    (Value.Of("with_serial"), row["WITHSERIAL"]),
                    (Value.Of("with_expiry"), row["WITHEXPIRY"]),
                    (Value.Of("serial_no"), TrimOrNull(row["SERIALNO"])),
                    (Value.Of("lot_no"), TrimOrNull(row["LOTNO"])),
                    (Value.Of("expiry"), LegacyDate(row["EXPIRY"])),
                    (Value.Of("scan_qty"), row["SCANQTY"]),
                    (Value.Of("scan_conversion"), row["SCANCONV"]),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(Value.Of(row["PTAG"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("si_rec_no"), row["SIRECNO"]),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SCODE"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
