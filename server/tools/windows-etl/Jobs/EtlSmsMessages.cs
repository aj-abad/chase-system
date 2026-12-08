namespace Chase.Etl;

internal sealed class EtlSmsMessages(JobContext context) : Job(context)
{
    private static readonly Value ErrstatMap = Value.Row((Value.Of("DUPLICATE"), Value.Of("DUPLICATE")),
            (Value.Of("INVALID SMS TRX TYPE"), Value.Of("INVALID_TRX")),
            (Value.Of("INVALID SALESMAN"), Value.Of("INVALID_SALESMAN")),
            (Value.Of("NOT PROCESSED"), Value.Of("PENDING")));
    protected override Value Handle()
    {
        Value deleted = Value.Nil;
        return base.Handle();
    }

    protected override Value LegacyTable()
    {
        return Value.Of("SMSLIST");
    }

    protected override Value Model()
    {
        return Value.Of("sms_messages");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.Of("_ID");
    }

    private Value ConvertBody(Value value)
    {
        Value str = Value.Nil;
        str = Value.Of(value.String);
        str = (Fn("mb_check_encoding", str, Value.Of("UTF-8")).Truthy ? str : Fn("mb_convert_encoding", str, Value.Of("UTF-8"), Value.Of("Windows-1252")));
        str = Value.Of(Fn("preg_replace", Value.Of("/[\\x{0080}-\\x{009F}]/u"), Value.Of(""), str).Raw ?? Value.Of("").Raw);
        return Fn("rtrim", str);
    }

    protected override Value TransformRow(Value row)
    {
        Value body = Value.Nil;
        Value receivedAt = Value.Nil;
        Value sender = Value.Nil;
        body = ConvertBody(row["BODY"]);
        sender = Value.Of(TrimOrNull(row["CPNO"]).Raw ?? Value.Of("").Raw);
        receivedAt = Value.Of(Static("LegacyDate", "toDateTime", row["DATE_R"], row["TIME_R"]).Raw ?? Value.Of(Static("LegacyDate", "toDateTime", row["DATE_S"], row["TIME_S"]).Raw ?? Value.Of("1970-01-01 00:00:00").Raw).Raw);
        return Value.Row((Value.Of("source"), Value.Of("legacy")),
            (Value.Of("external_id"), Value.Of(row["_ID"].String)),
            (Value.Of("sender_phone"), Fn("mb_substr", sender, Value.Of(0), Value.Of(20))),
            (Value.Of("body"), body),
            (Value.Of("sent_at"), Static("LegacyDate", "toDateTime", row["DATE_S"], row["TIME_S"])),
            (Value.Of("received_at"), receivedAt),
            (Value.Of("dedup_hash"), Fn("sha1", Value.Text(Value.Text(Fn("trim", sender), Value.Of("|")), Fn("strtolower", Fn("trim", body))))),
            (Value.Of("status"), Value.Of("POSTED")),
            (Value.Of("error_reason"), Value.Nil),
            (Value.Of("created_at"), Fn("now")),
            (Value.Of("updated_at"), Fn("now")));
    }

    protected override Value AfterImport()
    {
        Value original = Value.Nil;
        Value body = Value.Nil;
        Value insertedSeparately = Value.Nil;
        Value matched = Value.Nil;
        Value orderSlipId = Value.Nil;
        Value recvDate = Value.Nil;
        Value row = Value.Nil;
        Value rows = Value.Nil;
        Value sender = Value.Nil;
        Value status = Value.Nil;
        Value update = Value.Nil;
        rows = Member(Member(Member(Static("DB", "connection", GetField("legacyConnection")), "table", Value.Of("SMSLISTU")), "orderBy", Value.Of("_ID")), "get");
        matched = Value.Of(0);
        insertedSeparately = Value.Of(0);
        foreach (var entry81 in rows.Pairs)
        {
            row = entry81.Value;
            status = Value.Of(ErrstatMap[Fn("trim", Value.Of(row["ERRSTAT"].String))].Raw ?? Value.Of("UNPARSEABLE").Raw);
            sender = Fn("trim", Value.Of(row["CPNO"].String));
            recvDate = MemberOrNull(Static("LegacyDate", "toDate", row["DATE_R"]), "toDateString");
            orderSlipId = (Value.Of(Value.Of(row["OSDOC"].Integer).Number > Value.Of(0).Number).Truthy ? Member(Model("order_slips", "where", Value.Of("id"), Value.Of(row["OSDOC"].Integer)), "value", Value.Of("id")) : Value.Nil);
            update = Value.Row((Value.Of("status"), status),
            (Value.Of("error_reason"), (Fn("in_array", status, Value.List(Value.Of("POSTED"), Value.Of("PENDING")), Value.Of(true)).Truthy ? Value.Nil : status)),
            (Value.Of("order_slip_id"), orderSlipId),
            (Value.Of("processed_at"), Static("LegacyDate", "toDateTime", row["DATE_R"], row["TIME_R"])));
            original = Member(Member(Member(Member(Member(Model("sms_messages", "query"), "where", Value.Of("source"), Value.Of("legacy")), "where", Value.Of("external_id"), Value.Of(row["_ID"].String)), "where", Value.Of("sender_phone"), sender), "when", recvDate, Value.Function(arguments82 =>
            {
                Value query = arguments82[0];
                return Member(query, "whereDate", Value.Of("received_at"), recvDate);
            })), "first");
            if (original.Truthy)
            {
                var existing = new TableQuery(DatabaseContext, "sms_messages");
                existing.Call("where", [Value.Of("id"), original["id"]]);
                existing.Call("update", [update.With(Value.Of("updated_at"), Value.Of(DateTime.UtcNow))]);
                matched = Value.Of(matched.Number + Value.Of(1).Number);
                continue;
            }
            body = ConvertBody(row["BODY"]);
            Model("sms_messages", "create", Value.Add(update, Value.Row((Value.Of("source"), Value.Of("legacy")),
            (Value.Of("external_id"), Value.Text(Value.Of("u"), row["_ID"])),
            (Value.Of("sender_phone"), Fn("mb_substr", sender, Value.Of(0), Value.Of(20))),
            (Value.Of("body"), body),
            (Value.Of("sent_at"), Static("LegacyDate", "toDateTime", row["DATE_S"], row["TIME_S"])),
            (Value.Of("received_at"), Value.Of(Static("LegacyDate", "toDateTime", row["DATE_R"], row["TIME_R"]).Raw ?? Value.Of("1970-01-01 00:00:00").Raw)),
            (Value.Of("dedup_hash"), Fn("sha1", Value.Text(Value.Text(sender, Value.Of("|")), Fn("strtolower", Fn("trim", body))))))));
            insertedSeparately = Value.Of(insertedSeparately.Number + Value.Of(1).Number);
        }
        Info(Value.Text(Value.Of("SMSLISTU overlay: "), matched, Value.Of(" matched, "), insertedSeparately, Value.Of(" inserted separately")));
        BackfillReferences();
        return Value.Nil;
    }

