using System;
using System.Diagnostics;
using System.IO;
using System.Text;
using System.Threading;
using Microsoft.Win32.SafeHandles;

internal static class RuntimeProcess
{
    internal static readonly string[] PostgresVariables =
    {
        "DB_CONNECTION", "DB_URL", "DB_HOST", "DB_PORT", "DB_DATABASE", "DB_USERNAME", "DB_PASSWORD",
        "DB_CHARSET", "DB_SSLMODE", "DB_SSLROOTCERT", "DB_SSLCERT", "DB_SSLKEY"
    };

    public static string FindPhp()
    {
        var php = FindExecutable("php.exe");
        if (php == null)
            throw new InvalidOperationException("php.exe was not found on PATH. Add PHP 8.4 or 8.5 to PATH.");
        return php;
    }

    public static string FindExecutable(string filename)
    {
        var path = Environment.GetEnvironmentVariable("PATH") ?? "";
        foreach (var directory in path.Split(Path.PathSeparator))
        {
            if (string.IsNullOrWhiteSpace(directory))
                continue;
            var executable = Path.Combine(directory.Trim().Trim('"'), filename);
            if (Path.IsPathRooted(executable) && File.Exists(executable))
                return executable;
        }
        return null;
    }

    public static ProcessStartInfo PhpCommand(string php, string directory, string arguments, RuntimeConfiguration configuration = null)
    {
        var command = new ProcessStartInfo(php, arguments)
        {
            WorkingDirectory = directory,
            UseShellExecute = false,
            CreateNoWindow = true
        };
        foreach (var variable in new[] { "APP_ENV", "APP_CONFIG_CACHE", "APP_URL", "PHP_CLI_SERVER_WORKERS",
            "SANCTUM_STATEFUL_DOMAINS", "CORS_ALLOWED_ORIGINS", "SESSION_DOMAIN", "SESSION_SECURE_COOKIE",
            "REVERB_HOST", "REVERB_PORT", "REVERB_SCHEME", "REVERB_SERVER_HOST", "REVERB_SERVER_PORT",
            "APP_KEY", "APP_PREVIOUS_KEYS", "REVERB_APP_SECRET", "SMS_SOURCE_DB", "SMS_SOURCE_NAME",
            "BACKUP_INTERVAL_SECONDS", "BACKUP_MAX_AUTO", "BACKUP_PG_DUMP_BIN",
            "PGHOSTADDR", "PGSERVICE", "PGSERVICEFILE", "PGPASSWORD",
            "CHASE_WINDOWS_RUNTIME", "CHASE_GITHUB_TOKEN", "CHASE_UPDATE_CLEANUP" })
            command.EnvironmentVariables.Remove(variable);
        foreach (var variable in PostgresVariables)
            command.EnvironmentVariables.Remove(variable);
        if (configuration != null)
            configuration.Apply(command.EnvironmentVariables);
        return command;
    }

    public static void Wait(Process process, CancellationToken token, Action reportProgress = null)
    {
        token.ThrowIfCancellationRequested();
        using (var exited = new ProcessExitHandle(process))
        {
            var handles = new[] { exited, token.WaitHandle };
            var interval = reportProgress == null ? Timeout.Infinite : 1000;
            while (WaitHandle.WaitAny(handles, interval) == WaitHandle.WaitTimeout)
            {
                token.ThrowIfCancellationRequested();
                reportProgress();
            }
        }
        token.ThrowIfCancellationRequested();
    }

    private sealed class ProcessExitHandle : WaitHandle
    {
        public ProcessExitHandle(Process process)
        {
            SafeWaitHandle = new SafeWaitHandle(process.Handle, false);
        }
    }

    public static ProcessResult Capture(WindowsJob job, ProcessStartInfo command, CancellationToken token,
        Action reportProgress = null)
    {
        token.ThrowIfCancellationRequested();
        command.RedirectStandardOutput = true;
        command.RedirectStandardError = true;
        command.CreateNoWindow = true;
        using (var process = job.Start(command))
        {
            var output = process.StandardOutput.ReadToEndAsync();
            var error = process.StandardError.ReadToEndAsync();
            Wait(process, token, reportProgress);
            return new ProcessResult(process.ExitCode, output.GetAwaiter().GetResult(), error.GetAwaiter().GetResult());
        }
    }

    public static Process StartWithOutput(WindowsJob job, ProcessStartInfo command)
    {
        command.RedirectStandardOutput = true;
        command.RedirectStandardError = true;
        command.CreateNoWindow = true;
        var process = job.Start(command);
        try
        {
            process.OutputDataReceived += (sender, args) => { if (args.Data != null) Console.WriteLine(args.Data); };
            process.ErrorDataReceived += (sender, args) => { if (args.Data != null) Console.Error.WriteLine(args.Data); };
            process.BeginOutputReadLine();
            process.BeginErrorReadLine();
            return process;
        }
        catch
        {
            process.Dispose();
            throw;
        }
    }

    public static string Quote(string argument)
    {
        var quoted = new StringBuilder("\"");
        var slashes = 0;
        foreach (var character in argument)
        {
            if (character == '\\')
            {
                slashes++;
                continue;
            }

            quoted.Append('\\', character == '"' ? slashes * 2 + 1 : slashes);
            quoted.Append(character);
            slashes = 0;
        }
        return quoted.Append('\\', slashes * 2).Append('"').ToString();
    }
}

internal sealed class ProcessResult
{
    public readonly int ExitCode;
    public readonly string Output;
    public readonly string Error;

    public ProcessResult(int exitCode, string output, string error)
    {
        ExitCode = exitCode;
        Output = output;
        Error = error;
    }
}
