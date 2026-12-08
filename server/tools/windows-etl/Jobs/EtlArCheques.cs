namespace Chase.Etl;

internal sealed class EtlArCheques(JobContext context) : Job(context)
{
    protected override Value Handle()
    {
        Value apps = Value.Nil;
        Value cheques = Value.Nil;
        Value deleted = Value.Nil;
        Value unresolvedCustomer = Value.Nil;
        Info(Value.Of("Importing cheques from ar_payment_items (check_amount > 0)..."));
        cheques = Static("DB", "affectingStatement", Value.Of("    INSERT INTO cheques (\n        ar_payment_item_id, legacy_doc_no, cheque_no, customer_id,\n        amount, applied_amount, cheque_type, status, ar_applied,\n        received_date, cleared_date, doc_status_id, created_at, updated_at\n    )\n    SELECT\n        api.id,\n        ap.id,\n        NULLIF(TRIM(api.check_no), ''),\n        COALESCE(si.customer_id, cust.id),\n        api.check_amount,\n        api.check_amount,\n        'CURRENT',\n        'CLEARED',\n        false,\n        ap.doc_date,\n        ap.doc_date,\n        (SELECT id FROM doc_statuses WHERE name = 'POSTED' LIMIT 1),\n        now(),\n        now()\n    FROM ar_payment_items api\n    LEFT JOIN ar_payments ap ON ap.id = api.ar_payment_id\n    LEFT JOIN sales_invoices si ON si.id = api.sales_invoice_id\n    LEFT JOIN customers cust ON cust.code = api.customer_code\n    WHERE api.check_amount > 0\n      AND NOT EXISTS (SELECT 1 FROM cheques c WHERE c.ar_payment_item_id = api.id)"));
        Info(Value.Text(Value.Of("Inserted "), cheques, Value.Of(" cheques.")));
        apps = Static("DB", "affectingStatement", Value.Of("    INSERT INTO cheque_applications (cheque_id, sales_invoice_id, si_number, amount, created_at, updated_at)\n    SELECT c.id, api.sales_invoice_id, NULLIF(TRIM(api.si_number), ''), api.check_amount, now(), now()\n    FROM cheques c\n    JOIN ar_payment_items api ON api.id = c.ar_payment_item_id\n    WHERE NOT EXISTS (SELECT 1 FROM cheque_applications ca WHERE ca.cheque_id = c.id)"));
        Info(Value.Text(Value.Of("Inserted "), apps, Value.Of(" cheque applications.")));
        unresolvedCustomer = Member(Member(Member(Static("DB", "table", Value.Of("cheques")), "whereNotNull", Value.Of("ar_payment_item_id")), "whereNull", Value.Of("customer_id")), "count");
        if (Value.Of(unresolvedCustomer.Number > Value.Of(0).Number).Truthy)
        {
            Warn(Value.Text(unresolvedCustomer, Value.Of(" migrated cheques have an unresolved customer.")));
        }
        return Value.Of(0);
    }

}
