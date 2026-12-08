namespace Chase.Etl;

internal sealed class EtlTransformVouchers(JobContext context) : Job(context)
{
    protected override Value Handle()
    {
        Value natureSet = Value.Nil;
        Value natures = Value.Nil;
        Value now = Value.Nil;
        Value openId = Value.Nil;
        Value postedId = Value.Nil;
        Value vendorMap = Value.Nil;
        Value voucherMap = Value.Nil;
        postedId = Model("doc_statuses", "idFor", Value.Of("POSTED"));
        openId = Model("doc_statuses", "idFor", Value.Of("OPEN"));
        now = Fn("now");
        Info(Value.Of("Truncating canonical AP tables…"));
        Static("DB", "statement", Value.Of("TRUNCATE voucher_deductions, voucher_accounts, voucher_adjustments, vouchers, vendors, deduction_natures RESTART IDENTITY CASCADE"));
        Info(Value.Of("Vendors…"));
        Member(Member(Static("DB", "table", Value.Of("acc.vendor")), "orderBy", Value.Of("vendor_id")), "chunk", Value.Of(1000), Value.Function(arguments132 =>
        {
            Value rows = arguments132[0];
            Value batch = Value.Nil;
            Value sourceRecord = Value.Nil;
            batch = Value.List();
            foreach (var entry133 in rows.Pairs)
            {
                sourceRecord = entry133.Value;
                batch = batch.With(Value.Nil, Value.Row((Value.Of("legacy_vendor_id"), sourceRecord["vendor_id"]),
                    (Value.Of("vendor_code"), T(sourceRecord["vendor_code"])),
                    (Value.Of("name"), T(sourceRecord["name"])),
                    (Value.Of("contact_person"), T(sourceRecord["contact_person"])),
                    (Value.Of("address"), T(sourceRecord["address"])),
                    (Value.Of("phone"), T(sourceRecord["phone"])),
                    (Value.Of("fax"), T(sourceRecord["fax"])),
                    (Value.Of("email"), T(sourceRecord["email"])),
                    (Value.Of("url"), T(sourceRecord["url"])),
                    (Value.Of("tin_no"), T(sourceRecord["tin_no"])),
                    (Value.Of("term_code"), T(sourceRecord["term_code"])),
                    (Value.Of("alt_name"), T(sourceRecord["alt_name"])),
                    (Value.Of("remarks"), T(sourceRecord["remarks"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now)));
            }
            Member(Static("DB", "table", Value.Of("vendors")), "insert", batch);
            return Value.Nil;
        }));
        vendorMap = Member(Member(Static("DB", "table", Value.Of("vendors")), "pluck", Value.Of("id"), Value.Of("legacy_vendor_id")), "all");
        Info(Value.Of("Deduction natures…"));
        natures = Member(Member(Member(Static("DB", "table", Value.Of("acc.nature")), "get"), "map", Value.Function(arguments134 =>
        {
            Value sourceRecord = arguments134[0];
            return Value.Row((Value.Of("id"), sourceRecord["nature_id"]),
                    (Value.Of("code"), T(sourceRecord["nature_name"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        })), "all");
        if (natures.Truthy)
        {
            Member(Static("DB", "table", Value.Of("deduction_natures")), "insert", natures);
        }
        natureSet = Member(Member(Member(Static("DB", "table", Value.Of("deduction_natures")), "pluck", Value.Of("id")), "flip"), "all");
        Info(Value.Of("Vouchers…"));
        Member(Member(Static("DB", "table", Value.Of("acc.voucher")), "orderBy", Value.Of("voucher_no")), "chunk", Value.Of(1000), Value.Function(arguments135 =>
        {
            Value rows = arguments135[0];
            Value batch = Value.Nil;
            Value posted = Value.Nil;
            Value sourceRecord = Value.Nil;
            batch = Value.List();
            foreach (var entry136 in rows.Pairs)
            {
                sourceRecord = entry136.Value;
                posted = Fn("in_array", Fn("strtoupper", Fn("trim", Value.Of(sourceRecord["is_posted"].String))), Value.List(Value.Of("Y"), Value.Of("1"), Value.Of("T"), Value.Of("TRUE"), Value.Of("YES")), Value.Of(true));
                batch = batch.With(Value.Nil, Value.Row((Value.Of("doc_status_id"), (posted.Truthy ? postedId : openId)),
                    (Value.Of("legacy_voucher_no"), sourceRecord["voucher_no"]),
                    (Value.Of("vendor_id"), Value.Of(vendorMap[sourceRecord["vendor_id"]].Raw ?? Value.Nil.Raw)),
                    (Value.Of("legacy_vendor_id"), sourceRecord["vendor_id"]),
                    (Value.Of("date"), sourceRecord["date"]),
                    (Value.Of("time"), sourceRecord["time"]),
                    (Value.Of("voucher_type"), T(sourceRecord["voucher_type"])),
                    (Value.Of("voucher_code"), T(sourceRecord["voucher_code"])),
                    (Value.Of("particulars"), T(sourceRecord["particulars"])),
                    (Value.Of("particulars_ext"), T(sourceRecord["particulars_ext"])),
                    (Value.Of("pay_to"), T(sourceRecord["pay_to"])),
                    (Value.Of("address"), T(sourceRecord["address"])),
                    (Value.Of("amount"), sourceRecord["amount"]),
                    (Value.Of("invoice_amount"), sourceRecord["invoice_amount"]),
                    (Value.Of("deduction_amount"), sourceRecord["deduction_amount"]),
                    (Value.Of("adjustment_amount"), sourceRecord["adjustment_amount"]),
                    (Value.Of("ewt_amount"), sourceRecord["ewt_amount"]),
                    (Value.Of("invoice_no"), T(sourceRecord["invoice_no"])),
                    (Value.Of("po_no"), T(sourceRecord["po_no"])),
                    (Value.Of("journal_no"), sourceRecord["journal_no"]),
                    (Value.Of("check_amount"), sourceRecord["check_amount"]),
                    (Value.Of("check_no"), T(sourceRecord["check_no"])),
                    (Value.Of("check_date"), sourceRecord["check_date"]),
                    (Value.Of("check_bank"), T(sourceRecord["check_bank"])),
                    (Value.Of("prepared_by"), T(sourceRecord["prepared_by"])),
                    (Value.Of("checked_by"), T(sourceRecord["checked_by"])),
                    (Value.Of("approved_by"), T(sourceRecord["approved_by"])),
                    (Value.Of("received_by"), T(sourceRecord["received_by"])),
                    (Value.Of("requested_by"), T(sourceRecord["requested_by"])),
                    (Value.Of("project_id"), T(sourceRecord["project_id"])),
                    (Value.Of("project_name"), T(sourceRecord["project_name"])),
                    (Value.Of("expense_id"), T(sourceRecord["expense_id"])),
                    (Value.Of("is_expense"), T(sourceRecord["is_expense"])),
                    (Value.Of("has_ewt"), T(sourceRecord["has_ewt"])),
                    (Value.Of("is_prepaid"), T(sourceRecord["is_prepaid"])),
                    (Value.Of("vouch_status"), T(sourceRecord["vouch_status"])),
                    (Value.Of("date_posted"), sourceRecord["date_posted"]),
                    (Value.Of("posted_by"), T(sourceRecord["posted_by"])),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now)));
            }
            Member(Static("DB", "table", Value.Of("vouchers")), "insert", batch);
            return Value.Nil;
        }));
        voucherMap = Member(Member(Static("DB", "table", Value.Of("vouchers")), "pluck", Value.Of("id"), Value.Of("legacy_voucher_no")), "all");
        Info(Value.Text(Value.Text(Value.Of("  "), Fn("count", voucherMap)), Value.Of(" vouchers")));
        TransformLines(Value.Of("acc.vouch_deduct"), Value.Of("voucher_deductions"), voucherMap, now, Value.Function(arguments137 =>
        {
            Value sourceRecord = arguments137[0];
            return Value.Row((Value.Of("legacy_entry_id"), sourceRecord["entry_id"]),
                    (Value.Of("nature_id"), (Value.Of(!natureSet[sourceRecord["nature_id"]].IsNull).Truthy ? sourceRecord["nature_id"] : Value.Nil)),
                    (Value.Of("trans_date"), sourceRecord["trans_date"]),
                    (Value.Of("entry_date"), sourceRecord["entry_date"]),
                    (Value.Of("entry_ref"), T(sourceRecord["entry_ref"])),
                    (Value.Of("remarks"), T(sourceRecord["remarks"])),
                    (Value.Of("amount"), sourceRecord["amount"]));
        }));
        TransformLines(Value.Of("acc.vouch_account"), Value.Of("voucher_accounts"), voucherMap, now, Value.Function(arguments138 =>
        {
            Value sourceRecord = arguments138[0];
            return Value.Row((Value.Of("legacy_entry_id"), sourceRecord["entry_id"]),
                    (Value.Of("account_code"), T(sourceRecord["account_id"])),
                    (Value.Of("trans_date"), sourceRecord["trans_date"]),
                    (Value.Of("entry_date"), sourceRecord["entry_date"]),
                    (Value.Of("entry_ref"), T(sourceRecord["entry_ref"])),
                    (Value.Of("particulars"), T(sourceRecord["particulars"])),
                    (Value.Of("debit"), sourceRecord["debit"]),
                    (Value.Of("credit"), sourceRecord["credit"]),
                    (Value.Of("remarks"), T(sourceRecord["remarks"])));
        }));
        TransformLines(Value.Of("acc.vouch_adjust"), Value.Of("voucher_adjustments"), voucherMap, now, Value.Function(arguments139 =>
        {
            Value sourceRecord = arguments139[0];
            return Value.Row((Value.Of("legacy_entry_id"), sourceRecord["entry_id"]),
                    (Value.Of("nature_id"), (Value.Of(!natureSet[sourceRecord["nature_id"]].IsNull).Truthy ? sourceRecord["nature_id"] : Value.Nil)),
                    (Value.Of("trans_date"), sourceRecord["trans_date"]),
                    (Value.Of("entry_date"), sourceRecord["entry_date"]),
                    (Value.Of("entry_ref"), T(sourceRecord["entry_ref"])),
                    (Value.Of("remarks"), T(sourceRecord["remarks"])),
                    (Value.Of("amount"), sourceRecord["amount"]));
        }));
        Info(Value.Of("Done."));
        return Value.Of(0);
    }

    private Value TransformLines(Value staging, Value target, Value voucherMap, Value now, Value map)
    {
        Value skipped = Value.Nil;
        Info(Value.Text(target, Value.Of("…")));
        skipped = Value.Of(0);
        Member(Member(Static("DB", "table", staging), "orderBy", Value.Of("entry_id")), "chunk", Value.Of(2000), Value.Function(arguments140 =>
        {
            Value rows = arguments140[0];
            Value batch = Value.Nil;
            Value sourceRecord = Value.Nil;
            Value voucherId = Value.Nil;
            batch = Value.List();
            foreach (var entry141 in rows.Pairs)
            {
                sourceRecord = entry141.Value;
                voucherId = Value.Of(voucherMap[sourceRecord["voucher_no"]].Raw ?? Value.Nil.Raw);
                if (Value.Of(voucherId.Same(Value.Nil)).Truthy)
                {
                    skipped = Value.Of(skipped.Number + Value.Of(1).Number);
                    continue;
                }
                batch = batch.With(Value.Nil, Value.Add(Value.Add(Value.Row((Value.Of("voucher_id"), voucherId)), map.Invoke(sourceRecord)), Value.Row((Value.Of("created_at"), now), (Value.Of("updated_at"), now))));
            }
            if (batch.Truthy)
            {
                Member(Static("DB", "table", target), "insert", batch);
            }
            return Value.Nil;
        }));
        if (skipped.Truthy)
        {
            Warn(Value.Text(Value.Of("  "), skipped, Value.Of(" "), staging, Value.Of(" rows skipped (no parent voucher)")));
        }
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
