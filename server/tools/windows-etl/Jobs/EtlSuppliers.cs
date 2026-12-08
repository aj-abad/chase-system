namespace Chase.Etl;

internal sealed class EtlSuppliers(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("SUPPLIER");
    }

    protected override Value Model()
    {
        return Value.Of("suppliers");
    }

    protected override Value LegacyOrderColumn()
    {
        return Value.Of("SCODE");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.Row((Value.Of("code"), Value.Of(TrimOrNull(row["SCODE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("name"), TrimOrNull(row["SNAME"])),
            (Value.Of("address_street"), TrimOrNull(row["SADRST"])),
            (Value.Of("address_other"), TrimOrNull(row["SADROTHER"])),
            (Value.Of("zip_code"), TrimOrNull(row["SADRZIP"])),
            (Value.Of("email"), TrimOrNull(row["SADREMAIL"])),
            (Value.Of("contact_person"), TrimOrNull(row["SCONT"])),
            (Value.Of("contact_position"), TrimOrNull(row["SPOSI"])),
            (Value.Of("remarks"), TrimOrNull(row["SREMK"])),
            (Value.Of("phone_1"), TrimOrNull(row["PHONE1"])),
            (Value.Of("phone_2"), TrimOrNull(row["PHONE2"])),
            (Value.Of("phone_3"), TrimOrNull(row["PHONE3"])),
            (Value.Of("terms"), row["TERMS"]),
            (Value.Of("discount_4"), row["IDISC4"]),
            (Value.Of("discount_5"), row["IDISC5"]),
            (Value.Of("discount_6"), row["IDISC6"]),
            (Value.Of("discount_7"), row["IDISC7"]),
            (Value.Of("min_order"), row["SMINORDER"]),
            (Value.Of("multiplier"), row["MULTIPLIER"]),
            (Value.Of("visit_frequency"), row["SUPPVISIT"]),
            (Value.Of("delivery_days"), row["DELDAYS"]),
            (Value.Of("status"), TrimOrNull(row["STATUS"])),
            (Value.Of("credit_limit"), row["CREDITLIMIT"]),
            (Value.Of("credit_balance"), row["CREDITBALANCE"]),
            (Value.Of("debit_memo"), row["DEBITMEMO"]),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])));
    }

}
