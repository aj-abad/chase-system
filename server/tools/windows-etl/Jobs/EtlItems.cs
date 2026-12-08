namespace Chase.Etl;

internal sealed class EtlItems(JobContext context) : Job(context)
{
    protected override void InitializeFields()
    {
        SetField("departmentMap", Value.List());
        SetField("classificationMap", Value.List());
        SetField("categoryMap", Value.List());
        SetField("subCategoryMap", Value.List());
    }

    protected override Value LegacyTable()
    {
        return Value.Of("ITEMS");
    }

    protected override Value Model()
    {
        return Value.Of("items");
    }

    protected override Value Handle()
    {
        SetField("departmentMap", Member(Model("departments", "pluck", Value.Of("id"), Value.Of("id")), "toArray"));
        Member(Member(Model("classifications", "with", Value.Of("department")), "get"), "each", Value.Function(arguments23 =>
        {
            Value c = arguments23[0];
            Value deptCode = Value.Nil;
            deptCode = c["department"]["id"];
            SetField("classificationMap", GetField("classificationMap").With(deptCode, GetField("classificationMap")[deptCode].With(c["legacy_code"], c["id"])));
            return Value.Nil;
        }));
        Member(Model("categories", "all"), "each", Value.Function(arguments24 =>
        {
            Value c = arguments24[0];
            SetField("categoryMap", GetField("categoryMap").With(c["classification_id"], GetField("categoryMap")[c["classification_id"]].With(c["legacy_code"], c["id"])));
            return Value.Nil;
        }));
        Member(Model("sub_categories", "all"), "each", Value.Function(arguments25 =>
        {
            Value sc = arguments25[0];
            SetField("subCategoryMap", GetField("subCategoryMap").With(sc["category_id"], GetField("subCategoryMap")[sc["category_id"]].With(sc["legacy_code"], sc["id"])));
            return Value.Nil;
        }));
        return base.Handle();
    }

