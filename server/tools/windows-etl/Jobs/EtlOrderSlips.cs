namespace Chase.Etl;

internal sealed class EtlOrderSlips(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TOS1");
    }

    protected override Value Model()
    {
        return Value.Of("order_slips");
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
        LoadSalesmanMap();
        LoadSupplierMap();
        LoadCustomerGroupMap();
        customerMap = BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments26 =>
        {
            Value query = arguments26[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TOS1 (order slips)..."));
        MigrateTable(Value.Of("TOS1"), Value.Of("order_slips"), Value.Of("DOCNO"), Value.Of(10000), Value.Function(arguments27 =>
        {
            Value row = arguments27[0];
            Value custCode = Value.Nil;
            Value customerId = Value.Nil;
            custCode = LegacyCustomerCode(row["CUSTCODE"]);
            custCode = (Value.Of(!custCode.Same(Value.Nil)).Truthy ? Fn("rtrim", custCode, Value.Of(",")) : Value.Nil);
            customerId = (custCode.Truthy ? Value.Of(customerMap[custCode].Raw ?? Value.Nil.Raw) : Value.Nil);
            if (Value.Of(Value.Of(Value.Of(customerId.Same(Value.Nil)).Truthy && Value.Of(!custCode.Same(Value.Nil)).Truthy).Truthy && Fn("preg_match", Value.Of("/^[0-9]+$/"), custCode).Truthy).Truthy)
            {
                customerId = Value.Of(customerMap[Value.Text(Value.Of("C"), custCode)].Raw ?? Value.Nil.Raw);
            }
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("os_date"), LegacyDate(row["OSDATE"])),
                    (Value.Of("delivery_date"), LegacyDate(row["DELDATE"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("customer_id"), customerId),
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
                    (Value.Of("item_amount"), row["ITEMAMT"]),
                    (Value.Of("os_amount"), row["OSAMT"]),
                    (Value.Of("os_vat"), row["OSVAT"]),
                    (Value.Of("os_qty"), row["OSQTY"]),
                    (Value.Of("os_cost"), row["OSCOST"]),
                    (Value.Of("pay_amount"), row["PAYAMT"]),
                    (Value.Of("balance"), row["BALANCE"]),
                    (Value.Of("return_amount"), row["RETAMT"]),
                    (Value.Of("return_cost"), row["RETCOST"]),
                    (Value.Of("item_discount_amount"), row["IDISCAMT"]),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("pay_type"), TrimOrNull(row["PAYTYPE"])),
                    (Value.Of("scan_tag"), NormalizeTagBool(row["SCANTAG"])),
                    (Value.Of("van_delivery_doc"), NullIfZero(row["T6DOC"])),
                    (Value.Of("volume"), row["VOLUME"]),
                    (Value.Of("volume_uom"), TrimOrNull(row["UOMVOL"])),
                    (Value.Of("weight"), row["WEIGHT"]),
                    (Value.Of("weight_uom"), TrimOrNull(row["UOMWGT"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        headerMap = BuildMap(Value.Of("order_slips"), Value.Of("id"), Value.Of("id"));
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments28 =>
        {
            Value query = arguments28[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        Info(Value.Of("Migrating TOS2 (order slip items)..."));
        MigrateTable(Value.Of("TOS2"), Value.Of("order_slip_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(10000), Value.Function(arguments29 =>
        {
            Value row = arguments29[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("order_slip_id"), headerId),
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
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(Value.Of(row["PTAG"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        RecomputeHeaderAmounts();
        return Value.Of(0);
    }

    private Value RecomputeHeaderAmounts()
    {
        Value affected = Value.Nil;
        Info(Value.Of("Recomputing order slip header amounts from line items..."));
        affected = Static("DB", "update", Value.Of("    UPDATE order_slips os SET\n        gross_amount = t.gross_amount,\n        item_amount  = t.item_amount,\n        os_amount    = t.item_amount,\n        os_vat       = round(t.item_amount - (t.item_amount / 1.12), 2)\n    FROM (\n        SELECT order_slip_id,\n               round(sum(coalesce(amount, 0)), 2) AS gross_amount,\n               round(sum(coalesce(gross, 0)), 2)  AS item_amount\n        FROM order_slip_items\n        GROUP BY order_slip_id\n    ) t\n    WHERE os.id = t.order_slip_id"));
        Info(Value.Text(Value.Of("Recomputed amounts for "), affected, Value.Of(" order slip(s).")));
        return Value.Nil;
    }

}
