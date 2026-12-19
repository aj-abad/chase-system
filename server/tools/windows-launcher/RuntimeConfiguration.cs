using System;
using System.Collections.Specialized;

internal sealed class RuntimeConfiguration
{
    private readonly ApplicationKeys keys;
    private readonly SmsSettings sms;
    public readonly DatabaseTarget Database;
    public readonly string Host;

    public RuntimeConfiguration(DatabaseTarget database, ApplicationKeys keys, SmsSettings sms, string host)
    {
        Database = database;
        this.keys = keys;
        this.sms = sms;
        Host = host;
    }

    public void Apply(StringDictionary environment)
    {
        ApplyDatabase(environment, Database);
        environment["APP_NAME"] = Launcher.ProductName;
        environment["APP_ENV"] = "production";
        environment["APP_DEBUG"] = "false";
        environment["APP_LOCALE"] = "en";
        environment["APP_FALLBACK_LOCALE"] = "en";
        environment["APP_KEY"] = keys.AppKey;
        environment["APP_PREVIOUS_KEYS"] = keys.PreviousKeys ?? "";
        environment["APP_MAINTENANCE_DRIVER"] = "file";
        environment["HASH_DRIVER"] = "bcrypt";
        environment["BCRYPT_ROUNDS"] = "12";
        environment["LOG_CHANNEL"] = "stack";
        environment["LOG_STACK"] = "single";
        environment["LOG_LEVEL"] = "debug";
        environment["SESSION_DRIVER"] = "database";
        environment["SESSION_LIFETIME"] = "15";
        environment["SESSION_ENCRYPT"] = "false";
        environment["SESSION_PATH"] = "/";
        environment["SESSION_DOMAIN"] = "null";
        environment["SESSION_SECURE_COOKIE"] = "false";
        environment["CACHE_STORE"] = "database";
        environment["QUEUE_CONNECTION"] = "database";
        environment.Remove("SESSION_CONNECTION");
        environment.Remove("DB_QUEUE_CONNECTION");
        environment.Remove("DB_CACHE_CONNECTION");
        environment.Remove("DB_CACHE_LOCK_CONNECTION");
        environment["FILESYSTEM_DISK"] = "local";
        environment["BROADCAST_CONNECTION"] = "reverb";
        environment["REVERB_APP_ID"] = "chase-rms";
        environment["REVERB_APP_KEY"] = "chase-rms-key";
        environment["REVERB_APP_SECRET"] = keys.ReverbSecret;
        environment["REVERB_SCALING_ENABLED"] = "false";
        environment["REVERB_HOST"] = "127.0.0.1";
        environment["REVERB_PORT"] = Launcher.ReverbPort.ToString();
        environment["REVERB_SCHEME"] = "http";
        environment["REVERB_SERVER_HOST"] = "0.0.0.0";
        environment["REVERB_SERVER_PORT"] = Launcher.ReverbPort.ToString();
        environment["MAIL_MAILER"] = "log";
        environment["SMS_SOURCE_DB"] = sms.Path ?? "";
        environment["SMS_SOURCE_NAME"] = sms.SourceName;

        var port = ":" + Launcher.SpaPort;
        var domains = "localhost" + port + ",127.0.0.1" + port;
        if (Host != "127.0.0.1")
            domains += "," + Host + port;
        environment["APP_URL"] = "http://" + Host + ":" + Launcher.ApiPort;
        environment["SANCTUM_STATEFUL_DOMAINS"] = domains;
        environment["CORS_ALLOWED_ORIGINS"] = "http://" + domains.Replace(",", ",http://");
    }

    public static void ApplyDatabase(StringDictionary environment, DatabaseTarget database)
    {
        environment["CHASE_WINDOWS_RUNTIME"] = "1";
        environment.Remove("DB_URL");
        environment["DB_CONNECTION"] = "pgsql";
        environment["DB_HOST"] = database.Host;
        environment["DB_PORT"] = database.Port;
        environment["DB_DATABASE"] = database.Name;
        environment["DB_USERNAME"] = database.Username;
        environment["DB_PASSWORD"] = database.Password;
        environment["DB_CHARSET"] = database.Charset;
        environment["DB_SSLMODE"] = database.SslMode;
        SetOptional(environment, "DB_SSLROOTCERT", database.SslRootCert);
        SetOptional(environment, "DB_SSLCERT", database.SslCert);
        SetOptional(environment, "DB_SSLKEY", database.SslKey);
    }

    private static void SetOptional(StringDictionary environment, string name, string value)
    {
        if (!string.IsNullOrEmpty(value))
            environment[name] = value;
    }
}
