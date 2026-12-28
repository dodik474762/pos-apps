<?php

use App\Http\Controllers\api\master\BranchController as MasterBranchController;
use App\Http\Controllers\api\master\CityController as MasterCityController;
use App\Http\Controllers\api\master\CoaController as MasterCoaController;
use App\Http\Controllers\api\master\CompanyController as MasterCompanyController;
use App\Http\Controllers\api\master\CustomerCategoryController as MasterCustomerCategoryController;
use App\Http\Controllers\api\master\CustomerController as MasterCustomerController;
use App\Http\Controllers\api\master\CustomerLimitTopController as MasterCustomerLimitTopController;
use App\Http\Controllers\api\master\PasarController as MasterPasarController;
use App\Http\Controllers\api\master\DayoffController as MasterDayoffController;
use App\Http\Controllers\api\master\GroupController as MasterGroupController;
use App\Http\Controllers\api\master\ItemController as MasterItemController;
use App\Http\Controllers\api\master\KaryawanController as MasterKaryawanController;
use App\Http\Controllers\api\master\KecamatanController as MasterKecamatanController;
use App\Http\Controllers\api\master\KelurahanController as MasterKelurahanController;
use App\Http\Controllers\api\master\MenuController as MasterMenuController;
use App\Http\Controllers\api\master\PermissionsController as MasterPermissionsController;
use App\Http\Controllers\api\master\ProductController as MasterProductController;
use App\Http\Controllers\api\master\ProductTypeController as MasterProductTypeController;
use App\Http\Controllers\api\master\PromoItemController as MasterPromoItemController;
use App\Http\Controllers\api\master\ProvinceController as MasterProvinceController;
use App\Http\Controllers\api\master\RolesController as MasterRolesController;
use App\Http\Controllers\api\master\RoutingApprovalController as MasterRoutingApprovalController;
use App\Http\Controllers\api\master\TaxController as MasterTaxController;
use App\Http\Controllers\api\master\AccountTypesController as MasterAccountTypesController;
use App\Http\Controllers\api\master\AccountsController as MasterAccountsController;
use App\Http\Controllers\api\master\AccountMappingRulesController as MasterAccountMappingRulesController;
use App\Http\Controllers\api\master\AccountingPeriodsController as MasterAccountingPeriodsController;
use App\Http\Controllers\api\master\UnitController as MasterUnitController;
use App\Http\Controllers\api\master\UsersController as MasterUsersController;
use App\Http\Controllers\api\master\VendorController as MasterVendorController;
use App\Http\Controllers\api\master\WarehouseController;
use App\Http\Controllers\api\master\WorkingHourController as MasterWorkingHourController;
use App\Http\Controllers\api\report\ReportDeliveryController as ApiReportDeliveryController;
use App\Http\Controllers\api\report\ReportPenerimaanUangController as ApiReportPenerimaanUangController;
use App\Http\Controllers\api\report\ReportPenerimaanController as ApiReportPenerimaanController;
use App\Http\Controllers\api\report\ReportProductController as ApiReportProductController;
use App\Http\Controllers\api\report\ReportSalesOrderController as ApiReportSalesOrderController;
use App\Http\Controllers\api\report\ReportPromoController as ApiReportPromoController;
use App\Http\Controllers\api\report\ReportStockCustomerController as ApiReportStockCustomerController;
use App\Http\Controllers\api\report\ReportPembayaranController as ReportReportPembayaranController;
use App\Http\Controllers\api\report\ReportPenjualanController as ReportReportPenjualanController;
use App\Http\Controllers\api\report\ReportPiutangController as ReportReportPiutangController;
use App\Http\Controllers\api\Transaction\CreditNoteController as TransactionCreditNoteController;
use App\Http\Controllers\api\Transaction\DeliveryOrderController as TransactionDeliveryOrderController;
use App\Http\Controllers\api\Transaction\PurchaseOrderController as TransactionPurchaseOrderController;
use App\Http\Controllers\api\Transaction\GoodReceiptController as TransactionGoodReceiptController;
use App\Http\Controllers\api\Transaction\JournalsController as TransactionJournalsController;
use App\Http\Controllers\api\Transaction\PackingListController as TransactionPackingListController;
use App\Http\Controllers\api\Transaction\PresensiController;
use App\Http\Controllers\api\Transaction\PurchaseInvoiceController as TransactionPurchaseInvoiceController;
use App\Http\Controllers\api\Transaction\PurchaseReturnController as TransactionPurchaseReturnController;
use App\Http\Controllers\api\Transaction\ReturnConsigmentController as TransactionReturnConsigmentController;
use App\Http\Controllers\api\Transaction\ArSubledgerController as ApiArSubledgerController;
use App\Http\Controllers\api\Transaction\SalesInvoiceController as TransactionSalesInvoiceController;
use App\Http\Controllers\api\Transaction\SalesOrderController as TransactionSalesOrderController;
use App\Http\Controllers\api\Transaction\SalesPaymentController as TransactionSalesPaymentController;
use App\Http\Controllers\api\Transaction\SalesPlanController as TransactionSalesPlanController;
use App\Http\Controllers\api\Transaction\SalesReturnController as TransactionSalesReturnController;
use App\Http\Controllers\api\Transaction\SessionsController as TransactionSessionsController;
use App\Http\Controllers\api\Transaction\VendorBillController as TransactionVendorBillController;
use App\Http\Controllers\api\Transaction\ProductAdjustmentStockController as TransactionProductAdjustmentStockController;
use App\Http\Controllers\api\report\ReportStockController as ApiReportStockController;
use App\Http\Controllers\api\report\ReportVisitController as ReportReportVisitController;
use App\Http\Controllers\api\report\InventoryValuationController as ApiInventoryValuationController;
use App\Http\Controllers\api\report\StockCardClosingController as ApiStockCardClosingController;
use App\Http\Controllers\api\Transaction\ApSubledgerController as TransactionApSubledgerController;
use App\Http\Controllers\api\Transaction\ClosingStockController as TransactionClosingStockController;
use App\Http\Controllers\api\Transaction\PLTagihanController as TransactionPLTagihanController;
use App\Http\Controllers\api\Transaction\TerimaUangController as TransactionTerimaUangController;
use App\Http\Controllers\api\monitoring\ClosingPeriodController as ApiClosingPeriodController;
use App\Http\Controllers\api\report\GeneralLedgerController as ReportGeneralLedgerController;
use App\Http\Controllers\api\report\TrialBalanceController as ReportTrialBalanceController;
use App\Http\Controllers\web\auth\LoginController;
use App\Http\Controllers\web\LandingPageController;
use App\Http\Controllers\web\ClosingPeriodController;
use App\Http\Controllers\web\DashboardController;
use App\Http\Controllers\web\DashboardReturnController;
use App\Http\Controllers\web\master\BranchController;
use App\Http\Controllers\web\master\CityController;
use App\Http\Controllers\web\master\CoaController;
use App\Http\Controllers\web\master\CompanyController;
use App\Http\Controllers\web\master\CustomerCategoryController;
use App\Http\Controllers\web\master\CustomerController;
use App\Http\Controllers\web\master\CustomerLimitTopController;
use App\Http\Controllers\web\master\PasarController;
use App\Http\Controllers\web\master\DayoffController;
use App\Http\Controllers\web\master\GroupController;
use App\Http\Controllers\web\master\ItemController;
use App\Http\Controllers\web\master\KaryawanController;
use App\Http\Controllers\web\master\KecamatanController;
use App\Http\Controllers\web\master\KelurahanController;
use App\Http\Controllers\web\master\MenuController;
use App\Http\Controllers\web\master\PermissionsController;
use App\Http\Controllers\web\master\ProductController;
use App\Http\Controllers\web\master\ProductTypeController;
use App\Http\Controllers\web\master\PromoItemController;
use App\Http\Controllers\web\master\ProvinceController;
use App\Http\Controllers\web\master\RolesController;
use App\Http\Controllers\web\master\RoutingApprovalController;
use App\Http\Controllers\web\master\TaxController;
use App\Http\Controllers\web\master\AccountTypesController;
use App\Http\Controllers\web\master\AccountsController;
use App\Http\Controllers\web\master\AccountMappingRulesController;
use App\Http\Controllers\web\master\AccountingPeriodsController;
use App\Http\Controllers\web\master\UnitController;
use App\Http\Controllers\web\master\UsersController;
use App\Http\Controllers\web\master\VendorController;
use App\Http\Controllers\web\master\WarehouseController as MasterWarehouseController;
use App\Http\Controllers\web\master\WorkingHourController;
use App\Http\Controllers\web\report\GeneralLedgerController;
use App\Http\Controllers\web\report\ReportDeliveryController;
use App\Http\Controllers\web\report\ReportPenerimaanUangController;
use App\Http\Controllers\web\report\ReportPenerimaanController;
use App\Http\Controllers\web\report\ReportSalesOrderController;
use App\Http\Controllers\web\report\ReportPromoController;
use App\Http\Controllers\web\report\ReportStockCustomerController;
use App\Http\Controllers\web\report\ReportPembayaranController;
use App\Http\Controllers\web\report\ReportPenjualanController;
use App\Http\Controllers\web\report\ReportPiutangController;
use App\Http\Controllers\web\Transaction\CreditNoteController;
use App\Http\Controllers\web\Transaction\DeliveryOrderController;
use App\Http\Controllers\web\Transaction\PurchaseOrderController;
use App\Http\Controllers\web\Transaction\GoodReceiptController;
use App\Http\Controllers\web\Transaction\JournalsController;
use App\Http\Controllers\web\Transaction\PackingListController;
use App\Http\Controllers\web\Transaction\PLTagihanController;
use App\Http\Controllers\web\Transaction\PresensiController as TransactionPresensiController;
use App\Http\Controllers\web\Transaction\PurchaseInvoiceController;
use App\Http\Controllers\web\Transaction\PurchaseReturnController;
use App\Http\Controllers\web\Transaction\ReturnConsigmentController;
use App\Http\Controllers\web\Transaction\ArSubledgerController as WebArSubledgerController;
use App\Http\Controllers\web\Transaction\SalesInvoiceController;
use App\Http\Controllers\web\Transaction\SalesOrderController;
use App\Http\Controllers\web\Transaction\SalesPaymentController;
use App\Http\Controllers\web\Transaction\SalesPlanController;
use App\Http\Controllers\web\Transaction\SalesReturnController;
use App\Http\Controllers\web\Transaction\SessionsController;
use App\Http\Controllers\web\Transaction\VendorBillController;
use App\Http\Controllers\web\Transaction\ProductAdjustmentStockController;
use App\Http\Controllers\web\report\ReportStockController;
use App\Http\Controllers\web\report\ReportProductController;
use App\Http\Controllers\web\report\ReportVisitController;
use App\Http\Controllers\web\report\InventoryValuationController;
use App\Http\Controllers\web\report\StockCardClosingController;
use App\Http\Controllers\web\report\TrialBalanceController;
use App\Http\Controllers\web\Transaction\ApSubledgerController;
use App\Http\Controllers\web\Transaction\ClosingStockController;
use App\Http\Controllers\web\Transaction\TerimaUangController;
use App\Http\Controllers\web\billing\SubscriptionController as BillingSubscriptionController;
use App\Http\Controllers\web\billing\admin\SubscriptionController as BillingAdminSubscriptionController;
use App\Http\Controllers\web\billing\admin\PlanController as BillingAdminPlanController;
use App\Http\Controllers\web\billing\admin\InvoiceController as BillingAdminInvoiceController;
use App\Http\Controllers\web\billing\admin\WebhookController as BillingAdminWebhookController;
use App\Http\Controllers\api\billing\WebhookController as BillingWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LoginController::class, 'index']);
Route::post('/user/signIn', [LoginController::class, 'signIn']);
Route::get('/user/signOut', [LoginController::class, 'signOut']);
Route::get('/user/changePassword', [UsersController::class, 'changePassword'])->name('user.changePassword');
Route::post('/user/changePassword', [UsersController::class, 'submitChangePassword'])->name('user.changePassword.submit');
Route::post('api_mobile/auth/login', [LoginController::class, 'signInApps']);

