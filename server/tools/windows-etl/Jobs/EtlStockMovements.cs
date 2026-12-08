namespace Chase.Etl;

internal sealed class EtlStockMovements(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TLT1");
    }

    protected override Value Model()
    {
        return Value.Of("location_transfers");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.List();
    }

    protected override Value Handle()
    {
        Value itemMap = Value.Nil;
        Value ltMap = Value.Nil;
        Value msiMap = Value.Nil;
        Value msoMap = Value.Nil;
        Value now = Value.Nil;
        Value tiMap = Value.Nil;
        Value toMap = Value.Nil;
        LoadUserMap();
        LoadSupplierMap();
        LoadBranchMap();
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments83 =>
        {
            Value query = arguments83[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TLT1 (location transfers)..."));
        MigrateTable(Value.Of("TLT1"), Value.Of("location_transfers"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments84 =>
        {
            Value row = arguments84[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["LTDATE"])),
                    (Value.Of("from_location"), TrimOrNull(row["LOCATION1"])),
                    (Value.Of("to_location"), TrimOrNull(row["LOCATION2"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("price_level"), NullIfZero(row["PRCLVL"])),
                    (Value.Of("doc_amount"), row["LTAMT"]),
                    (Value.Of("doc_vat"), row["LTVAT"]),
                    (Value.Of("doc_qty"), row["LTQTY"]),
                    (Value.Of("doc_type"), TrimOrNull(row["DOCTYPE"])),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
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
        ltMap = BuildMap(Value.Of("location_transfers"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating TLT2 (location transfer items)..."));
        MigrateTable(Value.Of("TLT2"), Value.Of("location_transfer_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments85 =>
        {
            Value row = arguments85[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(ltMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("location_transfer_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("unit_price"), row["UNITPRICE"]),
                    (Value.Of("item_price"), row["ITEMPRICE"]),
                    (Value.Of("unit_cost"), Value.Nil),
                    (Value.Of("item_cost"), Value.Nil),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("order_uom"), TrimOrNull(row["ORDUOM"])),
                    (Value.Of("order_conversion"), row["ORDCONV"]),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("supplier_id"), ResolveSupplierId(row["SUPPCODE"])),
                    (Value.Of("supplier_cost"), row["SUPPCOST"]),
                    (Value.Of("department"), NullIfZero(row["DEPT"])),
                    (Value.Of("classification"), NullIfZero(row["CLASST"])),
                    (Value.Of("category"), NullIfZero(row["CATEGORY"])),
                    (Value.Of("sub_category"), NullIfZero(row["SUBCAT"])),
                    (Value.Of("item_type"), TrimOrNull(row["ITEMTYPE"])),
                    (Value.Of("taxable"), Value.Of(row["TAXABLE"].Truthy)),
                    (Value.Of("with_serial"), Value.Of(row["WITHSERIAL"].Truthy)),
                    (Value.Of("with_expiry"), Value.Of(row["WITHEXPIRY"].Truthy)),
                    (Value.Of("serial_no"), TrimOrNull(row["SERIALNO"])),
                    (Value.Of("lot_no"), TrimOrNull(row["LOTNO"])),
                    (Value.Of("expiry"), LegacyDate(row["EXPIRY"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(row["PTAG"].Truthy)),
                    (Value.Of("price_level"), NullIfZero(row["PRICELEVEL"])),
                    (Value.Of("secondary_qty"), row["SQTY"]),
                    (Value.Of("price_1"), row["PRICE1"]),
                    (Value.Of("price_2"), row["PRICE2"]),
                    (Value.Of("price_3"), row["PRICE3"]),
                    (Value.Of("price_4"), row["PRICE4"]),
                    (Value.Of("price_5"), row["PRICE5"]),
                    (Value.Of("price_6"), row["PRICE6"]),
                    (Value.Of("price_7"), row["PRICE7"]),
                    (Value.Of("price_8"), row["PRICE8"]),
                    (Value.Of("price_9"), row["PRICE9"]),
                    (Value.Of("price_10"), row["PRICE10"]),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TTI1 (transfer ins)..."));
        MigrateTable(Value.Of("TTI1"), Value.Of("transfer_ins"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments86 =>
        {
            Value row = arguments86[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["TIDATE"])),
                    (Value.Of("transfer_out_no"), NullIfZero(row["TONO"])),
                    (Value.Of("transfer_out_date"), LegacyDate(row["TODATE"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Nil, ResolveTransferParty(row["BRANCHCODE"])),
                    (Value.Of("branch_location"), TrimOrNull(row["BRANCHLOC"])),
                    (Value.Of("doc_price"), row["TIPRICE"]),
                    (Value.Of("doc_price_vat"), row["TIPRICEVAT"]),
                    (Value.Of("doc_qty"), row["TIQTY"]),
                    (Value.Of("doc_cost"), row["TICOST"]),
                    (Value.Of("doc_cost_vat"), row["TICOSTVAT"]),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("printed_by_id"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("printed_at"), LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"])),
                    (Value.Of("sent_by_id"), ResolveUserId(row["SENTUSER"])),
                    (Value.Of("sent_at"), LegacyDateTime(row["SENTDATE"], row["SENTTIME"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        tiMap = BuildMap(Value.Of("transfer_ins"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating TTI2 (transfer in items)..."));
        MigrateTable(Value.Of("TTI2"), Value.Of("transfer_in_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments87 =>
        {
            Value row = arguments87[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(tiMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("transfer_in_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("unit_price"), row["TIUPRICE"]),
                    (Value.Of("item_price"), row["TIIPRICE"]),
                    (Value.Of("unit_cost"), row["TIUCOST"]),
                    (Value.Of("item_cost"), row["TIICOST"]),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("order_uom"), TrimOrNull(row["ORDUOM"])),
                    (Value.Of("order_conversion"), row["ORDCONV"]),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("supplier_id"), ResolveSupplierId(row["SUPPCODE"])),
                    (Value.Of("supplier_cost"), row["SUPPCOST"]),
                    (Value.Of("department"), NullIfZero(row["DEPT"])),
                    (Value.Of("classification"), NullIfZero(row["CLASST"])),
                    (Value.Of("category"), NullIfZero(row["CATEGORY"])),
                    (Value.Of("sub_category"), NullIfZero(row["SUBCAT"])),
                    (Value.Of("item_type"), TrimOrNull(row["ITEMTYPE"])),
                    (Value.Of("taxable"), Value.Of(row["TAXABLE"].Truthy)),
                    (Value.Of("with_serial"), Value.Of(row["WITHSERIAL"].Truthy)),
                    (Value.Of("with_expiry"), Value.Of(row["WITHEXPIRY"].Truthy)),
                    (Value.Of("serial_no"), TrimOrNull(row["SERIALNO"])),
                    (Value.Of("lot_no"), TrimOrNull(row["LOTNO"])),
                    (Value.Of("expiry"), LegacyDate(row["EXPIRY"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(row["PTAG"].Truthy)),
                    (Value.Of("to_qty"), row["TOQTY"]),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TTO1 (transfer outs)..."));
        MigrateTable(Value.Of("TTO1"), Value.Of("transfer_outs"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments88 =>
        {
            Value row = arguments88[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["TODATE"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Nil, ResolveTransferParty(row["BRANCHCODE"])),
                    (Value.Of("branch_location"), TrimOrNull(row["BRANCHLOC"])),
                    (Value.Of("doc_price"), row["TOPRICE"]),
                    (Value.Of("doc_price_vat"), row["TOPRICEVAT"]),
                    (Value.Of("doc_qty"), row["TOQTY"]),
                    (Value.Of("doc_cost"), row["TOCOST"]),
                    (Value.Of("doc_cost_vat"), row["TOCOSTVAT"]),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("printed_by_id"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("printed_at"), LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"])),
                    (Value.Of("sent_by_id"), ResolveUserId(row["SENTUSER"])),
                    (Value.Of("sent_at"), LegacyDateTime(row["SENTDATE"], row["SENTTIME"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        toMap = BuildMap(Value.Of("transfer_outs"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating TTO2 (transfer out items)..."));
        MigrateTable(Value.Of("TTO2"), Value.Of("transfer_out_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments89 =>
        {
            Value row = arguments89[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(toMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("transfer_out_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("unit_price"), row["TOUPRICE"]),
                    (Value.Of("item_price"), row["TOIPRICE"]),
                    (Value.Of("unit_cost"), row["TOUCOST"]),
                    (Value.Of("item_cost"), row["TOICOST"]),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("order_uom"), TrimOrNull(row["ORDUOM"])),
                    (Value.Of("order_conversion"), row["ORDCONV"]),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("supplier_id"), ResolveSupplierId(row["SUPPCODE"])),
                    (Value.Of("supplier_cost"), row["SUPPCOST"]),
                    (Value.Of("department"), NullIfZero(row["DEPT"])),
                    (Value.Of("classification"), NullIfZero(row["CLASST"])),
                    (Value.Of("category"), NullIfZero(row["CATEGORY"])),
                    (Value.Of("sub_category"), NullIfZero(row["SUBCAT"])),
                    (Value.Of("item_type"), TrimOrNull(row["ITEMTYPE"])),
                    (Value.Of("taxable"), Value.Of(row["TAXABLE"].Truthy)),
                    (Value.Of("with_serial"), Value.Of(row["WITHSERIAL"].Truthy)),
                    (Value.Of("with_expiry"), Value.Of(row["WITHEXPIRY"].Truthy)),
                    (Value.Of("serial_no"), TrimOrNull(row["SERIALNO"])),
                    (Value.Of("lot_no"), TrimOrNull(row["LOTNO"])),
                    (Value.Of("expiry"), LegacyDate(row["EXPIRY"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(row["PTAG"].Truthy)),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TMSCI1 (misc stock ins)..."));
        MigrateTable(Value.Of("TMSCI1"), Value.Of("misc_stock_ins"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments90 =>
        {
            Value row = arguments90[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["TIDATE"])),
                    (Value.Of("transfer_out_no"), NullIfZero(row["TONO"])),
                    (Value.Of("transfer_out_date"), LegacyDate(row["TODATE"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Nil, ResolveTransferParty(row["BRANCHCODE"])),
                    (Value.Of("branch_location"), TrimOrNull(row["BRANCHLOC"])),
                    (Value.Of("doc_price"), row["TIPRICE"]),
                    (Value.Of("doc_price_vat"), row["TIPRICEVAT"]),
                    (Value.Of("doc_qty"), row["TIQTY"]),
                    (Value.Of("doc_cost"), row["TICOST"]),
                    (Value.Of("doc_cost_vat"), row["TICOSTVAT"]),
                    (Value.Of("price_level"), NullIfZero(row["PRCLVL"])),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("printed_by_id"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("printed_at"), LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"])),
                    (Value.Of("sent_by_id"), ResolveUserId(row["SENTUSER"])),
                    (Value.Of("sent_at"), LegacyDateTime(row["SENTDATE"], row["SENTTIME"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        msiMap = BuildMap(Value.Of("misc_stock_ins"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating TMSCI2 (misc stock in items)..."));
        MigrateTable(Value.Of("TMSCI2"), Value.Of("misc_stock_in_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments91 =>
        {
            Value row = arguments91[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(msiMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("misc_stock_in_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("unit_price"), row["TIUPRICE"]),
                    (Value.Of("item_price"), row["TIIPRICE"]),
                    (Value.Of("unit_cost"), row["TIUCOST"]),
                    (Value.Of("item_cost"), row["TIICOST"]),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("order_uom"), TrimOrNull(row["ORDUOM"])),
                    (Value.Of("order_conversion"), row["ORDCONV"]),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("supplier_id"), ResolveSupplierId(row["SUPPCODE"])),
                    (Value.Of("supplier_cost"), row["SUPPCOST"]),
                    (Value.Of("department"), NullIfZero(row["DEPT"])),
                    (Value.Of("classification"), NullIfZero(row["CLASST"])),
                    (Value.Of("category"), NullIfZero(row["CATEGORY"])),
                    (Value.Of("sub_category"), NullIfZero(row["SUBCAT"])),
                    (Value.Of("item_type"), TrimOrNull(row["ITEMTYPE"])),
                    (Value.Of("taxable"), Value.Of(row["TAXABLE"].Truthy)),
                    (Value.Of("with_serial"), Value.Of(row["WITHSERIAL"].Truthy)),
                    (Value.Of("with_expiry"), Value.Of(row["WITHEXPIRY"].Truthy)),
                    (Value.Of("serial_no"), TrimOrNull(row["SERIALNO"])),
                    (Value.Of("lot_no"), TrimOrNull(row["LOTNO"])),
                    (Value.Of("expiry"), LegacyDate(row["EXPIRY"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(row["PTAG"].Truthy)),
                    (Value.Of("to_qty"), row["TOQTY"]),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TMSCO1 (misc stock outs)..."));
        MigrateTable(Value.Of("TMSCO1"), Value.Of("misc_stock_outs"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments92 =>
        {
            Value row = arguments92[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["TODATE"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("branch_id"), ResolveBranchId(row["BRANCHCODE"])),
                    (Value.Of("branch_location"), TrimOrNull(row["BRANCHLOC"])),
                    (Value.Of("doc_price"), row["TOPRICE"]),
                    (Value.Of("doc_price_vat"), row["TOPRICEVAT"]),
                    (Value.Of("doc_qty"), row["TOQTY"]),
                    (Value.Of("doc_cost"), row["TOCOST"]),
                    (Value.Of("doc_cost_vat"), row["TOCOSTVAT"]),
                    (Value.Of("price_level"), NullIfZero(row["PRCLVL"])),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("printed_by_id"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("printed_at"), LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"])),
                    (Value.Of("sent_by_id"), ResolveUserId(row["SENTUSER"])),
                    (Value.Of("sent_at"), LegacyDateTime(row["SENTDATE"], row["SENTTIME"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        msoMap = BuildMap(Value.Of("misc_stock_outs"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating TMSCO2 (misc stock out items)..."));
        MigrateTable(Value.Of("TMSCO2"), Value.Of("misc_stock_out_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments93 =>
        {
            Value row = arguments93[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(msoMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("misc_stock_out_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("unit_price"), row["TOUPRICE"]),
                    (Value.Of("item_price"), row["TOIPRICE"]),
                    (Value.Of("unit_cost"), row["TOUCOST"]),
                    (Value.Of("item_cost"), row["TOICOST"]),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("order_uom"), TrimOrNull(row["ORDUOM"])),
                    (Value.Of("order_conversion"), row["ORDCONV"]),
                    (Value.Of("net_cost"), row["NETCOST"]),
                    (Value.Of("unit_net_cost"), row["UNETCOST"]),
                    (Value.Of("supplier_id"), ResolveSupplierId(row["SUPPCODE"])),
                    (Value.Of("supplier_cost"), row["SUPPCOST"]),
                    (Value.Of("department"), NullIfZero(row["DEPT"])),
                    (Value.Of("classification"), NullIfZero(row["CLASST"])),
                    (Value.Of("category"), NullIfZero(row["CATEGORY"])),
                    (Value.Of("sub_category"), NullIfZero(row["SUBCAT"])),
                    (Value.Of("item_type"), TrimOrNull(row["ITEMTYPE"])),
                    (Value.Of("taxable"), Value.Of(row["TAXABLE"].Truthy)),
                    (Value.Of("with_serial"), Value.Of(row["WITHSERIAL"].Truthy)),
                    (Value.Of("with_expiry"), Value.Of(row["WITHEXPIRY"].Truthy)),
                    (Value.Of("serial_no"), TrimOrNull(row["SERIALNO"])),
                    (Value.Of("lot_no"), TrimOrNull(row["LOTNO"])),
                    (Value.Of("expiry"), LegacyDate(row["EXPIRY"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(row["PTAG"].Truthy)),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TSA1 (stock adjustments)..."));
        MigrateTable(Value.Of("TSA1"), Value.Of("stock_adjustments"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments94 =>
        {
            Value row = arguments94[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["SADATE"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("doc_amount"), row["SAAMT"]),
                    (Value.Of("doc_vat"), row["SAVAT"]),
                    (Value.Of("doc_qty"), row["SAQTY"]),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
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
        return Value.Of(0);
    }

}
