namespace Chase.Etl;

internal sealed class EtlTransformApLedger(JobContext context) : Job(context)
{
    protected override Value Handle()
    {
        Value companyMap = Value.Nil;
        Value entryMap = Value.Nil;
        Value journalMap = Value.Nil;
        Value vendorMap = Value.Nil;
        Value voucherMap = Value.Nil;
        SetField("now", Fn("now"));
        Info(Value.Of("Truncating canonical AP-ledger tables…"));
        Static("DB", "statement", Value.Of("TRUNCATE journal_lines, journals, delivery_infos, delivery_entries, vendor_invoices, payees, chart_accounts, ap_deductions, invoice_terms, acc_companies, acc_banks RESTART IDENTITY CASCADE"));
        vendorMap = Member(Member(Static("DB", "table", Value.Of("vendors")), "pluck", Value.Of("id"), Value.Of("legacy_vendor_id")), "all");
        voucherMap = Member(Member(Static("DB", "table", Value.Of("vouchers")), "pluck", Value.Of("id"), Value.Of("legacy_voucher_no")), "all");
        Copy(Value.Of("acc.bank"), Value.Of("acc_banks"), Value.List(Value.Of("bank_name")), Value.Function(arguments106 =>
        {
            Value sourceRecord = arguments106[0];
            return Value.Row((Value.Of("bank_name"), T(sourceRecord["bank_name"])));
        }));
        Copy(Value.Of("acc.company"), Value.Of("acc_companies"), Value.List(Value.Of("company_id")), Value.Function(arguments107 =>
        {
            Value sourceRecord = arguments107[0];
            return Value.Row((Value.Of("legacy_company_id"), sourceRecord["company_id"]),
                    (Value.Of("company_code"), T(sourceRecord["company_code"])),
                    (Value.Of("company_name"), T(sourceRecord["company_name"])));
        }));
        companyMap = Member(Member(Static("DB", "table", Value.Of("acc_companies")), "pluck", Value.Of("id"), Value.Of("legacy_company_id")), "all");
        Copy(Value.Of("acc.invoice_term"), Value.Of("invoice_terms"), Value.List(Value.Of("term_code")), Value.Function(arguments108 =>
        {
            Value sourceRecord = arguments108[0];
            return Value.Row((Value.Of("term_code"), T(sourceRecord["term_code"])), (Value.Of("term_desc"), T(sourceRecord["term_desc"])));
        }));
        Copy(Value.Of("acc.deduction"), Value.Of("ap_deductions"), Value.List(Value.Of("deduction_name")), Value.Function(arguments109 =>
        {
            Value sourceRecord = arguments109[0];
            return Value.Row((Value.Of("name"), T(sourceRecord["deduction_name"])));
        }));
        Copy(Value.Of("acc.chart"), Value.Of("chart_accounts"), Value.List(Value.Of("account_id")), Value.Function(arguments110 =>
        {
            Value sourceRecord = arguments110[0];
            return Value.Row((Value.Of("account_code"), T(sourceRecord["account_id"])),
                    (Value.Of("account_description"), T(sourceRecord["account_description"])),
                    (Value.Of("account_title"), T(sourceRecord["account_title"])),
                    (Value.Of("account_type"), T(sourceRecord["account_type"])),
                    (Value.Of("subsidized"), T(sourceRecord["subsidized"])),
                    (Value.Of("status"), T(sourceRecord["status"])),
                    (Value.Of("debit"), sourceRecord["debit"]),
                    (Value.Of("credit"), sourceRecord["credit"]),
                    (Value.Of("balance"), sourceRecord["balance"]),
                    (Value.Of("ledger_count"), sourceRecord["ledger_count"]),
                    (Value.Of("has_source"), T(sourceRecord["has_source"])),
                    (Value.Of("is_bank"), T(sourceRecord["bank"])),
                    (Value.Of("expense_type"), T(sourceRecord["expense_type"])),
                    (Value.Of("header"), T(sourceRecord["header"])),
                    (Value.Of("sub_header"), T(sourceRecord["sub_header"])));
        }));
        Copy(Value.Of("acc.pay_to"), Value.Of("payees"), Value.List(Value.Of("pay_to")), Value.Function(arguments111 =>
        {
            Value sourceRecord = arguments111[0];
            return Value.Row((Value.Of("name"), T(sourceRecord["pay_to"])),
                    (Value.Of("is_vendor"), T(sourceRecord["vendor"])),
                    (Value.Of("vendor_id"), Value.Of(vendorMap[sourceRecord["vendor_id"]].Raw ?? Value.Nil.Raw)),
                    (Value.Of("legacy_vendor_id"), sourceRecord["vendor_id"]),
                    (Value.Of("address"), T(sourceRecord["address"])),
                    (Value.Of("phone_1"), T(sourceRecord["phone1"])),
                    (Value.Of("phone_2"), T(sourceRecord["phone2"])),
                    (Value.Of("email"), T(sourceRecord["email_add"])),
                    (Value.Of("location"), T(sourceRecord["location"])));
        }));
        Copy(Value.Of("acc.invoice"), Value.Of("vendor_invoices"), Value.List(Value.Of("invoice_id")), Value.Function(arguments112 =>
        {
            Value sourceRecord = arguments112[0];
            return Value.Row((Value.Of("legacy_invoice_id"), sourceRecord["invoice_id"]),
                    (Value.Of("vendor_id"), Value.Of(vendorMap[sourceRecord["vendor_id"]].Raw ?? Value.Nil.Raw)),
                    (Value.Of("legacy_vendor_id"), sourceRecord["vendor_id"]),
                    (Value.Of("voucher_id"), Value.Of(voucherMap[sourceRecord["voucher_no"]].Raw ?? Value.Nil.Raw)),
                    (Value.Of("legacy_voucher_no"), sourceRecord["voucher_no"]),
                    (Value.Of("company_id"), Value.Of(companyMap[sourceRecord["company_id"]].Raw ?? Value.Nil.Raw)),
                    (Value.Of("legacy_company_id"), sourceRecord["company_id"]),
                    (Value.Of("invoice_no"), T(sourceRecord["invoice_no"])),
                    (Value.Of("parent_invoice_no"), T(sourceRecord["parent_invoice"])),
                    (Value.Of("term_code"), T(sourceRecord["term_code"])),
                    (Value.Of("is_paid"), T(sourceRecord["is_paid"])),
                    (Value.Of("trans_date"), sourceRecord["trans_date"]),
                    (Value.Of("invoice_date"), sourceRecord["invoice_date"]),
                    (Value.Of("accounting_date"), sourceRecord["accounting_date"]),
                    (Value.Of("due_date"), sourceRecord["due_date"]),
                    (Value.Of("amount"), sourceRecord["amount"]),
                    (Value.Of("discount"), sourceRecord["discount"]),
                    (Value.Of("discrepancy"), sourceRecord["discrepancy"]),
                    (Value.Of("net_amount"), sourceRecord["net_amount"]),
                    (Value.Of("ewt_amount"), sourceRecord["ewt_amount"]),
                    (Value.Of("is_ewt"), T(sourceRecord["is_ewt"])),
                    (Value.Of("is_manual"), T(sourceRecord["is_manual"])),
                    (Value.Of("is_recon"), T(sourceRecord["is_recon"])));
        }));
        Copy(Value.Of("acc.delivery_entry"), Value.Of("delivery_entries"), Value.List(Value.Of("entry_id")), Value.Function(arguments113 =>
        {
            Value sourceRecord = arguments113[0];
            return Value.Row((Value.Of("legacy_entry_id"), sourceRecord["entry_id"]),
                    (Value.Of("vendor_id"), Value.Of(vendorMap[sourceRecord["vendor_id"]].Raw ?? Value.Nil.Raw)),
                    (Value.Of("legacy_vendor_id"), sourceRecord["vendor_id"]),
                    (Value.Of("user_id"), T(sourceRecord["user_id"])),
                    (Value.Of("receiving_no"), T(sourceRecord["receiving_no"])),
                    (Value.Of("delivery_status"), T(sourceRecord["delivery_status"])),
                    (Value.Of("term_code"), T(sourceRecord["term_code"])),
                    (Value.Of("is_prepaid"), T(sourceRecord["is_prepaid"])),
                    (Value.Of("delivery_date"), sourceRecord["delivery_date"]),
                    (Value.Of("trans_date"), sourceRecord["trans_date"]),
                    (Value.Of("due_date"), sourceRecord["due_date"]));
        }));
        entryMap = Member(Member(Static("DB", "table", Value.Of("delivery_entries")), "pluck", Value.Of("id"), Value.Of("legacy_entry_id")), "all");
        Copy(Value.Of("acc.delivery_info"), Value.Of("delivery_infos"), Value.List(Value.Of("info_id")), Value.Function(arguments114 =>
        {
            Value sourceRecord = arguments114[0];
            return Value.Row((Value.Of("legacy_info_id"), sourceRecord["info_id"]),
                    (Value.Of("delivery_entry_id"), Value.Of(entryMap[sourceRecord["entry_id"]].Raw ?? Value.Nil.Raw)),
                    (Value.Of("legacy_entry_id"), sourceRecord["entry_id"]),
                    (Value.Of("vendor_id"), Value.Of(vendorMap[sourceRecord["vendor_id"]].Raw ?? Value.Nil.Raw)),
                    (Value.Of("legacy_vendor_id"), sourceRecord["vendor_id"]),
                    (Value.Of("company_id"), Value.Of(companyMap[sourceRecord["company_id"]].Raw ?? Value.Nil.Raw)),
                    (Value.Of("legacy_company_id"), sourceRecord["company_id"]),
                    (Value.Of("invoice_no"), T(sourceRecord["invoice_no"])),
                    (Value.Of("term_code"), T(sourceRecord["term_code"])),
                    (Value.Of("is_paid"), T(sourceRecord["is_paid"])),
                    (Value.Of("is_prepaid"), T(sourceRecord["is_prepaid"])),
                    (Value.Of("date_paid"), sourceRecord["date_paid"]),
                    (Value.Of("invoice_date"), sourceRecord["invoice_date"]),
                    (Value.Of("due_date"), sourceRecord["due_date"]),
                    (Value.Of("amount"), sourceRecord["amount"]));
        }));
        Copy(Value.Of("acc.journal"), Value.Of("journals"), Value.List(Value.Of("journal_no")), Value.Function(arguments115 =>
        {
            Value sourceRecord = arguments115[0];
            return Value.Row((Value.Of("legacy_journal_no"), sourceRecord["journal_no"]),
                    (Value.Of("date"), sourceRecord["date"]),
                    (Value.Of("time"), sourceRecord["time"]),
                    (Value.Of("posted_by"), T(sourceRecord["posted_by"])),
                    (Value.Of("particulars"), T(sourceRecord["particulars"])),
                    (Value.Of("transaction_type"), T(sourceRecord["transaction_type"])));
        }));
        journalMap = Member(Member(Static("DB", "table", Value.Of("journals")), "pluck", Value.Of("id"), Value.Of("legacy_journal_no")), "all");
        Copy(Value.Of("acc.journal_many"), Value.Of("journal_lines"), Value.List(Value.Of("journal_no"), Value.Of("account_id"), Value.Of("dummy")), Value.Function(arguments116 =>
        {
            Value sourceRecord = arguments116[0];
            return Value.Row((Value.Of("journal_id"), Value.Of(journalMap[sourceRecord["journal_no"]].Raw ?? Value.Nil.Raw)),
                    (Value.Of("legacy_journal_no"), sourceRecord["journal_no"]),
                    (Value.Of("account_code"), T(sourceRecord["account_id"])),
                    (Value.Of("account_description"), T(sourceRecord["account_description"])),
                    (Value.Of("particulars"), T(sourceRecord["particulars"])),
                    (Value.Of("debit"), sourceRecord["debit"]),
                    (Value.Of("credit"), sourceRecord["credit"]),
                    (Value.Of("balance"), sourceRecord["balance"]),
                    (Value.Of("legacy_dummy"), sourceRecord["dummy"]),
                    (Value.Of("date"), sourceRecord["date"]));
        }));
        Info(Value.Of("Done."));
        return Value.Of(0);
    }