Route::get('/landing', [LandingPageController::class, 'index'])->name('landing');
Route::get('/landing/kebijakan-privasi', [LandingPageController::class, 'privacy'])->name('landing.privacy');
Route::get('/landing/syarat-layanan', [LandingPageController::class, 'terms'])->name('landing.terms');

Route::get('/dashboard', [DashboardController::class, 'index']);
Route::get('dashboard/return', [DashboardReturnController::class, 'index'])->name('dashboard-return');

Route::get('monitoring/closing-period', [ClosingPeriodController::class, 'index'])->name('closing-period');

Route::get('master/company', [CompanyController::class, 'index']);
Route::get('master/company/add', [CompanyController::class, 'add']);
Route::get('master/company/ubah', [CompanyController::class, 'ubah']);

Route::get('master/customer_category', [CustomerCategoryController::class, 'index']);
Route::get('master/customer_category/add', [CustomerCategoryController::class, 'add']);
Route::get('master/customer_category/ubah', [CustomerCategoryController::class, 'ubah']);

Route::get('master/customer', [CustomerController::class, 'index']);
Route::get('master/customer/add', [CustomerController::class, 'add']);
Route::get('master/customer/import', [CustomerController::class, 'import']);
Route::get('master/customer/download_sample', [CustomerController::class, 'downloadSample']);
Route::get('master/customer/detail', [CustomerController::class, 'detail']);
Route::get('master/customer/ubah', [CustomerController::class, 'ubah']);

Route::get('master/pasar', [PasarController::class, 'index']);
Route::get('master/pasar/add', [PasarController::class, 'add']);
Route::get('master/pasar/ubah', [PasarController::class, 'ubah']);

Route::get('approval/customer', [CustomerController::class, 'index_acc']);

Route::get('master/customer_limit_top', [CustomerLimitTopController::class, 'index']);
Route::get('master/customer_limit_top/add', [CustomerLimitTopController::class, 'add']);
Route::get('master/customer_limit_top/ubah', [CustomerLimitTopController::class, 'ubah']);
Route::get('master/customer_limit_top/detail', [CustomerLimitTopController::class, 'detail']);
Route::get('approval/customer_limit_top', [CustomerLimitTopController::class, 'index_acc']);

Route::get('master/unit', [UnitController::class, 'index']);
Route::get('master/unit/add', [UnitController::class, 'add']);
Route::get('master/unit/ubah', [UnitController::class, 'ubah']);

Route::get('master/product', [ProductController::class, 'index']);
Route::get('master/product/add', [ProductController::class, 'add']);
Route::get('master/product/ubah', [ProductController::class, 'ubah']);
Route::get('master/product/detail', [ProductController::class, 'detail']);
Route::get('master/product/import', [ProductController::class, 'import']);
Route::get('master/product/import_master', [ProductController::class, 'importMaster']);
Route::get('master/product/download_sample', [ProductController::class, 'downloadSampleMaster']);
Route::get('master/product/updateProduct', [ProductController::class, 'updateProduct']);

Route::get('master/product_type', [ProductTypeController::class, 'index']);
Route::get('master/product_type/add', [ProductTypeController::class, 'add']);
Route::get('master/product_type/ubah', [ProductTypeController::class, 'ubah']);

Route::get('master/item', [ItemController::class, 'index']);
Route::get('master/item/add', [ItemController::class, 'add']);
Route::get('master/item/ubah', [ItemController::class, 'ubah']);

Route::get('master/warehouse', [MasterWarehouseController::class, 'index']);
Route::get('master/warehouse/add', [MasterWarehouseController::class, 'add']);
Route::get('master/warehouse/ubah', [MasterWarehouseController::class, 'ubah']);

Route::get('master/branch', [BranchController::class, 'index']);
Route::get('master/branch/add', [BranchController::class, 'add']);
Route::get('master/branch/ubah', [BranchController::class, 'ubah']);

Route::get('master/menu', [MenuController::class, 'index']);
Route::get('master/menu/add', [MenuController::class, 'add']);
Route::get('master/menu/ubah', [MenuController::class, 'ubah']);

Route::get('master/roles', [RolesController::class, 'index']);
Route::get('master/roles/add', [RolesController::class, 'add']);
Route::get('master/roles/ubah', [RolesController::class, 'ubah']);

Route::get('master/users', [UsersController::class, 'index']);
Route::get('master/users/add', [UsersController::class, 'add']);
Route::get('master/users/ubah', [UsersController::class, 'ubah']);

Route::get('master/karyawan', [KaryawanController::class, 'index']);
Route::get('master/karyawan/add', [KaryawanController::class, 'add']);
Route::get('master/karyawan/ubah', [KaryawanController::class, 'ubah']);

Route::get('master/permission', [PermissionsController::class, 'index']);
Route::get('master/permission/add', [PermissionsController::class, 'add']);
Route::get('master/permission/ubah', [PermissionsController::class, 'ubah']);

Route::get('master/group', [GroupController::class, 'index']);
Route::get('master/group/add', [GroupController::class, 'add']);
Route::get('master/group/ubah', [GroupController::class, 'ubah']);

Route::get('master/routing', [RoutingApprovalController::class, 'index']);
Route::get('master/routing/add', [RoutingApprovalController::class, 'add']);
Route::get('master/routing/ubah', [RoutingApprovalController::class, 'ubah']);

Route::get('master/promo_item', [PromoItemController::class, 'index']);
Route::get('master/promo_item/add', [PromoItemController::class, 'add']);
Route::get('master/promo_item/ubah', [PromoItemController::class, 'ubah']);

Route::get('master/dayoff', [DayoffController::class, 'index']);
Route::get('master/dayoff/add', [DayoffController::class, 'add']);
Route::get('master/dayoff/ubah', [DayoffController::class, 'ubah']);

Route::get('master/working_hours', [WorkingHourController::class, 'index']);
Route::get('master/working_hours/add', [WorkingHourController::class, 'add']);
Route::get('master/working_hours/ubah', [WorkingHourController::class, 'ubah']);

Route::get('master/province', [ProvinceController::class, 'index']);
Route::get('master/province/add', [ProvinceController::class, 'add']);
Route::get('master/province/ubah', [ProvinceController::class, 'ubah']);

Route::get('master/city', [CityController::class, 'index']);
Route::get('master/city/add', [CityController::class, 'add']);
Route::get('master/city/ubah', [CityController::class, 'ubah']);

Route::get('master/kecamatan', [KecamatanController::class, 'index']);
Route::get('master/kecamatan/add', [KecamatanController::class, 'add']);
Route::get('master/kecamatan/ubah', [KecamatanController::class, 'ubah']);

Route::get('master/kelurahan', [KelurahanController::class, 'index']);
Route::get('master/kelurahan/add', [KelurahanController::class, 'add']);
Route::get('master/kelurahan/ubah', [KelurahanController::class, 'ubah']);

Route::get('master/vendor', [VendorController::class, 'index']);
Route::get('master/vendor/add', [VendorController::class, 'add']);
Route::get('master/vendor/ubah', [VendorController::class, 'ubah']);

Route::get('master/coa', [CoaController::class, 'index']);
Route::get('master/coa/add', [CoaController::class, 'add']);
Route::get('master/coa/ubah', [CoaController::class, 'ubah']);

Route::get('master/tax', [TaxController::class, 'index']);
Route::get('master/tax/add', [TaxController::class, 'add']);
Route::get('master/tax/ubah', [TaxController::class, 'ubah']);

Route::get('master/account_types', [AccountTypesController::class, 'index']);
Route::get('master/account_types/add', [AccountTypesController::class, 'add']);
Route::get('master/account_types/ubah', [AccountTypesController::class, 'ubah']);

Route::get('master/accounts', [AccountsController::class, 'index']);
Route::get('master/accounts/add', [AccountsController::class, 'add']);
Route::get('master/accounts/ubah', [AccountsController::class, 'ubah']);

Route::get('master/account_mapping_rules', [AccountMappingRulesController::class, 'index']);
Route::get('master/account_mapping_rules/add', [AccountMappingRulesController::class, 'add']);
Route::get('master/account_mapping_rules/ubah', [AccountMappingRulesController::class, 'ubah']);

Route::get('master/accounting_periods', [AccountingPeriodsController::class, 'index']);
Route::get('master/accounting_periods/add', [AccountingPeriodsController::class, 'add']);
Route::get('master/accounting_periods/ubah', [AccountingPeriodsController::class, 'ubah']);

Route::get('transaksi/journals', [JournalsController::class, 'index']);
Route::get('transaksi/journals/add', [JournalsController::class, 'add']);
Route::get('transaksi/journals/ubah', [JournalsController::class, 'ubah']);
Route::get('transaksi/journals/detail', [JournalsController::class, 'detail']);

