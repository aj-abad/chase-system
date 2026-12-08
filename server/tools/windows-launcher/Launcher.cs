using System;
using System.Collections.Generic;
using System.ComponentModel;
using System.Diagnostics;
using System.IO;
using System.Linq;
using System.Net;
using System.Net.NetworkInformation;
using System.Net.Sockets;
using System.Runtime.InteropServices;
using System.Threading;
using System.Windows.Forms;

internal static class Launcher
{
    private const int SpaPort = 3000;
    private const int ApiPort = 8000;
    private const int ReverbPort = 8090;
    internal const int Updating = -1;

    [STAThread]
    private static int Main(string[] args)
    {
        var interactive = false;
        // The Framework compiler targets legacy path handling by default.
        AppContext.SetSwitch("Switch.System.IO.UseLegacyPathHandling", false);
        AppContext.SetSwitch("Switch.System.IO.BlockLongPaths", false);
        try
        {
            if (args.Length > 0 && args[0] == "--apply-update")
                return ReleaseUpdate.Apply(args);

            var options = new LauncherOptions();
            for (var index = 0; index < args.Length; index++)
            {
                switch (args[index])
                {
                    case "--help":
                        Console.WriteLine("Chase.exe [--init] [--headless] [--no-update] [--lan-ip <IPv4 address>]");
                        Console.WriteLine("  --init    Unpack and configure the app without starting it.");
                        Console.WriteLine("  --headless    Start the services and backups in the console.");
                        Console.WriteLine("  --no-update    Start the installed release without checking GitHub.");
                        return 0;
                    case "--init":
                        options.Initialize = true;
                        break;
                    case "--headless":
                        options.Headless = true;
                        break;
                    case "--no-update":
                        options.SkipUpdate = true;
                        break;
                    case "--lan-ip":
                        if (++index >= args.Length || !IPAddress.TryParse(args[index], out options.Address)
                            || options.Address.AddressFamily != AddressFamily.InterNetwork || options.Address.Equals(IPAddress.Any))
                            throw new ArgumentException("--lan-ip requires a specific IPv4 address.");
                        break;
                    default:
                        throw new ArgumentException("Unknown option: " + args[index] + ". Run Chase.exe --help.");
                }
            }

            var installation = AppDomain.CurrentDomain.BaseDirectory;
            var data = Path.Combine(installation, "Chase-data");
            if (options.Headless || options.Initialize)
            {
                using (var cancellation = new CancellationTokenSource())
                {
                    ConsoleCancelEventHandler cancel = (sender, eventArgs) =>
                    {
                        eventArgs.Cancel = true;
                        cancellation.Cancel();
                    };
                    Console.CancelKeyPress += cancel;
                    try
                    {
                        var backups = options.Initialize ? null : new BackupManager(installation, data);
                        var result = Launch(options, data, backups, null, cancellation.Token);
                        return result == Updating ? 0 : result;
                    }
                    catch (OperationCanceledException)
                    {
                        return 0;
                    }
                    finally
                    {
                        Console.CancelKeyPress -= cancel;
                    }
                }
            }

            interactive = true;
            HideStandaloneConsole();
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            using (var window = new LauncherForm(options, data, new BackupManager(installation, data)))
            {
                Application.Run(window);
                return window.ExitCode;
            }
        }
        catch (Exception error)
        {
            Console.Error.WriteLine("Chase: " + error.Message);
            if (interactive)
                MessageBox.Show(error.Message, "Chase", MessageBoxButtons.OK, MessageBoxIcon.Error);
            return 1;
        }
    }

