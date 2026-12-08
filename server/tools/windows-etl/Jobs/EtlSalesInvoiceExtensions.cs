namespace Chase.Etl;

internal sealed class EtlSalesInvoiceExtensions(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TSI1A");
    }

    protected override Value Model()
    {
        return Value.Of("sales_invoice_archives");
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
        customerMap = BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments57 =>
        {
            Value query = arguments57[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments58 =>
        {
            Value query = arguments58[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TSI1A (sales invoice archives)..."));
        MigrateTable(Value.Of("TSI1A"), Value.Of("sales_invoice_archives"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments59 =>
        {
            Value row = arguments59[0];
            Value custCode = Value.Nil;
            custCode = LegacyCustomerCode(row["CUSTCODE"]);
            custCode = (Value.Of(!custCode.Same(Value.Nil)).Truthy ? Fn("rtrim", custCode, Value.Of(",")) : Value.Nil);
            return Value.Row((Value.Of("legacy_doc_no"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["DOCDATE"])),
                    (Value.Of("si_date"), LegacyDate(row["SIDATE"])),
                    (Value.Of("si_number"), NullIfZero(row["SINO"])),
                    (Value.Of("del_date"), LegacyDate(row["DELDATE"])),
                    (Value.Of("os_no"), NullIfZero(row["OSNO"])),
                    (Value.Of("os_date"), LegacyDate(row["OSDATE"])),
                    (Value.Of("cr_no"), NullIfZero(row["CRNO"])),
                    (Value.Of("cr_date"), LegacyDate(row["CRDATE"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("ref_type"), TrimOrNull(row["REFTYPE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("customer_id"), (custCode.Truthy ? Value.Of(customerMap[custCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("company"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("customer_group_id"), ResolveCustomerGroupId(row["CUSTGRP"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                    (Value.Of("vehicle"), TrimOrNull(row["VEHICLE"])),
                    (Value.Of("vehicle_description"), TrimOrNull(row["VEHIDESC"])),
                    (Value.Of("terms"), TrimOrNull(row["TERMS"])),
                    (Value.Of("due_date"), LegacyDate(row["DUEDATE"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("gross_amount"), row["GROSSAMT"]),
                    (Value.Of("disc_code"), NullIfZero(row["DISCCODE"])),
                    (Value.Of("pdisc_1"), row["PDISC1"]),
                    (Value.Of("pdisc_2"), row["PDISC2"]),
                    (Value.Of("pdisc_3"), row["PDISC3"]),
                    (Value.Of("pdisc_4"), row["PDISC4"]),
                    (Value.Of("pdisc_5"), row["PDISC5"]),
                    (Value.Of("additional_disc"), row["ADISC"]),
                    (Value.Of("discount_tag_id"), ResolveDiscountTagId(TrimOrNull(row["DISCTAG"]))),
                    (Value.Of("item_amount"), row["ITEMAMT"]),
                    (Value.Of("si_amount"), row["SIAMT"]),
                    (Value.Of("si_vat"), row["SIVAT"]),
                    (Value.Of("si_qty"), row["SIQTY"]),
                    (Value.Of("si_cost"), row["SICOST"]),
                    (Value.Of("pay_amount"), row["PAYAMT"]),
                    (Value.Of("balance"), row["BALANCE"]),
                    (Value.Of("ret_amount"), row["RETAMT"]),
                    (Value.Of("dep_amount"), row["DEPAMT"]),
                    (Value.Of("ret_cost"), row["RETCOST"]),
                    (Value.Of("disc_amount"), row["DISCAMT"]),
                    (Value.Of("item_disc_amount"), row["IDISCAMT"]),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("pay_type"), TrimOrNull(row["PAYTYPE"])),
                    (Value.Of("pay_type_amount"), row["PAYTYPAMT"]),
                    (Value.Of("pay_ref_no"), TrimOrNull(row["PAYREFNO"])),
                    (Value.Of("pay_ref_date"), LegacyDate(row["PAYREFDATE"])),
                    (Value.Of("pay_reference"), TrimOrNull(row["PAYREFERENCE"])),
                    (Value.Of("t6_doc"), NullIfZero(row["T6DOC"])),
                    (Value.Of("volume"), row["VOLUME"]),
                    (Value.Of("uom_volume"), TrimOrNull(row["UOMVOL"])),
                    (Value.Of("weight"), row["WEIGHT"]),
                    (Value.Of("uom_weight"), TrimOrNull(row["UOMWGT"])),
                    (Value.Of("com_self"), Value.Of(Value.Of(row["COMSELF"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("printed_by_id"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("printed_at"), LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("ar_doc_no"), TrimOrNull(row["ARDO"])),
                    (Value.Of("ar_user_id"), ResolveUserId(row["ARUSER"])),
                    (Value.Of("ar_at"), LegacyDateTime(row["ARDATE"], row["ARTIME"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        Info(Value.Of("Migrating TSI2x4 (sales invoice item extensions)..."));
        MigrateTable(Value.Of("TSI2x4"), Value.Of("sales_invoice_item_extensions"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments60 =>
        {
            Value row = arguments60[0];
            Value itemCode = Value.Nil;
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("legacy_rec_no"), row["RECNO"]),
                    (Value.Of("doc_no"), row["DOCNO"]),
                    (Value.Of("si_date"), LegacyDate(row["SIDATE"])),
                    (Value.Of("customer_code"), LegacyCustomerCode(row["CUSTCODE"])),
                    (Value.Of("sales_invoice_item_id"), Value.Nil),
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
                    (Value.Of("disc_code"), row["DISCCODE"]),
                    (Value.Of("disc_1"), row["DISC1"]),
                    (Value.Of("disc_2"), row["DISC2"]),
                    (Value.Of("disc_3"), row["DISC3"]),
                    (Value.Of("disc_4"), row["DISC4"]),
                    (Value.Of("disc_5"), row["DISC5"]),
                    (Value.Of("disc_amount"), row["DISCA"]),
                    (Value.Of("disc_total"), row["DISCAMT"]),
                    (Value.Of("discount_tag_id"), ResolveDiscountTagId(TrimOrNull(row["DISCTAG"]))),
                    (Value.Of("disc_str"), TrimOrNull(row["DISCSTR"])),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("os_qty"), row["OSQTY"]),
                    (Value.Of("os_conversion"), row["OSCONV"]),
                    (Value.Of("ret_qty"), row["RETQTY"]),
                    (Value.Of("ret_conversion"), row["RETCONV"]),
                    (Value.Of("scan_qty"), row["SCANQTY"]),
                    (Value.Of("scan_conversion"), row["SCANCONV"]),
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
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("s_code"), TrimOrNull(row["SCODE"])),
                    (Value.Of("s_desc"), TrimOrNull(row["SDESC"])),
                    (Value.Of("transaction_type"), TrimOrNull(row["TRTYPE"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(Value.Of(row["PTAG"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