Route::get('transaksi/purchase_order', [PurchaseOrderController::class, 'index']);
Route::get('transaksi/purchase_order/add', [PurchaseOrderController::class, 'add']);
Route::get('transaksi/purchase_order/ubah', [PurchaseOrderController::class, 'ubah']);
Route::get('transaksi/purchase_order/cetak', [PurchaseOrderController::class, 'cetak']);

Route::get('transaksi/good-receipt', [GoodReceiptController::class, 'index']);
Route::get('transaksi/good-receipt/add', [GoodReceiptController::class, 'add']);
Route::get('transaksi/good-receipt/ubah', [GoodReceiptController::class, 'ubah']);
Route::get('transaksi/good-receipt/cetak', [GoodReceiptController::class, 'cetak']);

Route::get('transaksi/purchase-invoice', [PurchaseInvoiceController::class, 'index']);
Route::get('transaksi/purchase-invoice/add', [PurchaseInvoiceController::class, 'add']);
Route::get('transaksi/purchase-invoice/ubah', [PurchaseInvoiceController::class, 'ubah']);
Route::get('transaksi/purchase-invoice/cetak', [PurchaseInvoiceController::class, 'cetak']);

Route::get('transaksi/vendor-bill', [VendorBillController::class, 'index']);
Route::get('transaksi/vendor-bill/add', [VendorBillController::class, 'add']);
Route::get('transaksi/vendor-bill/ubah', [VendorBillController::class, 'ubah']);

Route::get('transaksi/purchase-return', [PurchaseReturnController::class, 'index']);
Route::get('transaksi/purchase-return/add', [PurchaseReturnController::class, 'add']);
Route::get('transaksi/purchase-return/ubah', [PurchaseReturnController::class, 'ubah']);

Route::get('transaksi/sales_order', [SalesOrderController::class, 'index']);
Route::get('transaksi/sales_order/add', [SalesOrderController::class, 'add'])->name('sales-order-add');
Route::get('transaksi/sales_order/ubah', [SalesOrderController::class, 'ubah'])->name('sales-order-edit');;
Route::get('transaksi/sales_order/detail', [SalesOrderController::class, 'detail'])->name('sales-order-detail');;
Route::get('transaksi/sales_order/cetak', [SalesOrderController::class, 'cetak'])->name('sales-order-print');
Route::get('transaksi/sales_order/generateAll', [SalesOrderController::class, 'generateAll'])->name('sales-order-generate-all');

Route::get('transaksi/sales_plan', [SalesPlanController::class, 'index']);
Route::get('transaksi/sales_plan/add', [SalesPlanController::class, 'add']);
Route::get('transaksi/sales_plan/ubah', [SalesPlanController::class, 'ubah']);
Route::get('transaksi/sales_plan/import', [SalesPlanController::class, 'import']);
Route::get('transaksi/sales_plan/download_template', [SalesPlanController::class, 'downloadTemplate']);
Route::get('transaksi/sales_plan/export', [SalesPlanController::class, 'exportExcel']);
Route::get('transaksi/sales_plan/export_po', [SalesPlanController::class, 'exportPo']);

Route::get('transaksi/delivery_order', [DeliveryOrderController::class, 'index']);
Route::get('transaksi/delivery_order/add', [DeliveryOrderController::class, 'add'])->name('delivery-order-add');
Route::get('transaksi/delivery_order/ubah', [DeliveryOrderController::class, 'ubah'])->name('delivery-order-edit');;
Route::get('transaksi/delivery_order/cetak', [DeliveryOrderController::class, 'cetak'])->name('delivery-order-print');;

Route::get('transaksi/sales_invoice', [SalesInvoiceController::class, 'index']);
Route::get('transaksi/sales_invoice/add', [SalesInvoiceController::class, 'add'])->name('sales-invoice-add');
Route::get('transaksi/sales_invoice/addFromDo', [SalesInvoiceController::class, 'addFromDo'])->name('sales-invoice-add-do');
Route::get('transaksi/sales_invoice/ubah', [SalesInvoiceController::class, 'ubah'])->name('sales-invoice-edit');;
Route::get('transaksi/sales_invoice/detail', [SalesInvoiceController::class, 'detail'])->name('sales-invoice-detail');;
Route::get('transaksi/sales_invoice/cetak', [SalesInvoiceController::class, 'cetak'])->name('sales-invoice-print');;
Route::get('transaksi/sales_invoice/cetakAll', [SalesInvoiceController::class, 'cetakAll'])->name('sales-invoice-print-all');;
Route::get('transaksi/sales_invoice/multiplePrint', [SalesInvoiceController::class, 'multiplePrint'])->name('sales-invoice-print-multiple');;

Route::get('transaksi/ar_subledger', [WebArSubledgerController::class, 'index'])->name('ar-subledger-index');
Route::get('transaksi/ar_subledger/customer-ledger', [WebArSubledgerController::class, 'customerLedger'])->name('ar-subledger-ledger');

Route::get('transaksi/ap_subledger', [ApSubledgerController::class, 'index'])->name('ap-subledger-index');
Route::get('transaksi/ap_subledger/supplier-ledger', [ApSubledgerController::class, 'supplierLedger'])->name('ap-subledger-ledger');

Route::get('transaksi/sales_payment', [SalesPaymentController::class, 'index'])->name('sales-payment-index');
Route::get('transaksi/sales_payment/add', [SalesPaymentController::class, 'add'])->name('sales-payment-add');
Route::get('transaksi/sales_payment/addAll', [SalesPaymentController::class, 'addAll'])->name('sales-payment-add-all');
Route::get('transaksi/sales_payment/ubah', [SalesPaymentController::class, 'ubah'])->name('sales-payment-edit');;
Route::get('transaksi/sales_payment/detail', [SalesPaymentController::class, 'detail'])->name('sales-payment-detail');;
Route::get('transaksi/sales_payment/cetak', [SalesPaymentController::class, 'cetak'])->name('sales-payment-print');
Route::get('transaksi/sales_payment/cetakRekapan', [SalesPaymentController::class, 'cetakRekapan'])->name('sales-payment-print-rekap');
Route::get('transaksi/sales_payment/confirmPayment', [SalesPaymentController::class, 'confirmPayment'])->name('sales-payment-confirm');

Route::get('transaksi/sales_return', [SalesReturnController::class, 'index']);
Route::get('transaksi/sales_return/add', [SalesReturnController::class, 'add'])->name('sales-return-add');
Route::get('transaksi/sales_return/ubah', [SalesReturnController::class, 'ubah'])->name('sales-return-edit');;
Route::get('transaksi/sales_return/cetak', [SalesReturnController::class, 'cetak'])->name('sales-return-print');;

Route::get('transaksi/credit_note', [CreditNoteController::class, 'index']);
Route::get('transaksi/credit_note/add', [CreditNoteController::class, 'add'])->name('credit-note-add');
Route::get('transaksi/credit_note/ubah', [CreditNoteController::class, 'ubah'])->name('credit-note-edit');;
Route::get('transaksi/credit_note/cetak', [CreditNoteController::class, 'cetak'])->name('credit-note-print');;

Route::get('transaksi/return_cs', [ReturnConsigmentController::class, 'index']);
Route::get('transaksi/return_cs/add', [ReturnConsigmentController::class, 'add'])->name('return-cs-add');
Route::get('transaksi/return_cs/ubah', [ReturnConsigmentController::class, 'ubah'])->name('return-cs-edit');
Route::get('transaksi/return_cs/cetak', [ReturnConsigmentController::class, 'cetak'])->name('return-cs-print');

Route::get('transaksi/packing_list', [PackingListController::class, 'index']);
Route::get('transaksi/packing_list/add', [PackingListController::class, 'add'])->name('packing-list-add');
Route::get('transaksi/packing_list/ubah', [PackingListController::class, 'ubah'])->name('packing-list-edit');
Route::get('transaksi/packing_list/receive', [PackingListController::class, 'receive'])->name('packing-list-receive');
Route::get('transaksi/packing_list/cetak', [PackingListController::class, 'cetak'])->name('packing-list-print');
Route::get('transaksi/packing_list/export', [PackingListController::class, 'exportExcel'])->name('packing-list-export');
Route::get('transaksi/packing_list/cetakSj', [PackingListController::class, 'cetakSj'])->name('packing-list-print-sj');

Route::get('transaksi/packing_list_pr', [PackingListController::class, 'index_sr']);
Route::get('transaksi/packing_list_pr/add', [PackingListController::class, 'add_sr'])->name('packing-list-sr-add');
Route::get('transaksi/packing_list_pr/ubah', [PackingListController::class, 'ubah_sr'])->name('packing-list-sr-edit');
Route::get('transaksi/packing_list_pr/cetak', [PackingListController::class, 'cetak_sr'])->name('packing-list-sr-print');

Route::get('transaksi/pl_tagihan', [PLTagihanController::class, 'index'])->name('pl-tagihan-print-all');
Route::get('transaksi/pl_tagihan/cetak', [PLTagihanController::class, 'cetak'])->name('pl-tagihan-print');

Route::get('transaksi/terima_uang', [TerimaUangController::class, 'index'])->name('terima-uang-print-all');
Route::get('transaksi/terima_uang/cetak', [TerimaUangController::class, 'cetak'])->name('terima-uang-print');


Route::get('transaksi/presensi', [TransactionPresensiController::class, 'index']);
Route::get('transaksi/presensi/add', [TransactionPresensiController::class, 'add'])->name('presensi-add');

Route::get('transaksi/sessions', [SessionsController::class, 'index']);

Route::get('transaksi/adjustment_stock', [ProductAdjustmentStockController::class, 'index']);
Route::get('transaksi/adjustment_stock/add', [ProductAdjustmentStockController::class, 'add']);
Route::get('transaksi/adjustment_stock/ubah', [ProductAdjustmentStockController::class, 'ubah']);

Route::get('transaksi/closing-stock', [ClosingStockController::class, 'index'])->name('closing-stock');;
Route::get('report/stock-card', [ClosingStockController::class, 'stockCard'])->name('stock-card');;
Route::get('report/stock-card-closing', [StockCardClosingController::class, 'index'])->name('stock-card-closing');
Route::get('report/inventory-valuation', [InventoryValuationController::class, 'index'])->name('inventory-valuation');;

