using System;
using System.Diagnostics;
using System.Globalization;
using System.IO;
using System.Linq;
using System.Net;
using System.Reflection;
using System.Security.Cryptography;
using System.Text.RegularExpressions;
using System.Web.Script.Serialization;

internal static class ReleaseUpdate
{
    private const string AssetName = Launcher.ExecutableName;
    private const string LegacyAssetName = "Chase.exe";
    private const string CandidateName = "Chase.next";
    private const string WorkerName = "Chase-update.exe";
    private const string TokenVariable = "CHASE_GITHUB_TOKEN";
    private const string StagePrefix = "update-";

    public static bool TryStart(string data, string lanAddress, bool headless)
    {
        var identity = ReadIdentity();
        if (identity == null)
            return false;

        string stage = null;
        try
        {
            ServicePointManager.SecurityProtocol |= SecurityProtocolType.Tls12;
            var repositoryApi = "https://api.github.com/repos/" + identity.Repository + "/releases/";
            Release release;
            using (var response = Request(new Uri(repositoryApi + "latest"), "application/vnd.github+json", true))
            using (var reader = new StreamReader(response.GetResponseStream()))
                release = new JavaScriptSerializer().Deserialize<Release>(reader.ReadToEnd());

            var asset = SelectAsset(release, identity.Tag);
            if (asset == null)
                return false;

            Console.WriteLine("Preparing Chase RMS " + release.tag_name + " from GitHub Releases.");
            stage = Path.Combine(data, StagePrefix + Guid.NewGuid().ToString("N").Substring(0, 12));
            Directory.CreateDirectory(stage);
            var candidate = Path.Combine(stage, CandidateName);
            Download(new Uri(repositoryApi + "assets/" + asset.id.ToString(CultureInfo.InvariantCulture)),
                candidate, asset.size);
            Verify(candidate, asset.digest);

            var current = Assembly.GetExecutingAssembly().Location;
            var worker = Path.Combine(stage, WorkerName);
            File.Copy(current, worker);
            using (var process = Process.GetCurrentProcess())
            {
                var arguments = "--apply-update " + process.Id.ToString(CultureInfo.InvariantCulture) + " "
                    + process.StartTime.ToUniversalTime().Ticks.ToString(CultureInfo.InvariantCulture) + " "
                    + asset.digest + " " + Quote(Path.GetFileName(current)) + " " + Quote(lanAddress ?? "")
                    + (headless ? " --headless" : "");
                using (Process.Start(new ProcessStartInfo(worker, arguments) { UseShellExecute = false, CreateNoWindow = true }))
                {
                }
            }
            return true;
        }
        catch (Exception error)
        {
            if (stage != null)
                CleanStage(data, Path.GetFileName(stage));
            Console.Error.WriteLine("Chase RMS update check failed. Starting the installed version. " + error.Message);
            return false;
        }
    }

    public static int Apply(string[] args)
    {
        var stage = Path.GetDirectoryName(Assembly.GetExecutingAssembly().Location);
        var stageName = Path.GetFileName(stage);
        var data = Path.GetDirectoryName(stage);
        int parentId;
        long parentTime;
        if ((args.Length != 6 && (args.Length != 7 || args[6] != "--headless")) || !IsStageName(stageName)
            || !string.Equals(Path.GetFileName(data), "Chase-data", StringComparison.OrdinalIgnoreCase)
            || !string.Equals(Path.GetFileName(Assembly.GetExecutingAssembly().Location), WorkerName, StringComparison.Ordinal)
            || !int.TryParse(args[1], out parentId) || !long.TryParse(args[2], out parentTime)
            || Path.GetFileName(args[4]) != args[4] || !args[4].EndsWith(".exe", StringComparison.OrdinalIgnoreCase))
            throw new ArgumentException("Invalid Chase update request.");

        var install = Path.Combine(Path.GetDirectoryName(data), args[4]);
        var candidate = Path.Combine(stage, CandidateName);
        var result = 0;
        try
        {
            WaitForParent(parentId, parentTime);
            using (Bundle.LockInstallation(data))
            {
                Verify(candidate, args[3]);
                File.Replace(candidate, install, Path.Combine(data, "Chase.previous.exe"));
            }
        }
        catch (Exception error)
        {
            Console.Error.WriteLine("Chase could not install the update. " + error.Message);
            result = 1;
        }

        var command = new ProcessStartInfo(install, "--no-update"
            + (args[5].Length == 0 ? "" : " --lan-ip " + Quote(args[5]))
            + (args.Length == 7 ? " --headless" : "")) { UseShellExecute = false, CreateNoWindow = true };
        command.EnvironmentVariables["CHASE_UPDATE_CLEANUP"] = stageName;
        using (Process.Start(command))
        {
        }
        return result;
    }

    public static void CleanCompletedUpdate(string data)
    {
        var stage = Environment.GetEnvironmentVariable("CHASE_UPDATE_CLEANUP");
        if (stage != null)
            CleanStage(data, stage);
    }

    private static void CleanStage(string data, string stageName)
    {
        if (!IsStageName(stageName))
            return;
        var stage = Path.Combine(data, stageName);
        // Only the two filenames created by the updater belong to this staging directory.
        try
        {
            if (!Directory.Exists(stage))
                return;
            File.Delete(Path.Combine(stage, CandidateName));
            File.Delete(Path.Combine(stage, WorkerName));
            Directory.Delete(stage);
        }
        catch (IOException) { }
        catch (UnauthorizedAccessException) { }
    }

    private static bool IsStageName(string value)
    {
        return value != null && Regex.IsMatch(value, @"\Aupdate-[0-9a-f]{12}\z");
    }

