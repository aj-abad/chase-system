<?php

use App\Http\Controllers\ArLedgerController;
use App\Http\Controllers\ArPaymentController;
use App\Http\Controllers\BatchPrintController;
use App\Http\Controllers\CashierDepositController;
use App\Http\Controllers\CashierSwitchingController;
use App\Http\Controllers\ChequeController;
use App\Http\Controllers\CreditMemoController;
use App\Http\Controllers\CreditNoteController;
use App\Http\Controllers\DamageMemoController;
use App\Http\Controllers\DispatchClearingController;
use App\Http\Controllers\LocationTransferController;
use App\Http\Controllers\MiscStockInController;
use App\Http\Controllers\MiscStockOutController;
use App\Http\Controllers\OrderSlipController;
use App\Http\Controllers\PhysicalInventoryController;
use App\Http\Controllers\PicklistController;
use App\Http\Controllers\PickupAuthorityController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\RemittanceController;
use App\Http\Controllers\SalesInvoiceController;
use App\Http\Controllers\ServicingOrderController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockReceivingController;
use App\Http\Controllers\TransferInController;
use App\Http\Controllers\TransferOutController;
use App\Http\Controllers\VanLoadingController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\WarehouseManifestController;
use App\Http\Middleware\AuthorizeRoute;
use App\Http\Middleware\RequirePostedDocumentForPrint;
use Illuminate\Support\Facades\Route;

/*
 * Document printing. These are raw `window.open` targets (an <a>/window.open
 * cannot carry the SPA's headers), which is why they live here rather than on
 * the API. AuthorizeRoute still applies — it resolves `print/{resource}/{id}`
 * to `{resource}.print`, so a role without the print bit gets a 403 here just
 * as it would on the API.
 */
Route::middleware(['auth:sanctum', AuthorizeRoute::class, RequirePostedDocumentForPrint::class])->group(function () {
    foreach (BatchPrintController::RESOURCES as $resource) {
        Route::get("print/{$resource}/batch", [BatchPrintController::class, 'print'])->defaults('resource', $resource);
    }
    Route::get('print/order-slips/{orderSlip}', [OrderSlipController::class, 'print']);
    Route::get('print/picklists/{picklist}', [PicklistController::class, 'print']);
    Route::get('print/sales-invoices/{salesInvoice}', [SalesInvoiceController::class, 'print']);
    Route::get('print/vouchers/{voucher}', [VoucherController::class, 'print']);
    Route::get('print/credit-notes/{creditNote}', [CreditNoteController::class, 'print']);
    Route::get('print/credit-memos/{creditMemo}', [CreditMemoController::class, 'print']);
    Route::get('print/stock-receivings/{stockReceiving}', [StockReceivingController::class, 'print']);
    Route::get('print/damage-memos/{damageMemo}', [DamageMemoController::class, 'print']);
    Route::get('print/location-transfers/{locationTransfer}', [LocationTransferController::class, 'print']);
    Route::get('print/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'print']);
    Route::get('print/warehouse-manifests/{warehouseManifest}', [WarehouseManifestController::class, 'print']);
    Route::get('print/pickup-authorities/{pickupAuthority}', [PickupAuthorityController::class, 'print']);
    Route::get('print/transfer-ins/{transferIn}', [TransferInController::class, 'print']);
    Route::get('print/transfer-outs/{transferOut}', [TransferOutController::class, 'print']);
    Route::get('print/misc-stock-ins/{miscStockIn}', [MiscStockInController::class, 'print']);
    Route::get('print/misc-stock-outs/{miscStockOut}', [MiscStockOutController::class, 'print']);
    Route::get('print/physical-inventories/{physicalInventory}', [PhysicalInventoryController::class, 'print']);
    Route::get('print/stock-adjustments/{stockAdjustment}', [StockAdjustmentController::class, 'print']);
    Route::get('print/van-loadings/{vanLoading}', [VanLoadingController::class, 'print']);
    Route::get('print/servicing-orders/{servicingOrder}', [ServicingOrderController::class, 'print']);
    Route::get('print/servicing-orders/{servicingOrder}/picklist', [ServicingOrderController::class, 'printPicklist']);
    Route::get('print/remittances/{remittance}', [RemittanceController::class, 'print']);
    Route::get('print/ar-payments/{arPayment}', [ArPaymentController::class, 'print']);
    Route::get('print/ar-ledgers/{arLedger}', [ArLedgerController::class, 'print']);
    Route::get('print/dispatch-clearings/{dispatchClearing}', [DispatchClearingController::class, 'print']);
    Route::get('print/cheques/{cheque}', [ChequeController::class, 'print']);
    Route::get('print/cashier-deposits/{cashierDeposit}', [CashierDepositController::class, 'print']);
    Route::get('print/cashier-switchings/{cashierSwitching}', [CashierSwitchingController::class, 'print']);
});