    private Value Copy(Value staging, Value target, Value orderBy, Value map)
    {
        Value n = Value.Nil;
        Value o = Value.Nil;
        Value query = Value.Nil;
        n = Value.Of(0);
        query = Static("DB", "table", staging);
        foreach (var entry117 in orderBy.Pairs)
        {
            o = entry117.Value;
            Member(query, "orderBy", o);
        }
        Member(query, "chunk", Value.Of(2000), Value.Function(arguments118 =>
        {
            Value rows = arguments118[0];
            Value batch = Value.Nil;
            Value sourceRecord = Value.Nil;
            batch = Value.List();
            foreach (var entry119 in rows.Pairs)
            {
                sourceRecord = entry119.Value;
                batch = batch.With(Value.Nil, Value.Add(map.Invoke(sourceRecord), Value.Row((Value.Of("created_at"), GetField("now")), (Value.Of("updated_at"), GetField("now")))));
            }
            if (batch.Truthy)
            {
                Member(Static("DB", "table", target), "insert", batch);
            }
            n = Value.Of(n.Number + Fn("count", batch).Number);
            return Value.Nil;
        }));
        Info(Value.Text(Value.Of("  "), target, Value.Of(": "), n));
        return Value.Nil;
    }

    private Value T(Value v)
    {
        if (Value.Of(v.Same(Value.Nil)).Truthy)
        {
            return Value.Nil;
        }
        v = Fn("trim", Value.Of(v.String));
        return (Value.Of(v.Same(Value.Of(""))).Truthy ? Value.Nil : v);
    }

}
