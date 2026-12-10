using System;
using System.IO;
using System.Security.Cryptography;
using System.Text;
using System.Web.Script.Serialization;

internal sealed class ApplicationKeys
{
    public string AppKey { get; set; }
    public string PreviousKeys { get; set; }
    public string ReverbSecret { get; set; }

    public static ApplicationKeys Load(string data, LegacySettings legacy)
    {
        var path = Path.Combine(data, "app-keys.dpapi");
        var json = new JavaScriptSerializer();
        byte[] protectedData;
        try { protectedData = File.ReadAllBytes(path); }
        catch (FileNotFoundException) { protectedData = null; }

        if (protectedData == null)
        {
            var keys = new ApplicationKeys
            {
                AppKey = string.IsNullOrEmpty(legacy.AppKey) ? "base64:" + RandomSecret() : legacy.AppKey,
                PreviousKeys = legacy.PreviousKeys ?? "",
                ReverbSecret = string.IsNullOrEmpty(legacy.ReverbSecret) ? RandomSecret() : legacy.ReverbSecret
            };
            keys.Validate();
            SettingsFiles.WriteProtected(path, Encoding.UTF8.GetBytes(json.Serialize(keys)));
            return keys;
        }

        var clear = SettingsFiles.Unprotect(protectedData);
        try
        {
            ApplicationKeys keys;
            try { keys = json.Deserialize<ApplicationKeys>(Encoding.UTF8.GetString(clear)); }
            catch (ArgumentException) { throw new InvalidDataException("The protected Chase app keys are invalid."); }
            catch (InvalidOperationException) { throw new InvalidDataException("The protected Chase app keys are invalid."); }
            if (keys == null)
                throw new InvalidDataException("The protected Chase app keys are invalid.");
            keys.Validate();
            return keys;
        }
        finally
        {
            Array.Clear(clear, 0, clear.Length);
        }
    }

    private void Validate()
    {
        if (string.IsNullOrEmpty(ReverbSecret) || string.IsNullOrEmpty(AppKey))
            throw new InvalidDataException("The Chase app keys are incomplete.");
        var bytes = AppKey.StartsWith("base64:", StringComparison.Ordinal)
            ? Convert.FromBase64String(AppKey.Substring(7)).Length : Encoding.UTF8.GetByteCount(AppKey);
        if (bytes != 32)
            throw new InvalidDataException("The Laravel app key must contain 32 bytes.");
    }

    private static string RandomSecret()
    {
        var bytes = new byte[32];
        using (var random = RandomNumberGenerator.Create())
            random.GetBytes(bytes);
        return Convert.ToBase64String(bytes);
    }
}

internal sealed class SmsSettings
{
    public string Path { get; set; }
    public string SourceName { get; set; }

    public SmsSettings()
    {
        Path = "";
        SourceName = "sqlite-mock";
    }

    public static SmsSettings Load(string data, LegacySettings legacy)
    {
        var file = SettingsPath(data);
        if (File.Exists(file))
        {
            var settings = new JavaScriptSerializer().Deserialize<SmsSettings>(File.ReadAllText(file));
            if (settings == null || string.IsNullOrWhiteSpace(settings.SourceName))
                throw new InvalidDataException("Chase could not read the SMS source settings.");
            return settings;
        }

        var saved = new SmsSettings();
        if (legacy != null)
        {
            saved.Path = legacy.SmsSource ?? "";
            if (!string.IsNullOrWhiteSpace(legacy.SmsSourceName))
                saved.SourceName = legacy.SmsSourceName;
            var oldMock = System.IO.Path.Combine(data, "storage", "app", "sms", "mock.db");
            if (saved.Path.Length == 0 && File.Exists(oldMock))
                saved.Path = oldMock;
            if (saved.Path.Length != 0 || saved.SourceName != "sqlite-mock")
                saved.Save(data);
        }
        return saved;
    }

    public void Save(string data)
    {
        SettingsFiles.Write(SettingsPath(data), Encoding.UTF8.GetBytes(new JavaScriptSerializer().Serialize(this)));
    }

    private static string SettingsPath(string data) { return System.IO.Path.Combine(data, "sms-settings.json"); }
}

internal static class SettingsFiles
{
    public static void Write(string path, byte[] bytes)
    {
        var temporary = path + "." + Guid.NewGuid().ToString("N") + ".tmp";
        try
        {
            File.WriteAllBytes(temporary, bytes);
            if (File.Exists(path))
                File.Replace(temporary, path, null);
            else
                File.Move(temporary, path);
        }
        finally
        {
            File.Delete(temporary);
        }
    }

    public static void WriteProtected(string path, byte[] clear)
    {
        try { Write(path, ProtectedData.Protect(clear, null, DataProtectionScope.CurrentUser)); }
        finally { Array.Clear(clear, 0, clear.Length); }
    }

    public static byte[] Unprotect(byte[] bytes)
    {
        try { return ProtectedData.Unprotect(bytes, null, DataProtectionScope.CurrentUser); }
        catch (CryptographicException error)
        {
            throw new InvalidOperationException("Windows could not unlock the Chase settings. Run Chase under the Windows account that saved them.", error);
        }
    }
}