Route::get('report/report_stock', [ReportStockController::class, 'index']);
Route::get('report/report_product', [ReportProductController::class, 'index']);
Route::get('report/report_delivery', [ReportDeliveryController::class, 'index']);
Route::get('report/report_sales_order', [ReportSalesOrderController::class, 'index']);
Route::get('report/report_penerimaan_uang', [ReportPenerimaanUangController::class, 'index']);
Route::get('report/penerimaan', [ReportPenerimaanController::class, 'index']);
Route::get('report/report_promo', [ReportPromoController::class, 'index']);
Route::get('report/report_stock_customer', [ReportStockCustomerController::class, 'index']);
Route::get('report/report_visit', [ReportVisitController::class, 'index']);
Route::get('report/summary_visit', [ReportVisitController::class, 'summary']);
Route::get('report/report_penjualan', [ReportPenjualanController::class, 'index']);
Route::get('report/report_piutang', [ReportPiutangController::class, 'index']);

Route::get('report/report_pembayaran', [ReportPembayaranController::class, 'index']);

Route::get('report/customer', [CustomerController::class, 'report']);

/*API */

Route::post('api/dashboard/getGrafikPenjualan', [DashboardController::class, 'getGrafikPenjualan']);
Route::post('api/dashboard/getInvoiceOutstanding', [DashboardController::class, 'getInvoiceOutstanding']);
Route::post('api/dashboard/getMapVisit', [DashboardController::class, 'getMapVisit']);
Route::post('api/dashboard/return/getData', [DashboardReturnController::class, 'getData']);
Route::post('api/dashboard/return/getDetail', [DashboardReturnController::class, 'getDetail']);
Route::post('api/dashboard/return/getGrafik', [DashboardReturnController::class, 'getGrafik']);
Route::post('api/dashboard/return/confirmReceived', [DashboardReturnController::class, 'confirmReceived']);
Route::post('api/dashboard/return/confirmReject', [DashboardReturnController::class, 'confirmReject']);

Route::post('api/monitoring/closing-period/getData', [ApiClosingPeriodController::class, 'getData']);

Route::post('api/master/company/getData', [MasterCompanyController::class, 'getData']);
Route::post('api/master/company/submit', [MasterCompanyController::class, 'submit']);
Route::post('api/master/company/delete', [MasterCompanyController::class, 'delete']);
Route::post('api/master/company/confirmDelete', [MasterCompanyController::class, 'confirmDelete']);
Route::post('api/master/company/uploadLogo', [MasterCompanyController::class, 'uploadLogo'])->name('company-upload-logo');

Route::post('api/master/customer_category/getData', [MasterCustomerCategoryController::class, 'getData']);
Route::post('api/master/customer_category/submit', [MasterCustomerCategoryController::class, 'submit']);
Route::post('api/master/customer_category/delete', [MasterCustomerCategoryController::class, 'delete']);
Route::post('api/master/customer_category/confirmDelete', [MasterCustomerCategoryController::class, 'confirmDelete']);

Route::post('api/master/customer/getData', [MasterCustomerController::class, 'getData']);
Route::post('api/master/customer/submit_import', [MasterCustomerController::class, 'submitImport']);
Route::post('api/master/customer/getDataReport', [MasterCustomerController::class, 'getDataReport']);
Route::post('api/master/customer/getDataAcc', [MasterCustomerController::class, 'getDataAcc']);
Route::post('api/master/customer/getDataAccHistory', [MasterCustomerController::class, 'getDataAccHistory']);
Route::post('api/master/customer/submit', [MasterCustomerController::class, 'submit']);
Route::post('api/master/customer/approve', [MasterCustomerController::class, 'approve']);
Route::post('api/master/customer/delete', [MasterCustomerController::class, 'delete']);
Route::post('api/master/customer/confirmDelete', [MasterCustomerController::class, 'confirmDelete']);
Route::post('api/master/customer/getCity', [MasterCustomerController::class, 'getCity']);
Route::post('api/master/customer/getKecamatan', [MasterCustomerController::class, 'getKecamatan']);
Route::post('api/master/customer/getKelurahan', [MasterCustomerController::class, 'getKelurahan']);
Route::post('api/master/customer/addItemPrice', [MasterCustomerController::class, 'addItemPrice']);
Route::post('api/master/customer/showDataProduct', [MasterCustomerController::class, 'showDataProduct']);
Route::post('api/master/customer/getDataProduct', [MasterCustomerController::class, 'getDataProduct']);
Route::post('api/master/customer_limit_top/getData', [MasterCustomerLimitTopController::class, 'getData']);
Route::post('api/master/customer_limit_top/getDataAcc', [MasterCustomerLimitTopController::class, 'getDataAcc']);
Route::post('api/master/customer_limit_top/getDataAccHistory', [MasterCustomerLimitTopController::class, 'getDataAccHistory']);
Route::post('api/master/customer_limit_top/submit', [MasterCustomerLimitTopController::class, 'submit']);
Route::post('api/master/customer_limit_top/approve', [MasterCustomerLimitTopController::class, 'approve']);
Route::post('api/master/customer_limit_top/delete', [MasterCustomerLimitTopController::class, 'delete']);
Route::post('api/master/customer_limit_top/confirmDelete', [MasterCustomerLimitTopController::class, 'confirmDelete']);
Route::post('api/master/customer_limit_top/getDetailCustomer', [MasterCustomerLimitTopController::class, 'getDetailCustomer']);
Route::post('api_mobile/master/customer/getCity', [MasterCustomerController::class, 'getCity']);
Route::post('api_mobile/master/customer/getKecamatan', [MasterCustomerController::class, 'getKecamatan']);
Route::post('api_mobile/master/customer/getKelurahan', [MasterCustomerController::class, 'getKelurahan']);
Route::post('api_mobile/master/customer/getProvinsi', [MasterCustomerController::class, 'getProvinsi']);
Route::post('api_mobile/master/customer/submitNoo', [MasterCustomerController::class, 'submitNoo']);
Route::post('api_mobile/master/customer/validateCustomer', [MasterCustomerController::class, 'validateCustomer']);
Route::post('api_mobile/master/customer/validateOutlet', [MasterCustomerController::class, 'validateOutlet']);

Route::post('api/master/pasar/getData', [MasterPasarController::class, 'getData']);
Route::post('api/master/pasar/getDataAcc', [MasterPasarController::class, 'getDataAcc']);
Route::post('api/master/pasar/submit', [MasterPasarController::class, 'submit']);
Route::post('api/master/pasar/approve', [MasterPasarController::class, 'approve']);
Route::post('api/master/pasar/delete', [MasterPasarController::class, 'delete']);
Route::post('api/master/pasar/confirmDelete', [MasterPasarController::class, 'confirmDelete']);
Route::post('api/master/pasar/getCity', [MasterPasarController::class, 'getCity']);
Route::post('api/master/pasar/getKecamatan', [MasterPasarController::class, 'getKecamatan']);

Route::post('api/master/unit/getData', [MasterUnitController::class, 'getData']);
Route::post('api/master/unit/submit', [MasterUnitController::class, 'submit']);
Route::post('api/master/unit/delete', [MasterUnitController::class, 'delete']);
Route::post('api/master/unit/confirmDelete', [MasterUnitController::class, 'confirmDelete']);

Route::post('api/master/product/getData', [MasterProductController::class, 'getData']);
Route::post('api/master/product/submit', [MasterProductController::class, 'submit']);
Route::post('api/master/product/updatePrice', [MasterProductController::class, 'updatePrice']);
Route::post('api/master/product/updateHargaRetail', [MasterProductController::class, 'updateHargaRetail']);
Route::post('api/master/product/submit_import', [MasterProductController::class, 'submit_import']);
Route::post('api/master/product/submit_import_customer', [MasterProductController::class, 'submit_import_customer']);
Route::post('api/master/product/submit_import_master', [MasterProductController::class, 'submitImportMaster']);
Route::post('api/master/product/delete', [MasterProductController::class, 'delete']);
Route::post('api/master/product/confirmDelete', [MasterProductController::class, 'confirmDelete']);
Route::post('api/master/product/addItemLevel', [MasterProductController::class, 'addItemLevel']);
Route::post('api/master/product/addItemPrice', [MasterProductController::class, 'addItemPrice']);
Route::post('api/master/product/showDataCustomer', [MasterProductController::class, 'showDataCustomer']);
Route::post('api/master/product/removeUom', [MasterProductController::class, 'removeUom']);
Route::post('api/master/product/removeUomPrice', [MasterProductController::class, 'removeUomPrice']);
Route::post('api/master/product/addItemDiscStrata', [MasterProductController::class, 'addItemDiscStrata']);
Route::post('api/master/product/removeDiscStrata', [MasterProductController::class, 'removeDiscStrata']);
Route::post('api/master/product/addItemDiscFreeGood', [MasterProductController::class, 'addItemDiscFreeGood']);
Route::post('api/master/product/removeItemDiscFree', [MasterProductController::class, 'removeItemDiscFree']);
Route::post('api/master/product/showDataProduct', [MasterProductController::class, 'showDataProduct']);
Route::post('api/master/product/getDataProduct', [MasterProductController::class, 'getDataProduct']);
Route::post('api_mobile/master/product/getDataProductMobile', [MasterProductController::class, 'getDataProductMobile']);

Route::post('api/master/item/getData', [MasterItemController::class, 'getData']);
Route::post('api/master/item/submit', [MasterItemController::class, 'submit'])->name('item-submit');
Route::post('api/master/item/delete', [MasterItemController::class, 'delete']);
Route::post('api/master/item/confirmDelete', [MasterItemController::class, 'confirmDelete']);

Route::post('api/master/product_type/getData', [MasterProductTypeController::class, 'getData']);
Route::post('api/master/product_type/submit', [MasterProductTypeController::class, 'submit']);
Route::post('api/master/product_type/delete', [MasterProductTypeController::class, 'delete']);
Route::post('api/master/product_type/confirmDelete', [MasterProductTypeController::class, 'confirmDelete']);

Route::post('api/master/warehouse/getData', [WarehouseController::class, 'getData']);
Route::post('api/master/warehouse/submit', [WarehouseController::class, 'submit']);
Route::post('api/master/warehouse/delete', [WarehouseController::class, 'delete']);
Route::post('api/master/warehouse/confirmDelete', [WarehouseController::class, 'confirmDelete']);

Route::post('api/master/branch/getData', [MasterBranchController::class, 'getData']);
Route::post('api/master/branch/submit', [MasterBranchController::class, 'submit']);
Route::post('api/master/branch/delete', [MasterBranchController::class, 'delete']);
Route::post('api/master/branch/confirmDelete', [MasterBranchController::class, 'confirmDelete']);

Route::post('api/master/menu/getData', [MasterMenuController::class, 'getData']);
Route::post('api/master/menu/submit', [MasterMenuController::class, 'submit']);
Route::post('api/master/menu/delete', [MasterMenuController::class, 'delete']);
Route::post('api/master/menu/confirmDelete', [MasterMenuController::class, 'confirmDelete']);

