namespace Chase.Etl;

internal sealed class EtlDepositoryAccounts(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("DEPOACCT");
    }

    protected override Value Model()
    {
        return Value.Of("depository_accounts");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("id"), row["CODE"]),
            (Value.Of("bank"), TrimOrNull(row["BANK"])),
            (Value.Of("account_number"), TrimOrNull(row["ACCTNO"])),
            (Value.Of("account_name"), TrimOrNull(row["ACCTNAME"])),
            (Value.Of("created_at"), Fn("now")),
            (Value.Of("updated_at"), Fn("now")));
    }

}
