namespace Chase.Etl;

internal sealed class EtlSalesInvoices(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TSI1");
    }

    protected override Value Model()
    {
        return Value.Of("sales_invoices");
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
        customerMap = BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments61 =>
        {
            Value query = arguments61[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TSI1 (sales invoices)..."));
        MigrateTable(Value.Of("TSI1"), Value.Of("sales_invoices"), Value.Of("DOCNO"), Value.Of(10000), Value.Function(arguments62 =>
        {
            Value row = arguments62[0];
            Value custCode = Value.Nil;
            custCode = LegacyCustomerCode(row["CUSTCODE"]);
            custCode = (Value.Of(!custCode.Same(Value.Nil)).Truthy ? Fn("rtrim", custCode, Value.Of(",")) : Value.Nil);
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["DOCDATE"])),
                    (Value.Of("si_number"), row["SINO"]),
                    (Value.Of("si_date"), LegacyDate(row["SIDATE"])),
                    (Value.Of("delivery_date"), LegacyDate(row["DELDATE"])),
                    (Value.Of("os_number"), row["OSNO"]),
                    (Value.Of("os_date"), LegacyDate(row["OSDATE"])),
                    (Value.Of("cr_number"), row["CRNO"]),
                    (Value.Of("cr_date"), LegacyDate(row["CRDATE"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("ref_type"), row["REFTYPE"]),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("customer_id"), (custCode.Truthy ? Value.Of(customerMap[custCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("company"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("customer_group_id"), ResolveCustomerGroupId(row["CUSTGRP"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                    (Value.Of("vehicle"), TrimOrNull(row["VEHICLE"])),
                    (Value.Of("vehicle_description"), TrimOrNull(row["VEHIDESC"])),
                    (Value.Of("terms"), row["TERMS"]),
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
                    (Value.Of("discount_tag_id"), ResolveDiscountTagId(TrimOrNull(row["DISCTAG"]))),
                    (Value.Of("item_amount"), row["ITEMAMT"]),
                    (Value.Of("si_amount"), row["SIAMT"]),
                    (Value.Of("si_vat"), row["SIVAT"]),
                    (Value.Of("si_qty"), row["SIQTY"]),
                    (Value.Of("si_cost"), row["SICOST"]),
                    (Value.Of("pay_amount"), row["PAYAMT"]),
                    (Value.Of("balance"), row["BALANCE"]),
                    (Value.Of("return_amount"), row["RETAMT"]),
                    (Value.Of("deposit_amount"), row["DEPAMT"]),
                    (Value.Of("return_cost"), row["RETCOST"]),
                    (Value.Of("discount_amount"), row["DISCAMT"]),
                    (Value.Of("item_discount_amount"), row["IDISCAMT"]),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("pay_type"), TrimOrNull(row["PAYTYPE"])),
                    (Value.Of("pay_type_amount"), row["PAYTYPAMT"]),
                    (Value.Of("pay_ref_no"), TrimOrNull(row["PAYREFNO"])),
                    (Value.Of("pay_ref_date"), LegacyDate(row["PAYREFDATE"])),
                    (Value.Of("pay_reference"), TrimOrNull(row["PAYREFERENCE"])),
                    (Value.Of("van_delivery_doc"), NullIfZero(row["T6DOC"])),
                    (Value.Of("volume"), row["VOLUME"]),
                    (Value.Of("volume_uom"), TrimOrNull(row["UOMVOL"])),
                    (Value.Of("weight"), row["WEIGHT"]),
                    (Value.Of("weight_uom"), TrimOrNull(row["UOMWGT"])),
                    (Value.Of("company_id_legacy"), row["COMSELF"]),
                    (Value.Of("ar_do"), TrimOrNull(row["ARDO"])),
                    (Value.Of("ar_code"), TrimOrNull(row["ARCODE"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        headerMap = BuildMap(Value.Of("sales_invoices"), Value.Of("id"), Value.Of("id"));
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments63 =>
        {
            Value query = arguments63[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        Info(Value.Of("Migrating TSI2 (sales invoice items)..."));
        MigrateTable(Value.Of("TSI2"), Value.Of("sales_invoice_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(10000), Value.Function(arguments64 =>
        {
            Value row = arguments64[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("sales_invoice_id"), headerId),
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
                    (Value.Of("discount_tag_id"), ResolveDiscountTagId(TrimOrNull(row["DISCTAG"]))),
                    (Value.Of("discount_string"), TrimOrNull(row["DISCSTR"])),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("os_qty"), row["OSQTY"]),
                    (Value.Of("os_conversion"), row["OSCONV"]),
                    (Value.Of("return_qty"), row["RETQTY"]),
                    (Value.Of("return_conversion"), row["RETCONV"]),
                    (Value.Of("scan_qty"), row["SCANQTY"]),
                    (Value.Of("scan_conversion"), row["SCANCONV"]),
                    (Value.Of("supplier_id"), ResolveSupplierId(row["SUPPCODE"])),
                    (Value.Of("supplier_cost"), row["SUPPCOST"]),
                    (Value.Of("item_type"), TrimOrNull(row["ITEMTYPE"])),
                    (Value.Of("taxable"), row["TAXABLE"]),
                    (Value.Of("with_serial"), row["WITHSERIAL"]),
                    (Value.Of("with_expiry"), row["WITHEXPIRY"]),
                    (Value.Of("serial_no"), TrimOrNull(row["SERIALNO"])),
                    (Value.Of("lot_no"), TrimOrNull(row["LOTNO"])),
                    (Value.Of("expiry"), LegacyDate(row["EXPIRY"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SCODE"])),
                    (Value.Of("transaction_type"), TrimOrNull(row["TRTYPE"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(Value.Of(row["PTAG"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