Route::post('api/master/roles/getData', [MasterRolesController::class, 'getData']);
Route::post('api/master/roles/submit', [MasterRolesController::class, 'submit']);
Route::post('api/master/roles/delete', [MasterRolesController::class, 'delete']);
Route::post('api/master/roles/confirmDelete', [MasterRolesController::class, 'confirmDelete']);

Route::post('api/master/users/getData', [MasterUsersController::class, 'getData']);
Route::post('api/master/users/submit', [MasterUsersController::class, 'submit']);
Route::post('api/master/users/delete', [MasterUsersController::class, 'delete']);
Route::post('api/master/users/confirmDelete', [MasterUsersController::class, 'confirmDelete']);
Route::post('api/master/users/showDataKaryawan', [MasterUsersController::class, 'showDataKaryawan']);
Route::post('api/master/users/getBranchByCompany', [MasterUsersController::class, 'getBranchByCompany']);

Route::post('api/master/karyawan/getData', [MasterKaryawanController::class, 'getData']);
Route::post('api/master/karyawan/submit', [MasterKaryawanController::class, 'submit']);
Route::post('api/master/karyawan/delete', [MasterKaryawanController::class, 'delete']);
Route::post('api/master/karyawan/saveProduct', [MasterKaryawanController::class, 'saveProduct']);
Route::post('api/master/karyawan/getProductsByVendorPrincipal', [MasterKaryawanController::class, 'getProductsByVendorPrincipal']);
Route::post('api/master/karyawan/saveProductsBulk', [MasterKaryawanController::class, 'saveProductsBulk']);
Route::post('api/master/karyawan/confirmDelete', [MasterKaryawanController::class, 'confirmDelete']);
Route::post('api/master/karyawan/deleteProduct', [MasterKaryawanController::class, 'deleteProduct']);

Route::post('api/master/permission/getData', [MasterPermissionsController::class, 'getData']);
Route::post('api/master/permission/submit', [MasterPermissionsController::class, 'submit']);
Route::post('api/master/permission/delete', [MasterPermissionsController::class, 'delete']);
Route::post('api/master/permission/confirmDelete', [MasterPermissionsController::class, 'confirmDelete']);
Route::post('api/master/permission/showMenu', [MasterPermissionsController::class, 'showMenu']);

Route::post('api/master/group/getData', [MasterGroupController::class, 'getData']);
Route::post('api/master/group/submit', [MasterGroupController::class, 'submit']);
Route::post('api/master/group/delete', [MasterGroupController::class, 'delete']);
Route::post('api/master/group/confirmDelete', [MasterGroupController::class, 'confirmDelete']);

Route::post('api/master/routing/getData', [MasterRoutingApprovalController::class, 'getData']);
Route::post('api/master/routing/submit', [MasterRoutingApprovalController::class, 'submit']);
Route::post('api/master/routing/delete', [MasterRoutingApprovalController::class, 'delete']);
Route::post('api/master/routing/confirmDelete', [MasterRoutingApprovalController::class, 'confirmDelete']);
Route::post('api/master/routing/showDataUsers', [MasterRoutingApprovalController::class, 'showDataUsers']);

Route::post('api/master/promo_item/getData', [MasterPromoItemController::class, 'getData']);
Route::post('api/master/promo_item/submit', [MasterPromoItemController::class, 'submit']);
Route::post('api/master/promo_item/delete', [MasterPromoItemController::class, 'delete']);
Route::post('api/master/promo_item/confirmDelete', [MasterPromoItemController::class, 'confirmDelete']);
Route::post('api/master/promo_item/showDataUsers', [MasterPromoItemController::class, 'showDataUsers']);

Route::post('api/master/dayoff/getData', [MasterDayoffController::class, 'getData']);
Route::post('api/master/dayoff/submit', [MasterDayoffController::class, 'submit']);
Route::post('api/master/dayoff/delete', [MasterDayoffController::class, 'delete']);
Route::post('api/master/dayoff/confirmDelete', [MasterDayoffController::class, 'confirmDelete']);

Route::post('api/master/working_hours/getData', [MasterWorkingHourController::class, 'getData']);
Route::post('api/master/working_hours/submit', [MasterWorkingHourController::class, 'submit']);
Route::post('api/master/working_hours/delete', [MasterWorkingHourController::class, 'delete']);
Route::post('api/master/working_hours/confirmDelete', [MasterWorkingHourController::class, 'confirmDelete']);

Route::post('api/master/province/getData', [MasterProvinceController::class, 'getData']);
Route::post('api/master/province/submit', [MasterProvinceController::class, 'submit']);
Route::post('api/master/province/delete', [MasterProvinceController::class, 'delete']);
Route::post('api/master/province/confirmDelete', [MasterProvinceController::class, 'confirmDelete']);

Route::post('api/master/city/getData', [MasterCityController::class, 'getData']);
Route::post('api/master/city/submit', [MasterCityController::class, 'submit']);
Route::post('api/master/city/delete', [MasterCityController::class, 'delete']);
Route::post('api/master/city/confirmDelete', [MasterCityController::class, 'confirmDelete']);

Route::post('api/master/kecamatan/getData', [MasterKecamatanController::class, 'getData']);
Route::post('api/master/kecamatan/submit', [MasterKecamatanController::class, 'submit']);
Route::post('api/master/kecamatan/delete', [MasterKecamatanController::class, 'delete']);
Route::post('api/master/kecamatan/confirmDelete', [MasterKecamatanController::class, 'confirmDelete']);
Route::post('api/master/kecamatan/getCity', [MasterKecamatanController::class, 'getCity']);

Route::post('api/master/kelurahan/getData', [MasterKelurahanController::class, 'getData']);
Route::post('api/master/kelurahan/submit', [MasterKelurahanController::class, 'submit']);
Route::post('api/master/kelurahan/delete', [MasterKelurahanController::class, 'delete']);
Route::post('api/master/kelurahan/confirmDelete', [MasterKelurahanController::class, 'confirmDelete']);
Route::post('api/master/kelurahan/getCity', [MasterKelurahanController::class, 'getCity']);
Route::post('api/master/kelurahan/getKecamatan', [MasterKelurahanController::class, 'getKecamatan']);

Route::post('api/master/vendor/getData', [MasterVendorController::class, 'getData']);
Route::post('api/master/vendor/submit', [MasterVendorController::class, 'submit']);
Route::post('api/master/vendor/delete', [MasterVendorController::class, 'delete']);
Route::post('api/master/vendor/confirmDelete', [MasterVendorController::class, 'confirmDelete']);
Route::post('api/master/vendor/getCity', [MasterVendorController::class, 'getCity']);

Route::post('api/master/coa/getData', [MasterCoaController::class, 'getData']);
Route::post('api/master/coa/submit', [MasterCoaController::class, 'submit']);
Route::post('api/master/coa/delete', [MasterCoaController::class, 'delete']);
Route::post('api/master/coa/confirmDelete', [MasterCoaController::class, 'confirmDelete']);

Route::post('api/master/tax/getData', [MasterTaxController::class, 'getData']);
Route::post('api/master/tax/submit', [MasterTaxController::class, 'submit']);
Route::post('api/master/tax/delete', [MasterTaxController::class, 'delete']);
Route::post('api/master/tax/confirmDelete', [MasterTaxController::class, 'confirmDelete']);

Route::post('api/master/account_types/getData', [MasterAccountTypesController::class, 'getData']);
Route::post('api/master/account_types/submit', [MasterAccountTypesController::class, 'submit']);
Route::post('api/master/account_types/delete', [MasterAccountTypesController::class, 'delete']);
Route::post('api/master/account_types/confirmDelete', [MasterAccountTypesController::class, 'confirmDelete']);

Route::post('api/master/accounts/getData', [MasterAccountsController::class, 'getData']);
Route::post('api/master/accounts/submit', [MasterAccountsController::class, 'submit']);
Route::post('api/master/accounts/delete', [MasterAccountsController::class, 'delete']);
Route::post('api/master/accounts/confirmDelete', [MasterAccountsController::class, 'confirmDelete']);

Route::post('api/master/account_mapping_rules/getData', [MasterAccountMappingRulesController::class, 'getData']);
Route::post('api/master/account_mapping_rules/submit', [MasterAccountMappingRulesController::class, 'submit']);
Route::post('api/master/account_mapping_rules/delete', [MasterAccountMappingRulesController::class, 'delete']);
Route::post('api/master/account_mapping_rules/confirmDelete', [MasterAccountMappingRulesController::class, 'confirmDelete']);

Route::post('api/master/accounting_periods/getData', [MasterAccountingPeriodsController::class, 'getData']);
Route::post('api/master/accounting_periods/submit', [MasterAccountingPeriodsController::class, 'submit']);
Route::post('api/master/accounting_periods/delete', [MasterAccountingPeriodsController::class, 'delete']);
Route::post('api/master/accounting_periods/confirmDelete', [MasterAccountingPeriodsController::class, 'confirmDelete']);
Route::post('api/master/accounting_periods/generateYear', [MasterAccountingPeriodsController::class, 'generateYear']);
Route::post('api/master/accounting_periods/close', [MasterAccountingPeriodsController::class, 'close']);
Route::post('api/master/accounting_periods/reopen', [MasterAccountingPeriodsController::class, 'reopen']);

Route::post('api/transaksi/purchase_order/getData', [TransactionPurchaseOrderController::class, 'getData']);
Route::post('api/transaksi/purchase_order/submit', [TransactionPurchaseOrderController::class, 'submit']);
Route::post('api/transaksi/purchase_order/delete', [TransactionPurchaseOrderController::class, 'delete']);
Route::post('api/transaksi/purchase_order/confirmDelete', [TransactionPurchaseOrderController::class, 'confirmDelete']);
Route::post('api/transaksi/purchase_order/showDataProduct', [TransactionPurchaseOrderController::class, 'showDataProduct']);
Route::post('api/transaksi/purchase_order/getDataProductPoDetail', [TransactionPurchaseOrderController::class, 'getDataProductPoDetail']);

Route::post('api/transaksi/good-receipt/getData', [TransactionGoodReceiptController::class, 'getData']);
Route::post('api/transaksi/good-receipt/submit', [TransactionGoodReceiptController::class, 'submit']);
Route::post('api/transaksi/good-receipt/delete', [TransactionGoodReceiptController::class, 'delete']);
Route::post('api/transaksi/good-receipt/confirmDelete', [TransactionGoodReceiptController::class, 'confirmDelete']);

