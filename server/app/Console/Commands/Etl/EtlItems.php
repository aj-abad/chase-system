<?php

namespace App\Console\Commands\Etl;

use App\Models\Category;
use App\Models\Classification;
use App\Models\Department;
use App\Models\Item;
use App\Models\SubCategory;

class EtlItems extends EtlCommand
{
    protected $signature = 'etl:items {--fresh : Truncate target table first}';

    protected $description = 'Migrate ITEMS from legacy SQL Server to items';

    private array $departmentMap = [];

    private array $classificationMap = [];

    private array $categoryMap = [];

    private array $subCategoryMap = [];

    protected function legacyTable(): string
    {
        return 'ITEMS';
    }

    protected function model(): string
    {
        return Item::class;
    }

    public function handle(): int
    {
        // Department id == legacy code (preserved as PK), so this map is identity.
        $this->departmentMap = Department::pluck('id', 'id')->toArray();

        Classification::with('department')->get()->each(function ($c) {
            $deptCode = $c->department->id;
            $this->classificationMap[$deptCode][$c->legacy_code] = $c->id;
        });

        Category::all()->each(function ($c) {
            $this->categoryMap[$c->classification_id][$c->legacy_code] = $c->id;
        });

        SubCategory::all()->each(function ($sc) {
            $this->subCategoryMap[$sc->category_id][$sc->legacy_code] = $sc->id;
        });

        return parent::handle();
    }

