namespace Chase.Etl;

internal sealed class EtlTransformArMasters(JobContext context) : Job(context)
{
    protected override Value Handle()
    {
        Value locationMap = Value.Nil;
        SetField("now", Fn("now"));
        Info(Value.Of("Truncating canonical AR master tables…"));
        Static("DB", "statement", Value.Of("TRUNCATE cn_customers, programs, principals, sites, cn_locations RESTART IDENTITY CASCADE"));
        Copy(Value.Of("ar.location"), Value.Of("cn_locations"), Value.List(Value.Of("location_id")), Value.Function(arguments120 =>
        {
            Value sourceRecord = arguments120[0];
            return Value.Row((Value.Of("legacy_location_id"), sourceRecord["location_id"]), (Value.Of("name"), T(sourceRecord["name"])));
        }));
        locationMap = Member(Member(Static("DB", "table", Value.Of("cn_locations")), "pluck", Value.Of("id"), Value.Of("legacy_location_id")), "all");
        Copy(Value.Of("ar.site"), Value.Of("sites"), Value.List(Value.Of("site_code")), Value.Function(arguments121 =>
        {
            Value sourceRecord = arguments121[0];
            return Value.Row((Value.Of("site_code"), T(sourceRecord["site_code"])),
                    (Value.Of("max_sequence_no"), sourceRecord["max_sequence_no"]),
                    (Value.Of("max_sequence_code"), T(sourceRecord["max_sequence_code"])),
                    (Value.Of("max_credit_no"), sourceRecord["max_credit_no"]),
                    (Value.Of("max_credit_code"), T(sourceRecord["max_credit_code"])));
        }));
        Copy(Value.Of("ar.principal"), Value.Of("principals"), Value.List(Value.Of("principal_code")), Value.Function(arguments122 =>
        {
            Value sourceRecord = arguments122[0];
            return Value.Row((Value.Of("principal_code"), T(sourceRecord["principal_code"])));
        }));
        Copy(Value.Of("ar.program"), Value.Of("programs"), Value.List(Value.Of("program_code")), Value.Function(arguments123 =>
        {
            Value sourceRecord = arguments123[0];
            return Value.Row((Value.Of("program_code"), T(sourceRecord["program_code"])),
                    (Value.Of("site_code"), T(sourceRecord["site_code"])),
                    (Value.Of("description"), T(sourceRecord["description"])));
        }));
        Copy(Value.Of("ar.customer"), Value.Of("cn_customers"), Value.List(Value.Of("customer_id")), Value.Function(arguments124 =>
        {
            Value sourceRecord = arguments124[0];
            return Value.Row((Value.Of("legacy_code"), T(sourceRecord["customer_id"])),
                    (Value.Of("cn_location_id"), Value.Of(locationMap[sourceRecord["location_id"]].Raw ?? Value.Nil.Raw)),
                    (Value.Of("legacy_location_id"), sourceRecord["location_id"]),
                    (Value.Of("customer_type"), T(sourceRecord["customer_type"])),
                    (Value.Of("name"), T(sourceRecord["name"])),
                    (Value.Of("first_name"), T(sourceRecord["first_name"])),
                    (Value.Of("last_name"), T(sourceRecord["last_name"])),
                    (Value.Of("middle_initial"), T(sourceRecord["middle_initial"])),
                    (Value.Of("address"), T(sourceRecord["address"])),
                    (Value.Of("date_of_birth"), sourceRecord["date_of_birth"]),
                    (Value.Of("place_of_birth"), T(sourceRecord["place_of_birth"])),
                    (Value.Of("sex"), T(sourceRecord["sex"])),
                    (Value.Of("civil_status"), T(sourceRecord["civil_status"])),
                    (Value.Of("citizenship"), T(sourceRecord["citizenship"])),
                    (Value.Of("occupation"), T(sourceRecord["occupation"])),
                    (Value.Of("company_name"), T(sourceRecord["company_name"])),
                    (Value.Of("company_address"), T(sourceRecord["company_address"])),
                    (Value.Of("nature_of_business"), T(sourceRecord["nature_of_business"])),
                    (Value.Of("business_reg_no"), T(sourceRecord["business_reg_no"])),
                    (Value.Of("reference_person"), T(sourceRecord["reference_person"])),
                    (Value.Of("reference_phone_no"), T(sourceRecord["reference_phone_no"])),
                    (Value.Of("guarantor"), T(sourceRecord["guarantor"])),
                    (Value.Of("guarantor_address"), T(sourceRecord["guarantor_address"])),
                    (Value.Of("bank_reference"), T(sourceRecord["bank_reference"])),
                    (Value.Of("terms"), sourceRecord["terms"]),
                    (Value.Of("credit_limit"), sourceRecord["credit_limit"]),
                    (Value.Of("date_open"), sourceRecord["date_open"]),
                    (Value.Of("expiration_date"), sourceRecord["expiration_date"]),
                    (Value.Of("approved_by"), T(sourceRecord["approved_by"])),
                    (Value.Of("remarks"), T(sourceRecord["remarks"])),
                    (Value.Of("cust_balance"), sourceRecord["cust_balance"]),
                    (Value.Of("pdc_balance"), sourceRecord["pdc_balance"]),
                    (Value.Of("cust_ledger_num"), sourceRecord["cust_ledger_num"]),
                    (Value.Of("pdc_ledger_num"), sourceRecord["pdc_ledger_num"]));
        }));
        Info(Value.Of("Done."));
        return Value.Of(0);
    }

    private Value Copy(Value staging, Value target, Value orderBy, Value map)
    {
        Value n = Value.Nil;
        Value o = Value.Nil;
        Value query = Value.Nil;
        n = Value.Of(0);
        query = Static("DB", "table", staging);
        foreach (var entry125 in orderBy.Pairs)
        {
            o = entry125.Value;
            Member(query, "orderBy", o);
        }
        Member(query, "chunk", Value.Of(2000), Value.Function(arguments126 =>
        {
            Value rows = arguments126[0];
            Value batch = Value.Nil;
            Value sourceRecord = Value.Nil;
            batch = Value.List();
            foreach (var entry127 in rows.Pairs)
            {
                sourceRecord = entry127.Value;
                batch = batch.With(Value.Nil, Value.Add(map.Invoke(sourceRecord), Value.Row((Value.Of("created_at"), GetField("now")), (Value.Of("updated_at"), GetField("now")))));
            }
            if (batch.Truthy)
            {
                Member(Static("DB", "table", target), "insert", batch);
            }
            n = Value.Of(n.Number + Fn("count", batch).Number);
            return Value.Nil;
        }));
        Info(Value.Text(Value.Of("  "), target, Value.Of(": "), n));
        return Value.Nil;
    }

    private Value T(Value v)
    {
        if (Value.Of(v.Same(Value.Nil)).Truthy)
        {
            return Value.Nil;
        }
        v = Fn("trim", Value.Of(v.String));
        return (Value.Of(v.Same(Value.Of(""))).Truthy ? Value.Nil : v);
    }

}
