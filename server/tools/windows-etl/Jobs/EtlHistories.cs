namespace Chase.Etl;

internal sealed class EtlHistories(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("ITMHIST");
    }

    protected override Value Model()
    {
        return Value.Of("item_histories");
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
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments17 =>
        {
            Value query = arguments17[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        customerMap = BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments18 =>
        {
            Value query = arguments18[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating ITMHIST (item histories)..."));
        MigrateTable(Value.Of("ITMHIST"), Value.Of("item_histories"), Value.Of("CONTROLNO"), Value.Of(25000), Value.Function(arguments19 =>
        {
            Value row = arguments19[0];
            Value itemCode = Value.Nil;
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("control_no"), row["CONTROLNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("transaction_date"), LegacyDate(row["TRDATE"])),
                    (Value.Of("transaction_time"), row["TRTIME"]),
                    (Value.Of("movement_type_id"), ResolveMovementTypeId(TrimOrNull(row["TRTYPE"]))),
                    (Value.Of("transaction_status"), TrimOrNull(row["TRSTAT"])),
                    (Value.Of("transaction_description"), TrimOrNull(row["TRDESC"])),
                    (Value.Of("doc_no"), NullIfZero(row["DOCNO"])),
                    (Value.Of("doc_date"), LegacyDate(row["DOCDATE"])),
                    (Value.Of("qty"), row["QTY"]),
                    (Value.Of("uom"), TrimOrNull(row["UOM"])),
                    (Value.Of("conversion"), row["CONV"]),
                    (Value.Of("sign"), TrimOrNull(row["SIGN"])),
                    (Value.Of("begin_inventory"), row["BEGINV"]),
                    (Value.Of("end_inventory"), row["ENDINV"]),
                    (Value.Of("location_1"), TrimOrNull(row["LOCATION1"])),
                    (Value.Of("location_2"), TrimOrNull(row["LOCATION2"])),
                    (Value.Of("created_by_id"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("item_cost"), row["ICOST"]),
                    (Value.Of("item_price"), row["IPRICE"]),
                    (Value.Of("amount"), Value.Nil),
                    (Value.Of("balance"), Value.Nil),
                    (Value.Of("cost"), Value.Nil),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating CUSTHIST (customer histories)..."));
        MigrateTable(Value.Of("CUSTHIST"), Value.Of("customer_histories"), Value.Of("CONTROLNO"), Value.Of(10000), Value.Function(arguments20 =>
        {
            Value row = arguments20[0];
            Value custCode = Value.Nil;
            custCode = LegacyCustomerCode(row["CUSTCODE"]);
            return Value.Row((Value.Of("control_no"), row["CONTROLNO"]),
                    (Value.Of("customer_id"), (custCode.Truthy ? Value.Of(customerMap[custCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("transaction_date"), LegacyDate(row["TRANSDATE"])),
                    (Value.Of("action"), TrimOrNull(row["ACTION"])),
                    (Value.Of("type"), TrimOrNull(row["TYPE"])),
                    (Value.Of("transaction_type"), TrimOrNull(row["TYPE"])),
                    (Value.Of("doc_no"), NullIfZero(row["DOCNO"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNUM"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("description"), TrimOrNull(row["DESCRIPTION"])),
                    (Value.Of("amount"), row["AMOUNT1"]),
                    (Value.Of("amount_2"), row["AMOUNT2"]),
                    (Value.Of("balance"), row["BALANCE"]),
                    (Value.Of("doc_ref_no"), TrimOrNull(row["DOCREFNO"])),
                    (Value.Of("doc_ref_date"), LegacyDate(row["DOCREFDATE"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("rec_no"), row["RECNO"]),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating COSTHIST (cost histories)..."));
        MigrateTable(Value.Of("COSTHIST"), Value.Of("cost_histories"), Value.Of("RECNO"), Value.Of(10000), Value.Function(arguments21 =>
        {
            Value row = arguments21[0];
            Value itemCode = Value.Nil;
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("supplier_cost"), row["SUPPCOST"]),
                    (Value.Of("disc_1"), row["DISC1"]),
                    (Value.Of("disc_2"), row["DISC2"]),
                    (Value.Of("disc_3"), row["DISC3"]),
                    (Value.Of("disc_4"), row["DISC4"]),
                    (Value.Of("disc_5"), row["DISC5"]),
                    (Value.Of("disc_amount"), row["DISCAMT"]),
                    (Value.Of("add_1"), row["ADD1"]),
                    (Value.Of("add_2"), row["ADD2"]),
                    (Value.Of("add_3"), row["ADD3"]),
                    (Value.Of("add_4"), row["ADD4"]),
                    (Value.Of("add_5"), row["ADD5"]),
                    (Value.Of("add_amount"), row["ADDAMT"]),
                    (Value.Of("cost_add"), row["COSTADD"]),
                    (Value.Of("cost_disc"), row["COSTDISC"]),
                    (Value.Of("vat_type"), row["VATTYPE"]),
                    (Value.Of("vatable"), row["VATABLE"]),
                    (Value.Of("vat"), row["VAT"]),
                    (Value.Of("cost_net"), row["COSTNET"]),
                    (Value.Of("unit_cost_net"), row["UCOSTNET"]),
                    (Value.Of("sel_price_1"), row["SELPRICE1"]),
                    (Value.Of("sel_price_2"), row["SELPRICE2"]),
                    (Value.Of("sel_price_3"), row["SELPRICE3"]),
                    (Value.Of("sel_price_4"), row["SELPRICE4"]),
                    (Value.Of("sel_price_5"), row["SELPRICE5"]),
                    (Value.Of("sel_price_6"), row["SELPRICE6"]),
                    (Value.Of("sel_price_7"), row["SELPRICE7"]),
                    (Value.Of("sel_price_8"), row["SELPRICE8"]),
                    (Value.Of("sel_price_9"), row["SELPRICE9"]),
                    (Value.Of("sel_price_10"), row["SELPRICE10"]),
                    (Value.Of("markup_1"), row["MARKUP1"]),
                    (Value.Of("markup_2"), row["MARKUP2"]),
                    (Value.Of("markup_3"), row["MARKUP3"]),
                    (Value.Of("markup_4"), row["MARKUP4"]),
                    (Value.Of("markup_5"), row["MARKUP5"]),
                    (Value.Of("markup_6"), row["MARKUP6"]),
                    (Value.Of("markup_7"), row["MARKUP7"]),
                    (Value.Of("markup_8"), row["MARKUP8"]),
                    (Value.Of("markup_9"), row["MARKUP9"]),
                    (Value.Of("markup_10"), row["MARKUP10"]),
                    (Value.Of("module"), TrimOrNull(row["MODULE"])),
                    (Value.Of("updated_by_id"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("legacy_updated_at"), LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"])),
                    (Value.Of("rec_no"), row["RECNO"]),
                    (Value.Of("change_date"), LegacyDate(row["TRDATE"])),
                    (Value.Of("old_cost"), Value.Nil),
                    (Value.Of("new_cost"), Value.Nil),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating SUPPHIST (supplier histories)..."));
        MigrateTable(Value.Of("SUPPHIST"), Value.Of("supplier_histories"), Value.Of("CONTROLNO"), Value.Of(10000), Value.Function(arguments22 =>
        {
            Value row = arguments22[0];
            Value suppCode = Value.Nil;
            suppCode = TrimOrNull(row["SUPPCODE"]);
            return Value.Row((Value.Of("control_no"), row["CONTROLNO"]),
                    (Value.Of("supplier_id"), ResolveSupplierId(suppCode)),
                    (Value.Of("transaction_date"), LegacyDate(row["TRANSDATE"])),
                    (Value.Of("action"), TrimOrNull(row["ACTION"])),
                    (Value.Of("type"), TrimOrNull(row["TYPE"])),
                    (Value.Of("transaction_type"), TrimOrNull(row["TYPE"])),
                    (Value.Of("doc_no"), NullIfZero(row["DOCNO"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNUM"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("description"), TrimOrNull(row["DESCRIPTION"])),
                    (Value.Of("amount"), row["AMOUNT1"]),
                    (Value.Of("amount_2"), row["AMOUNT2"]),
                    (Value.Of("balance"), row["BALANCE"]),
                    (Value.Of("doc_ref_no"), TrimOrNull(row["DOCREFNO"])),
                    (Value.Of("doc_ref_date"), LegacyDate(row["DOCREFDATE"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("rec_no"), row["RECNO"]),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
