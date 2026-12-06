<?php

use App\Http\Controllers\ArLedgerController;
use App\Http\Controllers\ArPaymentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashierDepositController;
use App\Http\Controllers\CashierSwitchingController;
use App\Http\Controllers\ChequeController;
use App\Http\Controllers\CreditMemoController;
use App\Http\Controllers\CreditNoteController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerDiscountController;
use App\Http\Controllers\CustomerValueCardController;
use App\Http\Controllers\DamageMemoController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\DispatchClearingController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LocationTransferController;
use App\Http\Controllers\Lookup\AddOnController;
use App\Http\Controllers\Lookup\ArCodeController;
use App\Http\Controllers\Lookup\AreaController;
use App\Http\Controllers\Lookup\BadOrderTypeController;
use App\Http\Controllers\Lookup\BankController;
use App\Http\Controllers\Lookup\BranchController;
use App\Http\Controllers\Lookup\CategoryController;
use App\Http\Controllers\Lookup\ChartAccountLookupController;
use App\Http\Controllers\Lookup\ClassificationController;
use App\Http\Controllers\Lookup\CnCustomerLookupController;
use App\Http\Controllers\Lookup\CompanyController;
use App\Http\Controllers\Lookup\CustomerGroupController;
use App\Http\Controllers\Lookup\CustomerTypeController;
use App\Http\Controllers\Lookup\DeductionNatureLookupController;
use App\Http\Controllers\Lookup\DepartmentController;
use App\Http\Controllers\Lookup\DepositoryAccountController;
use App\Http\Controllers\Lookup\DiscountController;
use App\Http\Controllers\Lookup\ItemTypeController;
use App\Http\Controllers\Lookup\ModuleController;
use App\Http\Controllers\Lookup\PrincipalLookupController;
use App\Http\Controllers\Lookup\ProgramLookupController;
use App\Http\Controllers\Lookup\RoundingRuleController;
use App\Http\Controllers\Lookup\RouteController;
use App\Http\Controllers\Lookup\SalesmanController;
use App\Http\Controllers\Lookup\SalesmanGroupController;
use App\Http\Controllers\Lookup\SalesmanPhoneController;
use App\Http\Controllers\Lookup\SiteLookupController;
use App\Http\Controllers\Lookup\StockLocationController;
use App\Http\Controllers\Lookup\SubCategoryController;
use App\Http\Controllers\Lookup\TeamLeaderController;
use App\Http\Controllers\Lookup\UnitOfMeasureController;
use App\Http\Controllers\Lookup\VehicleController;
use App\Http\Controllers\Lookup\VendorLookupController;
use App\Http\Controllers\MiscStockInController;
use App\Http\Controllers\MiscStockOutController;
use App\Http\Controllers\OrderSlipController;
use App\Http\Controllers\PhysicalInventoryController;
use App\Http\Controllers\PicklistController;
use App\Http\Controllers\PickupAuthorityController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\Rbac\RoleController;
use App\Http\Controllers\RemittanceController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\SalesInvoiceController;
use App\Http\Controllers\ServicingOrderController;
use App\Http\Controllers\SmsBadOrderController;
use App\Http\Controllers\SmsMessageController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockReceivingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransferInController;
use App\Http\Controllers\TransferOutController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ValuePointController;
use App\Http\Controllers\VanLoadingController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\WarehouseManifestController;
use App\Http\Middleware\AuthorizeRoute;
use App\Models\DiscountTag;
use App\Models\DocStatus;
use App\Models\MovementType;
use App\Models\PayStatus;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', AuthorizeRoute::class])->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/user/change-password', [AuthController::class, 'changePassword']);

    // ---- Access control (RBAC admin) — SYSTEM / ADMINISTRATOR / SUPERVISORY ----
    Route::get('rbac/catalog', [RoleController::class, 'catalog'])->middleware('permission:roles.view');
    Route::get('roles', [RoleController::class, 'index'])->middleware('permission:roles.view');
    Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->middleware('permission:roles.edit');
    Route::get('users', [UserController::class, 'index'])->middleware('permission:users.view');
    Route::get('users/{user}', [UserController::class, 'show'])->middleware('permission:users.view');
    Route::post('users', [UserController::class, 'store'])->middleware('permission:users.create');
    Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:users.edit');
    Route::put('users/{user}/password', [UserController::class, 'setPassword'])->middleware('permission:users.edit');
    Route::put('users/{user}/permissions', [UserController::class, 'updatePermissions'])->middleware('permission:users.edit');

    Route::get('/time', fn () => [
        'datetime' => now()->setTimezone('Asia/Manila')->format('Y-m-d\TH:i:sP'),
        'timezone' => 'Asia/Manila',
    ]);

    // Lookup tables — Customer
    Route::apiResource('customer-types', CustomerTypeController::class);
    Route::apiResource('customer-groups', CustomerGroupController::class);
    Route::apiResource('areas', AreaController::class);
    Route::apiResource('routes', RouteController::class);

    // Lookup tables — Product hierarchy
    Route::apiResource('departments', DepartmentController::class);
    Route::apiResource('classifications', ClassificationController::class);
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('sub-categories', SubCategoryController::class);

    // Lookup tables — Inventory & Operations
    Route::apiResource('units-of-measure', UnitOfMeasureController::class);
    Route::apiResource('bad-order-types', BadOrderTypeController::class);
    Route::apiResource('item-types', ItemTypeController::class);

    // doc_statuses — read-only lookup, ordered by workflow display_order
    Route::get('doc-statuses', fn () => DocStatus::all());

    // pay_statuses — read-only lookup, ordered by workflow display_order
    Route::get('pay-statuses', fn () => PayStatus::all());

    Route::get('movement-types', fn () => MovementType::all());
    Route::get('discount-tags', fn () => DiscountTag::all());

    // Accounting reference lookups — read-only pickers for vouchers & credit notes.
    // Support ?search= (ilike) and ?per_page= (paginated dropdown search).
    Route::get('vendors', [VendorLookupController::class, 'index']);
    Route::get('chart-accounts', [ChartAccountLookupController::class, 'index']);
    Route::get('deduction-natures', [DeductionNatureLookupController::class, 'index']);
    Route::get('sites', [SiteLookupController::class, 'index']);
    Route::get('cn-customers', [CnCustomerLookupController::class, 'index']);
    Route::get('principals', [PrincipalLookupController::class, 'index']);
    Route::get('programs', [ProgramLookupController::class, 'index']);

    // Lookup tables — Organization
    Route::apiResource('branches', BranchController::class);
    Route::apiResource('vehicles', VehicleController::class);
    Route::apiResource('salesman-groups', SalesmanGroupController::class);
    Route::apiResource('salesmen', SalesmanController::class);
    Route::apiResource('salesman-phones', SalesmanPhoneController::class);

    // SMS order ingestion — operator inbox (legacy PCTRL/PCTRLX rebuild)
    Route::get('sms-messages/summary', [SmsMessageController::class, 'summary']);
    Route::post('sms-messages/ingest', [SmsMessageController::class, 'ingest']);
    Route::post('sms-messages/{smsMessage}/reprocess', [SmsMessageController::class, 'reprocess']);
    Route::get('sms-messages', [SmsMessageController::class, 'index']);
    Route::get('sms-messages/{smsMessage}', [SmsMessageController::class, 'show']);

    // SMS bad-order (AB) review queue
    Route::get('sms-bad-orders/summary', [SmsBadOrderController::class, 'summary']);
    Route::post('sms-bad-orders/{smsMessage}/resolve', [SmsBadOrderController::class, 'resolve']);
    Route::post('sms-bad-orders/{smsMessage}/dismiss', [SmsBadOrderController::class, 'dismiss']);
    Route::post('sms-bad-orders/{smsMessage}/reopen', [SmsBadOrderController::class, 'reopen']);
    Route::get('sms-bad-orders', [SmsBadOrderController::class, 'index']);
    Route::get('sms-bad-orders/{smsMessage}', [SmsBadOrderController::class, 'show']);

    Route::apiResource('team-leaders', TeamLeaderController::class);

    // Lookup tables — Financial
    Route::apiResource('ar-codes', ArCodeController::class);
    Route::apiResource('companies', CompanyController::class);
    Route::apiResource('banks', BankController::class);
    Route::apiResource('depository-accounts', DepositoryAccountController::class);
    Route::apiResource('discounts', DiscountController::class);
    Route::apiResource('add-ons', AddOnController::class);
    Route::apiResource('rounding-rules', RoundingRuleController::class);

    // Lookup tables — System
    Route::apiResource('modules', ModuleController::class);
    Route::apiResource('stock-locations', StockLocationController::class);

    // Master Data
    Route::get('items/barcode/{code}', [ItemController::class, 'barcode']);
    Route::apiResource('items', ItemController::class);
    Route::get('items/{item}/price', [ItemController::class, 'price']);
    Route::get('items/{item}/cost', [ItemController::class, 'cost']);
    Route::get('items/{item}/stock', [ItemController::class, 'stock']);
    Route::get('items/{item}/booked-order-slips', [ItemController::class, 'bookedOrderSlips']);
    Route::get('items/{item}/ledger', [ItemController::class, 'ledger']);
    Route::get('items/{item}/sales-statistics', [ItemController::class, 'salesStatistics']);
    Route::get('items/{item}/off-take', [ItemController::class, 'offTake']);
    Route::get('items/{item}/cost-history', [ItemController::class, 'costHistory']);
    Route::get('items/{item}/purchase-history', [ItemController::class, 'purchaseHistory']);
    Route::get('items/{item}/locations', [ItemController::class, 'locations']);
    Route::get('items/{item}/audit-trails', [ItemController::class, 'auditTrails']);
    Route::get('customers/{customer}/ledger', [CustomerController::class, 'ledger']);
    Route::get('customers/{customer}/history', [CustomerController::class, 'history']);
    Route::apiResource('customers', CustomerController::class);
    Route::get('suppliers/{supplier}/ledger', [SupplierController::class, 'ledger']);
    Route::get('suppliers/{supplier}/history', [SupplierController::class, 'history']);
    Route::apiResource('suppliers', SupplierController::class);

    // Per-customer-per-supplier discounts (legacy CUSTDISC)
    Route::apiResource('customer-discounts', CustomerDiscountController::class);

    // Loyalty — Value Cards & Points
    Route::apiResource('customer-value-cards', CustomerValueCardController::class);
    Route::apiResource('value-points', ValuePointController::class);
    Route::post('value-points/{valuePoint}/post', [ValuePointController::class, 'post']);
    Route::post('value-points/{valuePoint}/cancel', [ValuePointController::class, 'cancel']);

    // Transactions — Order Slips
    Route::get('order-slips/picklist-eligible', [OrderSlipController::class, 'picklistEligible']);
    Route::apiResource('order-slips', OrderSlipController::class);

    Route::get('order-slips/{orderSlip}/audit-trails', [OrderSlipController::class, 'auditTrails']);
    Route::post('order-slips/{orderSlip}/post', [OrderSlipController::class, 'post']);
    Route::post('order-slips/{orderSlip}/unpost', [OrderSlipController::class, 'unpost']);
    Route::post('order-slips/{orderSlip}/cancel', [OrderSlipController::class, 'cancel']);

    // Transactions — Pickup Authorities
    Route::apiResource('pickup-authorities', PickupAuthorityController::class);
    Route::get('pickup-authorities/{pickupAuthority}/audit-trails', [PickupAuthorityController::class, 'auditTrails']);
    Route::post('pickup-authorities/{pickupAuthority}/post', [PickupAuthorityController::class, 'post']);
    Route::post('pickup-authorities/{pickupAuthority}/unpost', [PickupAuthorityController::class, 'unpost']);
    Route::post('pickup-authorities/{pickupAuthority}/cancel', [PickupAuthorityController::class, 'cancel']);
    Route::post('pickup-authorities/{pickupAuthority}/claim', [PickupAuthorityController::class, 'claim']);
    Route::get('pickup-authorities/{pickupAuthority}/returnable-lines', [PickupAuthorityController::class, 'returnableLines']);

    // Transactions — Picklists
    Route::apiResource('picklists', PicklistController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::get('picklists/{picklist}/audit-trails', [PicklistController::class, 'auditTrails']);
    Route::post('picklists/{picklist}/scan', [PicklistController::class, 'scan']);
    Route::post('picklists/{picklist}/team-lead', [PicklistController::class, 'teamLead']);
    Route::post('picklists/{picklist}/clear-misscans', [PicklistController::class, 'clearMisscans']);
    Route::post('picklists/{picklist}/post', [PicklistController::class, 'post']);
    Route::post('picklists/{picklist}/unpost', [PicklistController::class, 'unpost']);
    Route::post('picklists/{picklist}/cancel', [PicklistController::class, 'cancel']);

    // Transactions — Warehouse Release Reports
    Route::get('warehouse-manifests', [WarehouseManifestController::class, 'index']);
    Route::get('warehouse-manifests/{warehouseManifest}', [WarehouseManifestController::class, 'show']);
    Route::get('warehouse-manifests/{warehouseManifest}/audit-trails', [WarehouseManifestController::class, 'auditTrails']);
    Route::post('warehouse-manifests/from-picklist/{picklist}', [WarehouseManifestController::class, 'createFromPicklist']);
    Route::post('warehouse-manifests/{warehouseManifest}/post', [WarehouseManifestController::class, 'post']);
    Route::post('warehouse-manifests/{warehouseManifest}/unpost', [WarehouseManifestController::class, 'unpost']);
    Route::post('warehouse-manifests/{warehouseManifest}/cancel', [WarehouseManifestController::class, 'cancel']);
    Route::delete('warehouse-manifests/{warehouseManifest}', [WarehouseManifestController::class, 'destroy']);
    // Invoice Item List (legacy TWRR): the biller's last chance to correct a
    // released line before the invoice is cut.
    Route::put('warehouse-manifests/{warehouseManifest}/documents/{document}/lines', [WarehouseManifestController::class, 'updateDocumentLines']);

    // Transactions — Sales Invoices
    Route::apiResource('sales-invoices', SalesInvoiceController::class);
    Route::get('sales-invoices/{salesInvoice}/returnable-lines', [SalesInvoiceController::class, 'returnableLines']);
    Route::get('sales-invoices/{salesInvoice}/audit-trails', [SalesInvoiceController::class, 'auditTrails']);
    Route::post('sales-invoices/{salesInvoice}/post', [SalesInvoiceController::class, 'post']);
    Route::post('sales-invoices/{salesInvoice}/unpost', [SalesInvoiceController::class, 'unpost']);
    Route::post('sales-invoices/{salesInvoice}/cancel', [SalesInvoiceController::class, 'cancel']);
    Route::post('sales-invoices/from-wrr/{warehouseManifestDocument}', [SalesInvoiceController::class, 'createFromWrr']);

    // Transactions — Credit Memos
    Route::apiResource('credit-memos', CreditMemoController::class);
    Route::get('credit-memos/{creditMemo}/returnable-lines', [CreditMemoController::class, 'returnableLines']);
    Route::get('credit-memos/{creditMemo}/audit-trails', [CreditMemoController::class, 'auditTrails']);
    Route::post('credit-memos/{creditMemo}/scan', [CreditMemoController::class, 'scan']);
    Route::post('credit-memos/{creditMemo}/clear-misscans', [CreditMemoController::class, 'clearMisscans']);
    Route::post('credit-memos/{creditMemo}/post', [CreditMemoController::class, 'post']);
    Route::post('credit-memos/{creditMemo}/unpost', [CreditMemoController::class, 'unpost']);
    Route::post('credit-memos/{creditMemo}/cancel', [CreditMemoController::class, 'cancel']);

    // Transactions — Vouchers (cn-db AP). CRUD + GL posting/unpost/cancel + audit.
    // Open AP aging — literal path registered before the apiResource so it isn't
    // captured by vouchers/{voucher}.
    Route::get('vouchers/open-ap', [VoucherController::class, 'openAp']);
    Route::apiResource('vouchers', VoucherController::class);
    Route::post('vouchers/{voucher}/post', [VoucherController::class, 'post']);
    Route::post('vouchers/{voucher}/unpost', [VoucherController::class, 'unpost']);
    Route::post('vouchers/{voucher}/cancel', [VoucherController::class, 'cancel']);
    Route::get('vouchers/{voucher}/audit-trails', [VoucherController::class, 'auditTrails']);

    // Vendor ↔ supplier self-service crosswalk (AP linking). auto-link before the
    // {vendor} param route so the literal path isn't captured.
    Route::get('vendor-links', [VendorController::class, 'links']);
    Route::post('vendors/auto-link', [VendorController::class, 'autoLink']);
    Route::put('vendors/{vendor}/supplier', [VendorController::class, 'setSupplier']);

    // Transactions — Credit Notes (cn-db AR). CRUD + finalize/reprint/unpost/cancel + audit.
    Route::apiResource('credit-notes', CreditNoteController::class);
    Route::post('credit-notes/{credit_note}/post', [CreditNoteController::class, 'post']);
    Route::post('credit-notes/{credit_note}/reprint', [CreditNoteController::class, 'reprint']);
    Route::post('credit-notes/{credit_note}/unpost', [CreditNoteController::class, 'unpost']);
    Route::post('credit-notes/{credit_note}/cancel', [CreditNoteController::class, 'cancel']);
    Route::get('credit-notes/{credit_note}/audit-trails', [CreditNoteController::class, 'auditTrails']);

    // Dispatch Clearing
    Route::apiResource('dispatch-clearings', DispatchClearingController::class);
    Route::get('dispatch-clearings/{dispatchClearing}/audit-trails', [DispatchClearingController::class, 'auditTrails']);
    Route::post('dispatch-clearings/{dispatchClearing}/fill', [DispatchClearingController::class, 'fill']);
    Route::post('dispatch-clearings/{dispatchClearing}/lines/{line}/tag-ar', [DispatchClearingController::class, 'tagAr']);
    Route::get('dispatch-clearings/{dispatchClearing}/lines/{line}/applicable-cns', [DispatchClearingController::class, 'applicableCreditNotes']);
    Route::post('dispatch-clearings/{dispatchClearing}/lines/{line}/apply-cn', [DispatchClearingController::class, 'applyCreditNote']);
    Route::post('dispatch-clearings/{dispatchClearing}/lines/{line}/unapply-cn', [DispatchClearingController::class, 'unapplyCreditNote']);
    Route::post('dispatch-clearings/{dispatchClearing}/post', [DispatchClearingController::class, 'post']);
    Route::post('dispatch-clearings/{dispatchClearing}/unpost', [DispatchClearingController::class, 'unpost']);
    Route::post('dispatch-clearings/{dispatchClearing}/surrender', [DispatchClearingController::class, 'surrender']);
    Route::post('dispatch-clearings/{dispatchClearing}/unsurrender', [DispatchClearingController::class, 'unsurrender']);
    Route::post('dispatch-clearings/{dispatchClearing}/cancel', [DispatchClearingController::class, 'cancel']);

    // Remittance Slips
    Route::apiResource('remittances', RemittanceController::class);
    Route::post('remittances/{remittance}/post', [RemittanceController::class, 'post']);
    Route::post('remittances/{remittance}/cancel', [RemittanceController::class, 'cancel']);
    Route::post('remittances/{remittance}/unpost', [RemittanceController::class, 'unpost']);

    // Cashier Deposits
    // Collection-level GET must precede the apiResource so it isn't captured as {cashierDeposit}.
    Route::get('cashier-deposits/on-hand', [CashierDepositController::class, 'onHand']);
    Route::apiResource('cashier-deposits', CashierDepositController::class);
    Route::post('cashier-deposits/{cashierDeposit}/post', [CashierDepositController::class, 'post']);
    Route::post('cashier-deposits/{cashierDeposit}/unpost', [CashierDepositController::class, 'unpost']);

    // Cashier Switchings (cheque switching) — canonical lifecycle.
    Route::get('cashier-switchings/open-remittances', [CashierSwitchingController::class, 'openRemittances']);
    Route::get('cashier-switchings/validate-cheque', [CashierSwitchingController::class, 'validateCheque']);
    Route::apiResource('cashier-switchings', CashierSwitchingController::class);
    Route::get('cashier-switchings/{cashierSwitching}/audit-trails', [CashierSwitchingController::class, 'auditTrails']);
    Route::post('cashier-switchings/{cashierSwitching}/post', [CashierSwitchingController::class, 'post']);
    Route::post('cashier-switchings/{cashierSwitching}/unpost', [CashierSwitchingController::class, 'unpost']);
    Route::post('cashier-switchings/{cashierSwitching}/cancel', [CashierSwitchingController::class, 'cancel']);

    // Cheques (AR cheque register) — canonical lifecycle + clearing/maturity.
    // Collection-level GETs must precede the apiResource so they aren't captured as {cheque}.
    Route::get('cheques/maturity', [ChequeController::class, 'maturity']);
    Route::get('cheques/pdc-ledger', [ChequeController::class, 'pdcLedger']);
    Route::apiResource('cheques', ChequeController::class);
    Route::get('cheques/{cheque}/audit-trails', [ChequeController::class, 'auditTrails']);
    Route::post('cheques/{cheque}/post', [ChequeController::class, 'post']);
    Route::post('cheques/{cheque}/unpost', [ChequeController::class, 'unpost']);
    Route::post('cheques/{cheque}/cancel', [ChequeController::class, 'cancel']);
    Route::post('cheques/{cheque}/deposit', [ChequeController::class, 'deposit']);
    Route::post('cheques/{cheque}/clear', [ChequeController::class, 'clear']);
    Route::post('cheques/{cheque}/bounce', [ChequeController::class, 'bounce']);
    Route::post('cheques/{cheque}/replace', [ChequeController::class, 'replace']);

    // AR Ledgers
    Route::get('ar-ledgers/aging', [ArLedgerController::class, 'aging']);
    Route::get('ar-ledgers/selectable-invoices', [ArLedgerController::class, 'selectableInvoices']);
    Route::apiResource('ar-ledgers', ArLedgerController::class);
    Route::post('ar-ledgers/{arLedger}/post', [ArLedgerController::class, 'post']);
    Route::post('ar-ledgers/{arLedger}/cancel', [ArLedgerController::class, 'cancel']);
    Route::post('ar-ledgers/{arLedger}/unpost', [ArLedgerController::class, 'unpost']);
    Route::post('ar-ledgers/{arLedger}/lines/{line}/pay', [ArLedgerController::class, 'recordPayment']);

    // AR Payments
    Route::apiResource('ar-payments', ArPaymentController::class);
    Route::get('ar-payments/{arPayment}/assignable-cheques', [ArPaymentController::class, 'assignableCheques']);
    Route::put('ar-payments/{arPayment}/cheque-assignments', [ArPaymentController::class, 'saveChequeAssignments']);
    Route::post('ar-payments/{arPayment}/verify', [ArPaymentController::class, 'verify']);
    Route::post('ar-payments/{arPayment}/unverify', [ArPaymentController::class, 'unverify']);
    Route::post('ar-payments/{arPayment}/post', [ArPaymentController::class, 'post']);
    Route::post('ar-payments/{arPayment}/cancel', [ArPaymentController::class, 'cancel']);
    Route::post('ar-payments/{arPayment}/unpost', [ArPaymentController::class, 'unpost']);

    // Purchase Orders
    // Static route first — apiResource's {purchaseOrder} would otherwise swallow
    // "suggested" as an id.
    Route::get('purchase-orders/suggested', [PurchaseOrderController::class, 'suggested']);
    Route::apiResource('purchase-orders', PurchaseOrderController::class);
    Route::get('purchase-orders/{purchaseOrder}/audit-trails', [PurchaseOrderController::class, 'auditTrails']);
    Route::post('purchase-orders/{purchaseOrder}/close', [PurchaseOrderController::class, 'close']);
    Route::post('purchase-orders/{purchaseOrder}/reopen', [PurchaseOrderController::class, 'reopen']);
    Route::post('purchase-orders/{purchaseOrder}/post', [PurchaseOrderController::class, 'post']);
    Route::post('purchase-orders/{purchaseOrder}/unpost', [PurchaseOrderController::class, 'unpost']);
    Route::post('purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel']);

    // Stock Receiving
    Route::apiResource('stock-receivings', StockReceivingController::class);
    Route::get('stock-receivings/{stockReceiving}/audit-trails', [StockReceivingController::class, 'auditTrails']);
    Route::post('stock-receivings/{stockReceiving}/post', [StockReceivingController::class, 'post']);
    Route::post('stock-receivings/{stockReceiving}/unpost', [StockReceivingController::class, 'unpost']);
    Route::post('stock-receivings/{stockReceiving}/cancel', [StockReceivingController::class, 'cancel']);
    Route::post('stock-receivings/from-po/{purchaseOrder}', [StockReceivingController::class, 'createFromPo']);

    // Location Transfers
    Route::apiResource('location-transfers', LocationTransferController::class);
    Route::get('location-transfers/{locationTransfer}/audit-trails', [LocationTransferController::class, 'auditTrails']);
    Route::post('location-transfers/{locationTransfer}/post', [LocationTransferController::class, 'post']);
    Route::post('location-transfers/{locationTransfer}/unpost', [LocationTransferController::class, 'unpost']);
    Route::post('location-transfers/{locationTransfer}/cancel', [LocationTransferController::class, 'cancel']);

    // Transfer Out
    Route::apiResource('transfer-outs', TransferOutController::class);
    Route::post('transfer-outs/{transferOut}/post', [TransferOutController::class, 'post']);
    Route::post('transfer-outs/{transferOut}/cancel', [TransferOutController::class, 'cancel']);
    Route::post('transfer-outs/{transferOut}/unpost', [TransferOutController::class, 'unpost']);
    Route::get('transfer-outs/{transferOut}/audit-trails', [TransferOutController::class, 'auditTrails']);

    // Transfer In
    Route::apiResource('transfer-ins', TransferInController::class);
    Route::post('transfer-ins/{transferIn}/post', [TransferInController::class, 'post']);
    Route::post('transfer-ins/{transferIn}/cancel', [TransferInController::class, 'cancel']);
    Route::post('transfer-ins/from-transfer-out/{transferOut}', [TransferInController::class, 'createFromTransferOut']);
    Route::post('transfer-ins/{transferIn}/unpost', [TransferInController::class, 'unpost']);
    Route::get('transfer-ins/{transferIn}/audit-trails', [TransferInController::class, 'auditTrails']);

    // Stock Adjustments
    Route::apiResource('stock-adjustments', StockAdjustmentController::class);
    Route::post('stock-adjustments/{stockAdjustment}/post', [StockAdjustmentController::class, 'post']);
    Route::post('stock-adjustments/{stockAdjustment}/cancel', [StockAdjustmentController::class, 'cancel']);
    Route::post('stock-adjustments/{stockAdjustment}/unpost', [StockAdjustmentController::class, 'unpost']);
    Route::get('stock-adjustments/{stockAdjustment}/audit-trails', [StockAdjustmentController::class, 'auditTrails']);

    // Physical Inventory
    Route::apiResource('physical-inventories', PhysicalInventoryController::class);
    Route::post('physical-inventories/{physicalInventory}/post', [PhysicalInventoryController::class, 'post']);
    Route::post('physical-inventories/{physicalInventory}/cancel', [PhysicalInventoryController::class, 'cancel']);
    Route::post('physical-inventories/{physicalInventory}/unpost', [PhysicalInventoryController::class, 'unpost']);
    Route::get('physical-inventories/{physicalInventory}/audit-trails', [PhysicalInventoryController::class, 'auditTrails']);

    // Misc Stock In
    Route::apiResource('misc-stock-ins', MiscStockInController::class);
    Route::post('misc-stock-ins/{miscStockIn}/post', [MiscStockInController::class, 'post']);
    Route::post('misc-stock-ins/{miscStockIn}/cancel', [MiscStockInController::class, 'cancel']);
    Route::post('misc-stock-ins/{miscStockIn}/unpost', [MiscStockInController::class, 'unpost']);
    Route::get('misc-stock-ins/{miscStockIn}/audit-trails', [MiscStockInController::class, 'auditTrails']);

    // Misc Stock Out
    Route::apiResource('misc-stock-outs', MiscStockOutController::class);
    Route::post('misc-stock-outs/{miscStockOut}/post', [MiscStockOutController::class, 'post']);
    Route::post('misc-stock-outs/{miscStockOut}/cancel', [MiscStockOutController::class, 'cancel']);
    Route::post('misc-stock-outs/{miscStockOut}/unpost', [MiscStockOutController::class, 'unpost']);
    Route::get('misc-stock-outs/{miscStockOut}/audit-trails', [MiscStockOutController::class, 'auditTrails']);

    Route::post('stock-receivings/{stockReceiving}/scan', [StockReceivingController::class, 'scan']);
    Route::post('stock-receivings/{stockReceiving}/clear-misscans', [StockReceivingController::class, 'clearMisscans']);
    Route::post('stock-receivings/{stockReceiving}/finish-scan', [StockReceivingController::class, 'finishScan']);

    // Damage Memos (Return to Supplier)
    Route::apiResource('damage-memos', DamageMemoController::class);
    Route::get('damage-memos/{damageMemo}/audit-trails', [DamageMemoController::class, 'auditTrails']);
    Route::post('damage-memos/{damageMemo}/scan', [DamageMemoController::class, 'scan']);
    Route::post('damage-memos/{damageMemo}/clear-misscans', [DamageMemoController::class, 'clearMisscans']);
    Route::post('damage-memos/{damageMemo}/post', [DamageMemoController::class, 'post']);
    Route::post('damage-memos/{damageMemo}/unpost', [DamageMemoController::class, 'unpost']);
    Route::post('damage-memos/{damageMemo}/cancel', [DamageMemoController::class, 'cancel']);

    // Servicing Orders (Consignment + Commission) — the canonical home for
    // supplier-servicing documents (retired DebitMemoController / debit_memos,
    // where TDMS1 was briefly mis-migrated). Sources:
    //   - 'formal' (TDMS1/TDMS2): full-data rows, enter at LOADING via store().
    //   - 'scan'  (legacy TSM063): a picker opens a scan-session, counts via
    //             /scan (scan-to-create lines), then /finish-scan hands off
    //             SCAN_STAGED → COMPLETING for the office to /complete → LOADING.
    //             See TSM063_SCAN_SERVICING_FINDINGS.md.
    // scan-session is a static route — declare it before the {servicingOrder}
    // wildcards so it can't be swallowed as an id.
    Route::post('servicing-orders/scan-session', [ServicingOrderController::class, 'scanSession']);
    Route::apiResource('servicing-orders', ServicingOrderController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::get('servicing-orders/{servicingOrder}/audit-trails', [ServicingOrderController::class, 'auditTrails']);
    Route::post('servicing-orders/{servicingOrder}/scan', [ServicingOrderController::class, 'scan']);
    Route::post('servicing-orders/{servicingOrder}/clear-misscans', [ServicingOrderController::class, 'clearMisscans']);
    Route::post('servicing-orders/{servicingOrder}/finish-scan', [ServicingOrderController::class, 'finishScan']);
    Route::post('servicing-orders/{servicingOrder}/complete', [ServicingOrderController::class, 'complete']);
    Route::post('servicing-orders/{servicingOrder}/release', [ServicingOrderController::class, 'release']);
    Route::post('servicing-orders/{servicingOrder}/post', [ServicingOrderController::class, 'post']);
    Route::post('servicing-orders/{servicingOrder}/unpost', [ServicingOrderController::class, 'unpost']);
    Route::post('servicing-orders/{servicingOrder}/claim', [ServicingOrderController::class, 'claim']);
    Route::post('servicing-orders/{servicingOrder}/cancel', [ServicingOrderController::class, 'cancel']);

    // Van Loadings
    Route::apiResource('van-loadings', VanLoadingController::class);
    Route::get('van-loadings/{vanLoading}/audit-trails', [VanLoadingController::class, 'auditTrails']);
    Route::post('van-loadings/{vanLoading}/release', [VanLoadingController::class, 'release']);
    // Load check (legacy TSM055): scan the goods going onto the truck while
    // the document is OPEN/LOADING; a supervisor clears over-scans.
    Route::post('van-loadings/{vanLoading}/scan', [VanLoadingController::class, 'scan']);
    Route::post('van-loadings/{vanLoading}/clear-misscans', [VanLoadingController::class, 'clearMisscans']);
    Route::put('van-loadings/{vanLoading}/returns', [VanLoadingController::class, 'recordReturns']);
    Route::post('van-loadings/{vanLoading}/post', [VanLoadingController::class, 'post']);
    Route::post('van-loadings/{vanLoading}/unpost', [VanLoadingController::class, 'unpost']);
    Route::post('van-loadings/{vanLoading}/cancel', [VanLoadingController::class, 'cancel']);

    // Database Backups — list/create/delete pg_dump files on disk. The signed
    // download route lives outside the auth group (see bottom of file).
    Route::get('database-backups', [DatabaseBackupController::class, 'index']);
    Route::post('database-backups', [DatabaseBackupController::class, 'store']);
    Route::delete('database-backups/{filename}', [DatabaseBackupController::class, 'destroy'])
        ->where('filename', '[A-Za-z0-9._-]+');

    /*
    |--------------------------------------------------------------------------
    | Reports (read-only) — data-driven from storage/app/reports/registry.json.
    | GET /reports lists every definition; GET /reports/{slug} runs one.
    | See App\Services\Reports\ReportRunner + docs/reports/ for provenance.
    |--------------------------------------------------------------------------
    */
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('{slug}/export', [ReportController::class, 'export'])->name('export');
        Route::get('{slug}', [ReportController::class, 'show'])->name('show');
    });
});

// Signed, time-limited backup download — outside the auth group so it works as a
// plain <a href> (no session/XSRF). Links are minted by DatabaseBackupController
// via URL::temporarySignedRoute and expire after 30 minutes.
Route::get('database-backups/{filename}/download', [DatabaseBackupController::class, 'download'])
    ->middleware('signed:relative')
    ->where('filename', '[A-Za-z0-9._-]+')
    ->name('database-backups.download');