    internal static int Launch(LauncherOptions options, string data, BackupManager backups,
        Action<string, string> report, CancellationToken token)
    {
        using (var spa = new RequiredPort(SpaPort, "Nuxt app"))
        using (var api = new RequiredPort(ApiPort, "Chase API"))
        using (var reverb = new RequiredPort(ReverbPort, "Reverb"))
        {
            if (!options.Initialize)
            {
                var unavailable = new[] { spa, api, reverb }.Where(port => !port.Reserve()).ToArray();
                if (unavailable.Length != 0)
                {
                    var details = unavailable.Select(port => port.Number + " (" + port.Name + ") · " + port.Error);
                    var error = "Chase could not start. Unavailable TCP ports." + Environment.NewLine +
                        string.Join(Environment.NewLine, details);
                    if (report != null)
                        report(error, null);
                    Console.Error.WriteLine(error);
                    return 2;
                }
            }

            using (Bundle.LockInstallation(data))
            {
                token.ThrowIfCancellationRequested();
                ReleaseUpdate.CleanCompletedUpdate(data);
                if (!options.Initialize && !options.SkipUpdate &&
                    ReleaseUpdate.TryStart(data, options.Address == null ? null : options.Address.ToString(), options.Headless))
                    return Updating;

                var install = Bundle.Install(data);
                var server = Path.Combine(install, "server");
                var client = Path.Combine(install, "client");
                var host = (options.Address ?? FindLanAddress()).ToString();
                Bundle.InitializeStorage(data);
                Bundle.Configure(data, server, host, SpaPort, ApiPort, ReverbPort);
                if (options.Initialize)
                {
                    Console.WriteLine("Chase configuration: " + Path.Combine(data, ".env"));
                    return 0;
                }
                return Run(RuntimeProcess.FindPhp(), host, server, client, spa, api, reverb, backups, report, token);
            }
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

    private static int Run(string php, string host, string server, string client,
        RequiredPort spa, RequiredPort api, RequiredPort reverb, BackupManager backups,
        Action<string, string> report, CancellationToken token)
    {
        var processes = new Dictionary<string, Process>();
        try
        {
            using (var job = new WindowsJob())
            {
                if (report != null)
                    report("Preparing Chase…", null);
                RunSetup(job, php, server, "-r \"if (!extension_loaded('pdo_pgsql')) { fwrite(STDERR, 'Enable the PHP pdo_pgsql extension.' . PHP_EOL); exit(1); } require 'vendor/autoload.php';\"",
                    "PHP requirements", token);
                RunSetup(job, php, server, "artisan config:clear --no-interaction", "Laravel configuration", token);
                var configuration = LauncherConfiguration.Read(job, php, server, token);
                backups.InitializeSettings(configuration);
                if (report != null)
                    report("Checking the database schema…", null);
                DatabaseUpgrade.Run(job, php, server, configuration.Database, backups, token);

                Start(job, php, Path.Combine(server, "public"),
                    "-S 0.0.0.0:" + ApiPort + " ..\\vendor\\laravel\\framework\\src\\Illuminate\\Foundation\\resources\\server.php",
                    api.Name, processes, token, api);
                Start(job, php, server, "artisan reverb:start --host=0.0.0.0 --port=" + ReverbPort + " --no-interaction",
                    reverb.Name, processes, token, reverb);
                Start(job, php, client, "-S 0.0.0.0:" + SpaPort + " ..\\spa-router.php", spa.Name, processes, token, spa);
                Start(job, php, server, "artisan queue:work --tries=1 --timeout=0 --no-interaction",
                    "Laravel queue", processes, token);

                var url = "http://" + host + ":" + SpaPort;
                Console.WriteLine("Chase is listening at " + url + ". Press Ctrl+C to stop.");
                if (report != null)
                    report("Chase is running", url);
                using (var schedule = new BackupSchedule(backups, configuration.Database, token))
                {
                    do
                    {
                        VerifyRunning(processes, token);
                        schedule.Tick();
                    } while (!token.WaitHandle.WaitOne(200));
                }
            }
        }
        finally
        {
            foreach (var process in processes.Values)
                process.Dispose();
        }
        return 0;
    }

    private static void RunSetup(WindowsJob job, string php, string directory, string arguments, string name,
        CancellationToken token)
    {
        token.ThrowIfCancellationRequested();
        using (var process = job.Start(RuntimeProcess.PhpCommand(php, directory, arguments)))
        {
            RuntimeProcess.Wait(process, token);
            if (process.ExitCode != 0)
                throw new InvalidOperationException(name + " failed (exit " + process.ExitCode + ").");
        }
    }

    private static void Start(WindowsJob job, string php, string directory, string arguments, string name,
        Dictionary<string, Process> processes, CancellationToken token, RequiredPort port = null)
    {
        token.ThrowIfCancellationRequested();
        if (port != null)
            port.Dispose();
        processes.Add(name, job.Start(RuntimeProcess.PhpCommand(php, directory, arguments)));
        if (port == null)
            return;

        var wait = Stopwatch.StartNew();
        while (wait.Elapsed < TimeSpan.FromSeconds(10))
        {
            VerifyRunning(processes, token);
            using (var connection = new TcpClient(AddressFamily.InterNetwork))
            {
                try
                {
                    if (connection.ConnectAsync(IPAddress.Loopback, port.Number).Wait(150))
                    {
                        VerifyRunning(processes, token);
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

    private static void VerifyRunning(Dictionary<string, Process> processes, CancellationToken token)
    {
        token.ThrowIfCancellationRequested();
        foreach (var entry in processes)
        {
            if (entry.Value.HasExited)
                throw new InvalidOperationException(entry.Key + " stopped (exit " + entry.Value.ExitCode + ").");
        }
    }

    private static void HideStandaloneConsole()
    {
        var console = GetConsoleWindow();
        if (console != IntPtr.Zero && GetConsoleProcessList(new uint[1], 1) == 1)
            ShowWindow(console, 0);
    }

    [DllImport("kernel32.dll")]
    private static extern IntPtr GetConsoleWindow();

    [DllImport("kernel32.dll")]
    private static extern uint GetConsoleProcessList([Out] uint[] processes, uint count);

    [DllImport("user32.dll")]
    private static extern bool ShowWindow(IntPtr window, int command);

    private sealed class RequiredPort : IDisposable
    {
        public readonly int Number;
        public readonly string Name;
        public SocketError Error { get; private set; }
        private Socket reservation;

        public RequiredPort(int number, string name)
        {
            Number = number;
            Name = name;
        }

        public bool Reserve()
        {
            reservation = new Socket(AddressFamily.InterNetwork, SocketType.Stream, ProtocolType.Tcp);
            try
            {
                // Keep the reservation in the launcher when PHP processes start.
                if (!SetHandleInformation(reservation.Handle, 1, 0)) // HANDLE_FLAG_INHERIT
                    throw new Win32Exception();
                reservation.ExclusiveAddressUse = true;
                reservation.Bind(new IPEndPoint(IPAddress.Any, Number));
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
            if (reservation == null)
                return;
            reservation.Dispose();
            reservation = null;
        }

        [DllImport("kernel32.dll", SetLastError = true)]
        private static extern bool SetHandleInformation(IntPtr handle, uint mask, uint flags);
    }
}

internal sealed class LauncherOptions
{
    public bool Initialize;
    public bool Headless;
    public bool SkipUpdate;
    public IPAddress Address;
}