    private Value BackfillReferences()
    {
        Value customers = Value.Nil;
        Value salesmen = Value.Nil;
        Value trx = Value.Nil;
        customers = Static("DB", "update", Value.Of("    UPDATE sms_messages m\n    SET customer_id = pick.customer_id\n    FROM (\n        SELECT DISTINCT ON (p.id) p.id, c.id AS customer_id\n        FROM (\n            SELECT id, received_at,\n                   ltrim(regexp_replace(btrim(replace(split_part(body, E'\\n', 2), E'\\r', '')), '^[Cc]', ''), '0') AS core\n            FROM sms_messages\n            WHERE source = 'legacy'\n              AND customer_id IS NULL\n              AND btrim(replace(split_part(body, E'\\n', 2), E'\\r', '')) ~ '^[Cc][0-9]+$'\n        ) p\n        JOIN (\n            SELECT ltrim(regexp_replace(regexp_replace(code, '-X$', ''), '^[Cc]', ''), '0') AS core\n            FROM customers\n            WHERE code LIKE '%-X'\n        ) x ON x.core = p.core\n        JOIN customers c ON ltrim(regexp_replace(regexp_replace(c.code, '-X$', ''), '^[Cc]', ''), '0') = p.core\n        ORDER BY p.id,\n                 (c.code NOT LIKE '%-X' AND (c.created_at IS NULL OR c.created_at::date <= p.received_at::date)) DESC,\n                 c.code LIKE '%-X' DESC,\n                 c.id\n    ) pick\n    WHERE m.id = pick.id"));
        customers = Value.Of(customers.Number + Static("DB", "update", Value.Of("    UPDATE sms_messages m\n    SET customer_id = c.id\n    FROM customers c\n    WHERE m.source = 'legacy'\n      AND m.customer_id IS NULL\n      AND btrim(replace(split_part(m.body, E'\\n', 2), E'\\r', '')) ~ '^[Cc][0-9]+$'\n      AND upper(c.code) = upper(btrim(replace(split_part(m.body, E'\\n', 2), E'\\r', '')))")).Number);
        customers = Value.Of(customers.Number + Static("DB", "update", Value.Of("    UPDATE sms_messages m\n    SET customer_id = c.id\n    FROM (\n        SELECT id, ltrim(regexp_replace(btrim(replace(split_part(body, E'\\n', 2), E'\\r', '')), '^[Cc]', ''), '0') AS core\n        FROM sms_messages\n        WHERE source = 'legacy'\n          AND customer_id IS NULL\n          AND btrim(replace(split_part(body, E'\\n', 2), E'\\r', '')) ~ '^[Cc][0-9]+$'\n    ) p\n    JOIN customers c ON ltrim(regexp_replace(c.code, '^[Cc]', ''), '0') = p.core\n    WHERE m.id = p.id")).Number);
        salesmen = Static("DB", "update", Value.Of("    UPDATE sms_messages m\n    SET salesman_id = sp.salesman_id\n    FROM salesman_phones sp\n    WHERE m.source = 'legacy'\n      AND m.salesman_id IS NULL\n      AND sp.phone = m.sender_phone\n      AND sp.is_active"));
        trx = Static("DB", "update", Value.Of("    UPDATE sms_messages\n    SET trx_type = upper(btrim(replace(split_part(body, E'\\n', 1), E'\\r', '')))\n    WHERE source = 'legacy'\n      AND status = 'POSTED'\n      AND trx_type IS NULL\n      AND upper(btrim(replace(split_part(body, E'\\n', 1), E'\\r', ''))) IN ('S', 'AB')"));
        Info(Value.Text(Value.Of("Backfilled references: "), customers, Value.Of(" customers, "), salesmen, Value.Of(" salesmen, "), trx, Value.Of(" trx types")));
        return Value.Nil;
    }

}
