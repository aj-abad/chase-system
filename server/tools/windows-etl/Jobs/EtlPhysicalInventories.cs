namespace Chase.Etl;

internal sealed class EtlPhysicalInventories(JobContext context) : Job(context)
{
    protected override Value LegacyTable()
    {
        return Value.Of("TPI1");
    }

    protected override Value Model()
    {
        return Value.Of("physical_inventories");
    }

    protected override Value TransformRow(Value row)
    {
        return Value.List();
    }

    protected override Value Handle()
    {
        Value headerMap = Value.Nil;
        Value itemMap = Value.Nil;
        Value now = Value.Nil;
        LoadUserMap();
        itemMap = BuildMap(Value.Of("items"), Value.Of("id"), Value.Of("code"), Value.Function(arguments36 =>
        {
            Value query = arguments36[0];
            return Member(query, "whereNotNull", Value.Of("code"));
        }));
        now = Member(Fn("now"), "toDateTimeString");
        Info(Value.Of("Migrating TPI1 (physical inventories)..."));
        MigrateTable(Value.Of("TPI1"), Value.Of("physical_inventories"), Value.Of("DOCNO"), Value.Of(1000), Value.Function(arguments37 =>
        {
            Value row = arguments37[0];
            return Value.Row((Value.Of("id"), row["DOCNO"]),
                    (Value.Of("doc_date"), LegacyDate(row["PIDATE"])),
                    (Value.Of("supplier_id"), ResolveSupplierId(row["SCODE"])),
                    (Value.Of("department"), NullIfZero(row["DEPT"])),
                    (Value.Of("location"), TrimOrNull(row["LOCATION"])),
                    (Value.Of("doc_status_id"), ResolveDocStatusId(row["DOCSTAT"])),
                    (Value.Of("remarks"), TrimOrNull(row["REMARKS"])),
                    (Value.Of("posted_by_id"), ResolveUserId(row["POSTEDUSER"])),
                    (Value.Of("posted_at"), LegacyDateTime(row["POSTEDDATE"], row["POSTEDTIME"])),
                    (Value.Of("printed_by_id"), ResolveUserId(row["PRINTEDUSER"])),
                    (Value.Of("printed_at"), LegacyDateTime(row["PRINTEDDATE"], row["PRINTEDTIME"])),
                    (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
                    (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
                    (Value.Of("deleted_at"), (NullIfZero(row["CANCELLEDDATE"]).Truthy ? LegacyDateTime(row["CANCELLEDDATE"], row["CANCELLEDTIME"]) : Value.Nil)),
                    (Value.Of("cancelled_reason"), TrimOrNull(row["CANCELLEDREASON"])),
                    (Value.Of("created_at"), Value.Of(LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"]).Raw ?? now.Raw)),
                    (Value.Of("updated_at"), Value.Of(LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"]).Raw ?? now.Raw)));
        }));
        headerMap = BuildMap(Value.Of("physical_inventories"), Value.Of("id"), Value.Of("id"));
        Info(Value.Of("Migrating TPI2 (physical inventory items)..."));
        MigrateTable(Value.Of("TPI2"), Value.Of("physical_inventory_items"), Value.List(Value.Of("DOCNO"), Value.Of("RECNO")), Value.Of(1000), Value.Function(arguments38 =>
        {
            Value row = arguments38[0];
            Value headerId = Value.Nil;
            Value itemCode = Value.Nil;
            headerId = Value.Of(headerMap[row["DOCNO"]].Raw ?? Value.Nil.Raw);
            if (Value.Of(headerId.Same(Value.Nil)).Truthy)
            {
                return Value.Nil;
            }
            itemCode = TrimOrNull(row["ITEMCODE"]);
            return Value.Row((Value.Of("physical_inventory_id"), headerId),
                    (Value.Of("line_number"), row["RECNO"]),
                    (Value.Of("item_id"), (itemCode.Truthy ? Value.Of(itemMap[itemCode].Raw ?? Value.Nil.Raw) : Value.Nil)),
                    (Value.Of("item_description"), TrimOrNull(row["ITEMDESC"])),
                    (Value.Of("qty"), row["QTYW"]),
                    (Value.Of("uom"), TrimOrNull(row["UOMW"])),
                    (Value.Of("conversion"), row["CONVW"]),
                    (Value.Of("warehouse_uom"), TrimOrNull(row["UOMW"])),
                    (Value.Of("warehouse_conversion"), row["CONVW"]),
                    (Value.Of("system_qty"), row["QTYW"]),
                    (Value.Of("counted_qty"), row["QTYL"]),
                    (Value.Of("count_uom"), TrimOrNull(row["UOML"])),
                    (Value.Of("count_conversion"), row["CONVL"]),
                    (Value.Of("variance"), row["FCOUNT"]),
                    (Value.Of("final_count"), row["FCOUNT"]),
                    (Value.Of("unit_cost"), row["UNITCOST"]),
                    (Value.Of("unit_price"), row["UNITPRICE"]),
                    (Value.Of("supplier_id"), ResolveSupplierId(row["SUPPCODE"])),
                    (Value.Of("department"), NullIfZero(row["DEPT"])),
                    (Value.Of("classification"), NullIfZero(row["CLASST"])),
                    (Value.Of("category"), NullIfZero(row["CATEGORY"])),
                    (Value.Of("sub_category"), NullIfZero(row["SUBCAT"])),
                    (Value.Of("item_type"), TrimOrNull(row["ITEMTYPE"])),
                    (Value.Of("taxable"), Value.Of(row["TAXABLE"].Truthy)),
                    (Value.Of("tag"), TrimOrNull(row["TAG"])),
                    (Value.Of("is_processed"), Value.Of(row["PTAG"].Truthy)),
                    (Value.Of("created_at"), now),
                    (Value.Of("updated_at"), now));
        }));
        return Value.Of(0);
    }

}
