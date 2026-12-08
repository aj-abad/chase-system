namespace Chase.Etl;

internal sealed class EtlArPayments(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("ARP1");
    }

    protected override Value Model()
    {
        return Value.Of("ar_payments");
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
        Info(Value.Of("Migrating ARP1 (AR payments)..."));
        MigrateTable(Value.Of("ARP1"), Value.Of("ar_payments"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments3 =>
        {
            Value row = arguments3[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["DOCDATE"])),
                    (Value.Of("delivery_date"), LegacyDate(row["DELDATE"])),
                    (Value.Of("arl_doc"), NullIfZero(row["ARLDOC"])),
                    (Value.Of("rs_doc"), NullIfZero(row["RSDOC"])),
                    (Value.Of("amount_arl"), row["AMTARL"]),
                    (Value.Of("amount_rs"), row["AMTRS"]),
                    (Value.Of("amount_paid"), row["AMTPAID"]),
                    (Value.Of("amount_ar"), row["AMTAR"]),
                    (Value.Of("rs_cash"), row["RSCASH"]),
                    (Value.Of("rs_check"), row["RSCHECK"]),
                    (Value.Of("pay_cash"), row["PAYCASH"]),
                    (Value.Of("pay_check"), row["PAYCHECK"]),
                    (Value.Of("pay_cm"), row["PAYCM"]),
                    (Value.Of("pay_cn"), row["PAYCN"]),
                    (Value.Of("ar_count"), row["CNTAR"]),
                    (Value.Of("si_count"), row["CNTSI"]),
                    (Value.Of("paid_count"), row["CNTPAID"]),
                    (Value.Of("check_count"), row["CNTCHECK"]),
                    (Value.Of("offset_cash"), row["OFFSETCASH"]),
                    (Value.Of("offset_check"), row["OFFSETCHECK"]),
                    (Value.Of("offset_total"), row["OFFSETTOTAL"]),
                    (Value.Of("collector_code"), TrimOrNull(row["COLLCODE"])),
                    (Value.Of("ao_code"), TrimOrNull(row["AOCODE"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        headerMap = BuildMap(Value.Of("ar_payments"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating ARP2 (AR payment items)..."));
        MigrateTable(Value.Of("ARP2"), Value.Of("ar_payment_items"), Value.List(Value.Of("ARPNO"), Value.Of("SINO")), Value.Of(1000), Value.Function(arguments4 =>
        {
            Value row = arguments4[0];
            Value headerId = Value.Nil;
            headerId = Value.Of(headerMap[row["ARPNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            return Value.Row((Value.Of("ar_payment_id"), headerId),
                    (Value.Of("si_number"), TrimOrNull(row["SINO"])),
                    (Value.Of("check_no"), TrimOrNull(row["CHECKNO"])),
                    (Value.Of("customer_code"), LegacyCustomerCode(row["CUSTCODE"])),
                    (Value.Of("company"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("ar_type"), TrimOrNull(row["TYPEAR"])),
                    (Value.Of("gross_amount"), row["GROSSAMT"]),
                    (Value.Of("balance"), row["BALANCE"]),
                    (Value.Of("cash_amount"), row["CASHAMT"]),
                    (Value.Of("check_amount"), row["CHECKAMT"]),
                    (Value.Of("cm_amount"), row["CMAMT"]),
                    (Value.Of("cn_amount"), row["CNAMT"]),
                    (Value.Of("partial_amount"), row["PARTIALAMT"]),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Resolving ar_payment_items.sales_invoice_id..."));
        linked = Static("ArInvoiceLinker", "linkPaymentItems");
        Info(Value.Text(Value.Of("  linked "), linked, Value.Of(" payment items to invoices")));
        return Value.Of(0);
    }

}
