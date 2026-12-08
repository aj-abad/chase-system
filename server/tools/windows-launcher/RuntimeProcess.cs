using System;
using System.Diagnostics;
using System.IO;
using System.Text;
using System.Threading;

internal static class RuntimeProcess
{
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

    public static ProcessStartInfo PhpCommand(string php, string directory, string arguments)
    {
        var command = new ProcessStartInfo(php, arguments)
        {
            WorkingDirectory = directory,
            UseShellExecute = false
        };
        foreach (var variable in new[] { "APP_ENV", "APP_CONFIG_CACHE", "APP_URL", "PHP_CLI_SERVER_WORKERS",
            "SANCTUM_STATEFUL_DOMAINS", "CORS_ALLOWED_ORIGINS", "SESSION_DOMAIN", "SESSION_SECURE_COOKIE",
            "REVERB_HOST", "REVERB_PORT", "REVERB_SCHEME", "REVERB_SERVER_HOST", "REVERB_SERVER_PORT",
            "CHASE_GITHUB_TOKEN", "CHASE_UPDATE_CLEANUP" })
            command.EnvironmentVariables.Remove(variable);
        return command;
    }

    public static void Wait(Process process, CancellationToken token)
    {
        token.ThrowIfCancellationRequested();
        while (!process.WaitForExit(100))
            token.ThrowIfCancellationRequested();
        token.ThrowIfCancellationRequested();
    }

    public static ProcessResult Capture(WindowsJob job, ProcessStartInfo command, CancellationToken token)
    {
        token.ThrowIfCancellationRequested();
        command.RedirectStandardOutput = true;
        command.RedirectStandardError = true;
        command.CreateNoWindow = true;
        using (var process = job.Start(command))
        {
            var output = process.StandardOutput.ReadToEndAsync();
            var error = process.StandardError.ReadToEndAsync();
            Wait(process, token);
            return new ProcessResult(process.ExitCode, output.GetAwaiter().GetResult(), error.GetAwaiter().GetResult());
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
