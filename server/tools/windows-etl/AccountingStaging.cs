namespace Chase.Etl;

internal sealed record AccountingSource(BackupRole Role, string Label, string Schema, IReadOnlyDictionary<string, string[]> Tables)
{
    public static AccountingSource[] All =>
    [
        new(BackupRole.Payables, "Payables", "acc", PayablesTables),
        new(BackupRole.CreditNotes, "Credit Notes", "ar", CreditNotesTables)
    ];

    private static readonly Dictionary<string, string[]> PayablesTables = new(StringComparer.OrdinalIgnoreCase)
    {
        ["bank"] = ["bank_name"],
        ["chart"] = ["account_id"],
        ["company"] = ["company_id"],
        ["deduction"] = ["deduction_name"],
        ["delivery_entry"] = ["entry_id"],
        ["delivery_info"] = ["info_id"],
        ["invoice"] = ["invoice_id"],
        ["invoice_term"] = ["term_code"],
        ["journal"] = ["journal_no"],
        ["journal_many"] = ["journal_no", "account_id", "dummy"],
        ["nature"] = ["nature_id"],
        ["pay_to"] = ["pay_to"],
        ["vendor"] = ["vendor_id"],
        ["vouch_account"] = ["entry_id", "voucher_no"],
        ["vouch_adjust"] = ["entry_id", "voucher_no"],
        ["vouch_deduct"] = ["entry_id", "voucher_no"],
        ["voucher"] = ["voucher_no"]
    };

    private static readonly Dictionary<string, string[]> CreditNotesTables = new(StringComparer.OrdinalIgnoreCase)
    {
        ["credit_detail"] = ["credit_detail_id", "credit_note_id"],
        ["credit_note"] = ["credit_note_id"],
        ["customer"] = ["customer_id"],
        ["location"] = ["location_id"],
        ["principal"] = ["principal_code"],
        ["program"] = ["program_code"],
        ["site"] = ["site_code"]
    };
}

internal sealed class AccountingStaging
{
    private readonly string schema = "chase_etl_" + Guid.NewGuid().ToString("N");

    public string RoutedTable(string table) =>
        table.StartsWith("acc.", StringComparison.Ordinal) || table.StartsWith("ar.", StringComparison.Ordinal)
            ? schema + "." + table.Replace('.', '_') : table;

    public void Create(JobContext database) => database.Execute("CREATE SCHEMA " + JobContext.Quote(schema));
    public void Drop(JobContext database) => database.Execute("DROP SCHEMA IF EXISTS " + JobContext.Quote(schema) + " CASCADE");
}