    protected function transformRow(object $row): array
    {
        $deptId = $this->departmentMap[$row->DEPT] ?? null;
        $classId = ($deptId && $row->CLASST !== null) ? ($this->classificationMap[$row->DEPT][$row->CLASST] ?? null) : null;
        $catId = ($classId && $row->CATEGORY !== null) ? ($this->categoryMap[$classId][$row->CATEGORY] ?? null) : null;
        $subCatId = ($catId && $row->SUBCAT !== null) ? ($this->subCategoryMap[$catId][$row->SUBCAT] ?? null) : null;
        $suppCode = $this->trimOrNull($row->SUPPLIER);
        $suppId = $this->resolveSupplierId($suppCode);

        return [
            'code' => $this->trimOrNull($row->CODE) ?? '',
            'alt_code' => $this->trimOrNull($row->CODE2),
            'description' => $this->trimOrNull($row->DESCLONG),
            'short_description' => $this->trimOrNull($row->DESCSHORT),
            'department_id' => $deptId,
            'classification_id' => $classId,
            'category_id' => $catId,
            'sub_category_id' => $subCatId,
            'lookup_code' => $this->trimOrNull($row->LOOKUPCODE),
            'color' => $this->trimOrNull($row->COLOR),
            'size' => $this->trimOrNull($row->SIZE),
            'type' => $this->trimOrNull($row->TYPE),
            'form' => $this->trimOrNull($row->FORM),
            'volume' => $row->VOLUME,
            'volume_uom' => $this->trimOrNull($row->UOMVOL),
            'weight' => $row->WEIGHT,
            'weight_uom' => $this->trimOrNull($row->UOMWGT),

            'piece_barcode' => $this->trimOrNull($row->PCCODE),
            'piece_price_1' => $row->PCSEL1,
            'piece_price_2' => $row->PCSEL2,
            'piece_price_3' => $row->PCSEL3,
            'piece_price_4' => $row->PCSEL4,
            'piece_price_5' => $row->PCSEL5,
            'piece_price_6' => $row->PCSEL6,
            'piece_price_7' => $row->PCSEL7,

            'case_barcode' => $this->trimOrNull($row->CSCODE),
            'case_conversion' => $row->CSCONV,
            'case_price_1' => $row->CSSEL1,
            'case_price_2' => $row->CSSEL2,
            'case_price_3' => $row->CSSEL3,
            'case_price_4' => $row->CSSEL4,
            'case_price_5' => $row->CSSEL5,
            'case_price_6' => $row->CSSEL6,
            'case_price_7' => $row->CSSEL7,

            'whole_barcode' => $this->trimOrNull($row->WHCODE),
            'whole_conversion' => $row->WHCONV,
            'whole_price_1' => $row->WHSEL1,
            'whole_price_2' => $row->WHSEL2,
            'whole_price_3' => $row->WHSEL3,
            'whole_price_4' => $row->WHSEL4,
            'whole_price_5' => $row->WHSEL5,
            'whole_price_6' => $row->WHSEL6,
            'whole_price_7' => $row->WHSEL7,

            'price_conversion_9' => $row->SELCONV9,
            'price_10' => $row->SELPRICE10,
            'price_10_uom' => $this->trimOrNull($row->SELUOM10),
            'price_conversion_10' => $row->SELCONV10,

            'supplier_id' => $suppId,
            'order_minimum' => $row->ORDMIN,
            'order_uom' => $this->trimOrNull($row->ORDUOM),
            'order_conversion' => $row->ORDCONV,
            'supplier_cost' => $row->SUPPCOST,
            'cost_discount' => $row->COSTDISC,
            'cost_add' => $row->COSTADD,
            'cost_net' => $row->COSTNET,
            'unit_supplier_cost' => $row->USUPPCOST,
            'unit_cost_discount' => $row->UCOSTDISC,
            'unit_cost_add' => $row->UCOSTADD,
            'unit_cost_net' => $row->UCOSTNET,

            'taxable' => (bool) $row->TAXABLE,

            'markup_1' => $row->MARKUP1,
            'markup_2' => $row->MARKUP2,
            'markup_3' => $row->MARKUP3,
            'markup_4' => $row->MARKUP4,
            'markup_5' => $row->MARKUP5,
            'markup_6' => $row->MARKUP6,
            'markup_7' => $row->MARKUP7,
            'markup_8' => $row->MARKUP8,
            'markup_9' => $row->MARKUP9,
            'markup_10' => $row->MARKUP10,

            'discount_1' => $row->DISC1,
            'discount_2' => $row->DISC2,
            'discount_3' => $row->DISC3,
            'discount_4' => $row->DISC4,
            'discount_5' => $row->DISC5,
            'discount_amount' => $row->DISCAMT,

            'addon_1' => $row->ADD1,
            'addon_2' => $row->ADD2,
            'addon_3' => $row->ADD3,
            'addon_4' => $row->ADD4,
            'addon_5' => $row->ADD5,
            'addon_amount' => $row->ADDAMT,

            'stock_selling_area' => $row->STOCKSA,
            'stock_stockroom' => $row->STOCKSR,
            'stock_bin' => $row->STOCKBIN,
            'stock_bad_order' => $row->STOCKBO,
            'stock_book' => $row->STOCKBOOK,
            'stock_reorder_point' => $row->STOCKROP,
            'stock_limit' => $row->STOCKLIMIT,
            'stock_on_order' => $row->STOCKONORD,

            'inactive' => (bool) $row->INACTIVE,
            'track_inventory' => (bool) $row->TRACKINV,
            'with_alias' => (bool) $row->WITHALIAS,
            'with_serial' => (bool) $row->WITHSERIAL,
            'with_expiry' => (bool) $row->WITHEXPIRY,
            'senior_discount' => (bool) $row->SENIORDISC,
            'multi_supplier' => (bool) $row->MULTISUPP,
            'tag' => $this->trimOrNull($row->TAG),

            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
            'last_delivered_by_id' => $this->resolveUserId($row->DELIVEREDUSER),
            'last_delivered_at' => $this->legacyDateTime($row->DELIVEREDDATE, $row->DELIVEREDTIME),
            'last_sold_by_id' => $this->resolveUserId($row->SOLDUSER),
            'last_sold_at' => $this->legacyDateTime($row->SOLDDATE, $row->SOLDTIME),
            'last_inventory_by_id' => $this->resolveUserId($row->INVENTORYUSER),
            'last_inventory_at' => $this->legacyDateTime($row->INVENTORYDATE, $row->INVENTORYTIME),
            'last_adjusted_by_id' => $this->resolveUserId($row->ADJUSTUSER),
            'last_adjusted_at' => $this->legacyDateTime($row->ADJUSTDATE, $row->ADJUSTTIME),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME),
        ];
    }
}
