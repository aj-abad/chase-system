namespace Chase.Etl;

internal sealed class EtlArLedgers(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("ARL1");
    }

    protected override Value Model()
    {
        return Value.Of("ar_ledgers");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.List();
    }

    protected override Value Handle()
    {
        Value headerMap = Value.Nil;
        Value linked = Value.Nil;
        Value now = Value.Nil;
        LoadUserMap();
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating ARL1 (AR ledgers)..."));
        MigrateTable(Value.Of("ARL1"), Value.Of("ar_ledgers"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments1 =>
        {
            Value row = arguments1[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("collector_code"), TrimOrNull(row["COLLCODE"])),
                    (Value.Of("collector_name"), TrimOrNull(row["COLLNAME"])),
                    (Value.Of("route_id"), ResolveRouteId(row["ROUTE"])),
                    (Value.Of("total_si"), row["TOTALSI"]),
                    (Value.Of("total_collection"), row["TOTALCOLL"]),
                    (Value.Of("arp_no"), NullIfZero(row["ARPNO"])),
                    (Value.Of("arp_date"), LegacyDate(row["ARPDATE"])),
                    (Value.Of("rs_no"), NullIfZero(row["RSNO"])),
                    (Value.Of("rs_tag"), NormalizeTagBool(row["RSTAG"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), (Value.Of(!row["UPDATEDUSER"].Same(Value.Nil)).Truthy ? ResolveUserId(Value.Of(row["UPDATEDUSER"].String)) : Value.Nil)),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        headerMap = BuildMap(Value.Of("ar_ledgers"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating ARL2 (AR ledger items)..."));
        MigrateTable(Value.Of("ARL2"), Value.Of("ar_ledger_items"), Value.List(Value.Of("ARLNO"), Value.Of("SINO")), Value.Of(1000), Value.Function(arguments2 =>
        {
            Value row = arguments2[0];
            Value headerId = Value.Nil;
            headerId = Value.Of(headerMap[row["ARLNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            return Value.Row((Value.Of("ar_ledger_id"), headerId),
                    (Value.Of("si_number"), row["SINO"]),
                    (Value.Of("doc_date"), LegacyDate(row["DOCDATE"])),
                    (Value.Of("si_date"), LegacyDate(row["SIDATE"])),
                    (Value.Of("customer_code"), LegacyCustomerCode(row["CUSTCODE"])),
                    (Value.Of("company"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("salesman_id"), ResolveSalesmanId(row["SMANCODE"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("si_amount"), row["SIAMT"]),
                    (Value.Of("si_vat"), row["SIVAT"]),
                    (Value.Of("si_qty"), row["SIQTY"]),
                    (Value.Of("si_cost"), row["SICOST"]),
                    (Value.Of("is_processed"), Value.Of(Value.Of(row["PTAG"].Raw ?? Value.Of(false).Raw).Truthy)),
                    (Value.Of("return_amount"), row["RETAMT"]),
                    (Value.Of("pay_amount"), row["PAYAMT"]),
                    (Value.Of("balance"), row["BALANCE"]),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("payment_method"), TrimOrNull(row["PAYTYPE"])),
                    (Value.Of("payment_method_amount"), row["PAYTYPAMT"]),
                    (Value.Of("pay_ref_no"), TrimOrNull(row["PAYREFNO"])),
                    (Value.Of("pay_ref_date"), LegacyDate(row["PAYREFDATE"])),
                    (Value.Of("pay_reference"), TrimOrNull(row["PAYREFERENCE"])),
                    (Value.Of("ar_do"), TrimOrNull(row["ARDO"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        Info(Value.Of("Resolving ar_ledger_items.sales_invoice_id..."));
        linked = Static("ArInvoiceLinker", "linkLedgerItems");
        Info(Value.Text(Value.Of("  linked "), linked, Value.Of(" ledger items to invoices")));
        return Value.Of(0);
    }

}
