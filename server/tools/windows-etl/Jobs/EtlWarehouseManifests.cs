namespace Chase.Etl;

internal sealed class EtlWarehouseManifests(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("WRR1");
    }

    protected override Value Model()
    {
        return Value.Of("warehouse_manifests");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.List();
    }

    protected override Value Handle()
    {
        Value itemMap = Value.Nil;
        Value now = Value.Nil;
        Value wrrMap = Value.Nil;
        LoadUserMap();
        UpsertTeamLeadersFromLegacy();
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating WRR1 (warehouse manifests)..."));
        MigrateTable(Value.Of("WRR1"), Value.Of("warehouse_manifests"), Value.Of("WRRNO"), Value.Of(1000), Value.Function(arguments148 =>
        {
            Value row = arguments148[0];
            return Value.Row((Value.Of("id"), row["WRRNO"]),
                    (Value.Of("picklist_no"), NullIfZero(row["PICKLISTNO"])),
                    (Value.Of("team_lead_id"), ResolveTeamLeadId(row["TLEADCODE"])),
                    (Value.Of("team_lead_name"), TrimOrNull(row["TLEADNAME"])),
                    (Value.Of("do_ref_no"), NullIfZero(row["DOREFNO"])),
                    (Value.Of("do_tag"), NormalizeTagBool(row["DOTAG"])),
                    (Value.Of("rs_ref_no"), NullIfZero(row["RSREFNO"])),
                    (Value.Of("rs_tag"), NormalizeTagBool(row["RSTAG"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), (Value.Of(!row["UPDATEDUSER"].Same(Value.Nil)).Truthy ? ResolveUserId(Value.Of(row["UPDATEDUSER"].String)) : Value.Nil)),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        wrrMap = BuildMap(Value.Of("warehouse_manifests"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating WRR2 (warehouse manifest documents)..."));
        MigrateTable(Value.Of("WRR2"), Value.Of("warehouse_manifest_documents"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments149 =>
        {
            Value row = arguments149[0];
            Value wrrId = Value.Nil;
            wrrId = Value.Of(wrrMap[row["WRRNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(wrrId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            return Value.Row((Value.Of("warehouse_manifest_id"), wrrId),
                    (Value.Of("id"), row["DOCNO"]),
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
                    (Value.Of("customer_code"), LegacyCustomerCode(row["CUSTCODE"])),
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
                    (Value.Of("company_id_legacy"), row["COMSELF"]),
                    (Value.Of("ar_do"), TrimOrNull(row["ARDO"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments150 =>
        {
            Value query = arguments150[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        Info(Value.Of("Migrating WRR3 (warehouse manifest line items)..."));
        MigrateTable(Value.Of("WRR3"), Value.Of("warehouse_manifest_line_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(2000), Value.Function(arguments151 =>
        {
            Value row = arguments151[0];
            Value itemCode = Value.Nil;
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("wrr_no"), row["WRRNO"]),
                    (Value.Of("doc_no"), row["DOCNO"]),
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
