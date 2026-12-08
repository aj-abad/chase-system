namespace Chase.Etl;

internal sealed class EtlScanInvoiceOutstandings(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TSIX2");
    }

    protected override Value Model()
    {
        return Value.Of("scan_invoice_outstandings");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.List();
    }

    protected override Value Handle()
    {
        Value itemMap = Value.Nil;
        Value now = Value.Nil;
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments67 =>
        {
            Value query = arguments67[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TSIX2 (scan invoice outstandings)..."));
        MigrateTable(Value.Of("TSIX2"), Value.Of("scan_invoice_outstandings"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(10000), Value.Function(arguments68 =>
        {
            Value row = arguments68[0];
            Value itemCode = Value.Nil;
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("source_table"), Value.Of("TSIX2")),
                    (Value.Of("legacy_doc_no"), row["DOCNO"]),
                    (Value.Of("doc_no"), row["DOCNO"]),
                    (Value.Of("si_date"), LegacyDate(row["SIDATE"])),
                    (Value.Of("customer_code"), LegacyCustomerCode(row["CUSTCODE"])),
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
                    (Value.Of("disc_code"), row["DISCCODE"]),
                    (Value.Of("disc_1"), row["DISC1"]),
                    (Value.Of("disc_2"), row["DISC2"]),
                    (Value.Of("disc_3"), row["DISC3"]),
                    (Value.Of("disc_4"), row["DISC4"]),
                    (Value.Of("disc_5"), row["DISC5"]),
                    (Value.Of("disc_amount"), row["DISCA"]),
                    (Value.Of("disc_total"), row["DISCAMT"]),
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
                    (Value.Of("transaction_type"), TrimOrNull(row["TRTYPE"])),
                    (Value.Of("weight"), row["WEIGHT"]),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(Value.Of(row["PTAG"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("t6_doc"), Value.Nil),
                    (Value.Of("doc_type"), Value.Nil),
                    (Value.Of("list_tag"), Value.Nil),
                    (Value.Of("scanned_qty"), Value.Nil),
                    (Value.Of("stat"), Value.Nil),
                    (Value.Of("discount_tag_id"), Value.Nil),
                    (Value.Of("disc_str"), Value.Nil),
                    (Value.Of("salesman_id"), Value.Nil),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TSIX2OS (scan invoice outstandings - OS)..."));
        MigrateTable(Value.Of("TSIX2OS"), Value.Of("scan_invoice_outstandings"), Value.List(Value.Of("T6DOC"), Value.Of("RECNO")), Value.Of(10000), Value.Function(arguments69 =>
        {
            Value row = arguments69[0];
            Value itemCode = Value.Nil;
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("source_table"), Value.Of("TSIX2OS")),
                    (Value.Of("legacy_doc_no"), row["T6DOC"]),
                    (Value.Of("doc_no"), row["T6DOC"]),
                    (Value.Of("si_date"), Value.Nil),
                    (Value.Of("customer_code"), Value.Nil),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("price_level"), Value.Nil),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("price"), Value.Nil),
                    (Value.Of("amount"), Value.Nil),
                    (Value.Of("gross"), Value.Nil),
                    (Value.Of("vat"), Value.Nil),
                    (Value.Of("disc_code"), row["DISCCODE"]),
                    (Value.Of("disc_1"), row["DISC1"]),
                    (Value.Of("disc_2"), row["DISC2"]),
                    (Value.Of("disc_3"), row["DISC3"]),
                    (Value.Of("disc_4"), row["DISC4"]),
                    (Value.Of("disc_5"), row["DISC5"]),
                    (Value.Of("disc_amount"), row["DISCA"]),
                    (Value.Of("disc_total"), Value.Nil),
                    (Value.Of("net_cost"), Value.Nil),
                    (Value.Of("unit_net_cost"), Value.Nil),
                    (Value.Of("os_qty"), Value.Nil),
                    (Value.Of("os_conversion"), Value.Nil),
                    (Value.Of("ret_qty"), Value.Nil),
                    (Value.Of("ret_conversion"), Value.Nil),
                    (Value.Of("scan_qty"), Value.Nil),
                    (Value.Of("scan_conversion"), Value.Nil),
                    (Value.Of("supplier_id"), Value.Nil),
                    (Value.Of("supplier_cost"), Value.Nil),
                    (Value.Of("department"), Value.Nil),
                    (Value.Of("classification"), Value.Nil),
                    (Value.Of("category"), Value.Nil),
                    (Value.Of("sub_category"), Value.Nil),
                    (Value.Of("item_type"), Value.Nil),
                    (Value.Of("taxable"), Value.Of(false)),
                    (Value.Of("with_serial"), Value.Of(false)),
                    (Value.Of("with_expiry"), Value.Of(false)),
                    (Value.Of("serial_no"), Value.Nil),
                    (Value.Of("lot_no"), Value.Nil),
                    (Value.Of("expiry"), Value.Nil),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("transaction_type"), Value.Nil),
                    (Value.Of("weight"), Value.Nil),
                    (Value.Of("tag"), Value.Nil),
                    (Value.Of("is_processed"), Value.Of(false)),
                    (Value.Of("t6_doc"), row["T6DOC"]),
                    (Value.Of("doc_type"), TrimOrNull(row["DOCTYPE"])),
                    (Value.Of("list_tag"), TrimOrNull(row["LISTTAG"])),
                    (Value.Of("scanned_qty"), row["SCANNEDQTY"]),
                    (Value.Of("stat"), TrimOrNull(row["STAT"])),
                    (Value.Of("discount_tag_id"), ResolveDiscountTagId(TrimOrNull(row["DISCTAG"]))),
                    (Value.Of("disc_str"), TrimOrNull(row["DISCSTR"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
