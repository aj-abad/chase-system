using System;
using System.Threading;

internal static class DatabaseProbe
{
    public static void Check(string php, string server, DatabaseTarget database, CancellationToken token)
    {
        database.Validate();
        var command = RuntimeProcess.PhpCommand(php, server, "launcher-probe.php");
        RuntimeConfiguration.ApplyDatabase(command.EnvironmentVariables, database);
        command.EnvironmentVariables["PGCONNECT_TIMEOUT"] = "2";

        ProcessResult result;
        using (var job = new WindowsJob())
        using (var deadline = CancellationTokenSource.CreateLinkedTokenSource(token))
        {
            deadline.CancelAfter(TimeSpan.FromSeconds(2));
            try { result = RuntimeProcess.Capture(job, command, deadline.Token); }
            catch (OperationCanceledException)
            {
                token.ThrowIfCancellationRequested();
                throw new DatabaseConnectionException("PostgreSQL did not respond within two seconds.");
            }
        }
        switch (result.ExitCode)
        {
            case 0: return;
            case 2: throw new DatabaseConnectionException("Chase RMS could not connect to the PostgreSQL database.");
            case 3: throw new DatabaseConnectionException("PostgreSQL rejected the login.");
            default: throw new InvalidOperationException("Chase RMS could not test PostgreSQL. Check the PHP installation and its pdo_pgsql extension.");
        }
    }
}

internal sealed class DatabaseConnectionException : InvalidOperationException
{
    public DatabaseConnectionException(string message) : base(message) { }
}

internal sealed class DatabaseSetupRequiredException : InvalidOperationException
{
    public DatabaseSetupRequiredException()
        : base("Set up PostgreSQL in the Chase RMS launcher. For a headless start, you can also provide an explicit DB_* connection.") { }
}
