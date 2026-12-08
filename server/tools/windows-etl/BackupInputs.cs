namespace Chase.Etl;

internal enum BackupRole { Rms, Payables, CreditNotes }

internal sealed record BackupInputs(string RmsPath, string PayablesPath, string CreditNotesPath)
{
    public BackupInput[] Files =>
    [
        BackupInput.From(BackupRole.Rms, "RMS", RmsPath),
        BackupInput.From(BackupRole.Payables, "Payables", PayablesPath),
        BackupInput.From(BackupRole.CreditNotes, "Credit Notes", CreditNotesPath)
    ];
}

internal sealed record BackupInput(BackupRole Role, string Label, string Path)
{
    public string FileName => System.IO.Path.GetFileName(Path);

    public static BackupInput From(BackupRole role, string label, string path)
    {
        var trimmed = path.Trim().Trim('"');
        if (trimmed.Length == 0)
            throw new ArgumentException($"Select the {label} SQL Server backup.");
        var fullPath = System.IO.Path.GetFullPath(trimmed);
        if (!System.IO.Path.GetExtension(fullPath).Equals(".bak", StringComparison.OrdinalIgnoreCase) || !File.Exists(fullPath))
            throw new IOException($"Select an existing .bak file for {label}.");
        return new BackupInput(role, label, fullPath);
    }
}

internal sealed record BackupSet(BackupInput Input, int Position, string Database, string Identifier, DateTime Finished);

internal sealed record RestoreFile(string LogicalName, string PhysicalPath, long Bytes);

internal sealed record RestorePlan(BackupSet Set, string Name, RestoreFile[] Files);
