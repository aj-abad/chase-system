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
    internal const string ProductName = "Chase RMS";
    internal const string ExecutableName = "ChaseRMS.exe";
    internal const int SpaPort = 3000;
    internal const int ApiPort = 8000;
    internal const int ReverbPort = 8090;
    internal const int Updating = -1;

    [STAThread]
    private static int Main(string[] args)
    {
        var commandLine = args.Any(arg => arg == "--headless" || arg == "--init" || arg == "--help");
        var interactive = !commandLine && (args.Length == 0 || args[0] != "--apply-update");
        var consoleAttached = commandLine && (GetConsoleWindow() != IntPtr.Zero || AttachConsole(uint.MaxValue));
        if (!commandLine)
        {
            Console.SetOut(TextWriter.Null);
            Console.SetError(TextWriter.Null);
        }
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
                        Console.WriteLine(ExecutableName + " [--init] [--headless] [--no-update] [--lan-ip <IPv4 address>]");
                        Console.WriteLine("  --init    Unpack the app without starting it.");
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
                        throw new ArgumentException("Unknown option: " + args[index] + ". Run " + ExecutableName + " --help.");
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
                    if (consoleAttached)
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
                        if (consoleAttached)
                            Console.CancelKeyPress -= cancel;
                    }
                }
            }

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
            Console.Error.WriteLine(ProductName + ": " + error.Message);
            if (interactive)
                MessageBox.Show(error.Message, ProductName, MessageBoxButtons.OK, MessageBoxIcon.Error);
            return 1;
        }
    }

    internal static int Launch(LauncherOptions options, string data, BackupManager backups,
        Action<string, string> report, CancellationToken token)
    {
        using (var spa = new RequiredPort(SpaPort, "Nuxt app"))
        using (var api = new RequiredPort(ApiPort, "Chase RMS API"))
        using (var reverb = new RequiredPort(ReverbPort, "Reverb"))
        {
            if (!options.Initialize)
            {
                var unavailable = new[] { spa, api, reverb }.Where(port => !port.Reserve()).ToArray();
                if (unavailable.Length != 0)
                {
                    var details = unavailable.Select(port => port.Number + " (" + port.Name + ") · " + port.Error);
                    var error = ProductName + " could not start. Unavailable TCP ports." + Environment.NewLine +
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
                if (report != null)
                    report("Preparing the application…", null);
                var install = Bundle.Install(data);
                var server = Path.Combine(install, "server");
                var client = Path.Combine(install, "client");
                var host = (options.Address ?? FindLanAddress()).ToString();
                Bundle.InitializeStorage(data);
                if (options.Initialize)
                {
                    Console.WriteLine(ProductName + " data folder: " + data);
                    return 0;
                }

                var php = RuntimeProcess.FindPhp();
                if (report != null)
                    report("Checking PostgreSQL…", null);
                var configuration = PrepareConfiguration(options, php, server, data, host, backups, token);
                if (!options.SkipUpdate &&
                    ReleaseUpdate.TryStart(data, options.Address == null ? null : options.Address.ToString(), options.Headless))
                    return Updating;
                return Run(php, configuration, server, client, spa, api, reverb, backups, report, token);
            }
        }
    }

    private static RuntimeConfiguration PrepareConfiguration(LauncherOptions options, string php, string server,
        string data, string host, BackupManager backups, CancellationToken token)
    {
        var legacy = LegacySettings.Read(php, server, data, token);
        DatabaseTarget stored;
        var hasStored = PostgresCredentials.TryRead(data, out stored);
        var headless = options.Headless ? LegacySettings.ReadHeadless(php, server, token) : null;
        var database = headless ?? (hasStored ? stored : legacy.Database);
        if (database == null)
            throw new DatabaseSetupRequiredException();

        DatabaseProbe.Check(php, server, database, token);
        var keys = ApplicationKeys.Load(data, legacy);
        var sms = SmsSettings.Load(data, legacy);
        backups.InitializeSettings(legacy);
        if (!hasStored && headless == null)
        {
            PostgresCredentials.Save(data, database);
            hasStored = true;
        }
        if (hasStored)
            LegacySettings.ProtectLegacyFiles(data);
        return new RuntimeConfiguration(database, keys, sms, host);
    }

    internal static DatabaseTarget ReadDatabaseSettings(string data)
    {
        DatabaseTarget database;
        if (PostgresCredentials.TryRead(data, out database))
            return database;
        if (!LegacySettings.HasFiles(data))
            return new DatabaseTarget();
        using (Bundle.LockInstallation(data))
        {
            var server = Path.Combine(Bundle.Install(data), "server");
            return LegacySettings.Read(RuntimeProcess.FindPhp(), server, data, CancellationToken.None).Database ?? new DatabaseTarget();
        }
    }

    internal static void SaveDatabaseSettings(string data, DatabaseTarget database, CancellationToken token)
    {
        using (Bundle.LockInstallation(data))
        {
            var server = Path.Combine(Bundle.Install(data), "server");
            Bundle.InitializeStorage(data);
            DatabaseProbe.Check(RuntimeProcess.FindPhp(), server, database, token);
            token.ThrowIfCancellationRequested();
            PostgresCredentials.Save(data, database);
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

    private static int Run(string php, RuntimeConfiguration configuration, string server, string client,
        RequiredPort spa, RequiredPort api, RequiredPort reverb, BackupManager backups,
        Action<string, string> report, CancellationToken token)
    {
        var processes = new Dictionary<string, Process>();
        try
        {
            using (var job = new WindowsJob())
            {
                if (report != null)
                    report("Loading application configuration…", null);
                RunSetup(job, php, server, "artisan config:clear --no-interaction", "Laravel configuration", configuration, token);
                if (report != null)
                    report("Checking the database schema…", null);
                DatabaseUpgrade.Run(job, php, server, configuration, backups, report, token);
                if (report != null)
                    report("Starting services…", null);

                Start(job, php, Path.Combine(server, "public"),
                    "-S 0.0.0.0:" + ApiPort + " ..\\vendor\\laravel\\framework\\src\\Illuminate\\Foundation\\resources\\server.php",
                    api.Name, processes, token, configuration, api);
                Start(job, php, server, "artisan reverb:start --host=0.0.0.0 --port=" + ReverbPort + " --no-interaction",
                    reverb.Name, processes, token, configuration, reverb);
                Start(job, php, client, "-S 0.0.0.0:" + SpaPort + " ..\\spa-router.php", spa.Name, processes, token, null, spa);
                Start(job, php, server, "artisan queue:work --tries=1 --timeout=0 --no-interaction",
                    "Laravel queue", processes, token, configuration);

                var url = "http://" + configuration.Host + ":" + SpaPort;
                Console.WriteLine(ProductName + " is listening at " + url + ". Press Ctrl+C to stop.");
                if (report != null)
                    report(ProductName + " is running", url);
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
        RuntimeConfiguration configuration, CancellationToken token)
    {
        token.ThrowIfCancellationRequested();
        var result = RuntimeProcess.Capture(job, RuntimeProcess.PhpCommand(php, directory, arguments, configuration), token);
        var output = configuration.Database.Redact(result.Output.Trim());
        var error = configuration.Database.Redact(result.Error.Trim());
        if (output.Length != 0)
            Console.WriteLine(output);
        if (error.Length != 0)
            Console.Error.WriteLine(error);
        if (result.ExitCode != 0)
        {
            var details = error.Length != 0 ? error : output;
            throw new InvalidOperationException(name + " failed (exit " + result.ExitCode + "). " + details);
        }
    }

    private static void Start(WindowsJob job, string php, string directory, string arguments, string name,
        Dictionary<string, Process> processes, CancellationToken token, RuntimeConfiguration configuration, RequiredPort port = null)
    {
        token.ThrowIfCancellationRequested();
        if (port != null)
            port.Dispose();
        processes.Add(name, RuntimeProcess.StartWithOutput(job, RuntimeProcess.PhpCommand(php, directory, arguments, configuration)));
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

    [DllImport("kernel32.dll")]
    private static extern IntPtr GetConsoleWindow();

    [DllImport("kernel32.dll", SetLastError = true)]
    private static extern bool AttachConsole(uint processId);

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
