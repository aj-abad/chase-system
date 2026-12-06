using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.IO;
using System.Linq;
using System.Net;
using System.Net.NetworkInformation;
using System.Net.Sockets;
using System.Threading;

internal static class Launcher
{
    private const int SpaPort = 3000;
    private const int ApiPort = 8000;
    private const int ReverbPort = 8090;
    private static volatile bool stopping;

    private static int Main(string[] args)
    {
        try
        {
            var initialize = false;
            IPAddress address = null;
            for (var index = 0; index < args.Length; index++)
            {
                switch (args[index])
                {
                    case "--help":
                        Console.WriteLine("Chase.exe [--init] [--lan-ip <IPv4 address>]");
                        Console.WriteLine("  --init    Unpack and configure the app without starting it.");
                        return 0;
                    case "--init":
                        initialize = true;
                        break;
                    case "--lan-ip":
                        if (++index >= args.Length || !IPAddress.TryParse(args[index], out address)
                            || address.AddressFamily != AddressFamily.InterNetwork || address.Equals(IPAddress.Any))
                            throw new ArgumentException("--lan-ip requires a specific IPv4 address.");
                        break;
                    default:
                        throw new ArgumentException("Unknown option: " + args[index] + ". Run Chase.exe --help.");
                }
            }

            using (var spa = new RequiredPort(SpaPort, "Nuxt SPA"))
            using (var api = new RequiredPort(ApiPort, "Laravel API"))
            using (var reverb = new RequiredPort(ReverbPort, "Laravel Reverb"))
            {
                if (!initialize)
                {
                    var unavailable = new[] { spa, api, reverb }.Where(port => !port.Reserve()).ToArray();
                    if (unavailable.Length > 0)
                    {
                        Console.Error.WriteLine("Chase could not start. Unavailable TCP ports:");
                        foreach (var port in unavailable)
                            Console.Error.WriteLine("  {0} ({1}): {2}", port.Number, port.Name, port.Error);
                        return 2;
                    }
                }

                var data = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "Chase-data");
                Directory.CreateDirectory(data);
                using (File.Open(Path.Combine(data, "launcher.lock"), FileMode.OpenOrCreate, FileAccess.Write, FileShare.None))
                {
                    var install = Bundle.Install(data);
                    var server = Path.Combine(install, "server");
                    var client = Path.Combine(install, "client");
                    var host = (address ?? FindLanAddress()).ToString();
                    Bundle.Configure(server, host, SpaPort, ApiPort, ReverbPort);
                    if (initialize)
                    {
                        Console.WriteLine("Chase configuration: " + Path.Combine(server, ".env"));
                        return 0;
                    }
                    return Run(FindPhp(), host, server, client, spa, api, reverb);
                }
            }
        }
        catch (Exception error)
        {
            Console.Error.WriteLine("Chase: " + error.Message);
            return 1;
        }
    }

    private static IPAddress FindLanAddress()
    {
        var addresses =
            from adapter in NetworkInterface.GetAllNetworkInterfaces()
            where adapter.OperationalStatus == OperationalStatus.Up
               && adapter.NetworkInterfaceType != NetworkInterfaceType.Loopback
               && adapter.NetworkInterfaceType != NetworkInterfaceType.Tunnel
            let properties = adapter.GetIPProperties()
            let hasGateway = properties.GatewayAddresses.Any(entry =>
                entry.Address.AddressFamily == AddressFamily.InterNetwork && !entry.Address.Equals(IPAddress.Any))
            from entry in properties.UnicastAddresses
            let address = entry.Address
            where address.AddressFamily == AddressFamily.InterNetwork && !IPAddress.IsLoopback(address)
            let bytes = address.GetAddressBytes()
            orderby hasGateway descending, (bytes[0] == 169 && bytes[1] == 254)
            select address;
        return addresses.FirstOrDefault() ?? IPAddress.Loopback;
    }

    private static string FindPhp()
    {
        var path = Environment.GetEnvironmentVariable("PATH") ?? "";
        foreach (var directory in path.Split(Path.PathSeparator))
        {
            if (string.IsNullOrWhiteSpace(directory))
                continue;
            var executable = Path.Combine(directory.Trim().Trim('"'), "php.exe");
            if (Path.IsPathRooted(executable) && File.Exists(executable))
                return executable;
        }
        throw new InvalidOperationException("php.exe was not found on PATH. Install PHP 8.4 or 8.5 and add its folder to PATH.");
    }

    private static int Run(string php, string host, string server, string client,
        RequiredPort spa, RequiredPort api, RequiredPort reverb)
    {
        ConsoleCancelEventHandler cancel = (sender, args) =>
        {
            args.Cancel = true;
            stopping = true;
        };
        Console.CancelKeyPress += cancel;
        var processes = new Dictionary<string, Process>();
        try
        {
            using (var job = new WindowsJob())
            {
                RunSetup(job, php, server, "-r \"if (!extension_loaded('pdo_pgsql')) { fwrite(STDERR, 'Enable the PHP pdo_pgsql extension.' . PHP_EOL); exit(1); } require 'vendor/autoload.php';\"",
                    "PHP requirements");
                RunSetup(job, php, server, "artisan config:clear --no-interaction", "Laravel configuration");

                Start(job, php, Path.Combine(server, "public"),
                    "-S 0.0.0.0:" + ApiPort + " ..\\vendor\\laravel\\framework\\src\\Illuminate\\Foundation\\resources\\server.php",
                    api.Name, processes, api);
                Start(job, php, server, "artisan reverb:start --host=0.0.0.0 --port=" + ReverbPort + " --no-interaction",
                    reverb.Name, processes, reverb);
                Start(job, php, client, "-S 0.0.0.0:" + SpaPort + " ..\\spa-router.php", spa.Name, processes, spa);
                Start(job, php, server, "artisan queue:work --tries=1 --timeout=0 --no-interaction",
                    "Laravel queue", processes);
                Start(job, php, server, "artisan schedule:work --no-interaction", "Laravel scheduler", processes);

                Console.WriteLine("Chase is listening at http://{0}:{1}. Press Ctrl+C to stop.", host, SpaPort);
                while (!stopping)
                {
                    VerifyRunning(processes);
                    Thread.Sleep(200);
                }
            }
        }
        catch (OperationCanceledException)
        {
            return 0;
        }
        finally
        {
            Console.CancelKeyPress -= cancel;
            foreach (var process in processes.Values)
                process.Dispose();
        }
        return 0;
    }

    private static void RunSetup(WindowsJob job, string php, string directory, string arguments, string name)
    {
        if (stopping)
            throw new OperationCanceledException();
        using (var process = job.Start(PhpCommand(php, directory, arguments)))
        {
            while (!process.WaitForExit(100))
            {
                if (stopping)
                    throw new OperationCanceledException();
            }
            if (process.ExitCode != 0 && !stopping)
                throw new InvalidOperationException(name + " failed (exit " + process.ExitCode + ").");
        }
    }

    private static void Start(WindowsJob job, string php, string directory, string arguments, string name,
        Dictionary<string, Process> processes, RequiredPort port = null)
    {
        if (stopping)
            throw new OperationCanceledException();
        if (port != null)
            port.Dispose();
        processes.Add(name, job.Start(PhpCommand(php, directory, arguments)));
        if (port == null)
            return;

        var wait = Stopwatch.StartNew();
        while (wait.Elapsed < TimeSpan.FromSeconds(10))
        {
            if (stopping)
                throw new OperationCanceledException();
            VerifyRunning(processes);
            using (var connection = new TcpClient(AddressFamily.InterNetwork))
            {
                try
                {
                    if (connection.ConnectAsync(IPAddress.Loopback, port.Number).Wait(150))
                    {
                        VerifyRunning(processes);
                        return;
                    }
                }
                catch (AggregateException error)
                {
                    if (!(error.GetBaseException() is SocketException))
                        throw;
                }
            }
            Thread.Sleep(50);
        }
        throw new InvalidOperationException(name + " did not listen on TCP " + port.Number + ".");
    }

    private static void VerifyRunning(Dictionary<string, Process> processes)
    {
        if (stopping)
            throw new OperationCanceledException();
        foreach (var entry in processes)
        {
            if (entry.Value.HasExited)
                throw new InvalidOperationException(entry.Key + " stopped (exit " + entry.Value.ExitCode + ").");
        }
    }

    private static ProcessStartInfo PhpCommand(string php, string directory, string arguments)
    {
        var command = new ProcessStartInfo(php, arguments)
        {
            WorkingDirectory = directory,
            UseShellExecute = false
        };
        foreach (var variable in new[] { "APP_ENV", "APP_CONFIG_CACHE", "APP_URL", "PHP_CLI_SERVER_WORKERS",
            "SANCTUM_STATEFUL_DOMAINS", "CORS_ALLOWED_ORIGINS", "SESSION_DOMAIN", "SESSION_SECURE_COOKIE",
            "REVERB_HOST", "REVERB_PORT", "REVERB_SCHEME", "REVERB_SERVER_HOST", "REVERB_SERVER_PORT" })
            command.EnvironmentVariables.Remove(variable);
        return command;
    }

    private sealed class RequiredPort : IDisposable
    {
        public readonly int Number;
        public readonly string Name;
        public SocketError Error { get; private set; }
        private TcpListener listener;

        public RequiredPort(int number, string name)
        {
            Number = number;
            Name = name;
        }

        public bool Reserve()
        {
            listener = new TcpListener(IPAddress.Any, Number);
            try
            {
                listener.ExclusiveAddressUse = true;
                listener.Start();
                return true;
            }
            catch (SocketException error)
            {
                Error = error.SocketErrorCode;
                Dispose();
                return false;
            }
        }

        public void Dispose()
        {
            if (listener == null)
                return;
            listener.Stop();
            listener = null;
        }
    }
}
