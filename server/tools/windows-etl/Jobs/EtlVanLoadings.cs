namespace Chase.Etl;

internal sealed class EtlVanLoadings(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TSIXV1");
    }

    protected override Value Model()
    {
        return Value.Of("van_loadings");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.List();
    }

    protected override Value Handle()
    {
        Value headerMap = Value.Nil;
        Value itemMap = Value.Nil;
        Value now = Value.Nil;
        LoadUserMap();
        LoadSalesmanMap();
        LoadSupplierMap();
        LoadCustomerGroupMap();
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TSIXV1 (van loadings)..."));
        MigrateTable(Value.Of("TSIXV1"), Value.Of("van_loadings"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments144 =>
        {
            Value row = arguments144[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("t6_doc"), row["T6DOC"]),
                    (Value.Of("doc_type"), TrimOrNull(row["DOCTYPE"])),
                    (Value.Of("status"), Value.Of(TrimOrNull(row["DOCSTAT"]).Raw ?? Value.Of("OPEN").Raw)),
                    (Value.Of("print_status"), TrimOrNull(row["PRINTSTAT"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["CUSTCODE"])),
                    (Value.Of("picker"), TrimOrNull(row["PICKER"])),
                    (Value.Of("volume"), row["VOLUME"]),
                    (Value.Of("volume_uom"), TrimOrNull(row["UOMVOL"])),
                    (Value.Of("weight"), row["WEIGHT"]),
                    (Value.Of("weight_uom"), TrimOrNull(row["UOMWGT"])),
                    (Value.Of("doc_amount"), row["DOCAMT"]),
                    (Value.Of("scan_tag"), NormalizeTagBool(row["SCANTAG"])),
                    (Value.Of("area"), TrimOrNull(row["AREA"])),
                    (Value.Of("route"), NullIfZero(row["ROUTE"])),
                    (Value.Of("salesman_route_code"), TrimOrNull(row["SMANCODE"])),
                    (Value.Of("salesman_route_name"), TrimOrNull(row["SALESMAN"])),
                    (Value.Of("os_date"), LegacyDate(row["OSDATE"])),
                    (Value.Of("delivery_date"), LegacyDate(row["DELDATE"])),
                    (Value.Of("si_no"), NullIfZero(row["SINO"])),
                    (Value.Of("si_date"), LegacyDate(row["SIDATE"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("customer_group_id"), ResolveCustomerGroupId(row["CUSTGRP"])),
                    (Value.Of("vehicle"), TrimOrNull(row["VEHICLE"])),
                    (Value.Of("vehicle_desc"), TrimOrNull(row["VEHIDESC"])),
                    (Value.Of("terms"), row["TERMS"]),
                    (Value.Of("due_date"), LegacyDate(row["DUEDATE"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("gross_amount"), row["GROSSAMT"]),
                    (Value.Of("discount_code"), NullIfZero(row["DISCCODE"])),
                    (Value.Of("pdisc_1"), row["PDISC1"]),
                    (Value.Of("pdisc_2"), row["PDISC2"]),
                    (Value.Of("pdisc_3"), row["PDISC3"]),
                    (Value.Of("pdisc_4"), row["PDISC4"]),
                    (Value.Of("pdisc_5"), row["PDISC5"]),
                    (Value.Of("additional_disc"), row["ADISC"]),
                    (Value.Of("item_amount"), row["ITEMAMT"]),
                    (Value.Of("loaded_qty"), row["VSQTY"]),
                    (Value.Of("loaded_value"), row["VSPRICE"]),
                    (Value.Of("loaded_cost"), row["VSCOST"]),
                    (Value.Of("sold_qty"), row["QTY"]),
                    (Value.Of("sold_value"), row["AMOUNT"]),
                    (Value.Of("pay_amount"), row["PAYAMT"]),
                    (Value.Of("balance"), row["BALANCE"]),
                    (Value.Of("return_amount"), row["RETAMT"]),
                    (Value.Of("return_cost"), row["RETCOST"]),
                    (Value.Of("discount_amount"), row["DISCAMT"]),
                    (Value.Of("item_disc_amount"), row["IDISCAMT"]),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("pay_type"), TrimOrNull(row["PAYTYPE"])),
                    (Value.Of("invoicing"), EtlPicklists.MapInvoicing(row["SITYPE"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("printed_by_id"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("printed_at"), LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        headerMap = BuildMap(Value.Of("van_loadings"), Value.Of("id"), Value.Of("id"));
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments145 =>
        {
            Value query = arguments145[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        Info(Value.Of("Migrating TSIXV2 (van loading lines)..."));
        MigrateTable(Value.Of("TSIXV2"), Value.Of("van_loading_lines"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments146 =>
        {
            Value row = arguments146[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("van_loading_id"), headerId),
                    (Value.Of("doc_type"), TrimOrNull(row["DOCTYPE"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                    (Value.Of("list_tag"), TrimOrNull(row["LISTTAG"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("scanned_qty"), row["SCANNEDQTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("price"), row["PRICE"]),
                    (Value.Of("amount"), row["AMOUNT"]),
                    (Value.Of("gross"), row["GROSS"]),
                    (Value.Of("van_unit_price"), row["VSUPRICE"]),
                    (Value.Of("van_invoice_price"), row["VSIPRICE"]),
                    (Value.Of("van_unit_cost"), row["VSUCOST"]),
                    (Value.Of("van_invoice_cost"), row["VSICOST"]),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("ord_uom"), TrimOrNull(row["ORDUOM"])),
                    (Value.Of("ord_conv"), row["ORDCONV"]),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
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
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("stat"), TrimOrNull(row["STAT"])),
                    (Value.Of("disc_code"), row["DISCCODE"]),
                    (Value.Of("disc_1"), row["DISC1"]),
                    (Value.Of("disc_2"), row["DISC2"]),
                    (Value.Of("disc_3"), row["DISC3"]),
                    (Value.Of("disc_4"), row["DISC4"]),
                    (Value.Of("disc_5"), row["DISC5"]),
                    (Value.Of("disc_amount"), row["DISCA"]),
                    (Value.Of("discount_tag_id"), ResolveDiscountTagId(TrimOrNull(row["DISCTAG"]))),
                    (Value.Of("disc_str"), TrimOrNull(row["DISCSTR"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TSIXV3 (van loading returns)..."));
        MigrateTable(Value.Of("TSIXV3"), Value.Of("van_loading_returns"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments147 =>
        {
            Value row = arguments147[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("van_loading_id"), headerId),
                    (Value.Of("doc_type"), TrimOrNull(row["DOCTYPE"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                    (Value.Of("list_tag"), TrimOrNull(row["LISTTAG"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("out_qty"), row["OUTQTY"]),
                    (Value.Of("out_uom"), TrimOrNull(row["OUTUOM"])),
                    (Value.Of("out_conv"), row["OUTCONV"]),
                    (Value.Of("out_price"), row["OUTPRICE"]),
                    (Value.Of("out_amount"), row["OUTAMOUNT"]),
                    (Value.Of("in_qty"), row["INQTY"]),
                    (Value.Of("in_uom"), TrimOrNull(row["INUOM"])),
                    (Value.Of("in_conv"), row["INCONV"]),
                    (Value.Of("in_price"), row["INPRICE"]),
                    (Value.Of("in_amount"), row["INAMOUNT"]),
                    (Value.Of("gross"), row["GROSS"]),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("stat"), TrimOrNull(row["STAT"])),
                    (Value.Of("disc_code"), row["DISCCODE"]),
                    (Value.Of("disc_1"), row["DISC1"]),
                    (Value.Of("disc_2"), row["DISC2"]),
                    (Value.Of("disc_3"), row["DISC3"]),
                    (Value.Of("disc_4"), row["DISC4"]),
                    (Value.Of("disc_5"), row["DISC5"]),
                    (Value.Of("disc_amount"), row["DISCA"]),
                    (Value.Of("discount_tag_id"), ResolveDiscountTagId(TrimOrNull(row["DISCTAG"]))),
                    (Value.Of("disc_str"), TrimOrNull(row["DISCSTR"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
