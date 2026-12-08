namespace Chase.Etl;

internal sealed class EtlPaymentRemittances(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TPRX1");
    }

    protected override Value Model()
    {
        return Value.Of("payment_remittances");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.List();
    }

    protected override Value Handle()
    {
        Value customerMap = Value.Nil;
        Value headerMap = Value.Nil;
        Value now = Value.Nil;
        LoadUserMap();
        customerMap = BuildMap(Value.Of("customers"), Value.Of("id"), Value.Of("code"), Value.Function(arguments30 =>
        {
            Value query = arguments30[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TPRX1 (payment remittances)..."));
        MigrateTable(Value.Of("TPRX1"), Value.Of("payment_remittances"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments31 =>
        {
            Value row = arguments31[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("rs_type"), TrimOrNull(row["RSTYPE"])),
                    (Value.Of("pr_date"), LegacyDate(row["PRDATE"])),
                    (Value.Of("ref_no"), NullIfZero(row["REFNO"])),
                    (Value.Of("ref_date"), LegacyDate(row["REFDATE"])),
                    (Value.Of("arl_no"), NullIfZero(row["ARLNO"])),
                    (Value.Of("arl_date"), LegacyDate(row["ARLDATE"])),
                    (Value.Of("salesman_name"), TrimOrNull(row["SMANNAME"])),
                    (Value.Of("ar_manager_code"), TrimOrNull(row["ARMANCODE"])),
                    (Value.Of("ar_manager_name"), TrimOrNull(row["ARMANNAME"])),
                    (Value.Of("pr_amount"), row["PRAMT"]),
                    (Value.Of("cash"), row["CASH"]),
                    (Value.Of("cheque"), row["CHEQUE"]),
                    (Value.Of("ar_amount"), row["AR"]),
                    (Value.Of("ar_collection"), row["ARCOL"]),
                    (Value.Of("return_amount"), row["RETAMT"]),
                    (Value.Of("transaction_type"), TrimOrNull(row["TRTYPE"])),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("deposit_doc_no"), NullIfZero(row["DEPODOC"])),
                    (Value.Of("deposit_tag"), Value.Of(row["DEPOTAG"].Truthy)),
                    (Value.Of("deposit_date"), LegacyDate(row["DEPODATE"])),
                    (Value.Of("deposit_account"), TrimOrNull(row["DEPOACCT"])),
                    (Value.Of("denom_1000"), row["THOU"]),
                    (Value.Of("denom_500"), row["HUN5"]),
                    (Value.Of("denom_200"), row["HUN2"]),
                    (Value.Of("denom_100"), row["HUN1"]),
                    (Value.Of("denom_50"), row["FIFT"]),
                    (Value.Of("denom_20"), row["TWEN"]),
                    (Value.Of("denom_coins"), row["COIN"]),
                    (Value.Of("denom_10"), row["TEN"]),
                    (Value.Of("denom_5"), row["FIVE"]),
                    (Value.Of("denom_1"), row["ONE"]),
                    (Value.Of("denom_cents"), row["CENT"]),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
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
        headerMap = BuildMap(Value.Of("payment_remittances"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating TPRX2 (payment remittance items)..."));
        MigrateTable(Value.Of("TPRX2"), Value.Of("payment_remittance_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments32 =>
        {
            Value row = arguments32[0];
            Value headerId = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            return Value.Row((Value.Of("payment_remittance_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("pr_date"), LegacyDate(row["PRDATE"])),
                    (Value.Of("payment_type"), TrimOrNull(row["PTYPE"])),
                    (Value.Of("payment_code"), TrimOrNull(row["PCODE"])),
                    (Value.Of("si_number"), row["SINO"]),
                    (Value.Of("amount"), row["AMOUNT"]),
                    (Value.Of("ref_no"), TrimOrNull(row["REFNO"])),
                    (Value.Of("bank"), TrimOrNull(row["BANK"])),
                    (Value.Of("account_no"), TrimOrNull(row["ACCTNO"])),
                    (Value.Of("account_name"), TrimOrNull(row["ACCTNAME"])),
                    (Value.Of("check_no"), TrimOrNull(row["CHECKNO"])),
                    (Value.Of("check_date"), LegacyDate(row["CHECKDATE"])),
                    (Value.Of("entry_date"), LegacyDate(row["ENTRYDATE"])),
                    (Value.Of("customer_code"), LegacyCustomerCode(row["CUSTCODE"])),
                    (Value.Of("company"), TrimOrNull(row["COMPANY"])),
                    (Value.Of("deposit_doc_no"), NullIfZero(row["DEPODOC"])),
                    (Value.Of("deposit_date"), LegacyDate(row["DEPODATE"])),
                    (Value.Of("deposit_account"), TrimOrNull(row["DEPOACCT"])),
                    (Value.Of("deposit_tag"), Value.Of(row["DEPOTAG"].Truthy)),
                    (Value.Of("deposit_remarks"), TrimOrNull(row["DEPOREM"])),
                    (Value.Of("denom_1000"), row["THOU"]),
                    (Value.Of("denom_500"), row["HUN5"]),
                    (Value.Of("denom_200"), row["HUN2"]),
                    (Value.Of("denom_100"), row["HUN1"]),
                    (Value.Of("denom_50"), row["FIFT"]),
                    (Value.Of("denom_20"), row["TWEN"]),
                    (Value.Of("denom_coins"), row["COIN"]),
                    (Value.Of("payment_1"), row["PAY1"]),
                    (Value.Of("payment_2"), row["PAY2"]),
                    (Value.Of("payment_3"), row["PAY3"]),
                    (Value.Of("payment_4"), row["PAY4"]),
                    (Value.Of("payment_5"), row["PAY5"]),
                    (Value.Of("payment_count"), row["PAYCNT"]),
                    (Value.Of("return_amount"), row["RETAMT"]),
                    (Value.Of("payment_tag"), Value.Of(row["PAYTAG"].Truthy)),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(row["PTAG"].Truthy)),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TPRXC (cash denominations)..."));
        MigrateTable(Value.Of("TPRXC"), Value.Of("cash_denominations"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments33 =>
        {
            Value row = arguments33[0];
            Value headerId = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            return Value.Row((Value.Of("payment_remittance_id"), headerId),
                    (Value.Of("amount_1000"), row["A1000"]),
                    (Value.Of("quantity_1000"), row["Q1000"]),
                    (Value.Of("amount_500"), row["A500"]),
                    (Value.Of("quantity_500"), row["Q500"]),
                    (Value.Of("amount_200"), row["A200"]),
                    (Value.Of("quantity_200"), row["Q200"]),
                    (Value.Of("amount_100"), row["A100"]),
                    (Value.Of("quantity_100"), row["Q100"]),
                    (Value.Of("amount_50"), row["A50"]),
                    (Value.Of("quantity_50"), row["Q50"]),
                    (Value.Of("amount_20"), row["A20"]),
                    (Value.Of("quantity_20"), row["Q20"]),
                    (Value.Of("coins"), row["COINS"]),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        Info(Value.Of("Migrating TPRXD (cashier deposits)..."));
        MigrateTable(Value.Of("TPRXD"), Value.Of("cashier_deposits"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments34 =>
        {
            Value row = arguments34[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("deposit_date"), LegacyDate(row["DOCDATE"])),
                    (Value.Of("deposit_account"), TrimOrNull(row["DEPOACCT"])),
                    (Value.Of("deposit_type"), TrimOrNull(row["DEPOTYPE"])),
                    (Value.Of("amount"), row["DEPOAMT"]),
                    (Value.Of("deposit_reference"), TrimOrNull(row["DEPOREF"])),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("printed_by_id"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("printed_at"), LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        Info(Value.Of("Migrating TPRXSW (cashier switchings)..."));
        MigrateTable(Value.Of("TPRXSW"), Value.Of("cashier_switchings"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments35 =>
        {
            Value row = arguments35[0];
            Value custCode = Value.Nil;
            custCode = LegacyCustomerCode(row["CUSTCODE"]);
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("doc_date"), LegacyDate(row["DOCDATE"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("customer_id"), (custCode.Truthy ? Value.Of(customerMap[custCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("withdrawn_type"), TrimOrNull(row["WTYPE"])),
                    (Value.Of("withdrawn_amount"), row["WAMT"]),
                    (Value.Of("withdrawn_check_no"), TrimOrNull(row["WCHECKNO"])),
                    (Value.Of("withdrawn_check_date"), LegacyDate(row["WCHECKDATE"])),
                    (Value.Of("withdrawn_bank"), TrimOrNull(row["WBANK"])),
                    (Value.Of("withdrawn_check_class"), TrimOrNull(row["WCHKCLASS"])),
                    (Value.Of("replacement_type"), TrimOrNull(row["RTYPE"])),
                    (Value.Of("replacement_amount"), row["RAMT"]),
                    (Value.Of("replacement_check_no"), TrimOrNull(row["RCHECKNO"])),
                    (Value.Of("replacement_check_date"), LegacyDate(row["RCHECKDATE"])),
                    (Value.Of("replacement_bank"), TrimOrNull(row["RBANK"])),
                    (Value.Of("replacement_check_class"), TrimOrNull(row["RCHKCLASS"])),
                    (Value.Of("replacement_deposit_account"), TrimOrNull(row["RDEPOACCT"])),
                    (Value.Of("deposit_doc_no"), NullIfZero(row["DEPODOC"])),
                    (Value.Of("deposit_date"), LegacyDate(row["DEPODATE"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("printed_by_id"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("printed_at"), LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        return Value.Of(0);
    }

}