Route::post('api/transaksi/journals/getData', [TransactionJournalsController::class, 'getData']);
Route::post('api/transaksi/journals/submit', [TransactionJournalsController::class, 'submit']);
Route::post('api/transaksi/journals/delete', [TransactionJournalsController::class, 'delete']);
Route::post('api/transaksi/journals/confirmDelete', [TransactionJournalsController::class, 'confirmDelete']);
Route::post('api/transaksi/journals/posted', [TransactionJournalsController::class, 'posted']);
Route::post('api/transaksi/journals/reversal', [TransactionJournalsController::class, 'reversal']);
Route::post('api/transaksi/journals/showModalPost', [TransactionJournalsController::class, 'showModalPost']);
Route::post('api/transaksi/journals/showModalReversal', [TransactionJournalsController::class, 'showModalReversal']);
Route::post('api/transaksi/journals/getAccountList', [TransactionJournalsController::class, 'getAccountList']);
Route::post('api/transaksi/good-receipt/showDataPOItem', [TransactionGoodReceiptController::class, 'showDataPOItem']);
Route::post('api/transaksi/good-receipt/postJurnal', [TransactionGoodReceiptController::class, 'postJurnal']);
Route::post('api/transaksi/good-receipt/showModalPostJurnal', [TransactionGoodReceiptController::class, 'showModalPostJurnal']);
Route::post('api/transaksi/good-receipt/getListItemOutstandingPO', [TransactionGoodReceiptController::class, 'getListItemOutstandingPO']);

Route::post('api/transaksi/purchase-invoice/getData', [TransactionPurchaseInvoiceController::class, 'getData']);
Route::post('api/transaksi/purchase-invoice/submit', [TransactionPurchaseInvoiceController::class, 'submit']);
Route::post('api/transaksi/purchase-invoice/delete', [TransactionPurchaseInvoiceController::class, 'delete']);
Route::post('api/transaksi/purchase-invoice/confirmDelete', [TransactionPurchaseInvoiceController::class, 'confirmDelete']);
Route::post('api/transaksi/purchase-invoice/showDataPoDetail', [TransactionPurchaseInvoiceController::class, 'showDataPoDetail']);
Route::post('api/transaksi/purchase-invoice/postJurnal', [TransactionPurchaseInvoiceController::class, 'postJurnal']);
Route::post('api/transaksi/purchase-invoice/showModalPostJurnal', [TransactionPurchaseInvoiceController::class, 'showModalPostJurnal']);

Route::post('api/transaksi/vendor-bill/getData', [TransactionVendorBillController::class, 'getData']);
Route::post('api/transaksi/vendor-bill/submit', [TransactionVendorBillController::class, 'submit']);
Route::post('api/transaksi/vendor-bill/delete', [TransactionVendorBillController::class, 'delete']);
Route::post('api/transaksi/vendor-bill/confirmDelete', [TransactionVendorBillController::class, 'confirmDelete']);
Route::post('api/transaksi/vendor-bill/showModalPostJurnal', [TransactionVendorBillController::class, 'showModalPostJurnal']);
Route::post('api/transaksi/vendor-bill/postJurnal', [TransactionVendorBillController::class, 'postJurnal']);
Route::post('api/transaksi/vendor-bill/showDataInvoice', [TransactionVendorBillController::class, 'showDataInvoice']);
Route::post('api/transaksi/vendor-bill/loadInvoices', [TransactionVendorBillController::class, 'loadInvoices']);

Route::post('api/transaksi/purchase-return/getData', [TransactionPurchaseReturnController::class, 'getData']);
Route::post('api/transaksi/purchase-return/submit', [TransactionPurchaseReturnController::class, 'submit']);
Route::post('api/transaksi/purchase-return/delete', [TransactionPurchaseReturnController::class, 'delete']);
Route::post('api/transaksi/purchase-return/confirmDelete', [TransactionPurchaseReturnController::class, 'confirmDelete']);
Route::get('api/transaksi/purchase-return/references', [TransactionPurchaseReturnController::class, 'getReferences']);
Route::get('api/transaksi/purchase-return/reference-detail', [TransactionPurchaseReturnController::class, 'getReferencesDetail']);
Route::post('api/transaksi/purchase-return/showModalPostJurnal', [TransactionPurchaseReturnController::class, 'showModalPostJurnal']);
Route::post('api/transaksi/purchase-return/postJurnal', [TransactionPurchaseReturnController::class, 'postJurnal']);

Route::post('api/transaksi/sales_order/getData', [TransactionSalesOrderController::class, 'getData']);
Route::post('api/transaksi/sales_order/submit', [TransactionSalesOrderController::class, 'submit']);
Route::post('api/transaksi/sales_order/delete', [TransactionSalesOrderController::class, 'delete']);
Route::post('api/transaksi/sales_order/confirmDelete', [TransactionSalesOrderController::class, 'confirmDelete']);
Route::post('api/transaksi/sales_order/confirmAlHandheld', [TransactionSalesOrderController::class, 'confirmAlHandheld']);
Route::post('api/transaksi/sales_order/showDataProduct', [TransactionSalesOrderController::class, 'showDataProduct']);
Route::post('api/transaksi/sales_order/getDataProduct', [TransactionSalesOrderController::class, 'getDataProduct']);
Route::post('api/transaksi/sales_order/showDiscountProduct', [TransactionSalesOrderController::class, 'showDiscountProduct']);
Route::post('api/transaksi/sales_order/showDiscountFreeProduct', [TransactionSalesOrderController::class, 'showDiscountFreeProduct']);
Route::post('api/transaksi/sales_order/showQtySmallestProduct', [TransactionSalesOrderController::class, 'showQtySmallestProduct']);
Route::post('api/transaksi/sales_order/showPromoItem', [TransactionSalesOrderController::class, 'showPromoItem']);
Route::post('api/transaksi/sales_order/generateAll', [TransactionSalesOrderController::class, 'generateAll']);
Route::post('api/transaksi/sales_order/checkDiscount', [TransactionSalesOrderController::class, 'checkDiscountWeb']);
Route::post('api/transaksi/sales_order/pilihProdukDulu', [TransactionSalesOrderController::class, 'pilihProdukDulu']);
Route::post('api/transaksi/sales_order/cekSalesman', [TransactionSalesOrderController::class, 'cekSalesman']);
Route::post('api_mobile/transaksi/sales_order/sync', [TransactionSalesOrderController::class, 'sync']);
Route::post('api_mobile/transaksi/sales_order/getAverageTransaction', [TransactionSalesOrderController::class, 'getAverageTransaction']);
Route::post('api_mobile/transaksi/sales_order/closingOrder', [TransactionSalesOrderController::class, 'closingOrder']);
Route::post('api_mobile/transaksi/sales_order/stockSubmit', [TransactionSalesOrderController::class, 'stockSubmit']);
Route::post('api_mobile/transaksi/sales_order/checkDiscount', [TransactionSalesOrderController::class, 'checkDiscount']);

Route::post('api/transaksi/sales_plan/getData', [TransactionSalesPlanController::class, 'getData']);
Route::post('api/transaksi/sales_plan/submit', [TransactionSalesPlanController::class, 'submit']);
Route::post('api/transaksi/sales_plan/delete', [TransactionSalesPlanController::class, 'delete']);
Route::post('api/transaksi/sales_plan/confirmDelete', [TransactionSalesPlanController::class, 'confirmDelete']);
Route::post('api/transaksi/sales_plan/showDataCustomer', [TransactionSalesPlanController::class, 'showDataCustomer']);
Route::post('api/transaksi/sales_plan/getDataCustomer', [TransactionSalesPlanController::class, 'getDataCustomer']);
Route::post('api/transaksi/sales_plan/showDataProduct', [TransactionSalesPlanController::class, 'showDataProduct']);
Route::post('api/transaksi/sales_plan/getDataProduct', [TransactionSalesPlanController::class, 'getDataProduct']);
Route::post('api/transaksi/sales_plan/submit_import', [TransactionSalesPlanController::class, 'submit_import']);
Route::post('api/transaksi/sales_plan/submit_import_existing', [TransactionSalesPlanController::class, 'submit_import_existing']);
Route::post('api/transaksi/sales_plan/delete-item', [TransactionSalesPlanController::class, 'deleteItem']);
Route::post('api/transaksi/sales_plan/getCustomerOptions', [TransactionSalesPlanController::class, 'getCustomerOptions']);
Route::post('api/transaksi/sales_plan/save-customer', [TransactionSalesPlanController::class, 'saveCustomer']);
Route::post('api/transaksi/sales_plan/update-customer', [TransactionSalesPlanController::class, 'updateCustomer']);
Route::post('api_mobile/transaksi/sales_plan/getSalesRoutePlan', [TransactionSalesPlanController::class, 'getSalesRoutePlan']);

Route::post('api/transaksi/delivery_order/getData', [TransactionDeliveryOrderController::class, 'getData']);
Route::post('api/transaksi/delivery_order/submit', [TransactionDeliveryOrderController::class, 'submit']);
Route::post('api/transaksi/delivery_order/generate', [TransactionDeliveryOrderController::class, 'generate']);
Route::post('api/transaksi/delivery_order/delete', [TransactionDeliveryOrderController::class, 'delete']);
Route::post('api/transaksi/delivery_order/confirmDelete', [TransactionDeliveryOrderController::class, 'confirmDelete']);
Route::post('api/transaksi/delivery_order/showModalSO', [TransactionDeliveryOrderController::class, 'showModalSO']);
Route::post('api/transaksi/delivery_order/getDataSo', [TransactionDeliveryOrderController::class, 'getDataSo']);
Route::post('api/transaksi/delivery_order/getSoDetail', [TransactionDeliveryOrderController::class, 'getSoDetail']);
Route::post('api/transaksi/delivery_order/postJurnal', [TransactionDeliveryOrderController::class, 'postJurnal']);
Route::post('api/transaksi/delivery_order/showModalPostJurnal', [TransactionDeliveryOrderController::class, 'showModalPostJurnal']);