    protected override Value TransformRow(Value row)
    {
        Value catId = Value.Nil;
        Value classId = Value.Nil;
        Value deptId = Value.Nil;
        Value subCatId = Value.Nil;
        Value suppCode = Value.Nil;
        Value suppId = Value.Nil;
        deptId = Value.Of(GetField("departmentMap")[row["DEPT"]].Raw ?? Value.Nil.Raw);
        classId = (Value.Of(deptId.Truthy && Value.Of(!row["CLASST"].Same(Value.Nil)).Truthy).Truthy ? Value.Of(GetField("classificationMap")[row["DEPT"]][row["CLASST"]].Raw ?? Value.Nil.Raw) : Value.Nil);
        catId = (Value.Of(classId.Truthy && Value.Of(!row["CATEGORY"].Same(Value.Nil)).Truthy).Truthy ? Value.Of(GetField("categoryMap")[classId][row["CATEGORY"]].Raw ?? Value.Nil.Raw) : Value.Nil);
        subCatId = (Value.Of(catId.Truthy && Value.Of(!row["SUBCAT"].Same(Value.Nil)).Truthy).Truthy ? Value.Of(GetField("subCategoryMap")[catId][row["SUBCAT"]].Raw ?? Value.Nil.Raw) : Value.Nil);
        suppCode = TrimOrNull(row["SUPPLIER"]);
        suppId = ResolveSupplierId(suppCode);
        return Value.Row((Value.Of("code"), Value.Of(TrimOrNull(row["CODE"]).Raw ?? Value.Of("").Raw)),
            (Value.Of("alt_code"), TrimOrNull(row["CODE2"])),
            (Value.Of("description"), TrimOrNull(row["DESCLONG"])),
            (Value.Of("short_description"), TrimOrNull(row["DESCSHORT"])),
            (Value.Of("department_id"), deptId),
            (Value.Of("classification_id"), classId),
            (Value.Of("category_id"), catId),
            (Value.Of("sub_category_id"), subCatId),
            (Value.Of("lookup_code"), TrimOrNull(row["LOOKUPCODE"])),
            (Value.Of("color"), TrimOrNull(row["COLOR"])),
            (Value.Of("size"), TrimOrNull(row["SIZE"])),
            (Value.Of("type"), TrimOrNull(row["TYPE"])),
            (Value.Of("form"), TrimOrNull(row["FORM"])),
            (Value.Of("volume"), row["VOLUME"]),
            (Value.Of("volume_uom"), TrimOrNull(row["UOMVOL"])),
            (Value.Of("weight"), row["WEIGHT"]),
            (Value.Of("weight_uom"), TrimOrNull(row["UOMWGT"])),
            (Value.Of("piece_barcode"), TrimOrNull(row["PCCODE"])),
            (Value.Of("piece_price_1"), row["PCSEL1"]),
            (Value.Of("piece_price_2"), row["PCSEL2"]),
            (Value.Of("piece_price_3"), row["PCSEL3"]),
            (Value.Of("piece_price_4"), row["PCSEL4"]),
            (Value.Of("piece_price_5"), row["PCSEL5"]),
            (Value.Of("piece_price_6"), row["PCSEL6"]),
            (Value.Of("piece_price_7"), row["PCSEL7"]),
            (Value.Of("case_barcode"), TrimOrNull(row["CSCODE"])),
            (Value.Of("case_conversion"), row["CSCONV"]),
            (Value.Of("case_price_1"), row["CSSEL1"]),
            (Value.Of("case_price_2"), row["CSSEL2"]),
            (Value.Of("case_price_3"), row["CSSEL3"]),
            (Value.Of("case_price_4"), row["CSSEL4"]),
            (Value.Of("case_price_5"), row["CSSEL5"]),
            (Value.Of("case_price_6"), row["CSSEL6"]),
            (Value.Of("case_price_7"), row["CSSEL7"]),
            (Value.Of("whole_barcode"), TrimOrNull(row["WHCODE"])),
            (Value.Of("whole_conversion"), row["WHCONV"]),
            (Value.Of("whole_price_1"), row["WHSEL1"]),
            (Value.Of("whole_price_2"), row["WHSEL2"]),
            (Value.Of("whole_price_3"), row["WHSEL3"]),
            (Value.Of("whole_price_4"), row["WHSEL4"]),
            (Value.Of("whole_price_5"), row["WHSEL5"]),
            (Value.Of("whole_price_6"), row["WHSEL6"]),
            (Value.Of("whole_price_7"), row["WHSEL7"]),
            (Value.Of("price_conversion_9"), row["SELCONV9"]),
            (Value.Of("price_10"), row["SELPRICE10"]),
            (Value.Of("price_10_uom"), TrimOrNull(row["SELUOM10"])),
            (Value.Of("price_conversion_10"), row["SELCONV10"]),
            (Value.Of("supplier_id"), suppId),
            (Value.Of("order_minimum"), row["ORDMIN"]),
            (Value.Of("order_uom"), TrimOrNull(row["ORDUOM"])),
            (Value.Of("order_conversion"), row["ORDCONV"]),
            (Value.Of("supplier_cost"), row["SUPPCOST"]),
            (Value.Of("cost_discount"), row["COSTDISC"]),
            (Value.Of("cost_add"), row["COSTADD"]),
            (Value.Of("cost_net"), row["COSTNET"]),
            (Value.Of("unit_supplier_cost"), row["USUPPCOST"]),
            (Value.Of("unit_cost_discount"), row["UCOSTDISC"]),
            (Value.Of("unit_cost_add"), row["UCOSTADD"]),
            (Value.Of("unit_cost_net"), row["UCOSTNET"]),
            (Value.Of("taxable"), Value.Of(row["TAXABLE"].Truthy)),
            (Value.Of("markup_1"), row["MARKUP1"]),
            (Value.Of("markup_2"), row["MARKUP2"]),
            (Value.Of("markup_3"), row["MARKUP3"]),
            (Value.Of("markup_4"), row["MARKUP4"]),
            (Value.Of("markup_5"), row["MARKUP5"]),
            (Value.Of("markup_6"), row["MARKUP6"]),
            (Value.Of("markup_7"), row["MARKUP7"]),
            (Value.Of("markup_8"), row["MARKUP8"]),
            (Value.Of("markup_9"), row["MARKUP9"]),
            (Value.Of("markup_10"), row["MARKUP10"]),
            (Value.Of("discount_1"), row["DISC1"]),
            (Value.Of("discount_2"), row["DISC2"]),
            (Value.Of("discount_3"), row["DISC3"]),
            (Value.Of("discount_4"), row["DISC4"]),
            (Value.Of("discount_5"), row["DISC5"]),
            (Value.Of("discount_amount"), row["DISCAMT"]),
            (Value.Of("addon_1"), row["ADD1"]),
            (Value.Of("addon_2"), row["ADD2"]),
            (Value.Of("addon_3"), row["ADD3"]),
            (Value.Of("addon_4"), row["ADD4"]),
            (Value.Of("addon_5"), row["ADD5"]),
            (Value.Of("addon_amount"), row["ADDAMT"]),
            (Value.Of("stock_selling_area"), row["STOCKSA"]),
            (Value.Of("stock_stockroom"), row["STOCKSR"]),
            (Value.Of("stock_bin"), row["STOCKBIN"]),
            (Value.Of("stock_bad_order"), row["STOCKBO"]),
            (Value.Of("stock_book"), row["STOCKBOOK"]),
            (Value.Of("stock_reorder_point"), row["STOCKROP"]),
            (Value.Of("stock_limit"), row["STOCKLIMIT"]),
            (Value.Of("stock_on_order"), row["STOCKONORD"]),
            (Value.Of("inactive"), Value.Of(row["INACTIVE"].Truthy)),
            (Value.Of("track_inventory"), Value.Of(row["TRACKINV"].Truthy)),
            (Value.Of("with_alias"), Value.Of(row["WITHALIAS"].Truthy)),
            (Value.Of("with_serial"), Value.Of(row["WITHSERIAL"].Truthy)),
            (Value.Of("with_expiry"), Value.Of(row["WITHEXPIRY"].Truthy)),
            (Value.Of("senior_discount"), Value.Of(row["SENIORDISC"].Truthy)),
            (Value.Of("multi_supplier"), Value.Of(row["MULTISUPP"].Truthy)),
            (Value.Of("tag"), TrimOrNull(row["TAG"])),
            (Value.Of("created_by"), ResolveUserId(row["CREATEDUSER"])),
            (Value.Of("updated_by"), ResolveUserId(row["UPDATEDUSER"])),
            (Value.Of("last_delivered_by_id"), ResolveUserId(row["DELIVEREDUSER"])),
            (Value.Of("last_delivered_at"), LegacyDateTime(row["DELIVEREDDATE"], row["DELIVEREDTIME"])),
            (Value.Of("last_sold_by_id"), ResolveUserId(row["SOLDUSER"])),
            (Value.Of("last_sold_at"), LegacyDateTime(row["SOLDDATE"], row["SOLDTIME"])),
            (Value.Of("last_inventory_by_id"), ResolveUserId(row["INVENTORYUSER"])),
            (Value.Of("last_inventory_at"), LegacyDateTime(row["INVENTORYDATE"], row["INVENTORYTIME"])),
            (Value.Of("last_adjusted_by_id"), ResolveUserId(row["ADJUSTUSER"])),
            (Value.Of("last_adjusted_at"), LegacyDateTime(row["ADJUSTDATE"], row["ADJUSTTIME"])),
            (Value.Of("created_at"), LegacyDateTime(row["CREATEDDATE"], row["CREATEDTIME"])),
            (Value.Of("updated_at"), LegacyDateTime(row["UPDATEDDATE"], row["UPDATEDTIME"])));
    }

}
