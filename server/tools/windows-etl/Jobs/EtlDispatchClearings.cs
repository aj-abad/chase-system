namespace Chase.Etl;

internal sealed class EtlDispatchClearings(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TDO1");
    }

    protected override Value Model()
    {
        return Value.Of("dispatch_clearings");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.List();
    }

    protected override Value Handle()
    {
        Value headerMap = Value.Nil;
        Value now = Value.Nil;
        LoadUserMap();
        UpsertTeamLeadersFromLegacy();
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TDO1 (dispatch clearings)..."));
        MigrateTable(Value.Of("TDO1"), Value.Of("dispatch_clearings"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments15 =>
        {
            Value row = arguments15[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["DOCDATE"])),
                    (Value.Of("delivery_date"), LegacyDate(row["DELDATE"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("wrr_doc"), NullIfZero(row["WRRDOC"])),
                    (Value.Of("rs_doc"), NullIfZero(row["RSDOC"])),
                    (Value.Of("charge_doc"), NullIfZero(row["CHARGEDOC"])),
                    (Value.Of("amount_wrr"), row["AMTWRR"]),
                    (Value.Of("amount_rs"), row["AMTRS"]),
                    (Value.Of("amount_ar"), row["AMTAR"]),
                    (Value.Of("amount_rcm"), row["AMTRCM"]),
                    (Value.Of("check_count"), row["CNTCHECK"]),
                    (Value.Of("rs_check"), row["RSCHECK"]),
                    (Value.Of("rs_cash"), row["RSCASH"]),
                    (Value.Of("amount_check"), row["AMTCHECK"]),
                    (Value.Of("amount_cash"), row["AMTCASH"]),
                    (Value.Of("amount_cm"), row["AMTCM"]),
                    (Value.Of("amount_cn"), row["AMTCN"]),
                    (Value.Of("ar_count"), row["CNTAR"]),
                    (Value.Of("forced_ar_count"), row["CNTFORCEDAR"]),
                    (Value.Of("unused_check_count"), row["CNTUNUSEDCHECK"]),
                    (Value.Of("offset_cash"), row["OFFSETCASH"]),
                    (Value.Of("offset_check"), row["OFFSETCHECK"]),
                    (Value.Of("offset_total"), row["OFFSETTOTAL"]),
                    (Value.Of("team_lead_id"), ResolveTeamLeadId(row["TLCODE"])),
                    (Value.Of("team_lead_name"), ResolveTeamLeadName(row["TLCODE"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        headerMap = BuildMap(Value.Of("dispatch_clearings"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating TDO2 (dispatch clearing items)..."));
        MigrateTable(Value.Of("TDO2"), Value.Of("dispatch_clearing_items"), Value.List(Value.Of("DONO"), Value.Of("SINO")), Value.Of(1000), Value.Function(arguments16 =>
        {
            Value row = arguments16[0];
            Value headerId = Value.Nil;
            headerId = Value.Of(headerMap[row["DONO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            return Value.Row((Value.Of("dispatch_clearing_id"), headerId),
                    (Value.Of("si_number"), row["SINO"]),
                    (Value.Of("customer_code"), LegacyCustomerCode(row["CUSTCODE"])),
                    (Value.Of("company"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("ar_type"), TrimOrNull(row["TYPEAR"])),
                    (Value.Of("gross_amount"), row["GROSSAMT"]),
                    (Value.Of("cash_amount"), row["CASHAMT"]),
                    (Value.Of("cm_amount"), row["CMAMT"]),
                    (Value.Of("check_amount"), row["CHECKAMT"]),
                    (Value.Of("cn_amount"), row["CNAMT"]),
                    (Value.Of("unassigned_amount"), row["UNASSIGNEDAMT"]),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