    private static void WaitForParent(int id, long startedAt)
    {
        try
        {
            using (var parent = Process.GetProcessById(id))
            {
                if (parent.StartTime.ToUniversalTime().Ticks == startedAt && !parent.WaitForExit(20000))
                    throw new IOException("The running Chase executable did not exit.");
            }
        }
        catch (ArgumentException) { }
        catch (InvalidOperationException) { }
    }

    private static Identity ReadIdentity()
    {
        using (var stream = Assembly.GetExecutingAssembly().GetManifestResourceStream("Chase.Release"))
        {
            if (stream == null)
                return null;
            using (var reader = new StreamReader(stream))
            {
                var repository = reader.ReadLine();
                var tag = reader.ReadLine();
                if (repository == null || tag == null
                    || !Regex.IsMatch(repository, @"\A[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+\z")
                    || !Regex.IsMatch(tag, @"\Av\d+\.\d+\.\d+(?:-[A-Za-z0-9.-]+)?\z"))
                    return null;
                return new Identity { Repository = repository, Tag = tag };
            }
        }
    }

    internal static Asset SelectAsset(Release release, string installedTag)
    {
        Version available;
        Version current;
        if (release == null || release.draft || release.prerelease || release.tag_name == null
            || !Regex.IsMatch(release.tag_name, @"\Av\d+\.\d+\.\d+\z")
            || !Version.TryParse(release.tag_name.Substring(1), out available)
            || !Version.TryParse(installedTag.Substring(1).Split('-')[0], out current)
            || available < current || (available == current && !installedTag.Contains("-")))
            return null;

        var assets = release.assets ?? new Asset[0];
        var asset = assets.SingleOrDefault(item => item.name == AssetName)
            ?? assets.SingleOrDefault(item => item.name == LegacyAssetName);
        if (asset == null || asset.id <= 0 || asset.size <= 0 || !HasDigest(asset.digest))
            throw new InvalidDataException("The newer release is missing a Chase RMS executable with a SHA-256 digest.");
        return asset;
    }

    private static HttpWebResponse Request(Uri url, string accept, bool api)
    {
        var request = (HttpWebRequest)WebRequest.Create(url);
        request.AllowAutoRedirect = false;
        request.Timeout = 5000;
        request.ReadWriteTimeout = 15000;
        request.UserAgent = "Chase RMS Windows Launcher";
        request.Accept = accept;
        if (api)
        {
            request.Headers["X-GitHub-Api-Version"] = "2026-03-10";
            var token = Environment.GetEnvironmentVariable(TokenVariable);
            if (!string.IsNullOrWhiteSpace(token))
                request.Headers[HttpRequestHeader.Authorization] = "Bearer " + token.Trim();
        }
        return (HttpWebResponse)request.GetResponse();
    }

    private static void Download(Uri url, string path, long size)
    {
        using (var response = Request(url, "application/octet-stream", true))
        {
            if (response.StatusCode == HttpStatusCode.Redirect)
            {
                Uri asset;
                if (!Uri.TryCreate(response.Headers[HttpResponseHeader.Location], UriKind.Absolute, out asset)
                    || asset.Scheme != "https" || !asset.IsDefaultPort || asset.UserInfo.Length != 0
                    || (asset.Host != "release-assets.githubusercontent.com"
                        && asset.Host != "objects.githubusercontent.com"
                        && asset.Host != "github-releases.githubusercontent.com"))
                    throw new InvalidDataException("GitHub supplied an unexpected download address.");
                using (var content = Request(asset, "application/octet-stream", false))
                    Save(content, path, size);
            }
            else
            {
                Save(response, path, size);
            }
        }
    }

    private static void Save(HttpWebResponse response, string path, long size)
    {
        if (response.StatusCode != HttpStatusCode.OK || (response.ContentLength >= 0 && response.ContentLength != size))
            throw new InvalidDataException("The Chase download size does not match GitHub's release metadata.");
        using (var source = response.GetResponseStream())
        using (var target = File.Open(path, FileMode.CreateNew))
        {
            var buffer = new byte[65536];
            int count;
            while ((count = source.Read(buffer, 0, buffer.Length)) != 0)
            {
                if (target.Length + count > size)
                    throw new InvalidDataException("The Chase download exceeded its published size.");
                target.Write(buffer, 0, count);
            }
            if (target.Length != size)
                throw new InvalidDataException("The Chase download is incomplete.");
        }
    }

    private static bool HasDigest(string digest)
    {
        return digest != null && Regex.IsMatch(digest, @"\Asha256:[0-9A-Fa-f]{64}\z");
    }

    internal static void Verify(string path, string digest)
    {
        if (!HasDigest(digest))
            throw new InvalidDataException("The Chase update has an invalid SHA-256 digest.");
        using (var source = File.OpenRead(path))
        using (var sha = SHA256.Create())
        {
            var hash = BitConverter.ToString(sha.ComputeHash(source)).Replace("-", "");
            if (!string.Equals(hash, digest.Substring(7), StringComparison.OrdinalIgnoreCase))
                throw new InvalidDataException("The Chase update failed SHA-256 verification.");
        }
    }

    private static string Quote(string value)
    {
        return "\"" + value.Replace("\"", "\\\"") + "\"";
    }

    private sealed class Identity
    {
        public string Repository;
        public string Tag;
    }

    internal sealed class Release
    {
        public string tag_name { get; set; }
        public bool draft { get; set; }
        public bool prerelease { get; set; }
        public Asset[] assets { get; set; }
    }

    internal sealed class Asset
    {
        public string name { get; set; }
        public long id { get; set; }
        public long size { get; set; }
        public string digest { get; set; }
    }
}
