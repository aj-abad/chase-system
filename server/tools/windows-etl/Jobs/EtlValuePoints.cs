namespace Chase.Etl;

internal sealed class EtlValuePoints(JobContext context) : Job(context)
{
    protected override Value Handle()
    {
        ValidateSource(DatabaseContext);
        Info(Value.Of("No legacy value-point records to import."));
        return Value.Of(0);
    }

    public static void ValidateSource(JobContext database)
    {
        // The legacy worker is a scaffold. Stop before reset if these unmapped tables contain records.
        foreach (var table in new[] { "VPTS1", "VPTS2" })
            if (database.SourceExists(table)
                && database.Scalar("SELECT TOP (1) 1 FROM " + JobContext.QuoteSourcePath(table), legacy: true).Truthy)
                throw new InvalidOperationException($"Legacy table {table} contains value-point records. Chase has no field mapping for this table.");
    }
}