Route::post('api/transaksi/sales_invoice/getData', [TransactionSalesInvoiceController::class, 'getData']);
Route::post('api/transaksi/sales_invoice/getDataTagihan', [TransactionSalesInvoiceController::class, 'getDataTagihan']);
Route::post('api/transaksi/sales_invoice/getDataFromSO', [TransactionSalesInvoiceController::class, 'getDataFromSO']);
Route::post('api/transaksi/sales_invoice/getDataFromSOCanceled', [TransactionSalesInvoiceController::class, 'getDataFromSOCanceled']);
Route::post('api/transaksi/sales_invoice/submit', [TransactionSalesInvoiceController::class, 'submit']);
Route::post('api/transaksi/sales_invoice/delete', [TransactionSalesInvoiceController::class, 'delete']);
Route::post('api/transaksi/sales_invoice/confirmDelete', [TransactionSalesInvoiceController::class, 'confirmDelete']);
Route::post('api/transaksi/sales_invoice/showModalDO', [TransactionSalesInvoiceController::class, 'showModalDO']);
Route::post('api/transaksi/sales_invoice/showModalSO', [TransactionSalesInvoiceController::class, 'showModalSO']);
Route::post('api/transaksi/sales_invoice/getDataDo', [TransactionSalesInvoiceController::class, 'getDataDo']);
Route::post('api/transaksi/sales_invoice/getDataSo', [TransactionSalesInvoiceController::class, 'getDataSo']);
Route::post('api/transaksi/sales_invoice/getDoDetail', [TransactionSalesInvoiceController::class, 'getDoDetail']);
Route::post('api/transaksi/sales_invoice/getSoDetail', [TransactionSalesInvoiceController::class, 'getSoDetail']);
Route::post('api/transaksi/sales_invoice/posted', [TransactionSalesInvoiceController::class, 'posted']);
Route::post('api/transaksi/sales_invoice/lanjutKoreksi', [TransactionSalesInvoiceController::class, 'lanjutKoreksi']);
Route::post('api/transaksi/sales_invoice/getCorrectionHistory', [TransactionSalesInvoiceController::class, 'getCorrectionHistory']);
Route::post('api/transaksi/sales_invoice/tagihkan', [TransactionSalesInvoiceController::class, 'tagihkan']);
Route::post('api/transaksi/sales_invoice/cancelTagihan', [TransactionSalesInvoiceController::class, 'cancelTagihan']);
Route::post('api_mobile/transaksi/sales_invoice/getOutstandingInvoice', [TransactionSalesInvoiceController::class, 'getOutstandingInvoice']);

Route::post('api/transaksi/ar_subledger/getData', [ApiArSubledgerController::class, 'getData']);
Route::post('api/transaksi/ar_subledger/getCustomerList', [ApiArSubledgerController::class, 'getCustomerList']);
Route::post('api/transaksi/ar_subledger/getLedgerData', [ApiArSubledgerController::class, 'getLedgerData']);

Route::post('api/transaksi/ap_subledger/getData', [TransactionApSubledgerController::class, 'getData']);
Route::post('api/transaksi/ap_subledger/getSupplierList', [TransactionApSubledgerController::class, 'getSupplierList']);
Route::post('api/transaksi/ap_subledger/getLedgerData', [TransactionApSubledgerController::class, 'getLedgerData']);

Route::post('api/transaksi/sales_payment/getData', [TransactionSalesPaymentController::class, 'getData']);
Route::post('api/transaksi/sales_payment/submit', [TransactionSalesPaymentController::class, 'submit']);
Route::post('api/transaksi/sales_payment/submitBulk', [TransactionSalesPaymentController::class, 'submitBulk']);
Route::post('api/transaksi/sales_payment/delete', [TransactionSalesPaymentController::class, 'delete']);
Route::post('api/transaksi/sales_payment/confirmDelete', [TransactionSalesPaymentController::class, 'confirmDelete']);
Route::post('api/transaksi/sales_payment/showModalCustomer', [TransactionSalesPaymentController::class, 'showModalCustomer']);
Route::post('api/transaksi/sales_payment/getOutstandingInvoice', [TransactionSalesPaymentController::class, 'getOutstandingInvoice']);
Route::post('api/transaksi/sales_payment/posted', [TransactionSalesPaymentController::class, 'posted']);
Route::post('api/transaksi/sales_payment/confirmAll', [TransactionSalesPaymentController::class, 'confirmAll']);
Route::post('api_mobile/transaksi/sales_payment/sync', [TransactionSalesPaymentController::class, 'sync']);

Route::post('api/transaksi/sales_return/getData', [TransactionSalesReturnController::class, 'getData']);
Route::post('api/transaksi/sales_return/getDataReport', [TransactionSalesReturnController::class, 'getDataReport']);
Route::post('api/transaksi/sales_return/submit', [TransactionSalesReturnController::class, 'submit']);
Route::post('api/transaksi/sales_return/delete', [TransactionSalesReturnController::class, 'delete']);
Route::post('api/transaksi/sales_return/confirmDelete', [TransactionSalesReturnController::class, 'confirmDelete']);
Route::post('api/transaksi/sales_return/showModalCustomer', [TransactionSalesReturnController::class, 'showModalCustomer']);
Route::post('api/transaksi/sales_return/showModalInvoice', [TransactionSalesReturnController::class, 'showModalInvoice']);
Route::post('api/transaksi/sales_return/getDataInvoice', [TransactionSalesReturnController::class, 'getDataInvoice']);
Route::post('api/transaksi/sales_return/getProductInvoice', [TransactionSalesReturnController::class, 'getProductInvoice']);
Route::post('api/transaksi/sales_return/posted', [TransactionSalesReturnController::class, 'posted']);
Route::post('api/transaksi/sales_return/showModalPostJurnal', [TransactionSalesReturnController::class, 'showModalPostJurnal']);
Route::post('api/transaksi/sales_return/postJurnal', [TransactionSalesReturnController::class, 'postJurnal']);
Route::post('api_mobile/transaksi/sales_return/sync', [TransactionSalesReturnController::class, 'sync']);

Route::post('api/transaksi/credit_note/getData', [TransactionCreditNoteController::class, 'getData']);
Route::post('api/transaksi/credit_note/submit', [TransactionCreditNoteController::class, 'submit']);
Route::post('api/transaksi/credit_note/delete', [TransactionCreditNoteController::class, 'delete']);
Route::post('api/transaksi/credit_note/confirmDelete', [TransactionCreditNoteController::class, 'confirmDelete']);
Route::post('api/transaksi/credit_note/showModalCustomer', [TransactionCreditNoteController::class, 'showModalCustomer']);
Route::post('api/transaksi/credit_note/showModalInvoice', [TransactionCreditNoteController::class, 'showModalInvoice']);
Route::post('api/transaksi/credit_note/getDataInvoice', [TransactionCreditNoteController::class, 'getDataInvoice']);
Route::post('api/transaksi/credit_note/getProductInvoice', [TransactionCreditNoteController::class, 'getProductInvoice']);
Route::post('api/transaksi/credit_note/posted', [TransactionCreditNoteController::class, 'posted']);

Route::post('api/transaksi/return_cs/getData', [TransactionReturnConsigmentController::class, 'getData']);
Route::post('api/transaksi/return_cs/submit', [TransactionReturnConsigmentController::class, 'submit']);
Route::post('api/transaksi/return_cs/delete', [TransactionReturnConsigmentController::class, 'delete']);
Route::post('api/transaksi/return_cs/confirmDelete', [TransactionReturnConsigmentController::class, 'confirmDelete']);
Route::post('api/transaksi/return_cs/showModalVendor', [TransactionReturnConsigmentController::class, 'showModalVendor']);
Route::post('api/transaksi/return_cs/showModalProduct', [TransactionReturnConsigmentController::class, 'showModalProduct']);

Route::post('api/transaksi/packing_list/getData', [TransactionPackingListController::class, 'getData']);
Route::post('api/transaksi/packing_list/getDataReport', [TransactionPackingListController::class, 'getDataReport']);
Route::post('api/transaksi/packing_list/getDataReportReceived', [TransactionPackingListController::class, 'getDataReportReceived']);
Route::post('api/transaksi/packing_list/submit', [TransactionPackingListController::class, 'submit']);
Route::post('api/transaksi/packing_list/delete', [TransactionPackingListController::class, 'delete']);
Route::post('api/transaksi/packing_list/deleteDo', [TransactionPackingListController::class, 'deleteDo']);
Route::post('api/transaksi/packing_list/confirmDelete', [TransactionPackingListController::class, 'confirmDelete']);
Route::post('api/transaksi/packing_list/showModalDO', [TransactionPackingListController::class, 'showModalDO']);
Route::post('api/transaksi/packing_list/receive', [TransactionPackingListController::class, 'receive']);
Route::post('api/transaksi/packing_list/confirmReceive', [TransactionPackingListController::class, 'confirmReceive']);
Route::post('api/transaksi/packing_list/getDataDO', [TransactionPackingListController::class, 'getDataDO']);
Route::post('api/transaksi/packing_list/getDOConfirmed', [TransactionPackingListController::class, 'getDOConfirmed']);
Route::post('api/transaksi/packing_list/getDODetailConfirmed', [TransactionPackingListController::class, 'getDODetailConfirmed']);
Route::post('api/transaksi/packing_list/cancelPl', [TransactionPackingListController::class, 'cancelPl']);
Route::post('api/transaksi/packing_list/confirmCancel', [TransactionPackingListController::class, 'confirmCancel']);
Route::post('api_mobile/transaksi/packing_list/getData', [TransactionPackingListController::class, 'getDataPackingList']);
Route::post('api_mobile/transaksi/packing_list/confirmDeliver', [TransactionPackingListController::class, 'confirmDeliver']);

Route::post('api/transaksi/pl_tagihan/getData', [TransactionPLTagihanController::class, 'getData']);
Route::post('api/transaksi/pl_tagihan/generatePL', [TransactionPLTagihanController::class, 'generatePL']);

Route::post('api/transaksi/packing_list_pr/getData', [TransactionPackingListController::class, 'getDataSr']);
Route::post('api/transaksi/packing_list_pr/submit', [TransactionPackingListController::class, 'submitSr']);
Route::post('api/transaksi/packing_list_pr/delete', [TransactionPackingListController::class, 'delete']);
Route::post('api/transaksi/packing_list_pr/confirmDelete', [TransactionPackingListController::class, 'confirmDelete']);
Route::post('api/transaksi/packing_list_pr/showModalSR', [TransactionPackingListController::class, 'showModalSR']);
Route::post('api/transaksi/packing_list_pr/getDataSR', [TransactionPackingListController::class, 'getDataSalesRetur']);
Route::post('api/transaksi/packing_list_pr/getSRConfirmed', [TransactionPackingListController::class, 'getSRConfirmed']);
Route::post('api/transaksi/packing_list_pr/getSRDetailConfirmed', [TransactionPackingListController::class, 'getSRDetailConfirmed']);
Route::post('api/transaksi/packing_list_pr/cancelPl', [TransactionPackingListController::class, 'cancelPl']);
Route::post('api/transaksi/packing_list_pr/confirmCancel', [TransactionPackingListController::class, 'confirmCancel']);
Route::post('api_mobile/transaksi/packing_list_pr/getData', [TransactionPackingListController::class, 'getDataPackingListPickup']);
Route::post('api_mobile/transaksi/packing_list_pr/confirmDeliver', [TransactionPackingListController::class, 'confirmDeliverPickup']);

