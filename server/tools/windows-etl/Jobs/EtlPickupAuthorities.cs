namespace Chase.Etl;

internal sealed class EtlPickupAuthorities(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TCMA1");
    }

    protected override Value Model()
    {
        return Value.Of("pickup_authorities");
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
        customerMap = BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments48 =>
        {
            Value query = arguments48[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TCMA1 (pickup authorities)..."));
        MigrateTable(Value.Of("TCMA1"), Value.Of("pickup_authorities"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments49 =>
        {
            Value row = arguments49[0];
            Value custCode = Value.Nil;
            Value docStatusId = Value.Nil;
            Value payStatusId = Value.Nil;
            Value postedOnward = Value.Nil;
            custCode = LegacyCustomerCode(row["CUSTCODE"]);
            custCode = (Value.Of(!custCode.Same(Value.Nil)).Truthy ? Fn("rtrim", custCode, Value.Of(",")) : Value.Nil);
            docStatusId = ResolveDocStatusId(row["DOCSTAT"]);
            payStatusId = ResolvePayStatusId(row["PAYSTAT"]);
            postedOnward = Fn("array_filter", Value.List(Model("doc_statuses", "idFor", Value.Of("POSTED")), Model("doc_statuses", "idFor", Value.Of("PRINTED")), Model("doc_statuses", "idFor", Value.Of("CLEARED"))));
            if (Value.Of(Value.Of(payStatusId.Same(Value.Nil)).Truthy && Fn("in_array", docStatusId, postedOnward, Value.Of(true)).Truthy).Truthy)
            {
                payStatusId = Model("pay_statuses", "idFor", Value.Of("UNCLAIMED"));
            }
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("cm_date"), LegacyDate(row["CMDATE"])),
                    (Value.Of("si_number"), NullIfZero(row["SINO"])),
                    (Value.Of("si_date"), LegacyDate(row["SIDATE"])),
                    (Value.Of("si_amount"), row["SIAMT"]),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("doc_date"), LegacyDate(row["CMDATE"])),
                    (Value.Of("customer_id"), (custCode.Truthy ? Value.Of(customerMap[custCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("company"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("customer_group_id"), ResolveCustomerGroupId(row["CUSTGRP"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("due_date"), LegacyDate(row["DUEDATE"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("gross_amount"), row["GROSSAMT"]),
                    (Value.Of("disc_code"), NullIfZero(row["DISCCODE"])),
                    (Value.Of("pdisc_1"), row["PDISC1"]),
                    (Value.Of("pdisc_2"), row["PDISC2"]),
                    (Value.Of("pdisc_3"), row["PDISC3"]),
                    (Value.Of("pdisc_4"), row["PDISC4"]),
                    (Value.Of("pdisc_5"), row["PDISC5"]),
                    (Value.Of("additional_disc"), row["ADISC"]),
                    (Value.Of("item_amount"), row["ITEMAMT"]),
                    (Value.Of("cm_amount"), row["CMAMT"]),
                    (Value.Of("cm_vat"), row["CMVAT"]),
                    (Value.Of("cm_qty"), row["CMQTY"]),
                    (Value.Of("cm_cost"), row["CMCOST"]),
                    (Value.Of("disc_amount"), row["DISCAMT"]),
                    (Value.Of("item_disc_amount"), row["IDISCAMT"]),
                    (Value.Of("doc_type"), TrimOrNull(row["DOCTYPE"])),
                    (Value.Of("doc_status_id"), docStatusId),
                    (Value.Of("pay_status_id"), payStatusId),
                    (Value.Of("scan_tag"), NormalizeTagBool(row["SCANTAG"])),
                    (Value.Of("volume"), row["VOLUME"]),
                    (Value.Of("uom_volume"), TrimOrNull(row["UOMVOL"])),
                    (Value.Of("weight"), row["WEIGHT"]),
                    (Value.Of("uom_weight"), TrimOrNull(row["UOMWGT"])),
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
        headerMap = BuildMap(Value.Of("pickup_authorities"), Value.Of("id"), Value.Of("id"));
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments50 =>
        {
            Value query = arguments50[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        Info(Value.Of("Migrating TCMA2 (pickup authority items)..."));
        MigrateTable(Value.Of("TCMA2"), Value.Of("pickup_authority_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments51 =>
        {
            Value row = arguments51[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("pickup_authority_id"), headerId),
                    (Value.Of("cm_date"), LegacyDate(row["CMDATE"])),
                    (Value.Of("si_number"), row["SINO"]),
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
                    (Value.Of("si_qty"), row["SIQTY"]),
                    (Value.Of("si_conversion"), row["SICONV"]),
                    (Value.Of("ret_type"), TrimOrNull(row["RETTYPE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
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
                    (Value.Of("scan_qty"), row["SCANQTY"]),
                    (Value.Of("scan_conversion"), row["SCANCONV"]),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(Value.Of(row["PTAG"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("si_rec_no"), NullIfZero(row["SIRECNO"])),
                    (Value.Of("volume"), row["VOLUME"]),
                    (Value.Of("uom_volume"), TrimOrNull(row["UOMVOL"])),
                    (Value.Of("weight"), row["WEIGHT"]),
                    (Value.Of("uom_weight"), TrimOrNull(row["UOMWGT"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
