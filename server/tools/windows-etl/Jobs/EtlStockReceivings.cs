namespace Chase.Etl;

internal sealed class EtlStockReceivings(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TRR1");
    }

    protected override Value Model()
    {
        return Value.Of("stock_receivings");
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
        LoadSupplierMap();
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TRR1 (stock receivings)..."));
        MigrateTable(Value.Of("TRR1"), Value.Of("stock_receivings"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments95 =>
        {
            Value row = arguments95[0];
            Value suppCode = Value.Nil;
            suppCode = TrimOrNull(row["SUPPCODE"]);
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("rr_date"), LegacyDate(row["RRDATE"])),
                    (Value.Of("po_number"), NullIfZero(row["PONO"])),
                    (Value.Of("po_date"), LegacyDate(row["PODATE"])),
                    (Value.Of("po_qty"), row["POQTY"]),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("ref_type"), row["REFTYPE"]),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("supplier_id"), ResolveSupplierId(suppCode)),
                    (Value.Of("terms"), row["TERMS"]),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("rr_amount"), row["RRAMT"]),
                    (Value.Of("rr_vat"), row["RRVAT"]),
                    (Value.Of("rr_qty"), row["RRQTY"]),
                    (Value.Of("po_amount"), row["POAMT"]),
                    (Value.Of("pay_amount"), row["PAYAMT"]),
                    (Value.Of("return_amount"), row["RETAMT"]),
                    (Value.Of("item_amount"), row["ITEMAMT"]),
                    (Value.Of("item_add_amount"), row["IADDAMT"]),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("pay_term"), TrimOrNull(row["PAYTERM"])),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("doc_type"), TrimOrNull(row["DOCTYPE"])),
                    (Value.Of("vat_type"), row["VATTYPE"]),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        headerMap = BuildMap(Value.Of("stock_receivings"), Value.Of("id"), Value.Of("id"));
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments96 =>
        {
            Value query = arguments96[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        Info(Value.Of("Migrating TRR2 (stock receiving items)..."));
        MigrateTable(Value.Of("TRR2"), Value.Of("stock_receiving_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(2000), Value.Function(arguments97 =>
        {
            Value row = arguments97[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("stock_receiving_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("rr_unit_cost"), row["RRUCOST"]),
                    (Value.Of("rr_gross_cost"), row["RRGCOST"]),
                    (Value.Of("discount_1"), row["DISC1"]),
                    (Value.Of("discount_2"), row["DISC2"]),
                    (Value.Of("discount_3"), row["DISC3"]),
                    (Value.Of("discount_4"), row["DISC4"]),
                    (Value.Of("discount_5"), row["DISC5"]),
                    (Value.Of("discount_additional"), TrimOrNull(row["DISCA"])),
                    (Value.Of("rr_item_cost"), row["RRICOST"]),
                    (Value.Of("add_amount"), row["ADDAMT"]),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("order_uom"), TrimOrNull(row["ORDUOM"])),
                    (Value.Of("order_conversion"), row["ORDCONV"]),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("po_cost"), row["POCOST"]),
                    (Value.Of("po_qty"), row["POQTY"]),
                    (Value.Of("po_uom"), TrimOrNull(row["POUOM"])),
                    (Value.Of("po_conversion"), row["POCONV"]),
                    (Value.Of("po_amount"), row["POAMT"]),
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
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(Value.Of(row["PTAG"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TRR4 (stock receiving batches)..."));
        MigrateTable(Value.Of("TRR4"), Value.Of("stock_receiving_batches"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(2000), Value.Function(arguments98 =>
        {
            Value row = arguments98[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("stock_receiving_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("unit_cost"), row["UNITCOST"]),
                    (Value.Of("item_cost"), row["ITEMCOST"]),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
