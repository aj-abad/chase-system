namespace Chase.Etl;

internal sealed class EtlCustomers(JobContext context) : Job(context)
{
    protected override int ChunkSize => 50000;
    protected override void InitializeFields()
    {
        SetField("customerTypeMap", Value.List());
    }

    protected override Value LegacyTable()
    {
        return Value.Of("CUSTOMER");
    }

    protected override Value Model()
    {
        return Value.Of("customers");
    }

    protected override Value Handle()
    {
        SetField("customerTypeMap", Member(Model("customer_types", "pluck", Value.Of("id"), Value.Of("code")), "toArray"));
        return base.Handle();
    }

    protected override Value TransformRow(Value row)
    {
        Value custGrp = Value.Nil;
        Value custGrpId = Value.Nil;
        Value custType = Value.Nil;
        Value custTypeId = Value.Nil;
        Value salesmanCode = Value.Nil;
        Value salesmanId = Value.Nil;
        salesmanCode = TrimOrNull(row["SALESMAN"]);
        salesmanId = ResolveSalesmanId(salesmanCode);
        custType = TrimOrNull(row["CUSTTYPE"]);
        custTypeId = (custType.Truthy ? Value.Of(GetField("customerTypeMap")[custType].Raw ?? Value.Nil.Raw) : Value.Nil);
        custGrp = TrimOrNull(row["CUSTGRP"]);
        custGrpId = ResolveCustomerGroupId(custGrp);
        return Value.Row((Value.Of("code"), Value.Of(LegacyCustomerCode(row["CODE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("name"), TrimOrNull(row["NAME"])),
            (Value.Of("address_1"), TrimOrNull(row["ADDRESS1"])),
            (Value.Of("address_2"), TrimOrNull(row["ADDRESS2"])),
            (Value.Of("area_code"), TrimOrNull(row["AREACODE"])),
            (Value.Of("zip_code"), TrimOrNull(row["ZIPCODE"])),
            (Value.Of("price_matrix"), NullIfZero(row["PRCMATRX"])),
            (Value.Of("price_scheme"), NullIfZero(row["PRCSCHM"])),
            (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
            (Value.Of("account_number"), TrimOrNull(row["ACCTNO"])),
            (Value.Of("contact"), TrimOrNull(row["CONTACT"])),
            (Value.Of("email"), TrimOrNull(row["EMAIL"])),
            (Value.Of("phone_1"), TrimOrNull(row["PHONE1"])),
            (Value.Of("phone_2"), TrimOrNull(row["PHONE2"])),
            (Value.Of("phone_3"), TrimOrNull(row["PHONE3"])),
            (Value.Of("salesman_id"), salesmanId),
            (Value.Of("customer_group_id"), custGrpId),
            (Value.Of("customer_type_id"), custTypeId),
            (Value.Of("discount_1"), row["DISC1"]),
            (Value.Of("discount_2"), row["DISC2"]),
            (Value.Of("discount_3"), row["DISC3"]),
            (Value.Of("terms"), row["TERMS"]),
            (Value.Of("terms_description"), TrimOrNull(row["TERMSDESC"])),
            (Value.Of("credit_limit"), row["CREDITLIMIT"]),
            (Value.Of("credit_balance"), row["CREDITBALANCE"]),
            (Value.Of("credit_memo"), row["CREDITMEMO"]),
            (Value.Of("deposit"), row["DEPOSIT"]),
            (Value.Of("principal_amount"), row["PRINCIPALAMT"]),
            (Value.Of("penalty_amount"), row["PENALTYAMT"]),
            (Value.Of("due_amount"), row["DUEAMT"]),
            (Value.Of("due_date"), LegacyDate(row["DUEDATE"])),
            (Value.Of("tin"), TrimOrNull(row["TIN"])),
            (Value.Of("status"), TrimOrNull(row["STATUS"])),
            (Value.Of("senior"), Value.Of(row["SENIOR"].Truthy)),
            (Value.Of("points_enabled"), Value.Of(row["POINTS"].Truthy)),
            (Value.Of("credit_enabled"), Value.Of(row["CREDIT"].Truthy)),
            (Value.Of("wholesale"), Value.Of(row["WHOLESALE"].Truthy)),
            (Value.Of("discount_enabled"), Value.Of(row["DISCOUNT"].Truthy)),
            (Value.Of("pay_type"), TrimOrNull(row["PAYTYPE"])),
            (Value.Of("sc"), row["SC"]),
            (Value.Of("penalty"), row["PENALTY"]),
            (Value.Of("penalty_addon"), row["PENALTYADDON"]),
            (Value.Of("credit_range_1_from"), NullIfZero(row["CRRANGE11"])),
            (Value.Of("credit_range_1_to"), NullIfZero(row["CRRANGE12"])),
            (Value.Of("credit_range_2_from"), NullIfZero(row["CRRANGE21"])),
            (Value.Of("credit_range_2_to"), NullIfZero(row["CRRANGE22"])),
            (Value.Of("pay_count"), NullIfZero(row["PAYCNT"])),
            (Value.Of("payment_schedule_1"), NullIfZero(row["PSCHED1"])),
            (Value.Of("payment_schedule_2"), NullIfZero(row["PSCHED2"])),
            (Value.Of("picture_path"), TrimOrNull(row["PATHPICTURE"])),
            (Value.Of("area_name"), TrimOrNull(row["AREA"])),
            (Value.Of("route_id"), ResolveRouteId(row["ROUTE"])),
            (Value.Of("print_type"), NullIfZero(row["PRINTTYPE"])),
            (Value.Of("invoicing"), EtlPicklists.MapInvoicing(NullIfZero(row["SITYPE"]))),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"])));
    }

}
