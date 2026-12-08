namespace Chase.Etl;

internal sealed class EtlDamageMemos(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TDM1");
    }

    protected override Value Model()
    {
        return Value.Of("damage_memos");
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
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments11 =>
        {
            Value query = arguments11[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TDM1 (damage memos)..."));
        MigrateTable(Value.Of("TDM1"), Value.Of("damage_memos"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments12 =>
        {
            Value row = arguments12[0];
            Value suppCode = Value.Nil;
            suppCode = TrimOrNull(row["SUPPCODE"]);
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["DMDATE"])),
                    (Value.Of("rr_no"), NullIfZero(row["RRNO"])),
                    (Value.Of("rr_date"), LegacyDate(row["RRDATE"])),
                    (Value.Of("rr_amount"), row["RRAMT"]),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("doc_type"), TrimOrNull(row["DOCTYPE"])),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("supplier_id"), ResolveSupplierId(suppCode)),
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
                    (Value.Of("pick_amount"), row["PICKAMT"]),
                    (Value.Of("pick_qty"), row["PICKQTY"]),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), (NullIfZero(row["POSTEDDATE"]).Truthy ? LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"]) : Value.Nil)),
                    (Value.Of("printed_by_id"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("printed_at"), (NullIfZero(row["PRINTEDDATE"]).Truthy ? LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"]) : Value.Nil)),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        headerMap = BuildMap(Value.Of("damage_memos"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating TDM2 (damage memo items)..."));
        MigrateTable(Value.Of("TDM2"), Value.Of("damage_memo_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments13 =>
        {
            Value row = arguments13[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("damage_memo_id"), headerId),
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
                    (Value.Of("taxable"), row["TAXABLE"]),
                    (Value.Of("with_serial"), row["WITHSERIAL"]),
                    (Value.Of("with_expiry"), row["WITHEXPIRY"]),
                    (Value.Of("serial_no"), TrimOrNull(row["SERIALNO"])),
                    (Value.Of("lot_no"), TrimOrNull(row["LOTNO"])),
                    (Value.Of("expiry"), LegacyDate(row["EXPIRY"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(Value.Of(row["PTAG"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("rr_rec_no"), NullIfZero(row["RRRECNO"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TDM3 (damage memo details)..."));
        MigrateTable(Value.Of("TDM3"), Value.Of("damage_memo_details"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments14 =>
        {
            Value row = arguments14[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("damage_memo_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("unit_cost"), row["UNITCOST"]),
                    (Value.Of("item_cost"), row["ITEMCOST"]),
                    (Value.Of("scanned_by_id"), ResolveUserId(row["SCANNEDUSER"])),
                    (Value.Of("scanned_at"), (NullIfZero(row["SCANNEDDATE"]).Truthy ? LegacyDateTime(row["SCANNEDDATE"], row["SCANNEDTIME"]) : Value.Nil)),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
