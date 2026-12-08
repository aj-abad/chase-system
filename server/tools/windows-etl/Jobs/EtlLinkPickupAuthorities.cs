namespace Chase.Etl;

internal sealed class EtlLinkPickupAuthorities(JobContext context) : Job(context)
{
    protected override Value Handle()
    {
        Value ambiguous = Value.Nil;
        Value linked = Value.Nil;
        Value reset = Value.Nil;
        Value unlinked = Value.Nil;
        Value viaApus = Value.Nil;
        Value viaRefNo = Value.Nil;
        reset = Static("DB", "update", Value.Of("UPDATE credit_memos SET pickup_authority_id = NULL WHERE pickup_authority_id IS NOT NULL"));
        Info(Value.Text(Value.Of("Reset existing links: "), reset));
        viaApus = Static("DB", "update", Value.Of("    UPDATE credit_memos cm\n    SET pickup_authority_id = pa.id\n    FROM pickup_authorities pa\n    WHERE cm.pickup_authority_id IS NULL\n      AND cm.ref_no ~ '^APUS#0*\\d+$'\n      AND pa.id = regexp_replace(cm.ref_no, '^APUS#0*', '')::bigint"));
        Info(Value.Text(Value.Of("Linked via APUS# reference: "), viaApus));
        viaRefNo = Static("DB", "update", Value.Of("    UPDATE credit_memos cm\n    SET pickup_authority_id = sub.pa_id\n    FROM (\n        SELECT pa.ref_no::bigint AS cm_legacy, min(pa.id) AS pa_id\n        FROM pickup_authorities pa\n        WHERE pa.ref_no ~ '^\\d+$'\n        GROUP BY pa.ref_no::bigint\n        HAVING count(*) = 1\n    ) sub\n    WHERE cm.pickup_authority_id IS NULL\n      AND cm.id = sub.cm_legacy"));
        Info(Value.Text(Value.Of("Linked via PA.ref_no (unambiguous): "), viaRefNo));
        ambiguous = Static("DB", "selectOne", Value.Of("    SELECT count(*) AS n FROM (\n        SELECT pa.ref_no::bigint\n        FROM pickup_authorities pa\n        WHERE pa.ref_no ~ '^\\d+$'\n        GROUP BY pa.ref_no::bigint\n        HAVING count(*) > 1\n    ) t"))["n"];
        if (Value.Of(ambiguous.Number > Value.Of(0).Number).Truthy)
        {
            Warn(Value.Text(Value.Of("Skipped "), ambiguous, Value.Of(" ambiguous CM doc number(s) named by multiple pickup authorities.")));
        }
        linked = Member(Member(Static("DB", "table", Value.Of("credit_memos")), "whereNotNull", Value.Of("pickup_authority_id")), "count");
        unlinked = Member(Member(Static("DB", "table", Value.Of("credit_memos")), "whereNull", Value.Of("pickup_authority_id")), "count");
        Info(Value.Text(Value.Of("Total credit memos linked: "), linked, Value.Of(" | still unlinked: "), unlinked));
        return Value.Of(0);
    }

}
