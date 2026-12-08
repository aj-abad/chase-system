namespace Chase.Etl;

internal sealed class EtlPurchaseOrders(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TPO1");
    }

    protected override Value Model()
    {
        return Value.Of("purchase_orders");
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
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments52 =>
        {
            Value query = arguments52[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TPO1 (purchase orders)..."));
        MigrateTable(Value.Of("TPO1"), Value.Of("purchase_orders"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments53 =>
        {
            Value row = arguments53[0];
            Value suppCode = Value.Nil;
            suppCode = TrimOrNull(row["SUPPCODE"]);
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["PODATE"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("branch_id"), ResolveBranchId(row["BRANCHCODE"])),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("payment_terms"), TrimOrNull(row["PAYTERM"])),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("supplier_id"), ResolveSupplierId(suppCode)),
                    (Value.Of("delivery_date"), LegacyDate(row["DELIVERDATE"])),
                    (Value.Of("cancel_date"), LegacyDate(row["CANCELDATE"])),
                    (Value.Of("terms"), row["TERMS"]),
                    (Value.Of("po_amount"), row["POAMT"]),
                    (Value.Of("po_vat"), row["POVAT"]),
                    (Value.Of("po_qty"), row["POQTY"]),
                    (Value.Of("rr_no"), NullIfZero(row["RRNO"])),
                    (Value.Of("rr_date"), LegacyDate(row["RRDATE"])),
                    (Value.Of("rr_amount"), row["RRAMT"]),
                    (Value.Of("rr_qty"), row["RRQTY"]),
                    (Value.Of("item_amount"), row["ITEMAMT"]),
                    (Value.Of("item_add_amount"), row["IADDAMT"]),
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
        headerMap = BuildMap(Value.Of("purchase_orders"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating TPO2 (purchase order items)..."));
        MigrateTable(Value.Of("TPO2"), Value.Of("purchase_order_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments54 =>
        {
            Value row = arguments54[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("purchase_order_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("po_unit_cost"), row["POUCOST"]),
                    (Value.Of("po_item_cost"), row["POICOST"]),
                    (Value.Of("add_amount"), row["ADDAMT"]),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("order_uom"), TrimOrNull(row["ORDUOM"])),
                    (Value.Of("order_conversion"), row["ORDCONV"]),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("rr_qty"), row["RRQTY"]),
                    (Value.Of("special_order"), row["SORDER"]),
                    (Value.Of("stocks"), row["STOCKS"]),
                    (Value.Of("stocks_stockroom"), row["STOCKSR"]),
                    (Value.Of("stocks_selling_area"), row["STOCKSA"]),
                    (Value.Of("stocks_bin"), row["STOCKBIN"]),
                    (Value.Of("supplier_id"), ResolveSupplierId(row["SUPPCODE"])),
                    (Value.Of("supplier_cost"), row["SUPPCOST"]),
                    (Value.Of("unit_supplier_cost"), row["USUPPCOST"]),
                    (Value.Of("department"), NullIfZero(row["DEPT"])),
                    (Value.Of("classification"), NullIfZero(row["CLASST"])),
                    (Value.Of("category"), NullIfZero(row["CATEGORY"])),
                    (Value.Of("sub_category"), NullIfZero(row["SUBCAT"])),
                    (Value.Of("item_type"), TrimOrNull(row["ITEMTYPE"])),
                    (Value.Of("taxable"), Value.Of(row["TAXABLE"].Truthy)),
                    (Value.Of("with_serial"), Value.Of(row["WITHSERIAL"].Truthy)),
                    (Value.Of("with_expiry"), Value.Of(row["WITHEXPIRY"].Truthy)),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(row["PTAG"].Truthy)),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
