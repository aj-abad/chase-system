namespace Chase.Etl;

internal sealed class EtlPicklists(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TSIX1");
    }

    protected override Value Model()
    {
        return Value.Of("picklists");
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
        Value osMap = Value.Nil;
        Value picklistMap = Value.Nil;
        Value siTypeByT6Doc = Value.Nil;
        LoadUserMap();
        LoadSalesmanMap();
        LoadCustomerGroupMap();
        customerMap = BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments39 =>
        {
            Value query = arguments39[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments40 =>
        {
            Value query = arguments40[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        osMap = BuildMap(Value.Of("order_slips"), Value.Of("id"), Value.Of("id"), Value.Function(arguments41 =>
        {
            Value query = arguments41[0];
            return Member(query, "whereNotNull", Value.Of("id"));
        }));
        siTypeByT6Doc = BuildSiTypeByT6DocMap();
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TSIX1 → picklists..."));
        MigrateTable(Value.Of("TSIX1"), Value.Of("picklists"), Value.Of("DOCNO"), Value.Of(10000), Value.Function(arguments42 =>
        {
            Value row = arguments42[0];
            Value custCode = Value.Nil;
            if (Value.Of(TrimOrNull(row["TSIXTYPE"]).Same(Value.Of("V"))).Truthy)
            {
                return Value.Nil;
            }
            custCode = LegacyCustomerCode(row["CUSTCODE"]);
            custCode = (Value.Of(!custCode.Same(Value.Nil)).Truthy ? Fn("rtrim", custCode, Value.Of(",")) : Value.Nil);
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("picklist_date"), LegacyDate(row["SIDATE"])),
                    (Value.Of("delivery_date"), LegacyDate(row["DELDATE"])),
                    (Value.Of("picklist_type"), Value.Of("delivery")),
                    (Value.Of("invoicing"), MapInvoicing(Value.Of(siTypeByT6Doc[row["DOCNO"]].Raw ?? Value.Nil.Raw))),
                    (Value.Of("customer_id"), (custCode.Truthy ? Value.Of(customerMap[custCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("route_label"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("customer_group_id"), ResolveCustomerGroupId(row["CUSTGRP"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                    (Value.Of("vehicle"), TrimOrNull(row["VEHICLE"])),
                    (Value.Of("vehicle_description"), TrimOrNull(row["VEHIDESC"])),
                    (Value.Of("picker"), TrimOrNull(row["PICKER"])),
                    (Value.Of("terms"), row["TERMS"]),
                    (Value.Of("due_date"), LegacyDate(row["DUEDATE"])),
                    (Value.Of("gross_amount"), row["GROSSAMT"]),
                    (Value.Of("discount_code"), NullIfZero(row["DISCCODE"])),
                    (Value.Of("percent_discount_1"), row["PDISC1"]),
                    (Value.Of("percent_discount_2"), row["PDISC2"]),
                    (Value.Of("percent_discount_3"), row["PDISC3"]),
                    (Value.Of("percent_discount_4"), row["PDISC4"]),
                    (Value.Of("percent_discount_5"), row["PDISC5"]),
                    (Value.Of("additional_discount"), row["ADISC"]),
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
                    (Value.Of("volume"), row["VOLUME"]),
                    (Value.Of("volume_uom"), TrimOrNull(row["UOMVOL"])),
                    (Value.Of("weight"), row["WEIGHT"]),
                    (Value.Of("weight_uom"), TrimOrNull(row["UOMWGT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("scan_tag"), NormalizeTagBool(row["SCANTAG"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("printed_at"), LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"])),
                    (Value.Of("printed_by_id"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        picklistMap = BuildMap(Value.Of("picklists"), Value.Of("id"), Value.Of("id"), Value.Function(arguments43 =>
        {
            Value query = arguments43[0];
            return Member(query, "whereNotNull", Value.Of("id"));
        }));
        Info(Value.Of("Migrating TSIX3 → picklist_lines..."));
        MigrateTable(Value.Of("TSIX3"), Value.Of("picklist_lines"), Value.Of("DOCNO"), Value.Of(10000), Value.Function(arguments44 =>
        {
            Value row = arguments44[0];
            Value docNo = Value.Nil;
            Value orderSlipId = Value.Nil;
            Value picklistId = Value.Nil;
            Value t6doc = Value.Nil;
            t6doc = row["T6DOC"];
            picklistId = (t6doc.Truthy ? Value.Of(picklistMap[t6doc].Raw ?? Value.Nil.Raw) : Value.Nil);
            if (Value.Of(!picklistId.Truthy).Truthy)
            {
                return Value.Nil;
            }
            docNo = row["DOCNO"];
            orderSlipId = (docNo.Truthy ? Value.Of(osMap[docNo].Raw ?? Value.Nil.Raw) : Value.Nil);
            return Value.Row((Value.Of("picklist_id"), picklistId),
                    (Value.Of("order_slip_id"), orderSlipId),
                    (Value.Of("customer_code"), LegacyCustomerCode(row["CUSTCODE"])),
                    (Value.Of("company"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("invoicing"), MapInvoicing(NullIfZero(row["SITYPE"]))),
                    (Value.Of("doc_amount"), row["DOCAMT"]),
                    (Value.Of("volume"), row["VOLUME"]),
                    (Value.Of("volume_uom"), TrimOrNull(row["UOMVOL"])),
                    (Value.Of("weight"), row["WEIGHT"]),
                    (Value.Of("weight_uom"), TrimOrNull(row["UOMWGT"])),
                    (Value.Of("area"), TrimOrNull(row["AREA"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(!Value.Of(!TrimOrNull(row["STAT"]).Truthy).Truthy)),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TSIX2OS → picklist_scan_items..."));
        try
        {
            MigrateTable(Value.Of("TSIX2OS"), Value.Of("picklist_scan_items"), Value.List(Value.Of("T6DOC"), Value.Of("RECNO")), Value.Of(10000), Value.Function(arguments45 =>
            {
                Value row = arguments45[0];
                Value itemCode = Value.Nil;
                Value picklistId = Value.Nil;
                Value t6doc = Value.Nil;
                t6doc = row["T6DOC"];
                picklistId = (t6doc.Truthy ? Value.Of(picklistMap[t6doc].Raw ?? Value.Nil.Raw) : Value.Nil);
                if (Value.Of(!picklistId.Truthy).Truthy)
                {
                    return Value.Nil;
                }
                itemCode = TrimOrNull(row["ITEMCODE"]);
                return Value.Row((Value.Of("picklist_id"), picklistId),
                        (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                        (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                        (Value.Of("ordered_qty"), Value.Of(row["QTY"].Raw ?? Value.Of(0).Raw)),
                        (Value.Of("scanned_qty"), Value.Of(row["SCANNEDQTY"].Raw ?? Value.Of(0).Raw)),
                        (Value.Of("uom"), TrimOrNull(row["UOM"])),
                        (Value.Of("conversion"), row["CONV"]),
                        (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                        (Value.Of("price"), Value.Nil),
                        (Value.Of("amount"), Value.Nil),
                        (Value.Of("discount_code"), NullIfZero(row["DISCCODE"])),
                        (Value.Of("discount_1"), row["DISC1"]),
                        (Value.Of("discount_2"), row["DISC2"]),
                        (Value.Of("discount_3"), row["DISC3"]),
                        (Value.Of("discount_4"), row["DISC4"]),
                        (Value.Of("discount_5"), row["DISC5"]),
                        (Value.Of("discount_additional"), row["DISCA"]),
                        (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                        (Value.Of("sort_order"), row["RECNO"]),
                        (Value.Of("tag"), TrimOrNull(row["LISTTAG"])),
                        (Value.Of("is_processed"), Value.Of(!Value.Of(!TrimOrNull(row["STAT"]).Truthy).Truthy)),
                        (Value.Of("created_at"), now),
                        (Value.Of("updated_at"), now));
            }));
        }
        catch (Exception item46) when (item46 is not OperationCanceledException)
        {
            Value e = Value.Of(item46);
            Warn(Value.Text(Value.Of("TSIX2OS migration encountered an error: "), Member(e, "getMessage")));
            Info(Value.Text(Value.Text(Value.Of("Migrated "), Model("picklist_scan_items", "count")), Value.Of(" scan items before error.")));
        }
        return Value.Of(0);
    }

    internal static Value MapInvoicing(Value sitype)
    {
        return Value.Match(Value.Of(sitype.Integer), (new Value[] { Value.Of(1) }, () => Value.Of("merged")), (new Value[] { Value.Of(2) }, () => Value.Of("per_order")), (new Value[] { }, () => Value.Nil));
    }

    private Value BuildSiTypeByT6DocMap()
    {
        Value map = Value.Nil;
        Value row = Value.Nil;
        Value rows = Value.Nil;
        Value sql = Value.Nil;
        sql = Value.Of("    SELECT T6DOC, SITYPE FROM (\n        SELECT T6DOC, SITYPE,\n               ROW_NUMBER() OVER (PARTITION BY T6DOC ORDER BY DOCNO) AS rn\n        FROM TSIX3\n        WHERE SITYPE IS NOT NULL AND SITYPE <> 0\n    ) t WHERE rn = 1");
        rows = Member(Static("DB", "connection", GetField("legacyConnection")), "select", sql);
        map = Value.List();
        foreach (var entry47 in rows.Pairs)
        {
            row = entry47.Value;
            map = map.With(row["T6DOC"], Value.Of(row["SITYPE"].Integer));
        }
        return map;
    }

}
