using System;
using System.Threading;

internal static class DatabaseUpgrade
{
    public static void Run(WindowsJob job, string php, string server, RuntimeConfiguration configuration,
        BackupManager backups, CancellationToken token)
    {
        var database = configuration.Database;
        var command = RuntimeProcess.PhpCommand(php, server,
            "artisan chase:upgrade-schema --launcher --no-interaction --no-ansi", configuration);
        command.RedirectStandardInput = true;
        command.RedirectStandardOutput = true;
        command.RedirectStandardError = true;
        command.CreateNoWindow = true;
        using (var process = job.Start(command))
        {
            var errors = process.StandardError.ReadToEndAsync();
            var lastLine = "";
            var confirmed = false;
            while (true)
            {
                var nextLine = process.StandardOutput.ReadLineAsync();
                while (!nextLine.Wait(100))
                    token.ThrowIfCancellationRequested();
                token.ThrowIfCancellationRequested();
                var line = nextLine.Result;
                if (line == null)
                    break;

                if (line == "CHASE_UPGRADE_READY" && !confirmed)
                {
                    backups.ShowStatus("Creating the pre-upgrade backup…", true);
                    try
                    {
                        var name = backups.Archives.Create("upgrade", database, backups.Settings, token);
                        backups.ShowStatus("Saved " + name, false);
                    }
                    catch (Exception error)
                    {
                        backups.ShowStatus("Pre-upgrade backup stopped. " + error.Message, false);
                        throw;
                    }
                    token.ThrowIfCancellationRequested();
                    process.StandardInput.WriteLine("continue");
                    process.StandardInput.Close();
                    confirmed = true;
                }
                else if (!string.IsNullOrWhiteSpace(line))
                {
                    lastLine = database.Redact(line.Trim());
                    Console.WriteLine(lastLine);
                }
            }

            RuntimeProcess.Wait(process, token);
            var details = database.Redact(errors.GetAwaiter().GetResult().Trim());
            if (details.Length != 0)
                Console.Error.WriteLine(details);
            if (process.ExitCode != 0)
                throw new InvalidOperationException("The database upgrade failed. " +
                    (details.Length == 0 ? lastLine : details));
        }
    }
}
