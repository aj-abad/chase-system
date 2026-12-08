namespace Chase.Etl;

internal sealed class EtlScanInvoicePendingItems(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TSIX3LIVE");
    }

    protected override Value Model()
    {
        return Value.Of("scan_invoice_pending_items");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.List();
    }

    protected override Value Handle()
    {
        Value customerMap = Value.Nil;
        Value now = Value.Nil;
        LoadUserMap();
        customerMap = BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments70 =>
        {
            Value query = arguments70[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TSIX3LIVE (scan invoice pending items)..."));
        MigrateTable(Value.Of("TSIX3LIVE"), Value.Of("scan_invoice_pending_items"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments71 =>
        {
            Value row = arguments71[0];
            Value custCode = Value.Nil;
            custCode = LegacyCustomerCode(row["CUSTCODE"]);
            custCode = (Value.Of(!custCode.Same(Value.Nil)).Truthy ? Fn("rtrim", custCode, Value.Of(",")) : Value.Nil);
            return Value.Row((Value.Of("legacy_doc_no"), row["DOCNO"]),
                    (Value.Of("t6_doc"), row["T6DOC"]),
                    (Value.Of("doc_type"), TrimOrNull(row["DOCTYPE"])),
                    (Value.Of("doc_no"), row["DOCNO"]),
                    (Value.Of("customer_id"), (custCode.Truthy ? Value.Of(customerMap[custCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("company"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("volume"), row["VOLUME"]),
                    (Value.Of("uom_volume"), TrimOrNull(row["UOMVOL"])),
                    (Value.Of("weight"), row["WEIGHT"]),
                    (Value.Of("uom_weight"), TrimOrNull(row["UOMWGT"])),
                    (Value.Of("doc_amount"), row["DOCAMT"]),
                    (Value.Of("scan_tag"), NormalizeTagBool(row["SCANTAG"])),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("area"), TrimOrNull(row["AREA"])),
                    (Value.Of("route"), NullIfZero(row["ROUTE"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                    (Value.Of("stat"), TrimOrNull(row["STAT"])),
                    (Value.Of("os_date"), LegacyDate(row["OSDATE"])),
                    (Value.Of("del_date"), LegacyDate(row["DELDATE"])),
                    (Value.Of("si_number"), NullIfZero(row["SINO"])),
                    (Value.Of("si_date"), LegacyDate(row["SIDATE"])),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("customer_group_id"), ResolveCustomerGroupId(row["CUSTGRP"])),
                    (Value.Of("vehicle"), TrimOrNull(row["VEHICLE"])),
                    (Value.Of("vehicle_description"), TrimOrNull(row["VEHIDESC"])),
                    (Value.Of("terms"), TrimOrNull(row["TERMS"])),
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
                    (Value.Of("os_amount"), row["OSAMT"]),
                    (Value.Of("os_vat"), row["OSVAT"]),
                    (Value.Of("os_qty"), row["OSQTY"]),
                    (Value.Of("os_cost"), row["OSCOST"]),
                    (Value.Of("pay_amount"), row["PAYAMT"]),
                    (Value.Of("balance"), row["BALANCE"]),
                    (Value.Of("ret_amount"), row["RETAMT"]),
                    (Value.Of("ret_cost"), row["RETCOST"]),
                    (Value.Of("disc_amount"), row["DISCAMT"]),
                    (Value.Of("item_disc_amount"), row["IDISCAMT"]),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("pay_type"), TrimOrNull(row["PAYTYPE"])),
                    (Value.Of("print_type"), row["PRINTTYPE"]),
                    (Value.Of("invoicing"), EtlPicklists.MapInvoicing(row["SITYPE"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("legacy_created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
