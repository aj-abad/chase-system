namespace Chase.Etl;

internal static class TargetSchema
{
    public static void Verify(JobContext database)
    {
        if (!database.Scalar("""
            SELECT has_database_privilege(current_database(), 'CREATE') AND COALESCE(
                (SELECT pg_has_role(nspowner, 'USAGE') FROM pg_namespace WHERE nspname = 'public'), true)
            """).Truthy)
            throw new InvalidOperationException("The PostgreSQL import role must be able to recreate the target public schema.");
        database.InTransaction(() => database.Execute("SET LOCAL session_replication_role = replica"));
        VerifyResetScope(database);
    }

    private static void VerifyResetScope(JobContext database)
    {
        var dependent = database.Scalar("""
            WITH RECURSIVE dependents (classid, objid, objsubid) AS (
                SELECT 'pg_namespace'::regclass::oid, to_regnamespace('public')::oid, 0
                UNION
                SELECT d.classid, d.objid, d.objsubid
                FROM dependents p
                CROSS JOIN LATERAL (
                    SELECT d.classid, d.objid, d.objsubid FROM pg_depend d
                    WHERE p.classid = d.refclassid AND p.objid = d.refobjid
                    UNION ALL
                    SELECT d.refclassid, d.refobjid, d.refobjsubid FROM pg_depend d
                    WHERE p.classid = d.classid AND p.objid = d.objid AND d.deptype = 'i'
                ) d
            )
            SELECT COALESCE(identified.schema, constraint_schema.nspname)
            FROM dependents d CROSS JOIN LATERAL pg_identify_object(d.classid, d.objid, d.objsubid) identified
            LEFT JOIN pg_constraint c ON d.classid = 'pg_constraint'::regclass AND d.objid = c.oid
            LEFT JOIN pg_namespace constraint_schema ON constraint_schema.oid = c.connamespace
            WHERE COALESCE(identified.schema, constraint_schema.nspname) NOT IN ('public', 'pg_toast', 'pg_catalog')
            LIMIT 1
            """);
        if (dependent.Truthy)
            throw new InvalidOperationException($"The public schema has dependent objects in {dependent}. The reset would delete those objects.");
    }

    public static void Clear(JobContext database) => database.InTransaction(() =>
    {
        VerifyResetScope(database);
        database.Execute("DROP SCHEMA IF EXISTS public CASCADE; CREATE SCHEMA public");
    });

    public static void Apply(JobContext database)
    {
        using var schema = typeof(TargetSchema).Assembly.GetManifestResourceStream("Chase.Schema.sql")
            ?? throw new InvalidOperationException("The Chase schema is missing from the importer.");
        using var sql = new StreamReader(schema);
        var definition = sql.ReadToEnd();
        database.InTransaction(() =>
        {
            database.Execute(definition);
            database.Execute("SET search_path = public");
        });
    }

    public static void Finalize(JobContext database)
    {
        database.InTransaction(() =>
        {
            var assigned = database.Execute("UPDATE users AS u SET role_id = r.id FROM roles AS r WHERE r.code = u.level");
            database.Log($"Assigned roles to {assigned.Integer:N0} users.");
            var unmatched = database.Query("""
                SELECT level, count(*) AS total FROM users WHERE role_id IS NULL AND coalesce(level, '') <> ''
                GROUP BY level ORDER BY level
                """);
            foreach (var row in unmatched.Items)
                database.Log($"Warning: No role matched {row["total"]} users with legacy level {row["level"]}.");
            database.Execute("""
                DO $$
                DECLARE owned record;
                DECLARE highest bigint;
                DECLARE prior bigint;
                DECLARE called boolean;
                BEGIN
                    FOR owned IN
                        SELECT n.nspname, t.relname AS tablename, a.attname AS colname,
                               s.relname AS sequencename
                        FROM pg_depend d
                        JOIN pg_class s ON s.oid = d.objid AND s.relkind = 'S'
                        JOIN pg_class t ON t.oid = d.refobjid
                        JOIN pg_namespace n ON n.oid = t.relnamespace
                        JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = d.refobjsubid
                        WHERE d.classid = 'pg_class'::regclass AND d.refclassid = 'pg_class'::regclass
                          AND d.deptype IN ('a', 'i') AND n.nspname = 'public'
                    LOOP
                        EXECUTE format('SELECT max(%I) FROM %I.%I', owned.colname, owned.nspname, owned.tablename) INTO highest;
                        IF highest IS NOT NULL THEN
                            EXECUTE format('SELECT last_value, is_called FROM %I.%I', owned.nspname, owned.sequencename) INTO prior, called;
                            EXECUTE format('ALTER SEQUENCE %I.%I RESTART WITH %s', owned.nspname, owned.sequencename,
                                greatest(highest + 1, prior + CASE WHEN called THEN 1 ELSE 0 END));
                        END IF;
                    END LOOP;
                END $$;
                """);
        });
    }
}
