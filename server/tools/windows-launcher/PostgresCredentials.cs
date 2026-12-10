using System;
using System.ComponentModel;
using System.Globalization;
using System.IO;
using System.Runtime.InteropServices;
using System.Text;

internal sealed class DatabaseTarget
{
    public string Host { get; set; }
    public string Port { get; set; }
    public string Name { get; set; }
    public string Username { get; set; }
    public string Password { get; set; }
    public string SslMode { get; set; }
    public string SslRootCert { get; set; }
    public string SslCert { get; set; }
    public string SslKey { get; set; }
    public string Charset { get; set; }

    public DatabaseTarget()
    {
        Host = "127.0.0.1";
        Port = "5432";
        Name = "rms";
        Username = "chase";
        SslMode = "prefer";
        Charset = "utf8";
        Password = SslRootCert = SslCert = SslKey = "";
    }

    public void Validate()
    {
        int port;
        if (string.IsNullOrWhiteSpace(Host) || string.IsNullOrWhiteSpace(Name) || string.IsNullOrWhiteSpace(Username) ||
            !int.TryParse(Port, NumberStyles.None, CultureInfo.InvariantCulture, out port) || port < 1 || port > 65535)
            throw new ArgumentException("Enter the PostgreSQL host, port, database and username.");
        if (Array.IndexOf(new[] { "disable", "allow", "prefer", "require", "verify-ca", "verify-full" }, SslMode) < 0)
            throw new ArgumentException("Choose a valid PostgreSQL SSL mode.");
    }

    public string Redact(string text)
    {
        return string.IsNullOrEmpty(Password) ? text : text.Replace(Password, "[password]");
    }
}

internal static class PostgresCredentials
{
    private const uint Generic = 1;
    private const uint LocalPersistence = 2;
    private const uint MissingCredential = 1168;
    private const int MaximumBlobSize = 2560;

    public static bool TryRead(string data, out DatabaseTarget database)
    {
        database = new DatabaseTarget();
        var identity = ReadIdentity(data);
        if (identity == Guid.Empty)
            return false;

        IntPtr pointer;
        if (!CredRead(TargetName(identity), Generic, 0, out pointer))
        {
            var code = Marshal.GetLastWin32Error();
            if (code == MissingCredential)
                return false;
            throw VaultError(code, "read from");
        }

        try
        {
            var credential = Marshal.PtrToStructure<Credential>(pointer);
            if (credential.BlobSize == 0 || credential.BlobSize > MaximumBlobSize)
                throw new InvalidDataException("The saved PostgreSQL connection has an invalid format.");
            var bytes = new byte[credential.BlobSize];
            try
            {
                Marshal.Copy(credential.Blob, bytes, 0, bytes.Length);
                using (var reader = new BinaryReader(new MemoryStream(bytes), Encoding.UTF8))
                {
                    if (reader.ReadInt32() != 1)
                        throw new InvalidDataException("The saved PostgreSQL connection has an unsupported format.");
                    database = new DatabaseTarget
                    {
                        Host = reader.ReadString(), Port = reader.ReadString(), Name = reader.ReadString(),
                        Username = credential.Username, Password = reader.ReadString(), SslMode = reader.ReadString(),
                        SslRootCert = reader.ReadString(), SslCert = reader.ReadString(), SslKey = reader.ReadString(),
                        Charset = reader.ReadString()
                    };
                    return true;
                }
            }
            finally
            {
                Array.Clear(bytes, 0, bytes.Length);
            }
        }
        finally
        {
            CredFree(pointer);
        }
    }

    public static void Save(string data, DatabaseTarget database)
    {
        database.Validate();
        var identity = ReadIdentity(data);
        if (identity == Guid.Empty)
        {
            // The caller holds the installation lock when saving.
            identity = Guid.NewGuid();
            var file = IdentityFile(data);
            var temporary = file + ".new";
            File.WriteAllText(temporary, identity.ToString("N"));
            File.Move(temporary, file);
        }

        using (var stream = new MemoryStream())
        using (var writer = new BinaryWriter(stream, Encoding.UTF8))
        {
            writer.Write(1);
            foreach (var value in new[] { database.Host, database.Port, database.Name, database.Password,
                database.SslMode, database.SslRootCert, database.SslCert, database.SslKey, database.Charset })
                writer.Write(value ?? "");
            writer.Flush();
            if (stream.Length > MaximumBlobSize)
                throw new ArgumentException("The connection is too long for Windows Credential Manager.");

            var length = (int)stream.Length;
            var bytes = stream.GetBuffer();
            var blob = Marshal.AllocHGlobal(length);
            try
            {
                Marshal.Copy(bytes, 0, blob, length);
                var credential = new Credential
                {
                    Type = Generic, TargetName = TargetName(identity), Blob = blob,
                    BlobSize = (uint)length, Persist = LocalPersistence, Username = database.Username
                };
                if (!CredWrite(ref credential, 0))
                    throw VaultError(Marshal.GetLastWin32Error(), "save to");
            }
            finally
            {
                Array.Clear(bytes, 0, bytes.Length);
                Marshal.Copy(bytes, 0, blob, length);
                Marshal.FreeHGlobal(blob);
            }
        }
    }

    private static Guid ReadIdentity(string data)
    {
        var file = IdentityFile(data);
        if (!File.Exists(file))
            return Guid.Empty;
        Guid value;
        if (!Guid.TryParseExact(File.ReadAllText(file), "N", out value) || value == Guid.Empty)
            throw new InvalidDataException("Chase's installation ID is invalid.");
        return value;
    }

    private static string IdentityFile(string data) { return Path.Combine(data, "installation.id"); }
    private static string TargetName(Guid identity) { return "Chase/PostgreSQL/" + identity.ToString("N"); }

    private static Win32Exception VaultError(int code, string action)
    {
        return new Win32Exception(code, "Chase could not " + action + " Windows Credential Manager. " +
            new Win32Exception(code).Message);
    }

    [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Unicode)]
    private struct Credential
    {
        public uint Flags;
        public uint Type;
        public string TargetName;
        public string Comment;
        public System.Runtime.InteropServices.ComTypes.FILETIME LastWritten;
        public uint BlobSize;
        public IntPtr Blob;
        public uint Persist;
        public uint AttributeCount;
        public IntPtr Attributes;
        public string TargetAlias;
        public string Username;
    }

    [DllImport("Advapi32.dll", EntryPoint = "CredReadW", CharSet = CharSet.Unicode, SetLastError = true)]
    private static extern bool CredRead(string target, uint type, uint flags, out IntPtr credential);

    [DllImport("Advapi32.dll", EntryPoint = "CredWriteW", CharSet = CharSet.Unicode, SetLastError = true)]
    private static extern bool CredWrite(ref Credential credential, uint flags);

    [DllImport("Advapi32.dll")]
    private static extern void CredFree(IntPtr credential);
}