Route::post('api/transaksi/terima_uang/submit', [TransactionTerimaUangController::class, 'submit']);

Route::post('api_mobile/transaksi/presensi/submitPresensi', [PresensiController::class, 'submitPresensi']);
Route::post('api_mobile/transaksi/presensi/getDataPresensi', [PresensiController::class, 'getDataPresensi']);
Route::post('api/transaksi/presensi/getData', [PresensiController::class, 'getData']);
Route::post('api/transaksi/presensi/delete', [PresensiController::class, 'delete']);
Route::post('api/transaksi/presensi/confirmDelete ', [PresensiController::class, 'confirmDelete']);
Route::post('api/transaksi/presensi/showDataKaryawan ', [PresensiController::class, 'showDataKaryawan']);
Route::post('api/transaksi/presensi/submit ', [PresensiController::class, 'submit']);

Route::post('api/transaksi/sessions/getData', [TransactionSessionsController::class, 'getData']);

Route::post('api/transaksi/adjustment_stock/getData', [TransactionProductAdjustmentStockController::class, 'getData']);
Route::post('api/transaksi/adjustment_stock/submit', [TransactionProductAdjustmentStockController::class, 'submit']);
Route::post('api/transaksi/adjustment_stock/delete', [TransactionProductAdjustmentStockController::class, 'delete']);
Route::post('api/transaksi/adjustment_stock/confirmDelete', [TransactionProductAdjustmentStockController::class, 'confirmDelete']);
Route::post('api/transaksi/adjustment_stock/showDataProduct', [TransactionProductAdjustmentStockController::class, 'showDataProduct']);
Route::post('api/transaksi/adjustment_stock/getDataProduct', [TransactionProductAdjustmentStockController::class, 'getDataProduct']);

Route::post('api/transaksi/closing-stock/getData', [TransactionClosingStockController::class, 'getStockCardLogDetail']);
Route::post('api/transaksi/closing-stock/closing', [TransactionClosingStockController::class, 'closing']);
Route::post('api/transaksi/closing-stock/recalculate', [TransactionClosingStockController::class, 'recalculate']);

Route::post('api/report/stock_card_closing/getData', [ApiStockCardClosingController::class, 'getData']);
Route::post('api/report/stock_card_closing/closing', [ApiStockCardClosingController::class, 'closing']);
Route::post('api/report/stock_card_closing/recalculate', [ApiStockCardClosingController::class, 'recalculate']);

Route::post('api/report/inventory-valuation/getData', [ApiInventoryValuationController::class, 'getData']);
Route::post('api/report/inventory-valuation/getSummary', [ApiInventoryValuationController::class, 'getSummary']);

Route::post('api/report/report_stock/getData', [ApiReportStockController::class, 'getData']);
Route::post('api/report/report_stock/getDataStock', [ApiReportStockController::class, 'getDataStock']);
Route::post('api/report/report_stock/getDataStockDetail', [ApiReportStockController::class, 'getDataStockDetail']);

Route::post('api/report/report_delivery/getData', [ApiReportDeliveryController::class, 'getData']);

Route::post('api/report/report_sales_order/getData', [ApiReportSalesOrderController::class, 'getData']);

Route::post('api/report/report_penerimaan_uang/getData', [ApiReportPenerimaanUangController::class, 'getData']);
Route::post('api/report/report_penerimaan/getData', [ApiReportPenerimaanController::class, 'getData']);
Route::post('api/report/report_product/getData', [ApiReportProductController::class, 'getData']);
Route::post('api/report/report_penerimaan/getHistory', [ApiReportPenerimaanController::class, 'getHistory']);

Route::post('api/report/report_promo/getData', [ApiReportPromoController::class, 'getData']);
Route::post('api/report/report_promo/getDataHistory', [ApiReportPromoController::class, 'getDataHistory']);
Route::post('api/report/report_promo/getDataInvoice', [ApiReportPromoController::class, 'getDataInvoice']);

Route::post('api/report/report_stock_customer/getData', [ApiReportStockCustomerController::class, 'getData']);

Route::post('api/report/report_visit/getData', [ReportReportVisitController::class, 'getData']);
Route::post('api/report/report_visit/getDataSummary', [ReportReportVisitController::class, 'getDataSummary']);
Route::post('api/report/report_penjualan/getData', [ReportReportPenjualanController::class, 'getData']);
Route::post('api/report/report_penjualan/getDataDetailDiskon', [ReportReportPenjualanController::class, 'getDataDetailDiskon']);
Route::post('api/report/report_penjualan/getDataPenjualanPerProduct', [ReportReportPenjualanController::class, 'getDataPenjualanPerProduct']);
Route::post('api/report/report_piutang/getData', [ReportReportPiutangController::class, 'getData']);
Route::post('api/report/report_piutang/getDataPerProduct', [ReportReportPiutangController::class, 'getDataPerProduct']);
Route::post('api/report/report_piutang/getHistory', [ReportReportPiutangController::class, 'getHistory']);
Route::post('api/report/report_piutang/closing', [ReportReportPiutangController::class, 'closing']);

Route::post('api/report/report_pembayaran/getData', [ReportReportPembayaranController::class, 'getData']);
Route::post('api/report/report_pembayaran/getDataPerProduct', [ReportReportPembayaranController::class, 'getDataPerProduct']);
Route::post('api/report/report_pembayaran/getDataPerInvoice', [ReportReportPembayaranController::class, 'getDataPerInvoice']);

Route::get('report/delivery', [ReportDeliveryController::class, 'index']);
Route::get('report/sales_order', [ReportSalesOrderController::class, 'index']);
Route::get('report/penerimaan_uang', [ReportPenerimaanUangController::class, 'index']);
Route::get('report/item-received', [PackingListController::class, 'reportItemReceived']);
Route::get('report/sales-return', [SalesReturnController::class, 'report']);
/*API */

// General Ledger & Trial Balance
Route::get('report/general-ledger', [GeneralLedgerController::class, 'index']);
Route::get('report/trial-balance', [TrialBalanceController::class, 'index']);
Route::post('api/report/general-ledger/getData', [ReportGeneralLedgerController::class, 'getData']);
Route::post('api/report/general-ledger/getAccountList', [ReportGeneralLedgerController::class, 'getAccountList']);
Route::post('api/report/general-ledger/getPeriodList', [ReportGeneralLedgerController::class, 'getPeriodList']);
Route::post('api/report/trial-balance/getData', [ReportTrialBalanceController::class, 'getData']);
Route::post('api/report/trial-balance/getPeriodList', [ReportTrialBalanceController::class, 'getPeriodList']);

/* Billing & Subscription */
Route::get('billing/subscription', [BillingSubscriptionController::class, 'index'])->name('billing.subscription.index');
Route::get('billing/subscription/plans', [BillingSubscriptionController::class, 'plans'])->name('billing.subscription.plans');
Route::post('billing/subscription/choose-plan', [BillingSubscriptionController::class, 'choosePlan'])->name('billing.subscription.choose');
Route::post('billing/subscription/cancel', [BillingSubscriptionController::class, 'cancel'])->name('billing.subscription.cancel');
Route::get('billing/invoices', [BillingSubscriptionController::class, 'invoices'])->name('billing.invoices.index');
Route::get('billing/invoices/{id}', [BillingSubscriptionController::class, 'invoiceShow'])->name('billing.invoices.show');
Route::post('billing/invoices/{id}/pay', [BillingSubscriptionController::class, 'invoicePay'])->name('billing.invoices.pay');

Route::post('billing/webhook/{gateway}', [BillingWebhookController::class, 'handle'])->middleware('throttle:60,1')->name('billing.webhook');

Route::prefix('admin/billing')->middleware('billing.superadmin')->group(function () {
    Route::get('subscriptions', [BillingAdminSubscriptionController::class, 'index'])->name('admin.billing.subscriptions.index');
    Route::get('subscriptions/{companyId}', [BillingAdminSubscriptionController::class, 'show'])->name('admin.billing.subscriptions.show');
    Route::post('subscriptions/{companyId}/extend', [BillingAdminSubscriptionController::class, 'extend'])->name('admin.billing.subscriptions.extend');
    Route::post('subscriptions/{companyId}/suspend', [BillingAdminSubscriptionController::class, 'suspend'])->name('admin.billing.subscriptions.suspend');
    Route::post('subscriptions/{companyId}/activate', [BillingAdminSubscriptionController::class, 'activate'])->name('admin.billing.subscriptions.activate');
    Route::post('subscriptions/{companyId}/change-plan', [BillingAdminSubscriptionController::class, 'changePlan'])->name('admin.billing.subscriptions.change-plan');
    Route::post('subscriptions/{companyId}/impersonate', [BillingAdminSubscriptionController::class, 'impersonate'])->name('admin.billing.subscriptions.impersonate');
    Route::post('impersonate/stop', [BillingAdminSubscriptionController::class, 'stopImpersonate'])->name('admin.billing.impersonate.stop');

    Route::get('plans', [BillingAdminPlanController::class, 'index'])->name('admin.billing.plans.index');
    Route::get('plans/add', [BillingAdminPlanController::class, 'add'])->name('admin.billing.plans.add');
    Route::get('plans/{id}/edit', [BillingAdminPlanController::class, 'edit'])->name('admin.billing.plans.edit');
    Route::post('plans/submit', [BillingAdminPlanController::class, 'submit'])->name('admin.billing.plans.submit');

    Route::get('invoices', [BillingAdminInvoiceController::class, 'index'])->name('admin.billing.invoices.index');
    Route::post('invoices/{id}/mark-paid', [BillingAdminInvoiceController::class, 'markPaid'])->name('admin.billing.invoices.mark-paid');

    Route::get('webhooks', [BillingAdminWebhookController::class, 'index'])->name('admin.billing.webhooks.index');
    Route::get('webhooks/{id}', [BillingAdminWebhookController::class, 'show'])->name('admin.billing.webhooks.show');
    Route::post('webhooks/{id}/replay', [BillingAdminWebhookController::class, 'replay'])->name('admin.billing.webhooks.replay');
});
