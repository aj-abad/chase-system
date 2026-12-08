namespace Chase.Etl;

internal sealed class EtlReturnCreditNotes(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TCN1");
    }

    protected override Value Model()
    {
        return Value.Of("return_credit_notes");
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
        customerMap = BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments55 =>
        {
            Value query = arguments55[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TCN1 (return credit notes)..."));
        MigrateTable(Value.Of("TCN1"), Value.Of("return_credit_notes"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments56 =>
        {
            Value row = arguments56[0];
            Value custCode = Value.Nil;
            custCode = LegacyCustomerCode(row["CUSTCODE"]);
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("si_number"), NullIfZero(row["SINO"])),
                    (Value.Of("customer_id"), (custCode.Truthy ? Value.Of(customerMap[custCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("company"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("amount"), row["AMOUNT"]),
                    (Value.Of("vatable_amount"), row["VAMT"]),
                    (Value.Of("credit_amount"), row["CAMT"]),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("pay_status_id"), ResolvePayStatusId(row["PAYSTAT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("ref_doc"), NullIfZero(row["REFDOC"])),
                    (Value.Of("ref_type"), TrimOrNull(row["REFTYPE"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        return Value.Of(0);
    }

}
