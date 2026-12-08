namespace Chase.Etl;

internal sealed class EtlTransformCreditNotes(JobContext context) : Job(context)
{
    protected override Value Handle()
    {
        Value cancelledId = Value.Nil;
        Value idByLegacyCnId = Value.Nil;
        Value now = Value.Nil;
        Value postedId = Value.Nil;
        Value skipped = Value.Nil;
        postedId = Model("doc_statuses", "idFor", Value.Of("POSTED"));
        cancelledId = Model("doc_statuses", "idFor", Value.Of("CANCELLED"));
        now = Fn("now");
        Info(Value.Of("Truncating canonical credit-note tables…"));
        Static("DB", "statement", Value.Of("TRUNCATE credit_note_items, credit_notes RESTART IDENTITY CASCADE"));
        Info(Value.Of("Credit notes…"));
        Member(Member(Static("DB", "table", Value.Of("ar.credit_note")), "orderBy", Value.Of("credit_note_id")), "chunk", Value.Of(1000), Value.Function(arguments128 =>
        {
            Value rows = arguments128[0];
            Value batch = Value.Nil;
            Value cancelled = Value.Nil;
            Value sourceRecord = Value.Nil;
            batch = Value.List();
            foreach (var entry129 in rows.Pairs)
            {
                sourceRecord = entry129.Value;
                cancelled = Value.Of(Fn("strtoupper", Fn("trim", Value.Of(sourceRecord["is_cancelled"].String))).Same(Value.Of("YES")));
                batch = batch.With(Value.Nil, Value.Row((Value.Of("doc_status_id"), (cancelled.Truthy ? cancelledId : postedId)),
                    (Value.Of("legacy_cn_id"), sourceRecord["credit_note_id"]),
                    (Value.Of("legacy_doc_no"), T(sourceRecord["credit_note_no"])),
                    (Value.Of("credit_date"), sourceRecord["credit_date"]),
                    (Value.Of("doc_date"), Value.Or(sourceRecord["credit_date"], () => sourceRecord["system_date"])),
                    (Value.Of("customer_code"), T(sourceRecord["customer_id"])),
                    (Value.Of("customer_id"), Value.Nil),
                    (Value.Of("total_amount"), sourceRecord["total_amount"]),
                    (Value.Of("site_code"), T(sourceRecord["site_code"])),
                    (Value.Of("principal_code"), T(sourceRecord["principal_code"])),
                    (Value.Of("program_code"), T(sourceRecord["program_code"])),
                    (Value.Of("prepared_by"), T(sourceRecord["prepared_by"])),
                    (Value.Of("title_1"), T(sourceRecord["title_1"])),
                    (Value.Of("title_2"), T(sourceRecord["title_2"])),
                    (Value.Of("title_3"), T(sourceRecord["title_3"])),
                    (Value.Of("title_4"), T(sourceRecord["title_4"])),
                    (Value.Of("printed_copy"), sourceRecord["printed_copy"]),
                    (Value.Of("is_draft"), T(sourceRecord["is_draft"])),
                    (Value.Of("legacy_lookup_id"), sourceRecord["lookup_id"]),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now)));
            }
            Member(Static("DB", "table", Value.Of("credit_notes")), "insert", batch);
            return Value.Nil;
        }));
        idByLegacyCnId = Member(Member(Static("DB", "table", Value.Of("credit_notes")), "pluck", Value.Of("id"), Value.Of("legacy_cn_id")), "all");
        Info(Value.Text(Value.Text(Value.Of("  "), Fn("count", idByLegacyCnId)), Value.Of(" credit notes")));
        Info(Value.Of("Credit note items…"));
        skipped = Value.Of(0);
        Member(Member(Static("DB", "table", Value.Of("ar.credit_detail")), "orderBy", Value.Of("credit_detail_id")), "chunk", Value.Of(2000), Value.Function(arguments130 =>
        {
            Value rows = arguments130[0];
            Value batch = Value.Nil;
            Value creditNoteId = Value.Nil;
            Value sourceRecord = Value.Nil;
            batch = Value.List();
            foreach (var entry131 in rows.Pairs)
            {
                sourceRecord = entry131.Value;
                creditNoteId = Value.Of(idByLegacyCnId[sourceRecord["credit_note_id"]].Raw ?? Value.Nil.Raw);
                if (Value.Of(creditNoteId.Same(Value.Nil)).Truthy)
                {
                    skipped = Value.Of(skipped.Number + Value.Of(1).Number);
                    continue;
                }
                batch = batch.With(Value.Nil, Value.Row((Value.Of("credit_note_id"), creditNoteId),
                    (Value.Of("legacy_detail_id"), sourceRecord["credit_detail_id"]),
                    (Value.Of("sequence_no"), sourceRecord["sequence_no"]),
                    (Value.Of("credit_date"), sourceRecord["credit_date"]),
                    (Value.Of("description"), T(sourceRecord["description"])),
                    (Value.Of("amount"), sourceRecord["amount"]),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now)));
            }
            if (batch.Truthy)
            {
                Member(Static("DB", "table", Value.Of("credit_note_items")), "insert", batch);
            }
            return Value.Nil;
        }));
        if (skipped.Truthy)
        {
            Warn(Value.Text(Value.Of("  "), skipped, Value.Of(" items skipped (no parent credit note)")));
        }
        Info(Value.Of("Done."));
        return Value.Of(0);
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
