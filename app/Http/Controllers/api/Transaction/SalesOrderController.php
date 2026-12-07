<?php

namespace App\Http\Controllers\api\Transaction;

use App\Http\Controllers\Controller;
use App\Models\Master\Currency;
use App\Models\Master\Customer;
use App\Models\Master\ProductDisc;
use App\Models\Master\ProductFreeGood;
use App\Models\Master\ProductUom;
use App\Models\Master\ProductUomPrice;
use App\Models\Master\TermOfPayment;
use App\Models\Master\Unit;
use App\Models\Transaction\ProductPromoItem;
use App\Models\Transaction\SalesOrderDetail;
use App\Models\Transaction\SalesOrderHeader;
use App\Models\Transaction\StockCustomer;
use App\Models\Transaction\SalesOrderPromo;
use App\Models\Transaction\SalesOrderPromoItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Models\Master\MobileSession;
use App\Models\Master\AccountMapping;
use App\Models\Master\Karyawan;
use App\Models\Master\KaryawanHasProduct;
use App\Models\Master\Product;
use App\Models\Master\Tax;
use App\Models\Master\Users;
use App\Models\Transaction\SalesInvoiceDtl;
use App\Models\Transaction\SalesInvoiceHeader;
use Illuminate\Support\Facades\Log;

class SalesOrderController extends Controller
{
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
    }

    public function getTableName()
    {
        return 'sales_order_headers';
    }

    public function getData()
    {
        DB::enableQueryLog();
        $company_id = session('id_company');
        $isSuperAdmin = strtolower((string) session('akses')) == 'superadmin';
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;
        $datadb = DB::table($this->getTableName() . ' as m')
            ->select([
                'm.*',
                'u.name as created_by_name',
                'sl.name as salesman_name',
                'cc.nama_customer',
                'c.code as currency_code',
                'cc.code as customer_code',
                'b.name as branch_name',
                'w.name as warehouse_name',
                'co.nama_company',
                DB::raw('ROUND((m.total_amount - COALESCE(m.discount_amount,0)), 2) as net_total')
            ])
            ->join('users as u', 'u.id', 'm.created_by')
            ->leftJoin('users as sl', 'sl.id', 'm.salesman')
            ->join('customer as cc', 'cc.id', 'm.customer_id')
            ->join('currency as c', 'c.id', 'm.currency')
            ->leftJoin('branch as b', 'b.id', 'm.branch')
            ->leftJoin('warehouse as w', 'w.id', 'm.warehouse')
            ->leftJoin('company as co', 'co.id', 'm.company_id')
            ->leftJoin('sales_invoice_header as sih', function ($q) {
                return $q->on('sih.sales_order', 'm.id')
                    ->whereNull('sih.deleted');
            })
            ->whereNull('m.deleted')
            ->when(!$isSuperAdmin && $company_id !== null && $company_id !== '', fn($q) => $q->where('m.company_id', $company_id))
            ->orderBy('m.id', 'desc');
        if (isset($_POST)) {
            if (isset($_POST['start_date']) && $_POST['start_date'] != '') {
                $datadb->where('m.so_date', '>=', $_POST['start_date']);
            }
            if (isset($_POST['end_date']) && $_POST['end_date'] != '') {
                $datadb->where('m.so_date', '<=', $_POST['end_date']);
            }
            if (isset($_POST['tab'])) {
                if ($_POST['tab'] == 'outstanding') {
                    $datadb->whereNull('sih.sales_order')->where('m.total_amount', '>', 0)->where('m.status', '!=', 'correction');
                } else if ($_POST['tab'] == 'call') {
                    $datadb->whereNull('sih.sales_order')->where('m.total_amount', '<=', 0)->where('m.status', '!=', 'correction');
                } else if ($_POST['tab'] == 'invoiced') {
                    $datadb->whereNotNull('sih.sales_order')->where('m.status', '!=', 'correction');
                } else if ($_POST['tab'] == 'correction') {
                    $datadb->where('m.status', 'correction');
                }
            }
            $data['recordsTotal'] = $datadb->get()->count();
            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.so_number', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.so_date', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.status', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('cc.nama_customer', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('cc.code', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('b.name', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('w.name', 'LIKE', '%' . $keyword . '%');
                });
            }
            if (isset($_POST['order'][0]['column'])) {
                $datadb->orderBy('m.id', $_POST['order'][0]['dir']);
            }
            $data['recordsFiltered'] = $datadb->get()->count();

            if (isset($_POST['length'])) {
                $datadb->limit($_POST['length']);
            }
            if (isset($_POST['start'])) {
                $datadb->offset($_POST['start']);
            }
        }
        $data['data'] = $datadb->get()->toArray();
        $data['draw'] = $_POST['draw'];
        $query = DB::getQueryLog();

        // echo '<pre>';
        // print_r($query);die;
        return json_encode($data);
    }

    public function getDataProductPoDetail(Request $request)
    {
        DB::enableQueryLog();
        $data = $request->all();

        $exceptPoDetailId = [];
        if (!empty($data['itemsChoose'])) {
            $exceptPoDetailId = collect($data['itemsChoose'])->pluck('purchase_order_detail_id')->toArray();
        }
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;
        $datadb = DB::table('purchase_order_detail as m')
            ->select([
                'm.*',
                'u.name as created_by_name',
                'v.nama_vendor',
                'c.code as currency_code',
                'uom.name as unit_name',
                'p.name as product_name',
                'p.code as product_code',
                'po.code as po_code',
            ])
            ->join('purchase_order as po', 'po.id', 'm.purchase_order')
            ->join('users as u', 'u.id', 'po.created_by')
            ->join('vendor as v', 'v.id', 'po.vendor')
            ->join('currency as c', 'c.id', 'po.currency')
            ->join('unit as uom', 'uom.id', 'm.unit')
            ->join('product as p', 'p.id', 'm.product')
            ->whereNull('m.deleted')
            ->whereNull('po.deleted')
            ->whereNotIn('m.status', ['invoiced', 'paid', 'cancelled'])
            ->where('po.vendor', $data['vendor'])
            ->orderBy('m.id', 'desc');

        if (!empty($exceptPoDetailId)) {
            $datadb->whereNotIn('m.id', $exceptPoDetailId);
        }
        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();
            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('po.code', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('po.po_date', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('po.status', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('v.nama_vendor', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.status', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('uom.name', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('p.name', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('p.code', 'LIKE', '%' . $keyword . '%');
                });
            }
            if (isset($_POST['order'][0]['column'])) {
                $datadb->orderBy('m.id', $_POST['order'][0]['dir']);
            }
            $data['recordsFiltered'] = $datadb->get()->count();

            if (isset($_POST['length'])) {
                $datadb->limit($_POST['length']);
            }
            if (isset($_POST['start'])) {
                $datadb->offset($_POST['start']);
            }
        }
        $data['data'] = $datadb->get()->toArray();
        $data['draw'] = $_POST['draw'];
        $query = DB::getQueryLog();

        // echo '<pre>';
        // print_r($query);die;
        return json_encode($data);
    }

    // public function submit(Request $request)
    // {
    //     $data = $request->all();
    //     $userId = session('user_id');
    //     $result = ['is_valid' => false];

    //     // echo '<pre>';
    //     // print_r($data);
    //     // die;

    //     DB::beginTransaction();
    //     try {
    //         // Pastikan currency default ada
    //         $currency = Currency::where('code', 'IDR')->first();
    //         if (!$currency) {
    //             DB::rollBack();

    //             return response()->json([
    //                 'is_valid' => false,
    //                 'message' => 'Currency IDR tidak ditemukan',
    //             ]);
    //         }

    //         $customersId = $data['customer_id'];


    //         $items = collect($data['items'])
    //             ->filter(function ($item) {
    //                 return empty($item['free_for']); // filter dulu
    //             })
    //             ->map(function ($item) use ($customersId) {
    //                 $params['customer'] = $customersId;
    //                 $params['product_id'] = $item['product_id'];
    //                 $customers = $this->checkDataPriceCustomer($params);
    //                 $item['has_channel_price'] = $customers['has_channel_price'];

    //                 if (!empty($customers) && $customers['has_channel_price']) {
    //                     $channel_price = collect($customers['channel_price'])
    //                         ->where('unit', $item['unit_id'])
    //                         ->first();

    //                     if (empty($channel_price)) {
    //                         // handle error, tapi ingat map() tidak bisa return response di sini
    //                         // sebaiknya throw exception atau set flag
    //                         throw new \Exception('Channel Price Tidak ditemukan ' . $item['product_id']);
    //                     }

    //                     $item['price'] = $channel_price->price; // ✅ override, lalu return
    //                 }

    //                 return $item; // ✅ wajib return $item di map()
    //             });

    //         // echo '<pre>';
    //         // print_r($items);
    //         // die;
    //         $productIds = $items->pluck('product_id')->toArray();
    //         $promoItem = $this->getPromoItemAll($productIds);
    //         $calculatePromo = $this->calculatePromoV2($items, $promoItem, $productIds, $data['customer_id']);
    //         /*CALCULATE PROMO ITEM */

    //         // === HEADER ===
    //         $platform = 'web';
    //         $header = empty($data['id'])
    //             ? new SalesOrderHeader
    //             : SalesOrderHeader::find($data['id']);

    //         if (empty($data['id'])) {
    //             $header->so_number = generateNoSO(); // misal helper
    //             $header->created_by = $userId;
    //             $header->status = 'draft';
    //         } else {
    //             $platform = $header->platform;
    //         }


    //         $header->so_date = $data['so_date'];
    //         $header->customer_id = $data['customer_id'];
    //         $header->payment_term = $data['payment_term'] ?? null;
    //         $header->salesman = $data['salesman'] ?? null;
    //         $header->currency = $data['currency'];
    //         $header->remarks = $data['remarks'] ?? null;
    //         $header->total_amount = 0; // akan dihitung ulang di bawah
    //         $header->platform = $platform; // akan dihitung ulang di bawah
    //         $header->save();

    //         $hdrId = $header->id;
    //         // Hapus freegood lama
    //         SalesOrderDetail::where('sales_order_id', $hdrId)
    //             ->where('is_free_good', 1)
    //             ->delete();

    //         $grandTotal = 0;
    //         $totalTaxAmount = 0;
    //         $taxId = 0;
    //         $taxRate = 0;

    //         // === DETAIL ===
    //         $detailIdMap = []; // map product_id => detail_id untuk keperluan promo item

    //         foreach ($items as $item) {
    //             if (!empty($item['remove']) && $item['remove'] == 1) {
    //                 if (!empty($item['id'])) {
    //                     $exist = SalesOrderDetail::find($item['id']);
    //                     if ($exist && $exist->status !== 'draft') {
    //                         DB::rollBack();
    //                         return response()->json([
    //                             'is_valid' => false,
    //                             'message' => 'Tidak dapat dihapus karena status sudah bukan draft',
    //                         ]);
    //                     }
    //                     if ($exist) {
    //                         $exist->deleted = now();
    //                         $exist->deleted_by = $userId;
    //                         $exist->save();
    //                     }
    //                 }
    //                 continue;
    //             }

    //             $detail = empty($item['id'])
    //                 ? new SalesOrderDetail
    //                 : SalesOrderDetail::find($item['id']);
    //             $detail->has_channel_price = $item['has_channel_price'] ? 1 : 0;

    //             // Cek promo per item
    //             $promoItemFound = null;
    //             $promoItemRef = null;
    //             if (!empty($calculatePromo['result_items'])) {
    //                 foreach ($calculatePromo['result_items'] as $promo) {
    //                     $promoItemFound = collect($promo['items'])->where('product_id', $item['product_id'])->first();
    //                     if (!empty($promoItemFound)) {
    //                         $promoItemRef = $promo;
    //                         if ($promo['discount_type'] == 'price') {
    //                             $item['price'] = $promoItemFound['price'];
    //                         }
    //                         $item['disc_percent'] = $promoItemFound['discountPercent'] ?? 0;
    //                         $item['disc_amount'] = $promoItemFound['discountAmount'] ?? 0;
    //                         $subtotal = ($item['price'] * $item['qty']) - $item['disc_amount'];
    //                         $item['subtotal'] = $subtotal;
    //                         break;
    //                     }
    //                 }
    //             }


    //             $detail->sales_order_id = $hdrId;
    //             $detail->product_id = $item['product_id'];
    //             $detail->qty = $item['qty'];
    //             $detail->unit = $item['unit_id'];
    //             $detail->unit_price = $item['price'];
    //             $detail->discount_type = ($item['disc_percent'] ?? 0) == 0 ? 'nominal' : 'percent';
    //             $detail->discount_percent = $item['disc_percent'] ?? 0;
    //             $detail->discount_amount = $item['disc_amount'] ?? 0;
    //             $detail->tax = in_array($item['tax'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax'];
    //             $detail->tax_rate = in_array($item['tax_rate'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_rate'];
    //             $detail->tax_type = $item['tax_type'] ?? 'include';
    //             $detail->tax_amount = $item['tax_amount'] ?? 0;
    //             $detail->subtotal = $item['subtotal'] ?? 0;
    //             $detail->is_free_good = $item['is_freegood'] ?? 0;
    //             $detail->free_for = $item['free_for'] ?? null;
    //             $detail->status = $detail->status ?? 'draft';
    //             $detail->save();

    //             // Simpan map product_id => detail id
    //             if (empty($item['is_freegood'])) {
    //                 $detailIdMap[$item['product_id']] = $detail->id;
    //                 $grandTotal += $item['subtotal'];
    //                 $totalTaxAmount += $item['tax_amount'] ?? 0;
    //                 $taxId = in_array($item['tax'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax'];
    //                 $taxRate = in_array($item['tax_rate'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_rate'];
    //             }
    //         }

    //         // Update total header
    //         $header->total_amount = $grandTotal;
    //         $header->tax_amount = $totalTaxAmount;
    //         $header->tax_base = $taxRate;
    //         $header->tax_id = $taxId;
    //         if (!empty($data['id']) && $platform == 'mobile') {
    //             $header->status = 'draft';
    //         }

    //         // Simpan discount header ke header
    //         if (!empty($calculatePromo['discount_header'])) {
    //             $lastHeader = end($calculatePromo['discount_header']);
    //             $totalDiscAmount = array_sum(array_column($calculatePromo['discount_header'], 'discount_amount'));
    //             $header->discount_amount = $totalDiscAmount;
    //             $header->discount_percent = $lastHeader['discount_percent'] ?? 0;
    //         }
    //         $header->save();
    //         $soId = $header->id;


    //         // ========================
    //         // SIMPAN PROMO
    //         // ========================
    //         SalesOrderPromo::where('sales_order_id', $soId)->delete();
    //         SalesOrderPromoItem::where('sales_order_id', $soId)->delete();
    //         // Promo Header → sales_order_promo
    //         if (!empty($calculatePromo['discount_header'])) {
    //             foreach ($calculatePromo['discount_header'] as $dh) {
    //                 $salesPromo = new SalesOrderPromo();
    //                 $salesPromo->sales_order_id = $soId;
    //                 $salesPromo->promo = $dh['promo_id'];
    //                 $salesPromo->promo_name = $dh['promo_name'];
    //                 $salesPromo->discount_percent = $dh['discount_percent'] ?? 0;
    //                 $salesPromo->discount_amount = $dh['discount_amount'] ?? 0;
    //                 $salesPromo->save();
    //             }
    //         }

    //         // Promo Item → sales_order_promo_item
    //         if (!empty($calculatePromo['result_items'])) {
    //             foreach ($calculatePromo['result_items'] as $promo) {
    //                 foreach ($promo['items'] as $promoItem) {
    //                     $detailId = $detailIdMap[$promoItem['product_id']] ?? null;
    //                     if (!$detailId) continue;

    //                     $discAmount = $promoItem['discountAmount'] ?? 0;
    //                     $discPercent = $promoItem['discountPercent'] ?? 0;

    //                     // Skip jika tidak ada diskon
    //                     if ($discAmount == 0 && $discPercent == 0) continue;

    //                     $salesPromoItem = new SalesOrderPromoItem();
    //                     $salesPromoItem->sales_order_id = $soId;
    //                     $salesPromoItem->sales_order_detail_id = $detailId;
    //                     $salesPromoItem->promo = $promo['promo_id'];
    //                     $salesPromoItem->promo_name = $promo['promo_name'];
    //                     $salesPromoItem->discount_percent = $discPercent;
    //                     $salesPromoItem->discount_amount = $discAmount;
    //                     $salesPromoItem->save();
    //                 }
    //             }
    //         }



    //         DB::commit();
    //         $result['is_valid'] = true;
    //         $result['message'] = 'Sales Order berhasil disimpan';
    //         $result['so_id'] = $hdrId;
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         $result['is_valid'] = false;
    //         $result['message'] = $th->getMessage();
    //     }

    //     return response()->json($result);
    // }

    public function submit(Request $request)
    {
        $data   = $request->all();
        $userId = session('user_id');
        $result = ['is_valid' => false];

        DB::beginTransaction();
        try {
            // Pastikan currency default ada
            $currency = Currency::where('code', 'IDR')->first();
            if (!$currency) {
                DB::rollBack();
                return response()->json([
                    'is_valid' => false,
                    'message'  => 'Currency IDR tidak ditemukan',
                ]);
            }

            $company_id = session('id_company');
            if (!empty($data['warehouse'])) {
                $warehouseCompanyId = DB::table('warehouse')->where('id', $data['warehouse'])->value('company_id');
                if (!empty($warehouseCompanyId)) {
                    $company_id = $warehouseCompanyId;
                }
            }
            $customersId = $data['customer_id'];
            $customers_check   = Customer::where('id', trim($data['customer_id']))->first();
            if ($customers_check->deleted != '') {
                return response()->json([
                    'is_valid' => false,
                    'message' => 'Cust : ' . $customers_check->nama_customer  . ' sudah tidak aktif',
                ]);
            }
            // $custUpdate = Customer::where('id', $customersId)->first();

            // =============================
            // PREPARE ITEMS
            // =============================
            $is_motoris = false;
            $is_channel_price = false;
            $items = collect($data['items'])
                ->filter(function ($item) {
                    return empty($item['free_for']);
                })
                ->map(function ($item) use ($customersId, $data, &$is_motoris, &$is_channel_price) {
                    $params['customer']   = $customersId;
                    $params['product_id'] = $item['product_id'];
                    $customers            = $this->checkDataPriceCustomer($params);
                    $item['has_channel_price'] = $customers['has_channel_price'];

                    $params['unit_id'] = $item['unit_id'];
                    $customer_produk   = $this->checkCustomerProduct($params);
                    $item['has_customer_product'] = $customer_produk['has_customer_product'];

                    $params['salesman'] = $data['salesman'];
                    $sales_motoris      = $this->checkPriceMotoris($params);
                    $item['has_motoris_price'] = $sales_motoris['has_motoris_price'];

                    $customer_motoris = $this->checkCustomerMotoris($params);
                    $is_motoris = $customer_motoris['is_motoris'];

                    if (!empty($customers) && $customers['has_channel_price']) {
                        $channel_price = collect($customers['channel_price'])
                            ->where('unit', $item['unit_id'])
                            ->first();

                        if (empty($channel_price)) {
                            throw new \Exception('Channel Price Tidak ditemukan ' . $item['product_id']);
                        }

                        $item['price'] = $channel_price->price;
                        $is_channel_price = true;
                    }

                    if (!empty($customer_produk) && $customer_produk['has_customer_product']) {
                        $item['price'] = $customer_produk['customer_product'][0]->price;
                    }

                    if (!empty($sales_motoris) && $sales_motoris['has_motoris_price']) {
                        $item['price'] = $sales_motoris['motoris'][0]->price;
                        // $is_motoris = true;
                    }

                    return $item;
                });

            // Item yang di-remove tidak ikut dihitung dalam promo
            $promoItems     = $items->reject(function ($item) {
                return !empty($item['remove']) && $item['remove'] == 1;
            })->values();
            $productIds     = $promoItems->pluck('product_id')->toArray();
            $promoAll       = $this->getPromoItemAll($productIds);
            $calculatePromo = $is_motoris || $is_channel_price ? [
                'discount_header' => [],
                'discount_item'   => 0,
                'grand_total'     => $promoItems->sum('total_price'),
                'result_items' => []
            ] : $this->calculatePromoV2($promoItems, $promoAll, $productIds, $customersId);

            // =============================
            // HEADER
            // =============================
            $platform = 'web';
            $header   = empty($data['id'])
                ? new SalesOrderHeader
                : SalesOrderHeader::find($data['id']);

            if (empty($data['id'])) {
                $header->so_number  = generateNoSO($company_id);
                $header->created_by = $userId;
                $header->status     = 'draft';
            } else {
                $platform = $header->platform;
            }

            // if (isset($data['payment_term'])) {
            //     if ($data['payment_term'] == 0) {
            //         DB::rollBack();
            //         return response()->json([
            //             'is_valid' => false,
            //             'message' => 'Cust : ' . $customers_check->nama_customer  . ' sudah tidak punya payment TERM',
            //         ]);
            //     }
            // }

            $header->so_date      = $data['so_date'];
            $header->customer_id  = $data['customer_id'];
            $header->payment_term = $data['payment_term'] ?? null;
            $header->salesman     = $data['salesman']     ?? null;
            $header->currency     = $data['currency'];
            $header->remarks      = $data['remarks']      ?? null;
            $header->branch    = $data['branch']       ?? null;
            $header->warehouse    = $data['warehouse']      ?? null;
            $header->total_amount = 0;
            $header->company_id = $company_id;
            $header->platform     = $platform;

            if (!empty($calculatePromo['discount_header'])) {
                $totalDiscAmount          = array_sum(array_column($calculatePromo['discount_header'], 'discount_amount'));
                $lastHeader               = end($calculatePromo['discount_header']);
                $header->discount_amount  = $totalDiscAmount;
                $header->discount_percent = $lastHeader['discount_percent'] ?? 0;
            } else {
                $header->discount_amount  = 0;
                $header->discount_percent = 0;
            }

            $header->save();
            $hdrId = $header->id;

            // Hapus freegood lama
            SalesOrderDetail::where('sales_order_id', $hdrId)
                ->where('is_free_good', 1)
                ->delete();

            $grandTotal     = 0;
            $totalTaxAmount = 0;
            $taxId          = 0;
            $taxRate        = 0;
            $detailIdMap    = [];

            // =============================
            // DETAIL
            // =============================
            // echo '<pre>';
            // print_r($items);
            // die;           

            foreach ($items as $item) {
                // Handle item yang di-remove
                if (!empty($item['remove']) && $item['remove'] == 1) {
                    if (!empty($item['id'])) {
                        $exist = SalesOrderDetail::find($item['id']);
                        if ($exist && $exist->status !== 'draft') {
                            DB::rollBack();
                            return response()->json([
                                'is_valid' => false,
                                'message'  => 'Tidak dapat dihapus karena status sudah bukan draft',
                            ]);
                        }
                        if ($exist) {
                            $exist->deleted    = now();
                            $exist->deleted_by = $userId;
                            $exist->save();
                        }
                    }
                    continue;
                }

                // Cek promo per item
                $freeGoods = [];
                // echo '<pre>';
                // print_r($calculatePromo['result_items']);
                // die;
                $totalDiscItemAmount = 0;
                $totalDiscItemPercent = 0;

                foreach ($calculatePromo['result_items'] as $promo) {

                    $promoItemFound = collect($promo['items'])
                        ->where('product_id', $item['product_id'])
                        ->first();

                    if (empty($promoItemFound)) {
                        continue;
                    }

                    if ($promo['discount_type'] == 'price') {
                        $item['price'] = doubleval($promoItemFound['price']);
                    }

                    $totalDiscItemAmount += $promoItemFound['discountAmount'] ?? 0;
                    $totalDiscItemPercent += $promoItemFound['discountPercent'] ?? 0;

                    $freeGoods = array_merge(
                        $freeGoods,
                        $promo['discount_free'] ?? []
                    );
                }

                $item['disc_amount'] = $totalDiscItemAmount;
                $item['disc_percent'] = $totalDiscItemPercent;
                $item['subtotal'] =
                    ($item['price'] * $item['qty']) - $item['disc_amount'];
                $item['subtotal'] = ROUND($item['subtotal'], 0);

                // if (!empty($calculatePromo['result_items'])) {
                //     foreach ($calculatePromo['result_items'] as $promo) {
                //         $promoItemFound = collect($promo['items'])
                //             ->where('product_id', $item['product_id'])
                //             ->first();


                //         if (!empty($promoItemFound)) {
                //             // echo '<pre>';
                //             // print_r($promoItemFound);
                //             // die;
                //             if ($promo['discount_type'] == 'price') {
                //                 $item['price'] = doubleval($promoItemFound['price']);
                //             }
                //             $item['disc_percent'] = $promoItemFound['discountPercent'] ?? 0;
                //             $item['disc_amount']  = $promoItemFound['discountAmount']  ?? 0;
                //             $item['subtotal']     = ($item['price'] * $item['qty']) - $item['disc_amount'];
                //             $freeGoods            = $promo['discount_free'] ?? [];
                //             // break;
                //         }
                //     }
                // }

                // echo '<pre>';
                // print_r($item);
                // die;

                // Jika tidak ada promo, hitung subtotal di server (tidak percaya nilai dari frontend)
                if (!isset($item['subtotal']) || empty($calculatePromo['result_items'])) {
                    $item['disc_percent'] = 0;
                    $item['disc_amount']  = 0;
                    $item['subtotal']     = $item['price'] * $item['qty'];
                }

                /*cek stock */
                $stock = DB::table('product_stock')
                    ->where('product', $item['product_id'])
                    ->where('warehouse', $data['warehouse'] ?? 1)
                    ->first();
                if (empty($stock)) {
                    $productsDb = Product::find($item['product_id']);
                    DB::rollBack();
                    return response()->json([
                        'is_valid' => false,
                        'message' => 'Stock ' . $productsDb->name . ' belum diisi, input di adjustment stock terlebih dahulu',
                    ]);
                }

                if (!isset($data['need_generate_so'])) {
                    if ($stock && $stock->qty <= 0) {
                        $productsDb = Product::find($item['product_id']);
                        DB::rollBack();
                        return response()->json([
                            'is_valid' => false,
                            'message' => 'Stock ' . $productsDb->name  . ' habis',
                        ]);
                    }
                }

                $detail = empty($item['id'])
                    ? new SalesOrderDetail
                    : SalesOrderDetail::find($item['id']);

                $detail->sales_order_id       = $hdrId;
                $detail->company_id = $company_id;
                $detail->product_id           = $item['product_id'];
                $detail->qty                  = $item['qty'];
                $detail->unit                 = $item['unit_id'];
                $detail->unit_price           = $item['price'];
                $detail->discount_type        = ($item['disc_percent'] ?? 0) == 0 ? 'nominal' : 'percent';
                $detail->discount_percent     = $item['disc_percent'] ?? 0;
                $detail->discount_amount      = $item['disc_amount']  ?? 0;
                $detail->tax                  = in_array($item['tax']      ?? null, [null, 'null', ''], true) ? 0 : $item['tax'];
                $detail->tax_rate             = in_array($item['tax_rate'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_rate'];
                $detail->tax_type             = $item['tax_type']   ?? 'include';
                $detail->tax_amount           = $item['tax_amount'] ?? 0;
                $detail->subtotal             = $item['subtotal'];
                $detail->is_free_good         = $item['is_freegood'] ?? 0;
                $detail->free_for             = $item['free_for']    ?? null;
                $detail->has_channel_price    = $item['has_channel_price']    ? 1 : 0;
                $detail->has_customer_product = $item['has_customer_product'] ? 1 : 0;
                $detail->has_motoris_price    = $item['has_motoris_price']    ? 1 : 0;
                $detail->status               = $detail->status ?? 'draft';
                $detail->save();

                if (empty($item['is_freegood'])) {
                    $detailIdMap[$item['product_id']] = $detail->id;
                    $grandTotal     += $item['subtotal'];
                    $totalTaxAmount += $item['tax_amount'] ?? 0;
                    $taxId   = in_array($item['tax']      ?? null, [null, 'null', ''], true) ? 0 : $item['tax'];
                    $taxRate = in_array($item['tax_rate'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_rate'];
                }

                // Free goods dari promo
                if (!empty($freeGoods)) {
                    foreach ($freeGoods as $free) {
                        $existFreeGood = SalesOrderDetail::where('product_id', $free['product_id'])
                            ->where('sales_order_id', $hdrId)
                            ->where('is_free_good', 1)
                            ->whereNull('deleted')
                            ->first();

                        if (!empty($existFreeGood)) {
                            continue;
                        }

                        $freeDetail                  = new SalesOrderDetail();
                        $freeDetail->sales_order_id  = $hdrId;
                        $freeDetail->product_id      = $free['product_id'];
                        $freeDetail->qty             = $free['qty'];
                        $freeDetail->unit            = $free['unit'];
                        $freeDetail->unit_price      = 0;
                        $freeDetail->discount_type   = 'nominal';
                        $freeDetail->discount_percent = 0;
                        $freeDetail->discount_amount = 0;
                        $freeDetail->subtotal        = 0;
                        $freeDetail->is_free_good    = 1;
                        $freeDetail->company_id    = $company_id;
                        $freeDetail->free_for        = $item['product_id'];
                        $freeDetail->status          = 'draft';
                        $freeDetail->save();
                    }
                }
            }

            // =============================
            // UPDATE TOTAL HEADER
            // =============================
            $grandTotal = ROUND($grandTotal, 0);
            $header->total_amount = $grandTotal;
            $header->tax_amount   = $totalTaxAmount;
            $header->tax_base     = $taxRate;
            $header->tax_id       = $taxId;

            if (!empty($data['id']) && $platform == 'mobile') {
                $header->status = 'draft';
            }

            $header->save();
            $soId = $header->id;

            // =============================
            // SIMPAN PROMO
            // =============================
            SalesOrderPromo::where('sales_order_id', $soId)->delete();
            SalesOrderPromoItem::where('sales_order_id', $soId)->delete();

            if (!empty($calculatePromo['discount_header'])) {
                foreach ($calculatePromo['discount_header'] as $dh) {
                    $salesPromo                  = new SalesOrderPromo();
                    $salesPromo->sales_order_id  = $soId;
                    $salesPromo->promo           = $dh['promo_id'];
                    $salesPromo->promo_name      = $dh['promo_name'];
                    $salesPromo->discount_percent = $dh['discount_percent'] ?? 0;
                    $salesPromo->discount_amount = $dh['discount_amount']   ?? 0;
                    $salesPromo->company_id = $company_id;
                    $salesPromo->save();
                }
            }

            if (!empty($calculatePromo['result_items'])) {
                foreach ($calculatePromo['result_items'] as $promo) {
                    foreach ($promo['items'] as $promoItem) {
                        $detailId    = $detailIdMap[$promoItem['product_id']] ?? null;
                        if (!$detailId) continue;

                        $discAmount  = $promoItem['discountAmount']  ?? 0;
                        $discPercent = $promoItem['discountPercent'] ?? 0;
                        if ($discAmount == 0 && $discPercent == 0) continue;

                        $salesPromoItem                        = new SalesOrderPromoItem();
                        $salesPromoItem->sales_order_id        = $soId;
                        $salesPromoItem->sales_order_detail_id = $detailId;
                        $salesPromoItem->promo                 = $promo['promo_id'];
                        $salesPromoItem->promo_name            = $promo['promo_name'];
                        $salesPromoItem->discount_percent      = $discPercent;
                        $salesPromoItem->discount_amount       = $discAmount;
                        $salesPromoItem->company_id       = $company_id;
                        $salesPromoItem->save();
                    }
                }
            }

            DB::commit();
            $result['is_valid'] = true;
            $result['message']  = 'Sales Order berhasil disimpan';
            $result['so_id']    = $hdrId;
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['is_valid'] = false;
            $result['message']  = $th->getMessage();
        }

        return response()->json($result);
    }

    public function calculateDisc($params)
    {
        try {
            //code...
            $qtyBaseUnit = getSmallestUnit($params['product_id'], $params['unit'], $params['qty']);
            $qtySmallest = $qtyBaseUnit['qty_in_base_unit'];
            // get discount product
            $discounts = $this->getDataDiscProduct($params);
            $discount_free = $this->getProductFreeGood($params);

            $applicableDiscount = null;
            foreach ($discounts as $d) {

                $minSmall = getSmallestUnit(
                    $d->product,
                    $d->unit,
                    $d->min_qty
                )['qty_in_base_unit'];

                $maxSmall = getSmallestUnit(
                    $d->product_id,
                    $d->unit,
                    $d->max_qty
                )['qty_in_base_unit'];

                if (
                    $d->product == $params['product_id'] &&
                    $qtySmallest >= $minSmall &&
                    $qtySmallest <= $maxSmall &&
                    (
                        empty($d->customer) ||
                        $d->customer == $params['customer_id']
                    ) &&
                    $params['today'] >= $d->berlaku_from
                ) {
                    $applicableDiscount = $d;
                    break;
                }
            }

            // =========================
            // HITUNG DISKON
            // =========================
            $discPercent = 0;
            $discAmount = 0;
            $discountType = null;

            if ($applicableDiscount) {
                $discountType = $applicableDiscount->discount_type;

                if ($applicableDiscount->discount_type === 'percent') {
                    $discPercent = $applicableDiscount->discount_value;
                    $discAmount = ($params['price'] * $params['qty'] * $discPercent) / 100;
                } else {
                    $discAmount = $applicableDiscount->discount_value;
                }
            }

            $subtotal = ($params['price'] * $params['qty']) - $discAmount;

            // =========================
            // CARI FREE GOOD
            // =========================
            $applicableFree = null;

            foreach ($discount_free as $d) {
                $minSmall = getSmallestUnit(
                    $d->product,
                    $d->unit,
                    $d->min_qty
                )['qty_in_base_unit'];

                $maxSmall = getSmallestUnit(
                    $d->product,
                    $d->unit,
                    $d->max_qty
                )['qty_in_base_unit'];

                if (
                    $d->product == $params['product_id'] &&
                    $qtySmallest >= $minSmall &&
                    $qtySmallest <= $maxSmall &&
                    (
                        empty($d->customer_id) ||
                        $d->customer_id == $params['customer_id']
                    ) &&
                    $params['today'] >= $d->berlaku_from
                ) {
                    $applicableFree = $d;
                    break;
                }
            }


            // =========================
            // RESPONSE
            // =========================
            return [
                'is_valid' => true,
                'qty_base_unit' => $qtySmallest,
                'discount' => $applicableDiscount,
                'discount_type' => $discountType,
                'disc_percent' => $discPercent,
                'disc_amount' => $discAmount,
                'subtotal' => round($subtotal, 2),
                'discount_free' => $applicableFree,
                'free_qty' => $applicableFree->free_qty ?? 0,
                'message' => 'Success'
            ];
        } catch (\Throwable $th) {
            return [
                'is_valid' => false,
                'qty_base_unit' => 0,
                'discount' => 0,
                'discount_type' => $discountType,
                'disc_percent' => 0,
                'disc_amount' => 0,
                'subtotal' => 0,
                'discount_free' => 0,
                'free_qty' => 0,
                'message' => $th->getMessage()
            ];
        }
    }

    // public function sync(Request $request)
    // {
    //     $data = json_decode($request->input('data'), true);
    //     $files_outlet = $request->file('files_outlet');
    //     $files_ttd = $request->file('files_ttd');
    //     $files_checkin = $request->file('files_checkin');
    //     $files_owner = $request->file('files_owner');
    //     $users_id = $data['user_id'];

    //     $periode = Carbon::parse($data['so_date'])->setTimezone('Asia/Jakarta');
    //     $so_date = $periode->format('Y-m-d H:i:s');

    //     $check_in_time = null;
    //     if (isset($data['check_in_time']) && !empty($data['check_in_time'])) {
    //         $check_in_time = Carbon::parse($data['check_in_time'])->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s');
    //     }
    //     $check_out_time = null;
    //     if (isset($data['check_out_time']) && !empty($data['check_out_time'])) {
    //         $check_out_time = Carbon::parse($data['check_out_time'])->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s');
    //     }

    //     $customers = Customer::where('id', trim($data['customer_id']))->first();
    //     $customersId = $customers->id;
    //     $top = TermOfPayment::where('id', $customers->payment_terms)->first();
    //     $payment_term = $top->nilai;

    //     $result['is_valid'] = false;
    //     $result['message'] = '';
    //     $result['so_date'] = $so_date;
    //     $result['data'] = $data;

    //     // Siapkan path & nama file (belum di-move)
    //     $dir = 'berkas/document/sales_order/';
    //     $dir .= date('Y') . '/' . date('m');

    //     $fileOutletName = $users_id . '_outlet_' . time() . '.jpg';
    //     $fileTtdName = $users_id . '_signature_' . time() . '.jpg';
    //     $fileCheckinName = $users_id . '_checkin_' . time() . '.jpg';
    //     $fileOwnerName = $users_id . '_owner_' . time() . '.jpg';

    //     $dbpathlampOutlet = !empty($files_outlet) ? '/' . $dir . '/' : '';
    //     $dbpathlampSignature = '/' . $dir . '/';
    //     $dbpathlampCheckin = !empty($files_checkin) ? '/' . $dir . '/' : '';
    //     $dbpathlampOwner = !empty($files_owner) ? '/' . $dir . '/' : '';

    //     DB::beginTransaction();
    //     try {
    //         $currency = Currency::where('code', 'IDR')->first();
    //         if (!$currency) {
    //             DB::rollBack();
    //             return response()->json(['is_valid' => false, 'message' => 'Currency IDR tidak ditemukan']);
    //         }
    //         $currencyId = $currency->id;

    //         // Update koordinat customer
    //         if ($customers) {
    //             if ($customers->latitude == '') $customers->latitude = $data['latitude'];
    //             if ($customers->longitude == '') $customers->longitude = $data['longitude'];
    //             if ($customers->customer_category == '2') $customers->customer_category = '1';
    //             $customers->save();
    //         }

    //         // =============================
    //         // CALCULATE PROMO
    //         // =============================
    //         $items = [];
    //         $productIds = [];
    //         foreach ($data['details'] as $i) {
    //             [$products, $product_unit] = explode(':', $i['product_id']);
    //             $products = explode('/', $products);
    //             $product_unit = explode('/', $product_unit);

    //             $params['customer'] = $customersId;
    //             $params['product_id'] = $products[0];
    //             $customers_channel = $this->checkDataPriceCustomer($params);

    //             if (!empty($customers_channel)) {
    //                 if ($customers_channel['has_channel_price']) {
    //                     $channel_price = collect($customers_channel['channel_price'])->where('unit', $product_unit[0])->first();
    //                     if (empty($channel_price)) {
    //                         $result['is_valid'] = false;
    //                         $result['message'] = 'Channel Price Tidak ditemukan ' . $products[0];
    //                         return response()->json($result);
    //                     }

    //                     $product_unit[1] = $channel_price->price;
    //                 }
    //             }

    //             $items[] = [
    //                 'product_id' => $products[0],
    //                 'unit_id' => $product_unit[0],
    //                 'qty' => $i['qty'],
    //                 'price' => doubleval(trim($product_unit[1])),
    //                 'has_channel_price' => $customers_channel['has_channel_price']
    //             ];
    //             $productIds[] = $products[0];
    //         }

    //         $promoAll = $this->getPromoItemAll($productIds);
    //         $calculatePromo = $this->calculatePromoV2($items, $promoAll, $productIds, $customersId);

    //         // =============================
    //         // HEADER
    //         // =============================
    //         $header = new SalesOrderHeader;
    //         $header->so_number = generateNoSO();
    //         $header->created_by = $users_id;
    //         $header->status = 'submited';
    //         $header->so_date = $so_date;
    //         $header->customer_id = $customersId;
    //         $header->payment_term = $payment_term;
    //         $header->salesman = $users_id;
    //         $header->currency = $currencyId;
    //         $header->remarks = $data['remarks'];
    //         $header->total_amount = 0;
    //         $header->platform = 'mobile';
    //         $header->photo_path = $dbpathlampOutlet . $fileOutletName;
    //         $header->signature_path = $dbpathlampSignature . $fileTtdName;
    //         $header->checkin_path = $dbpathlampCheckin == '' ? null : $dbpathlampCheckin . $fileCheckinName;
    //         $header->owner_path = $dbpathlampOwner == '' ? null : $dbpathlampOwner . $fileOwnerName;
    //         $header->latitude = $data['latitude'];
    //         $header->longitude = $data['longitude'];
    //         $header->check_in_time = $check_in_time;
    //         $header->check_out_time = $check_out_time;

    //         if (!empty($calculatePromo['discount_header'])) {
    //             $totalDiscAmount = array_sum(array_column($calculatePromo['discount_header'], 'discount_amount'));
    //             $lastHeader = end($calculatePromo['discount_header']);
    //             $header->discount_amount = $totalDiscAmount;
    //             $header->discount_percent = $lastHeader['discount_percent'] ?? 0;
    //         } else {
    //             $header->discount_amount = 0;
    //             $header->discount_percent = 0;
    //         }

    //         $header->save();
    //         $hdrId = $header->id;

    //         $grandTotal = 0;
    //         $totalTaxAmount = 0;
    //         $taxId = 0;
    //         $taxRate = 0;
    //         $detailIdMap = [];

    //         // =============================
    //         // DETAIL
    //         // =============================
    //         foreach ($data['details'] as $item) {
    //             [$products, $product_unit] = explode(':', $item['product_id']);
    //             $products = explode('/', $products);
    //             $product_unit = explode('/', $product_unit);

    //             $puom_price = ProductUomPrice::where('product', trim($products[0]))
    //                 ->where('unit', trim($product_unit[0]))
    //                 ->whereNull('deleted')
    //                 ->first();

    //             if (empty($puom_price)) {
    //                 DB::rollBack();
    //                 return response()->json(['is_valid' => false, 'message' => 'Product UOM Price tidak ditemukan']);
    //             }

    //             $channel_price = collect($items)->where('product_id', trim($products[0]))
    //                 ->where('unit_id', trim($product_unit[0]))->first();
    //             $price = doubleval(trim($product_unit[1]));
    //             $has_channel_price = 0;
    //             if (!empty($channel_price)) {
    //                 $has_channel_price = $channel_price['has_channel_price'];
    //                 $price = $channel_price['price'];
    //             }

    //             $params['product_id'] = trim($products[0]);
    //             $params['produk_id'] = trim($products[0]);
    //             $params['unit'] = trim($product_unit[0]);
    //             $params['customer'] = $customersId;
    //             $params['customer_id'] = $customersId;
    //             $params['price'] = $price;
    //             $params['today'] = $data['so_date'];
    //             $params['qty'] = $item['qty'];
    //             $calculateDisc = $this->calculateDisc($params);

    //             $promoItemFound = null;
    //             $promoItemRef = null;
    //             $freeGoods = [];
    //             if (!empty($calculatePromo['result_items'])) {
    //                 foreach ($calculatePromo['result_items'] as $promo) {
    //                     $promoItemFound = collect($promo['items'])->where('product_id', trim($products[0]))->first();
    //                     if (!empty($promoItemFound)) {
    //                         $promoItemRef = $promo;
    //                         if ($promo['discount_type'] == 'price') {
    //                             $product_unit[1] = $promoItemFound['price'];
    //                         }
    //                         $calculateDisc['disc_percent'] = $promoItemFound['discountPercent'] ?? 0;
    //                         $calculateDisc['disc_amount'] = $promoItemFound['discountAmount'] ?? 0;
    //                         $subtotal = (doubleval(trim($product_unit[1])) * $item['qty']) - $calculateDisc['disc_amount'];
    //                         $calculateDisc['subtotal'] = $subtotal;
    //                         $freeGoods = $promo['discount_free'] ?? [];
    //                         break;
    //                     }
    //                 }
    //             }

    //             $detail = new SalesOrderDetail;
    //             $detail->sales_order_id = $hdrId;
    //             $detail->product_id = trim($products[0]);
    //             $detail->qty = $item['qty'];
    //             $detail->unit = trim($product_unit[0]);
    //             $detail->unit_price = $price;
    //             $detail->discount_type = $calculateDisc['disc_percent'] == 0 ? 'nominal' : 'percent';
    //             $detail->discount_percent = $calculateDisc['disc_percent'];
    //             $detail->discount_amount = $calculateDisc['disc_amount'];
    //             $detail->subtotal = $calculateDisc['subtotal'];
    //             $detail->is_free_good = 0;
    //             $detail->has_channel_price = $has_channel_price;
    //             $detail->status = 'draft';

    //             if (isset($item['taxAmount'])) {
    //                 $detail->tax_amount = $item['taxAmount'];
    //                 $detail->tax_rate = in_array($item['tax_rate'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_rate'];
    //                 $detail->tax_type = $item['type_tax'];
    //                 $detail->tax = in_array($item['tax_sale'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_sale'];
    //                 $totalTaxAmount += $item['taxAmount'];
    //                 $taxId = in_array($item['tax_sale'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_sale'];
    //                 $taxRate = in_array($item['tax_rate'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_rate'];
    //             }

    //             $detail->save();
    //             $detailIdMap[trim($products[0])] = $detail->id;
    //             $grandTotal += $calculateDisc['subtotal'];

    //             if (!empty($freeGoods)) {
    //                 foreach ($freeGoods as $free) {
    //                     $freeDetail = new SalesOrderDetail();
    //                     $freeDetail->sales_order_id = $hdrId;
    //                     $freeDetail->product_id = $free['product_id'];
    //                     $freeDetail->qty = $free['qty'];
    //                     $freeDetail->unit = $free['unit'];
    //                     $freeDetail->unit_price = 0;
    //                     $freeDetail->discount_type = 'nominal';
    //                     $freeDetail->discount_percent = 0;
    //                     $freeDetail->discount_amount = 0;
    //                     $freeDetail->subtotal = 0;
    //                     $freeDetail->is_free_good = 1;
    //                     $freeDetail->free_for = trim($products[0]);
    //                     $freeDetail->status = 'draft';
    //                     $freeDetail->save();
    //                 }
    //             }
    //         }

    //         // =============================
    //         // RECALC TAX JIKA ADA DISCOUNT HEADER
    //         // =============================
    //         $discAmountHeader = !empty($calculatePromo['discount_header'])
    //             ? array_sum(array_column($calculatePromo['discount_header'], 'discount_amount'))
    //             : 0;

    //         if ($discAmountHeader > 0) {
    //             $details = SalesOrderDetail::where('sales_order_id', $hdrId)
    //                 ->where('is_free_good', 0)
    //                 ->get();

    //             $totalDPP = $details->sum('subtotal');
    //             $newTaxAmount = 0;
    //             $newGrandTotal = 0;

    //             foreach ($details as $det) {
    //                 $proporsi = $totalDPP > 0 ? $det->subtotal / $totalDPP : 0;
    //                 $discPorsi = $discAmountHeader * $proporsi;
    //                 $dppAfterDisc = $det->subtotal - $discPorsi;

    //                 $detTaxRate = $det->tax_rate ?? 0;
    //                 $typeTax = $det->tax_type ?? '';

    //                 $taxAfterDisc = 0;
    //                 if ($typeTax == 'include') {
    //                     $taxAfterDisc = $dppAfterDisc - $dppAfterDisc / (1 + $detTaxRate / 100);
    //                     $newGrandTotal += $dppAfterDisc;
    //                 } else {
    //                     $taxAfterDisc = $dppAfterDisc * ($detTaxRate / 100);
    //                     $newGrandTotal += $dppAfterDisc + $taxAfterDisc;
    //                 }

    //                 $newTaxAmount += $taxAfterDisc;
    //                 $det->tax_amount = $taxAfterDisc;
    //                 $det->save();
    //             }

    //             $grandTotal = $newGrandTotal;
    //             $totalTaxAmount = $newTaxAmount;
    //         }

    //         $header->total_amount = $grandTotal;
    //         $header->tax_base = $taxId;
    //         $header->tax_amount = $totalTaxAmount;
    //         $header->tax_id = $taxRate;
    //         $header->save();
    //         $soId = $header->id;

    //         // =============================
    //         // SIMPAN PROMO
    //         // =============================
    //         SalesOrderPromo::where('sales_order_id', $soId)->delete();
    //         SalesOrderPromoItem::where('sales_order_id', $soId)->delete();

    //         if (!empty($calculatePromo['discount_header'])) {
    //             foreach ($calculatePromo['discount_header'] as $dh) {
    //                 $salesPromo = new SalesOrderPromo();
    //                 $salesPromo->sales_order_id = $soId;
    //                 $salesPromo->promo = $dh['promo_id'];
    //                 $salesPromo->promo_name = $dh['promo_name'];
    //                 $salesPromo->discount_percent = $dh['discount_percent'] ?? 0;
    //                 $salesPromo->discount_amount = $dh['discount_amount'] ?? 0;
    //                 $salesPromo->save();
    //             }
    //         }

    //         if (!empty($calculatePromo['result_items'])) {
    //             foreach ($calculatePromo['result_items'] as $promo) {
    //                 foreach ($promo['items'] as $promoItem) {
    //                     $detailId = $detailIdMap[$promoItem['product_id']] ?? null;
    //                     if (!$detailId) continue;

    //                     $discAmount = $promoItem['discountAmount'] ?? 0;
    //                     $discPercent = $promoItem['discountPercent'] ?? 0;
    //                     if ($discAmount == 0 && $discPercent == 0) continue;

    //                     $salesPromoItem = new SalesOrderPromoItem();
    //                     $salesPromoItem->sales_order_id = $soId;
    //                     $salesPromoItem->sales_order_detail_id = $detailId;
    //                     $salesPromoItem->promo = $promo['promo_id'];
    //                     $salesPromoItem->promo_name = $promo['promo_name'];
    //                     $salesPromoItem->discount_percent = $discPercent;
    //                     $salesPromoItem->discount_amount = $discAmount;
    //                     $salesPromoItem->save();
    //                 }
    //             }
    //         }

    //         // =============================
    //         // DB SELESAI → BARU MOVE FILE
    //         // =============================
    //         DB::commit();

    //         $pathlamp = public_path() . '/' . $dir . '/';
    //         if (!File::isDirectory($pathlamp)) {
    //             File::makeDirectory($pathlamp, 0777, true, true);
    //         }

    //         if (!empty($files_outlet)) {
    //             $files_outlet->move(public_path($dir), $fileOutletName);
    //         }
    //         $files_ttd->move(public_path($dir), $fileTtdName);
    //         if (!empty($files_checkin)) {
    //             $files_checkin->move(public_path($dir), $fileCheckinName);
    //         }
    //         if (!empty($files_owner)) {
    //             $files_owner->move(public_path($dir), $fileOwnerName);
    //         }

    //         $result['is_valid'] = true;
    //         $result['path'] = $dbpathlampOutlet . $fileOutletName;
    //         $result['message'] = 'Success';
    //         $result['sales_order_id'] = $hdrId;
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         $result['message'] = $th->getMessage();
    //     }

    //     return response()->json($result);
    // }

    public function sync(Request $request)
    {
        $data = json_decode($request->input('data'), true);
        $files_outlet  = $request->file('files_outlet');
        $files_ttd     = $request->file('files_ttd');
        $files_checkin = $request->file('files_checkin');
        $files_owner   = $request->file('files_owner');
        $users_id      = $data['user_id'];
        $usersdb       = Users::where('id', $users_id)->first();
        $branchId      = $usersdb->branch;
        $company_id = $usersdb->company_id;
        $warehouseId = DB::table('warehouse')
            ->where('code', 'A01')
            ->where('company_id', $company_id)
            ->whereNull('deleted')
            ->value('id') ?? 1;

        // ===== LOG AWAL SYNC =====
        Log::info('=== SALES ORDER SYNC START ===', [
            'user_id'        => $users_id,
            'customer_id'    => $data['customer_id'] ?? null,
            'so_date'        => $data['so_date'] ?? null,
            'total_details'  => isset($data['details']) ? count($data['details']) : 0,
            'raw_data'       => $data,
            'has_files_outlet'  => !empty($files_outlet),
            'has_files_ttd'     => !empty($files_ttd),
            'has_files_checkin' => !empty($files_checkin),
            'has_files_owner'   => !empty($files_owner),
        ]);
        // ===== END LOG =====

        $periode = Carbon::parse($data['so_date'])->setTimezone('Asia/Jakarta');
        $so_date = $periode->format('Y-m-d H:i:s');

        $check_in_time = null;
        if (isset($data['check_in_time']) && !empty($data['check_in_time'])) {
            $check_in_time = Carbon::parse($data['check_in_time'])->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s');
        }
        $check_out_time = null;
        if (isset($data['check_out_time']) && !empty($data['check_out_time'])) {
            $check_out_time = Carbon::parse($data['check_out_time'])->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s');
        }

        $customers   = Customer::where('id', trim($data['customer_id']))->first();
        if ($customers->deleted != '') {
            return response()->json([
                'is_valid' => false,
                'message' => 'Cust : ' . $customers->nama_customer  . ' sudah tidak aktif',
            ]);
        }
        $customersId = $customers->id;
        $top         = TermOfPayment::where('id', $customers->payment_terms)->first();
        $payment_term = 0;
        $existPayment = false;
        if (!empty($top)) {
            $payment_term = $top->nilai;
            $existPayment = true;
        } else {
            $payment_term = 3;
            // DB::rollBack();
            // $result['message'] = 'TOP tidak ditemukan untuk customer ' . $customers->nama_customer . ' karna TOP : ' . $customers->payment_terms;
            // return response()->json($result);
        }

        if (!$existPayment) {
            return response()->json([
                'is_valid' => false,
                'message' => 'Cust : ' . $customers->nama_customer  . ' sudah tidak punya payment TERM',
            ]);
        }

        $result['is_valid'] = false;
        $result['message']  = '';
        $result['so_date']  = $so_date;
        $result['data']     = $data;

        $dir  = 'berkas/document/sales_order/';
        $dir .= date('Y') . '/' . date('m');

        $fileOutletName  = $users_id . '_outlet_'    . time() . '.jpg';
        $fileTtdName     = $users_id . '_signature_' . time() . '.jpg';
        $fileCheckinName = $users_id . '_checkin_'   . time() . '.jpg';
        $fileOwnerName   = $users_id . '_owner_'     . time() . '.jpg';

        $dbpathlampOutlet    = !empty($files_outlet)  ? '/' . $dir . '/' : '';
        $dbpathlampSignature = '/' . $dir . '/';
        $dbpathlampCheckin   = !empty($files_checkin) ? '/' . $dir . '/' : '';
        $dbpathlampOwner     = !empty($files_owner)   ? '/' . $dir . '/' : '';

        DB::beginTransaction();
        try {
            $currency = Currency::where('code', 'IDR')->first();
            if (!$currency) {
                DB::rollBack();
                return response()->json(['is_valid' => false, 'message' => 'Currency IDR tidak ditemukan']);
            }
            $currencyId = $currency->id;

            if ($customers) {
                if ($customers->latitude  == '') $customers->latitude  = $data['latitude'];
                if ($customers->longitude == '') $customers->longitude = $data['longitude'];
                if ($customers->customer_category != '1') $customers->customer_category = '1';
                $customers->save();
            }

            // =============================
            // PREPARE ITEMS
            // =============================
            $is_motoris = false;
            $is_channel_price = false;
            $items = collect($data['details'])
                ->filter(function ($item) {
                    return empty($item['free_for']);
                })
                ->map(function ($item) use ($customersId, $users_id, &$is_motoris, &$is_channel_price) {
                    [$products, $product_unit] = explode(':', $item['product_id']);
                    $products     = explode('/', $products);
                    $product_unit = explode('/', $product_unit);

                    $params['customer']   = $customersId;
                    $params['product_id'] = $products[0];
                    $customers_channel    = $this->checkDataPriceCustomer($params);

                    $params['unit_id'] = $product_unit[0];
                    $customer_produk   = $this->checkCustomerProduct($params);
                    $item['has_customer_product'] = $customer_produk['has_customer_product'];

                    $params['salesman'] = $users_id;
                    $sales_motoris      = $this->checkPriceMotoris($params);
                    $item['has_motoris_price'] = $sales_motoris['has_motoris_price'];

                    $item['product_id']        = trim($products[0]);
                    $item['unit_id']           = trim($product_unit[0]);
                    $item['price']             = doubleval(trim($product_unit[1]));
                    $item['has_channel_price'] = $customers_channel['has_channel_price'];

                    $customer_motoris = $this->checkCustomerMotoris($params);
                    $is_motoris = $customer_motoris['is_motoris'];

                    if (!empty($customers_channel) && $customers_channel['has_channel_price']) {
                        $channel_price = collect($customers_channel['channel_price'])
                            ->where('unit', $item['unit_id'])
                            ->first();

                        if (empty($channel_price)) {
                            throw new \Exception('Channel Price Tidak ditemukan ' . $item['product_id']);
                        }

                        $item['price'] = $channel_price->price;
                        $is_channel_price = true;
                    }

                    if (!empty($customer_produk) && $customer_produk['has_customer_product']) {
                        $item['price'] = $customer_produk['customer_product'][0]->price;
                    }

                    if (!empty($sales_motoris) && $sales_motoris['has_motoris_price']) {
                        $item['price'] = $sales_motoris['motoris'][0]->price;
                        // $is_motoris = true;
                    }

                    return $item;
                });

            $productIds     = $items->pluck('product_id')->toArray();
            $promoAll       = $this->getPromoItemAll($productIds);
            $calculatePromo = $is_motoris || $is_channel_price ? [
                'discount_header' => [],
                'discount_item'   => 0,
                'grand_total'     => $items->sum('total_price'),
                'result_items' => []
            ] : $this->calculatePromoV2($items, $promoAll, $productIds, $customersId);

            // =============================
            // HEADER
            // =============================
            $header                  = new SalesOrderHeader;
            $header->so_number       = generateNoSO($company_id);
            $header->created_by      = $users_id;
            $header->status          = 'submited';
            $header->so_date         = $so_date;
            $header->customer_id     = $customersId;
            $header->payment_term    = $payment_term;
            $header->salesman        = $users_id;
            $header->currency        = $currencyId;
            $header->remarks         = $data['remarks'];
            $header->total_amount    = 0;
            $header->platform        = 'mobile';
            $header->company_id = $company_id;
            $header->photo_path      = $dbpathlampOutlet == '' ? null : $dbpathlampOutlet . $fileOutletName;
            $header->signature_path  = $dbpathlampSignature == '' ? null : $dbpathlampSignature . $fileTtdName;
            $header->checkin_path    = $dbpathlampCheckin == '' ? null : $dbpathlampCheckin . $fileCheckinName;
            $header->owner_path      = $dbpathlampOwner   == '' ? null : $dbpathlampOwner   . $fileOwnerName;
            $header->latitude        = $data['latitude'];
            $header->longitude       = $data['longitude'];
            $header->note       = isset($data['note']) ? $data['note'] : null;
            $header->warehouse       = $warehouseId;
            $header->check_in_time   = $check_in_time;
            $header->check_out_time  = $check_out_time;
            $header->branch          = $branchId;

            if (!empty($calculatePromo['discount_header'])) {
                $totalDiscAmount          = array_sum(array_column($calculatePromo['discount_header'], 'discount_amount'));
                $lastHeader               = end($calculatePromo['discount_header']);
                $header->discount_amount  = $totalDiscAmount;
                $header->discount_percent = $lastHeader['discount_percent'] ?? 0;
            } else {
                $header->discount_amount  = 0;
                $header->discount_percent = 0;
            }

            $header->save();
            $hdrId = $header->id;

            $grandTotal     = 0;
            $totalTaxAmount = 0;
            $taxId          = 0;
            $taxRate        = 0;
            $detailIdMap    = [];

            // =============================
            // DETAIL
            // =============================
            foreach ($items as $item) {
                // Cek promo per item
                $freeGoods = [];
                $totalDiscItemAmount = 0;
                $totalDiscItemPercent = 0;

                foreach ($calculatePromo['result_items'] as $promo) {

                    $promoItemFound = collect($promo['items'])
                        ->where('product_id', $item['product_id'])
                        ->first();

                    if (empty($promoItemFound)) {
                        continue;
                    }

                    if ($promo['discount_type'] == 'price') {
                        $item['price'] = doubleval($promoItemFound['price']);
                    }

                    $totalDiscItemAmount += $promoItemFound['discountAmount'] ?? 0;
                    $totalDiscItemPercent += $promoItemFound['discountPercent'] ?? 0;

                    $freeGoods = array_merge(
                        $freeGoods,
                        $promo['discount_free'] ?? []
                    );
                }

                $item['disc_amount'] = $totalDiscItemAmount;
                $item['disc_percent'] = $totalDiscItemPercent;
                $item['subtotal'] =
                    ($item['price'] * $item['qty']) - $item['disc_amount'];
                $item['subtotal'] = ROUND($item['subtotal'], 0);

                // if (!empty($calculatePromo['result_items'])) {
                //     foreach ($calculatePromo['result_items'] as $promo) {
                //         $promoItemFound = collect($promo['items'])
                //             ->where('product_id', $item['product_id'])
                //             ->first();

                //         if (!empty($promoItemFound)) {
                //             if ($promo['discount_type'] == 'price') {
                //                 $item['price'] = doubleval($promoItemFound['price']);
                //             }
                //             $item['disc_percent'] = $promoItemFound['discountPercent'] ?? 0;
                //             $item['disc_amount']  = $promoItemFound['discountAmount']  ?? 0;
                //             $item['subtotal']     = ($item['price'] * $item['qty']) - $item['disc_amount'];
                //             $freeGoods            = $promo['discount_free'] ?? [];
                //             // break;
                //         }
                //     }
                // }

                // Jika tidak ada promo, hitung subtotal normal
                if (!isset($item['subtotal'])) {
                    $item['disc_percent'] = 0;
                    $item['disc_amount']  = 0;
                    $item['subtotal']     = $item['price'] * $item['qty'];
                }

                /*cek stock */
                $stock = DB::table('product_stock')
                    ->where('product', $item['product_id'])
                    ->where('warehouse', $warehouseId)
                    ->first();
                if (empty($stock)) {
                    $productsDb = Product::find($item['product_id']);
                    DB::rollBack();
                    return response()->json([
                        'is_valid' => false,
                        'message' => 'Stock ' . $productsDb->name . ' belum diisi, input di adjustment stock terlebih dahulu',
                    ]);
                }

                if ($stock && ($stock->qty - $item['qty']) < 0) {
                    $productsDb = Product::find($item['product_id']);
                    DB::rollBack();
                    return response()->json([
                        'is_valid' => false,
                        'message' => 'Stock ' . $productsDb->name  . ' habis',
                    ]);
                }

                if ($item['qty'] <= 0) {
                    $productsDb = Product::find($item['product_id']);
                    DB::rollBack();
                    return response()->json([
                        'is_valid' => false,
                        'message' => 'Jumlah ' . $productsDb->name  . ' tidak boleh 0',
                    ]);
                }

                $detail                       = new SalesOrderDetail;
                $detail->sales_order_id       = $hdrId;
                $detail->product_id           = $item['product_id'];
                $detail->qty                  = $item['qty'];
                $detail->unit                 = $item['unit_id'];
                $detail->unit_price           = $item['price'];
                $detail->discount_type        = ($item['disc_percent'] ?? 0) == 0 ? 'nominal' : 'percent';
                $detail->discount_percent     = $item['disc_percent'] ?? 0;
                $detail->discount_amount      = $item['disc_amount']  ?? 0;
                $detail->subtotal             = $item['subtotal'];
                $detail->is_free_good         = 0;
                $detail->company_id = $company_id;
                $detail->has_channel_price    = $item['has_channel_price']    ? 1 : 0;
                $detail->has_customer_product = $item['has_customer_product'] ? 1 : 0;
                $detail->has_motoris_price    = $item['has_motoris_price']    ? 1 : 0;
                $detail->status               = 'draft';

                if (isset($item['taxAmount'])) {
                    $detail->tax_amount = $item['taxAmount'];
                    $detail->tax_rate   = in_array($item['tax_rate'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_rate'];
                    $detail->tax_type   = $item['type_tax'];
                    $detail->tax        = in_array($item['tax_sale'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_sale'];
                    $totalTaxAmount    += $item['taxAmount'];
                    $taxId              = in_array($item['tax_sale'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_sale'];
                    $taxRate            = in_array($item['tax_rate'] ?? null, [null, 'null', ''], true) ? 0 : $item['tax_rate'];
                }

                $detail->save();
                $detailIdMap[$item['product_id']] = $detail->id;
                $grandTotal += $item['subtotal'];

                // Free goods dari promo
                if (!empty($freeGoods)) {
                    foreach ($freeGoods as $free) {
                        $existFreeGood = SalesOrderDetail::where('product_id', $free['product_id'])
                            ->where('sales_order_id', $hdrId)
                            ->where('is_free_good', 1)
                            ->whereNull('deleted')
                            ->first();

                        if (!empty($existFreeGood)) {
                            continue;
                        }

                        $freeDetail                   = new SalesOrderDetail();
                        $freeDetail->sales_order_id   = $hdrId;
                        $freeDetail->product_id       = $free['product_id'];
                        $freeDetail->qty              = $free['qty'];
                        $freeDetail->unit             = $free['unit'];
                        $freeDetail->unit_price       = 0;
                        $freeDetail->discount_type    = 'nominal';
                        $freeDetail->discount_percent = 0;
                        $freeDetail->discount_amount  = 0;
                        $freeDetail->subtotal         = 0;
                        $freeDetail->is_free_good     = 1;
                        $freeDetail->company_id = $company_id;
                        $freeDetail->free_for         = $item['product_id'];
                        $freeDetail->status           = 'draft';
                        $freeDetail->save();
                    }
                }
            }

            // =============================
            // UPDATE TOTAL HEADER
            // =============================
            $grandTotal = ROUND($grandTotal, 0);
            $header->total_amount = $grandTotal;
            $header->tax_amount   = $totalTaxAmount;
            $header->tax_base     = $taxRate;  // fix: sebelumnya tertukar
            $header->tax_id       = $taxId;   // fix: sebelumnya tertukar
            $header->save();
            $soId = $header->id;

            // =============================
            // SIMPAN PROMO
            // =============================
            SalesOrderPromo::where('sales_order_id', $soId)->delete();
            SalesOrderPromoItem::where('sales_order_id', $soId)->delete();

            if (!empty($calculatePromo['discount_header'])) {
                foreach ($calculatePromo['discount_header'] as $dh) {
                    $salesPromo                   = new SalesOrderPromo();
                    $salesPromo->sales_order_id   = $soId;
                    $salesPromo->promo            = $dh['promo_id'];
                    $salesPromo->promo_name       = $dh['promo_name'];
                    $salesPromo->company_id       = $company_id;
                    $salesPromo->discount_percent = $dh['discount_percent'] ?? 0;
                    $salesPromo->discount_amount  = $dh['discount_amount']  ?? 0;
                    $salesPromo->save();
                }
            }

            if (!empty($calculatePromo['result_items'])) {
                foreach ($calculatePromo['result_items'] as $promo) {
                    foreach ($promo['items'] as $promoItem) {
                        $detailId    = $detailIdMap[$promoItem['product_id']] ?? null;
                        if (!$detailId) continue;

                        $discAmount  = $promoItem['discountAmount']  ?? 0;
                        $discPercent = $promoItem['discountPercent'] ?? 0;
                        if ($discAmount == 0 && $discPercent == 0) continue;

                        $salesPromoItem                        = new SalesOrderPromoItem();
                        $salesPromoItem->sales_order_id        = $soId;
                        $salesPromoItem->sales_order_detail_id = $detailId;
                        $salesPromoItem->company_id = $company_id;
                        $salesPromoItem->promo                 = $promo['promo_id'];
                        $salesPromoItem->promo_name            = $promo['promo_name'];
                        $salesPromoItem->discount_percent      = $discPercent;
                        $salesPromoItem->discount_amount       = $discAmount;
                        $salesPromoItem->save();
                    }
                }
            }

            // =============================
            // DB SELESAI → BARU MOVE FILE
            // =============================
            DB::commit();

            $pathlamp = public_path() . '/' . $dir . '/';
            if (!File::isDirectory($pathlamp)) {
                File::makeDirectory($pathlamp, 0777, true, true);
            }

            if (!empty($files_outlet))  $files_outlet->move(public_path($dir), $fileOutletName);
            $files_ttd->move(public_path($dir), $fileTtdName);
            if (!empty($files_checkin)) $files_checkin->move(public_path($dir), $fileCheckinName);
            if (!empty($files_owner))   $files_owner->move(public_path($dir), $fileOwnerName);

            $result['is_valid']       = true;
            $result['path']           = $dbpathlampOutlet . $fileOutletName;
            $result['message']        = 'Success';
            $result['sales_order_id'] = $hdrId;
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('SALES ORDER SYNC FAILED', [
                'user_id' => $users_id ?? null,
                'message' => $th->getMessage(),
                'file'    => $th->getFile(),
                'line'    => $th->getLine(),
            ]);
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }
    public function confirmDelete(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;
        DB::beginTransaction();
        try {
            // code...
            $menu = SalesOrderHeader::find($data['id']);
            if ($menu->status != 'draft' && $menu->status != 'submited') {
                DB::rollBack();
                $result['message'] = 'Tidak dapat dihapus karena status sudah tidak draft';

                return response()->json($result);
            }
            $menu->deleted = date('Y-m-d H:i:s');
            $menu->save();

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            // throw $th;
            $result['message'] = $th->getMessage();
            DB::rollBack();
        }

        return response()->json($result);
    }

    public function confirmAlHandheld(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;
        DB::beginTransaction();
        try {
            // code...
            SalesOrderHeader::whereNull('deleted')->where('platform', 'mobile')
                ->where('status', 'submited')
                ->update([
                    'status' => 'draft'
                ]);

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            // throw $th;
            $result['message'] = $th->getMessage();
            DB::rollBack();
        }

        return response()->json($result);
    }

    public function getDetailData($id)
    {
        DB::enableQueryLog();
        $datadb = DB::table($this->getTableName() . ' as m')
            ->select([
                'm.*',
            ])->where('m.id', $id);
        $data = $datadb->first();
        $query = DB::getQueryLog();

        return response()->json($data);
    }

    public function delete(Request $request)
    {
        $data = $request->all();

        return view('web.sales_order.modal.confirmdelete', $data);
    }

    public function getListVendor()
    {
        $datadb = DB::table('vendor')->whereNull('deleted')->get();
        return $datadb;
    }

    public function showDataProduct(Request $request)
    {
        $data = $request->all();
        $data['vendors'] = $this->getListVendor();

        return view('web.product.modal.dataproductorder', $data);
    }

    public function checkDataPriceCustomer($params)
    {
        $customer = Customer::where('id', $params['customer'])->first();

        if ($customer->channel_outlet != 'RETAIL UMUM' && $customer->sub_channel_outlet != 'RT-RETAIL UMUM') {
            $channelPrice = ProductUomPrice::where('channel', $customer->channel_outlet)
                ->where('product', $params['product_id'])
                ->where('sub_channel', $customer->sub_channel_outlet)
                ->get();
            if ($channelPrice->isEmpty()) {
                $channelPrice = ProductUomPrice::where('product_uom_price.customer', $params['customer'])
                    ->select(['product_uom_price.*', 'p.name as product_name', 'u.name as unit_name'])
                    ->join('product as p', 'p.id', 'product_uom_price.product')
                    ->join('unit as u', 'u.id', 'product_uom_price.unit')
                    ->where('p.id', $params['product_id'])
                    ->orderBy('product_uom_price.id')
                    ->get();
            }
            return [
                'customer' => $customer,
                'channel_price' => $channelPrice,
                'has_channel_price' => $channelPrice->isNotEmpty(),
            ];
        }
        return [
            'customer' => $customer,
            'channel_price' => [],
            'has_channel_price' => false,
        ];
    }

    public function checkCustomerMotoris($params)
    {
        $customerMotoris = Customer::where('id', $params['customer'])->first();
        $is_motoris = $customerMotoris->channel_outlet == 'MOTORIS' && $customerMotoris->sub_channel_outlet == 'MOTORIS';
        return [
            'customer' => $customerMotoris,
            'is_motoris' => $is_motoris,
        ];
    }

    public function checkCustomerProduct($params)
    {
        $customerProduct = ProductUomPrice::where('customer', $params['customer'])
            ->where('product', $params['product_id'])
            ->whereNull('deleted');
        if (isset($params['unit_id'])) {
            $customerProduct->where('unit', $params['unit_id']);
        }
        $customerProduct = $customerProduct->get();

        return [
            'customer_product' => $customerProduct,
            'has_customer_product' => $customerProduct->isNotEmpty(),
        ];
    }

    public function checkPriceMotoris($params)
    {
        if (empty($params['salesman'])) {
            return [
                'motoris' => [],
                'has_motoris_price' => false,
            ];
        }
        $user = Users::where('id', $params['salesman'])->first();
        $karyawan = Karyawan::where('nik', $user->nik)
            ->whereNull('deleted')
            ->first();

        $motoris = KaryawanHasProduct::where('product', $params['product_id'])
            ->where('karyawan', $karyawan->id)
            ->whereNull('deleted');
        $motoris = $motoris->first();

        if (empty($motoris)) {
            return [
                'motoris' => [],
                'has_motoris_price' => false,
            ];
        }

        $pricing = ProductUomPrice::where('karyawan_has_product', $motoris->id)
            ->whereNull('deleted');
        if (isset($params['unit_id'])) {
            $pricing->where('unit', $params['unit_id']);
        }
        $pricing = $pricing->get();

        return [
            'motoris' => $pricing,
            'has_motoris_price' => $pricing->isNotEmpty()
        ];
    }

    public function pilihProdukDulu(Request $request)
    {
        $data = $request->all();
        try {
            $customers = $this->checkDataPriceCustomer($data);

            $customer_produk = $this->checkCustomerProduct($data);

            $sales_motoris = $this->checkPriceMotoris($data);

            $channel_outlet = 'RETAIL UMUM';
            $sub_channel_outlet = '';
            if (!empty($customers)) {
                if ($customers['has_channel_price']) {
                    $channel_outlet = $customers['customer']->channel_outlet;
                    $sub_channel_outlet = $customers['customer']->sub_channel_outlet;
                }
            }

            $idsPrices = [];
            if (!empty($customer_produk)) {
                if ($customer_produk['has_customer_product']) {
                    $idsPrices = collect($customer_produk['customer_product'])->pluck('id')->toArray();
                }
            }

            if (!empty($sales_motoris)) {
                if ($sales_motoris['has_motoris_price']) {
                    $idsPrices = collect($sales_motoris['motoris'])->pluck('id')->toArray();
                }
            }

            // echo '<pre>';
            // print_r($idsPrices);
            // die;

            $datadb =  DB::table('product as m')
                ->select([
                    'm.*',
                    'pt.type',
                    'u.name as unit_name',
                    'uo.name as unit_tujuan_name',
                    'uo.id as unit_tujuan_id',
                    'pu.id as id_uom',

                    // kolom harga dari tabel product_uom_price
                    'pup.price as harga',
                    'pup.min_qty',
                    'pup.max_qty',
                    'pup.date_start',
                    'pup.date_end',
                    'pup.customer_name',
                    'pup.id as price_id',
                    'v.nama_vendor',
                    'tx.rate as tax_rate'
                ])
                ->join('product_type as pt', 'pt.id', '=', 'm.product_type')
                ->join('product_uom as pu', function ($q) {
                    return $q->on('pu.product', '=', 'm.id');
                })
                ->join('unit as uo', 'uo.id', '=', 'pu.unit_tujuan')
                ->join('unit as u', 'u.id', '=', 'm.unit')
                ->leftJoin('tax as tx', 'tx.id', 'm.tax_sale')
                ->leftJoin('vendor as v', 'v.id', '=', 'm.vendor')
                ->whereNull('m.deleted')
                ->where('m.id', $data['product_id']);

            if (!empty($idsPrices)) {
                $datadb->leftJoin('product_uom_price as pup', function ($join) use ($channel_outlet, $sub_channel_outlet) {
                    $join->on('pup.product', '=', 'm.id')
                        ->on('pup.unit', '=', 'pu.unit_tujuan')
                        ->whereNull('pup.deleted')
                        ->where(function ($query) {
                            $query->whereNull('pup.date_end')
                                ->orWhere('pup.date_end', '>=', now());
                        })
                        ->where('pup.date_start', '<=', now());
                });
                $datadb->whereIn('pup.id', $idsPrices);
            } else {
                $datadb->leftJoin('product_uom_price as pup', function ($join) use ($channel_outlet, $sub_channel_outlet) {
                    $join->on('pup.product', '=', 'm.id')
                        ->on('pup.unit', '=', 'pu.unit_tujuan')
                        ->whereNull('pup.deleted')
                        ->where(function ($query) {
                            $query->whereNull('pup.date_end')
                                ->orWhere('pup.date_end', '>=', now());
                        })
                        ->where('pup.date_start', '<=', now())
                        ->where('pup.channel', $channel_outlet);
                    // ->where('pup.sub_channel', $sub_channel_outlet);
                });
            }
            $datadb = $datadb->get();
            $data['products'] = $datadb;
            // echo '<pre>';
            // print_r($data['products']);
            // die;

            $data['kategori_prices'] = $this->getProductPriceByCategory($data['product_id'], $datadb);

            return view('web.sales_order.modal.dataproductsatuan', $data);
        } catch (\Throwable $th) {
            //throw $th;
            echo $th->getMessage() . ' LINES ' . $th->getLine();
        }
    }

    /**
     * Ambil harga produk untuk kategori (type) lain, selain harga default
     * yang sudah tampil di modal pilih satuan.
     */
    public function getProductPriceByCategory($productId, $products)
    {
        $base = $products->first();
        if (empty($base)) {
            return collect();
        }

        $existingPriceIds = $products->pluck('price_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $rows = DB::table('product_uom_price as pup')
            ->join('unit as uo', 'uo.id', '=', 'pup.unit')
            ->leftJoin('product_uom as pu', function ($join) {
                $join->on('pu.product', '=', 'pup.product')
                    ->on('pu.unit_tujuan', '=', 'pup.unit');
            })
            ->where('pup.product', $productId)
            ->whereNull('pup.deleted')
            ->where(function ($query) {
                $query->whereNull('pup.date_end')
                    ->orWhere('pup.date_end', '>=', now());
            })
            ->where('pup.date_start', '<=', now())
            ->whereNotNull('pup.price')
            ->select([
                'pup.id as price_id',
                'pup.price as harga',
                'pup.unit as unit_tujuan_id',
                'pup.min_qty',
                'pup.max_qty',
                'pup.customer_name',
                'pup.type',
                'pup.channel',
                'uo.name as unit_tujuan_name',
                'pu.id as id_uom',
            ])
            ->orderBy('pup.id', 'desc')
            ->get();

        if (!empty($existingPriceIds)) {
            $rows = $rows->reject(function ($row) use ($existingPriceIds) {
                return in_array($row->price_id, $existingPriceIds);
            });
        }

        $rows = $rows->filter(function ($row) {
            return !empty($row->id_uom);
        });

        // Satu harga per satuan per kategori (ambil data terbaru)
        $rows = $rows->unique(function ($row) {
            $kategori = !empty($row->type) ? $row->type : (!empty($row->channel) ? $row->channel : 'LAINNYA');
            return $row->unit_tujuan_id . '|' . $kategori;
        });

        return $rows->map(function ($row) use ($base) {
            return [
                'id' => $base->id,
                'name' => $base->name,
                'code' => $base->code,
                'unit_tujuan_id' => $row->unit_tujuan_id,
                'unit_tujuan_name' => $row->unit_tujuan_name,
                'id_uom' => $row->id_uom,
                'harga' => $row->harga,
                'price_id' => $row->price_id,
                'min_qty' => $row->min_qty,
                'max_qty' => $row->max_qty,
                'customer_name' => $row->customer_name,
                'kategori' => !empty($row->type) ? $row->type : (!empty($row->channel) ? $row->channel : 'LAINNYA'),
                'tax_sale' => $base->tax_sale,
                'tax_rate' => $base->tax_rate,
                'type_tax' => $base->type_tax,
            ];
        })->values();
    }

    public function showDiscountProduct(Request $request)
    {
        $data = $request->all();
        $data['message'] = '';
        try {
            $data['disc'] = $this->getDataDiscProduct($data);
        } catch (\Throwable $th) {
            $data['message'] = $th->getMessage();
        }

        return view('web.product.datainfoprogramdisk', $data);
    }

    public function cekSalesman(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;
        try {
            $datadb = $customers = DB::table('sales_plan_detail_route as d')
                ->join('sales_plan_header as h', 'h.id', '=', 'd.header_id')
                ->join('customer as c', 'c.id', '=', 'd.customer_id')
                ->select([
                    'h.salesman as salesman_id',
                    's.name as salesman_name',
                ])
                ->join('users as s', 's.id', '=', 'h.salesman')
                ->whereNull('h.deleted')
                ->where('c.id', $data['customer_id'])
                ->first();
            $result['is_valid'] = true;
            $result['salesman_id'] = empty($datadb->salesman_id) ? '' : $datadb->salesman_id;
            $result['salesman_name'] = empty($datadb->salesman_name) ? '' : $datadb->salesman_name;
        } catch (\Throwable $th) {
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function getPromoItem($produkIds = [])
    {
        $datadb = DB::table('product_promo_item_detail as ppid')
            ->join('product_promo_item as ppi', 'ppi.id', '=', 'ppid.product_promo_item')
            ->whereNull('ppi.deleted')
            ->whereIn('ppid.product', $produkIds)
            ->whereDate('ppi.date_start', '<=', now())
            ->select('ppid.product_promo_item', 'ppid.product')
            ->orderBy('ppi.min_mix', 'desc')
            ->orderBy('ppid.product_promo_item')
            ->get();

        return $datadb;
    }

    public function getPromoHeader($promoIds = [])
    {
        $datadb = ProductPromoItem::select('product_promo_item.*')
            ->with(['promoProducts', 'promoFree', 'promoSyarat'])
            ->whereIn('product_promo_item.id', $promoIds)
            // ->orderBy('product_promo_item.min_mix', 'desc')
            // ->orderBy('product_promo_item.min_qty', 'asc') // ✅ tambahkan ini
            ->orderBy('product_promo_item.id')
            ->get();
        return $datadb;
    }

    public function getPromoItemDtl($promoIds = [])
    {
        $datadb = DB::table('product_promo_item_detail as ppid')
            ->join('product_promo_item as ppi', 'ppi.id', '=', 'ppid.product_promo_item')
            ->select(
                'ppid.*',
                'ppi.promo_name',
                'ppi.date_start',
                'ppi.min_qty',
                'ppi.max_qty',
                'ppi.discount_type',
                'ppi.discount_value',
                'p.code as product_code',
                'p.name as product_name',
                'u.name as unit_name',
                'ppi.min_mix',
                'ppi.max_mix',
                'ppi.unit',
                'ppi.kelipatan',
                'ppi.channel_outlet',
                'ppi.sub_channel_outlet',
                'ppi.kategori',
                'ppi.potong_grand_total',
                'ppi.additional_disc',
                'ppi.additional_disc_type'
            )
            ->join('product as p', 'p.id', '=', 'ppid.product')
            ->join('unit as u', 'u.id', '=', 'ppi.unit')
            ->whereIn('ppi.id', $promoIds)
            ->orderBy('ppid.product_promo_item')
            ->get();

        return $datadb;
    }

    public function getPromoItemFreeDtl($promoIds = [])
    {
        $datadb = DB::table('product_promo_item_detail_free as ppid')
            ->join('product_promo_item as ppi', 'ppi.id', '=', 'ppid.product_promo_item')
            ->select('ppid.*', 'p.code as product_code', 'ppi.promo_name')
            ->join('product as p', 'p.id', '=', 'ppid.free_product')
            ->whereIn('ppi.id', $promoIds)
            ->orderBy('ppid.product_promo_item')
            ->get();

        return $datadb;
    }

    public function showPromoItem(Request $request)
    {
        $data = $request->all();
        $produkIds = collect($data['items'])
            ->pluck('produk_id')
            ->unique()
            ->values();

        $dataPromo = $this->getPromoItem($produkIds);
        if (count($dataPromo) == 0) {
            return view('web.sales_order.promo-item', $data);
        }

        $groupPromo = $dataPromo->groupBy('product_promo_item');
        $promoIds = $groupPromo->keys()->toArray();
        $data['promoIds'] = $promoIds;
        // echo '<pre>';
        // print_r($data);die;

        $data['promo_item'] = $this->getPromoItemDtl($promoIds);
        $data['product_free'] = $this->getPromoItemFreeDtl($promoIds);

        return view('web.sales_order.promo-item', $data);
    }

    public function getPromoItemAll($produkIds = [])
    {
        $dataPromo = $this->getPromoItem($produkIds);
        if (count($dataPromo) == 0) {
            return [
                'promoIds' => [],
                'promo_item' => [],
                'product_free' => [],
                'promo_header' => [],
            ];
        }
        $groupPromo = $dataPromo->groupBy('product_promo_item');
        $promoIds = $groupPromo->keys()->toArray();
        $data['promoIds'] = $promoIds;
        $data['promo_header'] = $this->getPromoHeader($promoIds);
        $data['promo_item'] = $this->getPromoItemDtl($promoIds);
        $data['product_free'] = $this->getPromoItemFreeDtl($promoIds);

        return $data;
    }

    public function calculateTotalSmallestQty($items = [])
    {
        $qtySmallestAll = 0;
        foreach ($items as $key => $value) {
            $qtyBaseUnit = getSmallestUnitV2($value['product_id'], $value['unit_id'], $value['qty']);
            $qtySmallest = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $value['qty'] : 0;
            $qtySmallestAll += $qtySmallest;
        }

        return $qtySmallestAll;
    }

    private function productMatch($promo, $productIds)
    {
        $promoProduc = $promo->promoProducts
            ->pluck('product')->toArray();
        return in_array($productIds, $promoProduc);
    }

    private function isPromoApplicable($promo, $totalQty, $product_id)
    {
        if ($promo->kategori === 'nominal') {
            $minValue = $promo->min_qty ?: 0;
            $maxValue = $promo->max_qty ?: PHP_INT_MAX;
            return $totalQty >= $minValue && $totalQty <= $maxValue;
        }

        $qtyBaseUnit = getSmallestUnitV2($product_id, $promo->unit, $promo->min_qty);
        $minQtyPromoSmallest = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->min_qty : 0;

        // Jika kelipatan=1, tidak ada batas atas — cukup >= min
        if ($promo->kelipatan == 1) {
            return $totalQty >= $minQtyPromoSmallest;
        }

        // Jika bukan kelipatan, cek range min-max
        $qtyBaseUnit = getSmallestUnitV2($product_id, $promo->unit, $promo->max_qty);
        $maxQtyPromoSmallest = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->max_qty : PHP_INT_MAX;
        return $totalQty >= $minQtyPromoSmallest && $totalQty <= $maxQtyPromoSmallest;
    }

    private function calculateFreeGoods($promo, $totalQty, $product_id)
    {
        // $qtyBaseUnit = getSmallestUnitV2($product_id, $promo->unit, $promo->min_qty);
        // $minQtyPromoSmallest = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->min_qty : 0;

        // // $kelipatan = $promo->kelipatan ?: 1;
        // $multiplier = $promo->kelipatan == 0 ? 1 : floor($totalQty / $minQtyPromoSmallest);

        $qtyBaseUnit = getSmallestUnitV2($product_id, $promo->unit, $promo->min_qty);
        $minQtyPromoSmallest = !empty($qtyBaseUnit)
            ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->min_qty
            : $promo->min_qty; // fallback, bukan 0

        $multiplier = ($promo->kelipatan == 0 || $minQtyPromoSmallest <= 0)
            ? 1
            : floor($totalQty / $minQtyPromoSmallest);

        return $promo->promoFree->map(function ($free) use ($multiplier) {
            return [
                'product_id' => $free->free_product,
                'product_name' => $free->product_name,
                'unit' => $free->free_unit,
                'qty' => $free->free_qty * $multiplier,
            ];
        })->toArray();
    }

    // public function calculatePromoV2($items = [], $promoAll = [], $productIds = [], $customer_id = '')
    // {
    //     $resultItems = [];
    //     $freeGoods = [];
    //     $grandTotal = 0;

    //     $customers = [];
    //     $channel_outlet = '';
    //     $sub_channel_outlet = '';
    //     if ($customer_id != '') {
    //         $customers = Customer::where('id', $customer_id)->first();
    //         $channel_outlet = $customers->channel_outlet;
    //         $sub_channel_outlet = $customers->sub_channel_outlet;
    //     }

    //     $promoHeaders = $promoAll['promo_header'];

    //     $discountHeader = [];
    //     $grandTotalAfterItemDisc = 0;

    //     // ============================================================
    //     // Tracking untuk DISC SYARAT STRATA di loop per item
    //     // ============================================================
    //     $appliedKategoriDiscItem = [];
    //     // echo '<pre>';
    //     // print_r($promoHeaders);
    //     // echo '</pre>';
    //     // die;

    //     foreach ($promoHeaders as $promo) {
    //         // =============================
    //         // FILTER CHANNEL OUTLET
    //         // =============================
    //         if ($promo->potong_grand_total != 0)
    //             continue; // skip yang grand total

    //         if ($customer_id != '') {

    //             $channelMatch =
    //                 empty($promo->channel_outlet) ||
    //                 $promo->channel_outlet == $channel_outlet;

    //             $subChannelMatch =
    //                 empty($promo->sub_channel_outlet) ||
    //                 $promo->sub_channel_outlet == $sub_channel_outlet;

    //             if (!$channelMatch || !$subChannelMatch) {
    //                 continue; // skip promo ini
    //             }
    //         }

    //         // =============================
    //         // CEK DISKON SYARAT
    //         // Berlaku untuk: DISC SYARAT dan DISC SYARAT STRATA
    //         // =============================
    //         if (
    //             in_array($promo->kategori_disc, ['DISC SYARAT', 'DISC SYARAT STRATA'])
    //             && count($promo->promoSyarat) > 0
    //         ) {
    //             $qtySummaryCart = 0;

    //             foreach ($promo->promoSyarat as $syarat) {

    //                 $itemQtySmallest = 0;

    //                 $valItems = collect($items)
    //                     ->where('product_id', $syarat->product)
    //                     ->all();

    //                 foreach ($valItems as $vi) {

    //                     $qtyBaseItem = getSmallestUnitV2(
    //                         $vi['product_id'],
    //                         $vi['unit_id'],
    //                         1
    //                     );

    //                     $itemQtySmallest += !empty($qtyBaseItem)
    //                         ? $qtyBaseItem->nilai_konversi_terkecil * $vi['qty']
    //                         : 0;
    //                 }

    //                 $qtySummaryCart += $itemQtySmallest;
    //             }

    //             $qtyTargetSummary = collect($promo->promoSyarat)
    //                 ->max('qty');

    //             $syaratMet = ($qtySummaryCart >= $qtyTargetSummary);

    //             if (!$syaratMet) {
    //                 continue;
    //             }
    //         }

    //         $promoProduc = $promo->promoProducts
    //             ->pluck('product')->toArray();

    //         //match kan dulu total promo bundle itemnya;
    //         $mixTotalPromo = 0;
    //         $itemsHasDiscount = [];
    //         foreach ($promoProduc as $v) {
    //             foreach (array_unique($productIds) as $k) {
    //                 if ($k == $v) {
    //                     $mixTotalPromo += 1;
    //                     $itemsHasDiscount[] = $v;
    //                 }
    //             }
    //         }

    //         $mix_min_promo = $promo->min_mix;
    //         $mix_max_promo = $promo->max_mix;
    //         if (!($mixTotalPromo >= $mix_min_promo && $mixTotalPromo <= $mix_max_promo)) {
    //             continue;
    //         }

    //         $itemsValue = [];
    //         foreach (array_unique($itemsHasDiscount) as $h) {
    //             $valItems = collect($items)->where('product_id', $h)->all();
    //             foreach ($valItems as $vi) {
    //                 $itemsValue[] = $vi;
    //             }
    //         }

    //         // =============================
    //         // HITUNG SUBTOTAL MENTAH (sebelum diskon)
    //         // untuk keperluan promo kategori nominal
    //         // =============================
    //         $rawSubtotal = 0;
    //         foreach ($itemsValue as $v) {
    //             $rawSubtotal += $v['price'] * $v['qty'];
    //         }

    //         // =============================
    //         // TENTUKAN BASIS PENGECEKAN PROMO
    //         // qty  → pakai qtySmallestAllProduct
    //         // nominal → pakai rawSubtotal
    //         // =============================
    //         $isNominalCategory = $promo->kategori === 'nominal';

    //         if ($isNominalCategory) {
    //             $qtySmallestAllProduct = $rawSubtotal;
    //         } else {
    //             $qtySmallestAllProduct = $this->calculateTotalSmallestQty($itemsValue);
    //         }

    //         $totalPromoAplicable = 0;
    //         $checkedProducts = [];
    //         foreach ($itemsValue as $v) {
    //             if (in_array($v['product_id'], $checkedProducts)) continue;
    //             $checkedProducts[] = $v['product_id'];

    //             $applicable = $this->isPromoApplicable($promo, $qtySmallestAllProduct, $v['product_id']);
    //             if (!$applicable) {
    //                 continue;
    //             }
    //             $totalPromoAplicable += 1;
    //         }

    //         if (!($totalPromoAplicable >= $mix_min_promo && $totalPromoAplicable <= $mix_max_promo)) {
    //             continue;
    //         }

    //         // ============================================================
    //         // DISC SYARAT STRATA (per item): override entry lama jika ada
    //         // Hapus resultItems lama dari promo yang sama kategorinya,
    //         // lalu recalculate grandTotalAfterItemDisc
    //         // ============================================================
    //         $kategoriDiscItem = $promo->kategori_disc ?? 'DEFAULT';
    //         if ($kategoriDiscItem === 'DISC SYARAT STRATA') {
    //             if (isset($appliedKategoriDiscItem[$kategoriDiscItem])) {
    //                 // Hapus entry lama dari $resultItems
    //                 $resultItems = array_filter($resultItems, function ($r) use ($appliedKategoriDiscItem, $kategoriDiscItem) {
    //                     return $r['promo_id'] != $appliedKategoriDiscItem[$kategoriDiscItem];
    //                 });
    //                 $resultItems = array_values($resultItems);

    //                 // Recalculate grandTotalAfterItemDisc tanpa entry lama
    //                 $grandTotalAfterItemDisc = 0;
    //                 foreach ($resultItems as $r) {
    //                     foreach ($r['items'] as $ri) {
    //                         $grandTotalAfterItemDisc += $ri['subtotal'];
    //                     }
    //                 }
    //             }
    //             $appliedKategoriDiscItem[$kategoriDiscItem] = $promo->id;
    //         }

    //         $discountPercent = 0;
    //         $discountAmounts = 0;
    //         $grandTotal = 0;

    //         // Hitung diskon
    //         // Jika promo mix (max_mix > 1), diskon hanya diterapkan ke 1 produk saja
    //         // $discountApplied = false;
    //         $itemsValueApplied = [];
    //         foreach ($itemsValue as $v) {
    //             $discountAmount = 0;

    //             // Jika promo mix dan diskon sudah diterapkan ke baris lain, skip diskon
    //             // $isMixPromo = $promo->max_mix > 1;
    //             // $shouldApplyDiscount = !$isMixPromo || !$discountApplied;
    //             // if ($shouldApplyDiscount) {
    //             if ($promo->discount_type === 'percent') {
    //                 $discountPercent = $promo->discount_value;
    //                 $discountAmount = ($v['price'] * $v['qty'])
    //                     * ($discountPercent / 100);

    //                 // Potong per qty: diskon percent dikalikan qty unit terkecil
    //                 if ($promo->potong_per_qty == 1) {
    //                     $promoUnitId = $promo->promoProducts[0]->unit;
    //                     $productUom = ProductUom::where('product', $v['product_id'])
    //                         ->where('unit_tujuan', $promoUnitId)
    //                         ->whereNull('deleted')
    //                         ->first();

    //                     $qtyBaseItem = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
    //                     $itemQtySmallest = !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];
    //                     $totalQtyLargest = 0;
    //                     if ($productUom->state == 'large') {
    //                         $productUomLarge = ProductUom::where('product', $v['product_id'])
    //                             ->where('state', 'large')
    //                             ->whereNull('deleted')
    //                             ->first();
    //                         $totalQtyLargest += $itemQtySmallest / $productUomLarge->nilai_konversi_terkecil;
    //                     }
    //                     if ($productUom->state == 'large') {
    //                         $discountAmount = ($v['price'] * $totalQtyLargest)
    //                             * ($discountPercent / 100);
    //                     } else {
    //                         $discountAmount = ($v['price'] * $itemQtySmallest)
    //                             * ($discountPercent / 100);
    //                     }
    //                 }

    //                 $discountAmounts += $discountAmount;
    //             }
    //             if ($promo->discount_type === 'nominal') {
    //                 $qtyBaseUnit = getSmallestUnitV2($v['product_id'], $promo->unit, $promo->min_qty);
    //                 $minQtyPromoSmallest = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->min_qty : 0;
    //                 $multiplier = $promo->kelipatan == 0 ? 1 : floor($qtySmallestAllProduct / $minQtyPromoSmallest);

    //                 $discountAmount = $promo->discount_value * $multiplier;

    //                 // Potong per qty: diskon nominal dikalikan qty unit terkecil
    //                 if ($promo->potong_per_qty == 1) {
    //                     $promoUnitId = $promo->promoProducts[0]->unit;
    //                     $productUom = ProductUom::where('product', $v['product_id'])
    //                         ->where('unit_tujuan', $promoUnitId)
    //                         ->whereNull('deleted')
    //                         ->first();

    //                     $qtyBaseItem = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
    //                     $itemQtySmallest = !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];

    //                     $totalQtyLargest = 0;
    //                     if ($productUom->state == 'large') {
    //                         $productUomLarge = ProductUom::where('product', $v['product_id'])
    //                             ->where('state', 'large')
    //                             ->whereNull('deleted')
    //                             ->first();
    //                         $totalQtyLargest += $itemQtySmallest / $productUomLarge->nilai_konversi_terkecil;
    //                     }
    //                     if ($productUom->state == 'large') {
    //                         $discountAmount = $promo->discount_value * $totalQtyLargest;
    //                     } else {
    //                         $discountAmount = $promo->discount_value * $itemQtySmallest;
    //                     }
    //                 }

    //                 $discountAmounts += $discountAmount;
    //             }
    //             if ($promo->discount_type == 'price') {
    //                 $originalPrice = $v['price'];
    //                 $allPrice = getHargaSemuaUnit($v['product_id'], $promo->discount_value, $promo->unit);
    //                 foreach ($allPrice as $p) {
    //                     if ($v['unit_id'] == $p['unit_id']) {
    //                         $v['price'] = $p['harga'];
    //                         break;
    //                     }
    //                 }
    //             }

    //             // Tandai diskon sudah diterapkan untuk promo mix ini
    //             // if ($isMixPromo) {
    //             //     $discountApplied = true;
    //             // }
    //             // }

    //             $subtotal = ($v['price'] * $v['qty']) - $discountAmount;
    //             $v['subtotal'] = $subtotal;
    //             $v['discountAmount'] = $discountAmount;
    //             $v['discountPercent'] = $discountPercent;

    //             $itemsValueApplied[] = $v;

    //             $grandTotal += $subtotal;
    //         }

    //         // Hitung grand total setelah disc per item untuk basis additional_disc
    //         $grandTotalAfterDisc = 0;
    //         foreach ($itemsValueApplied as $v) {
    //             $grandTotalAfterDisc += ($v['price'] * $v['qty']) - ($v['discountAmount'] ?? 0);
    //         }

    //         // Additional disc ke discount_header jika ada disc per item
    //         $additionalDiscAmount = 0;
    //         if (!empty($promo->additional_disc) && $promo->additional_disc > 0 && $discountAmounts > 0) {
    //             if ($promo->additional_disc_type === 'percent') {
    //                 $additionalDiscAmount = $grandTotalAfterDisc * ($promo->additional_disc / 100);
    //             } else if ($promo->additional_disc_type === 'nominal') {
    //                 $additionalDiscAmount = $promo->additional_disc;
    //             }

    //             // Akumulasi ke discountHeader
    //             $discountHeader['discount_amount'] = ($discountHeader['discount_amount'] ?? 0) + $additionalDiscAmount;
    //             if (empty($discountHeader['promo_id'])) {
    //                 $discountHeader['promo_id'] = $promo->id;
    //                 $discountHeader['promo_name'] = $promo->promo_name;
    //                 $discountHeader['discount_percent'] = $promo->additional_disc_type === 'percent' ? $promo->additional_disc : 0;
    //             }
    //         }

    //         // Hitung free good
    //         $discountFree = $this->calculateFreeGoods($promo, $qtySmallestAllProduct, $itemsValue[0]['product_id']);
    //         $freeGoods = array_merge(
    //             $freeGoods,
    //             $discountFree
    //         );

    //         $resultItems[] = [
    //             'promo_id' => $promo->id,
    //             'promo_name' => $promo->promo_name,
    //             'items' => $itemsValueApplied,
    //             'discount_type' => $promo->discount_type,
    //             'discount_percent' => $discountPercent,
    //             'discount_amount' => $discountAmount,
    //             'grand_total' => $grandTotal,
    //             'discount_free' => $discountFree,
    //             'potong_grand_total' => $promo->potong_grand_total
    //         ];
    //     }

    //     // Akumulasi grand total setelah disc — termasuk item yang kena promo
    //     foreach ($resultItems as $r) {
    //         foreach ($r['items'] as $ri) {
    //             $grandTotalAfterItemDisc += $ri['subtotal'];
    //         }
    //     }

    //     // echo '<pre>';
    //     // print_r($items);
    //     // die;

    //     // echo '<pre>';
    //     // print_r($productIds);
    //     // die;

    //     // Tambah item yang tidak kena promo apapun
    //     $itemNonDisc = [];
    //     foreach ($items as $item) {
    //         $productInPromo = false;
    //         foreach ($resultItems as $r) {
    //             $found = collect($r['items'])->where('product_id', $item['product_id'])->first();
    //             if ($found) {
    //                 $productInPromo = true;
    //                 break;
    //             }
    //         }
    //         if (!$productInPromo) {
    //             /*cek in promo */
    //             $grandTotalAfterItemDisc += $item['price'] * $item['qty'];
    //             $itemNonDisc[] = $item;
    //         }
    //     }

    //     // =============================
    //     // LOOP PROMO POTONG GRAND TOTAL
    //     // pakai $grandTotalAfterItemDisc sebagai basis
    //     // =============================
    //     $grandTotalRunning = $grandTotalAfterItemDisc;

    //     // Track kategori_disc yang sudah dipakai (DISC STRATA & DISC SYARAT STRATA)
    //     $appliedKategoriDisc = [];

    //     foreach ($promoHeaders as $promo) {
    //         if ($promo->potong_grand_total != 1)
    //             continue; // skip yang bukan grand total

    //         if ($customer_id != '') {
    //             $channelMatch = empty($promo->channel_outlet) || $promo->channel_outlet == $channel_outlet;
    //             $subChannelMatch = empty($promo->sub_channel_outlet) || $promo->sub_channel_outlet == $sub_channel_outlet;
    //             if (!$channelMatch || !$subChannelMatch)
    //                 continue;
    //         }

    //         // =============================
    //         // CEK DISKON SYARAT
    //         // Berlaku untuk: DISC SYARAT dan DISC SYARAT STRATA
    //         // =============================
    //         if (
    //             in_array($promo->kategori_disc, ['DISC SYARAT', 'DISC SYARAT STRATA'])
    //             && count($promo->promoSyarat) > 0
    //         ) {
    //             $qtySummaryCart = 0;

    //             foreach ($promo->promoSyarat as $syarat) {

    //                 $itemQtySmallest = 0;

    //                 $valItems = collect($items)
    //                     ->where('product_id', $syarat->product)
    //                     ->all();

    //                 foreach ($valItems as $vi) {

    //                     $qtyBaseItem = getSmallestUnitV2(
    //                         $vi['product_id'],
    //                         $vi['unit_id'],
    //                         1
    //                     );

    //                     $itemQtySmallest += !empty($qtyBaseItem)
    //                         ? $qtyBaseItem->nilai_konversi_terkecil * $vi['qty']
    //                         : 0;
    //                 }

    //                 $qtySummaryCart += $itemQtySmallest;
    //             }

    //             $qtyTargetSummary = collect($promo->promoSyarat)
    //                 ->max('qty');

    //             $syaratMet = ($qtySummaryCart >= $qtyTargetSummary);

    //             if (!$syaratMet) {
    //                 continue;
    //             }
    //         }

    //         $promoProduc = $promo->promoProducts->pluck('product')->toArray();
    //         // echo '<pre>';
    //         // print_r($promoProduc);
    //         // die;

    //         $mixTotalPromo = 0;
    //         $itemsHasDiscount = [];
    //         foreach ($promoProduc as $v) {
    //             foreach (array_unique($productIds) as $k) {
    //                 if ($k == $v) {
    //                     $mixTotalPromo += 1;
    //                     $itemsHasDiscount[] = $v;
    //                 }
    //             }
    //         }

    //         // echo '<pre>';
    //         // print_r($itemsHasDiscount);
    //         // die;

    //         $mix_min_promo = $promo->min_mix;
    //         $mix_max_promo = $promo->max_mix;

    //         if (!($mixTotalPromo >= $mix_min_promo && $mixTotalPromo <= $mix_max_promo))
    //             continue;

    //         $itemsValue = [];
    //         foreach (array_unique($itemsHasDiscount) as $h) {
    //             $valItems = collect($items)->where('product_id', $h)->all();
    //             foreach ($valItems as $vi) {
    //                 $itemsValue[] = $vi;
    //             }
    //         }

    //         // echo '<pre>';
    //         // print_r($itemsValue);
    //         // die;

    //         $rawSubtotal = 0;
    //         foreach ($itemsValue as $v) {
    //             $rawSubtotal += $v['price'] * $v['qty'];
    //         }

    //         $isNominalCategory = $promo->kategori === 'nominal';
    //         $qtySmallestAllProduct = $isNominalCategory
    //             ? $rawSubtotal
    //             : $this->calculateTotalSmallestQty($itemsValue);

    //         $totalPromoAplicable = 0;
    //         $checkedProducts = [];
    //         foreach ($itemsValue as $v) {
    //             if (in_array($v['product_id'], $checkedProducts)) continue;
    //             $checkedProducts[] = $v['product_id'];
    //             if ($this->isPromoApplicable($promo, $qtySmallestAllProduct, $v['product_id'])) {
    //                 $totalPromoAplicable += 1;
    //             }
    //         }

    //         if (!($totalPromoAplicable >= $mix_min_promo && $totalPromoAplicable <= $mix_max_promo))
    //             continue;

    //         // ============================================================
    //         // DISC STRATA & DISC SYARAT STRATA (grand total):
    //         // Override entry lama jika kategori_disc sama
    //         // ============================================================
    //         $kategoriDisc = $promo->kategori_disc ?? 'DEFAULT';
    //         if (!empty($kategoriDisc) && isset($appliedKategoriDisc[$kategoriDisc])) {
    //             $oldPromoId = $appliedKategoriDisc[$kategoriDisc]; // ← simpan dulu
    //             // Remove dari discountHeader
    //             $discountHeader = array_filter($discountHeader, function ($dh) use ($appliedKategoriDisc, $kategoriDisc) {
    //                 return $dh['promo_id'] != $appliedKategoriDisc[$kategoriDisc];
    //             });
    //             $discountHeader = array_values($discountHeader);
    //             // ← TAMBAHAN: hapus juga dari resultItems
    //             $resultItems = array_filter($resultItems, function ($r) use ($oldPromoId) {
    //                 return $r['promo_id'] != $oldPromoId;
    //             });
    //             $resultItems = array_values($resultItems);

    //             // Reset grandTotalRunning ke before-nya
    //             $grandTotalRunning = $grandTotalAfterItemDisc;
    //             foreach ($discountHeader as $dh) {
    //                 $grandTotalRunning -= $dh['discount_amount'];
    //             }
    //         }

    //         // Hitung grand total semua items
    //         $grandTotalAllItems = 0;
    //         foreach ($items as $item) {
    //             $grandTotalAllItems += $item['price'] * $item['qty'];
    //         }

    //         $discAmountHeader = 0;
    //         $discPercentHeader = 0;

    //         $itemsValueApplied = [];
    //         if ($promo->discount_type === 'percent') {
    //             $discPercentHeader = $promo->discount_value;
    //             // $discAmountHeader = $grandTotalRunning * ($promo->discount_value / 100);
    //             // Hitung subtotal murni produk yang terkena promo ini
    //             $subtotalItemsTerkena = 0;
    //             foreach ($itemsValue as $v) {
    //                 $subtotalItemsTerkena += $v['price'] * $v['qty'];
    //             }
    //             // Hitung total diskon dari discountHeader yang sudah ada,
    //             // tapi hanya yang produknya overlap dengan itemsValue ini
    //             $productIdsTerkena = array_column($itemsValue, 'product_id');
    //             $discSudahDipotong = 0;
    //             foreach ($discountHeader as $dh) {
    //                 $promoLama = collect($promoHeaders)->where('id', $dh['promo_id'])->first();
    //                 if (!$promoLama) continue;
    //                 $produkPromoLama = $promoLama->promoProducts->pluck('product')->toArray();

    //                 // Ambil penuh hanya jika SEMUA produk promo lama ada di produk terkena sekarang
    //                 // (subset check, bukan proporsi)
    //                 $semuaAdaDiTerkena = count(array_diff($produkPromoLama, $productIdsTerkena)) === 0;
    //                 if ($semuaAdaDiTerkena) {
    //                     $discSudahDipotong += $dh['discount_amount'];
    //                 }
    //             }

    //             $basisDisc = $subtotalItemsTerkena - $discSudahDipotong;
    //             $discAmountHeader = $basisDisc * ($promo->discount_value / 100);


    //             // Potong per qty: diskon percent dikalikan total qty unit terkecil
    //             if ($promo->potong_per_qty == 1) {
    //                 $promoUnitId = $promo->promoProducts[0]->unit;
    //                 $productUom = ProductUom::where('product', $itemsValue[0]['product_id'])
    //                     ->where('unit_tujuan', $promoUnitId)
    //                     ->whereNull('deleted')
    //                     ->first();

    //                 $discAmountHeader = 0;
    //                 $totalQtyLargest = 0;
    //                 foreach ($itemsValue as $v) {
    //                     $qtyBaseItem = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
    //                     $itemQtySmallest = !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];
    //                 }

    //                 if ($productUom->state == 'large') {
    //                     $productUomLarge = ProductUom::where('product', $itemsValue[0]['product_id'])
    //                         ->where('state', 'large')
    //                         ->whereNull('deleted')
    //                         ->first();
    //                     $totalQtyLargest += $itemQtySmallest / $productUomLarge->nilai_konversi_terkecil;
    //                     if ($totalQtyLargest) {
    //                         $discAmountHeader += ($itemsValue[0]['price'] * $totalQtyLargest) * ($promo->discount_value / 100);
    //                     }
    //                 } else {
    //                     $discAmountHeader += ($itemsValue[0]['price'] * $itemQtySmallest) * ($promo->discount_value / 100);
    //                 }
    //             }
    //         }
    //         if ($promo->discount_type === 'nominal') {
    //             $qtyBaseUnit = getSmallestUnitV2($itemsValue[0]['product_id'], $promo->unit, $promo->min_qty);
    //             $minQtyPromoSmallest = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->min_qty : 0;
    //             $multiplier = $promo->kelipatan == 0 ? 1 : floor($qtySmallestAllProduct / $minQtyPromoSmallest);
    //             $discAmountHeader = $promo->discount_value * $multiplier;

    //             // Potong per qty: diskon nominal dikalikan total qty unit terkecil
    //             if ($promo->potong_per_qty == 1) {
    //                 $promoUnitId = $promo->promoProducts[0]->unit;
    //                 $productUom = ProductUom::where('product', $itemsValue[0]['product_id'])
    //                     ->where('unit_tujuan', $promoUnitId)
    //                     ->whereNull('deleted')
    //                     ->first();

    //                 $totalQtySmallest = 0;
    //                 $totalQtyLargest = 0;
    //                 foreach ($itemsValue as $v) {
    //                     $qtyBaseItem = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
    //                     $totalQtySmallest += !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];
    //                 }
    //                 if ($productUom->state == 'large') {
    //                     $productUomLarge = ProductUom::where('product', $itemsValue[0]['product_id'])
    //                         ->where('state', 'large')
    //                         ->whereNull('deleted')
    //                         ->first();
    //                     $totalQtyLargest += $totalQtySmallest / $productUomLarge->nilai_konversi_terkecil;
    //                 }

    //                 if ($productUom->state == 'large') {
    //                     $discAmountHeader = $promo->discount_value * $totalQtyLargest;
    //                 } else {
    //                     $discAmountHeader = $promo->discount_value * $totalQtySmallest;
    //                 }
    //             }
    //         }

    //         $grandTotalAfterMainDisc = $grandTotalRunning - $discAmountHeader;
    //         if (!empty($promo->additional_disc) && $promo->additional_disc > 0) {
    //             $additionalDiscAmount = 0;
    //             if ($promo->additional_disc_type === 'percent') {
    //                 $additionalDiscAmount = $grandTotalAfterMainDisc * ($promo->additional_disc / 100);
    //             } else if ($promo->additional_disc_type === 'nominal') {
    //                 $additionalDiscAmount = $promo->additional_disc;
    //             }
    //             $discAmountHeader += $additionalDiscAmount;
    //         }

    //         $grandTotalRunning -= $discAmountHeader;

    //         $discountFree = $this->calculateFreeGoods($promo, $qtySmallestAllProduct, $itemsValue[0]['product_id']);
    //         $freeGoods = array_merge(
    //             $freeGoods,
    //             $discountFree
    //         );

    //         $discountHeader[] = [
    //             'discount_percent' => $discPercentHeader,
    //             'discount_amount' => $discAmountHeader,
    //             'grand_total_before' => $grandTotalRunning + $discAmountHeader,
    //             'grand_total_after' => $grandTotalRunning,
    //             'promo_id' => $promo->id,
    //             'promo_name' => $promo->promo_name,
    //             'discount_free' => $discountFree,
    //         ];

    //         if ($discAmountHeader > 0) {
    //             foreach ($itemsValue as $key => $value) {
    //                 $itemsValueApplied[$key] = $value;
    //             }
    //         }

    //         $resultItems[] = [
    //             'promo_id' => $promo->id,
    //             'promo_name' => $promo->promo_name,
    //             'items' => $itemsValueApplied,
    //             'discount_type' => $promo->discount_type,
    //             'discount_percent' => $discPercentHeader,
    //             'discount_amount' => $discAmountHeader,
    //             'grand_total' => $grandTotal,
    //             'discount_free' => $discountFree,
    //             'potong_grand_total' => $promo->potong_grand_total
    //         ];

    //         // Track kategori_disc yang sudah dipakai
    //         $appliedKategoriDisc[$kategoriDisc] = $promo->id;
    //     }

    //     // echo die;
    //     // echo '<pre>';
    //     // print_r($appliedKategoriDisc);
    //     // echo '</pre>';
    //     // die;

    //     return [
    //         'discount_header' => $discountHeader,
    //         'result_items' => $resultItems,
    //         'free_goods' => $freeGoods,
    //     ];
    // }

    // public function calculatePromoV2($items = [], $promoAll = [], $productIds = [], $customer_id = '')
    // {
    //     $resultItems   = [];
    //     $freeGoods     = [];
    //     $grandTotal    = 0;

    //     $customers          = [];
    //     $channel_outlet     = '';
    //     $sub_channel_outlet = '';
    //     if ($customer_id != '') {
    //         $customers          = Customer::where('id', $customer_id)->first();
    //         $channel_outlet     = $customers->channel_outlet;
    //         $sub_channel_outlet = $customers->sub_channel_outlet;
    //     }

    //     $promoHeaders    = $promoAll['promo_header'];
    //     $discountHeader  = [];

    //     $grandTotalAfterItemDisc = 0;

    //     // ============================================================
    //     // Tracking untuk DISC SYARAT STRATA di loop per item
    //     // ============================================================
    //     $appliedKategoriDiscItem = [];

    //     // ============================================================
    //     // LOOP 1: PROMO PER ITEM (potong_grand_total != 1)
    //     // ============================================================
    //     foreach ($promoHeaders as $promo) {

    //         if ($promo->potong_grand_total != 0) continue;

    //         // ── Filter channel outlet ────────────────────────────────
    //         if ($customer_id != '') {
    //             $channelMatch    = empty($promo->channel_outlet)     || $promo->channel_outlet     == $channel_outlet;
    //             $subChannelMatch = empty($promo->sub_channel_outlet) || $promo->sub_channel_outlet == $sub_channel_outlet;
    //             if (!$channelMatch || !$subChannelMatch) continue;
    //         }

    //         // ── Cek syarat ──────────────────────────────────────────
    //         if (
    //             in_array($promo->kategori_disc, ['DISC SYARAT', 'DISC SYARAT STRATA'])
    //             && count($promo->promoSyarat) > 0
    //         ) {
    //             $qtySummaryCart = 0;
    //             foreach ($promo->promoSyarat as $syarat) {
    //                 $itemQtySmallest = 0;
    //                 $valItems = collect($items)->where('product_id', $syarat->product)->all();
    //                 foreach ($valItems as $vi) {
    //                     $qtyBaseItem      = getSmallestUnitV2($vi['product_id'], $vi['unit_id'], 1);
    //                     $itemQtySmallest += !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $vi['qty'] : 0;
    //                 }
    //                 $qtySummaryCart += $itemQtySmallest;
    //             }
    //             $qtyTargetSummary = collect($promo->promoSyarat)->max('qty');
    //             if ($qtySummaryCart < $qtyTargetSummary) continue;
    //         }

    //         // ── Match produk ────────────────────────────────────────
    //         $promoProduc      = $promo->promoProducts->pluck('product')->map('strval')->toArray();
    //         $productIdsStr    = array_map('strval', array_unique($productIds));

    //         $mixTotalPromo    = 0;
    //         $itemsHasDiscount = [];
    //         foreach ($promoProduc as $v) {
    //             foreach ($productIdsStr as $k) {
    //                 if ($k == $v) {
    //                     $mixTotalPromo++;
    //                     $itemsHasDiscount[] = $v;
    //                 }
    //             }
    //         }

    //         $mix_min_promo = $promo->min_mix;
    //         $mix_max_promo = $promo->max_mix;
    //         if (!($mixTotalPromo >= $mix_min_promo && $mixTotalPromo <= $mix_max_promo)) continue;

    //         $itemsValue = [];
    //         foreach (array_unique($itemsHasDiscount) as $h) {
    //             $valItems = collect($items)->where('product_id', $h)->all();
    //             foreach ($valItems as $vi) {
    //                 $itemsValue[] = $vi;
    //             }
    //         }

    //         // ── Subtotal mentah ─────────────────────────────────────
    //         $rawSubtotal = 0;
    //         foreach ($itemsValue as $v) {
    //             $rawSubtotal += $v['price'] * $v['qty'];
    //         }

    //         $isNominalCategory     = $promo->kategori === 'nominal';
    //         $qtySmallestAllProduct = $isNominalCategory
    //             ? $rawSubtotal
    //             : $this->calculateTotalSmallestQty($itemsValue);

    //         // ── Cek applicable ──────────────────────────────────────
    //         $totalPromoAplicable = 0;
    //         $checkedProducts     = [];
    //         foreach ($itemsValue as $v) {
    //             if (in_array($v['product_id'], $checkedProducts)) continue;
    //             $checkedProducts[] = $v['product_id'];
    //             if ($this->isPromoApplicable($promo, $qtySmallestAllProduct, $v['product_id'])) {
    //                 $totalPromoAplicable++;
    //             }
    //         }
    //         if (!($totalPromoAplicable >= $mix_min_promo && $totalPromoAplicable <= $mix_max_promo)) continue;

    //         // ── DISC SYARAT STRATA: override entry lama ─────────────
    //         $kategoriDiscItem = $promo->kategori_disc ?? 'DEFAULT';
    //         if ($kategoriDiscItem === 'DISC SYARAT STRATA') {
    //             if (isset($appliedKategoriDiscItem[$kategoriDiscItem])) {
    //                 $resultItems = array_values(array_filter(
    //                     $resultItems,
    //                     fn($r) => $r['promo_id'] != $appliedKategoriDiscItem[$kategoriDiscItem]
    //                 ));
    //                 // Recalculate grandTotalAfterItemDisc
    //                 $grandTotalAfterItemDisc = 0;
    //                 foreach ($resultItems as $r) {
    //                     foreach ($r['items'] as $ri) {
    //                         $grandTotalAfterItemDisc += $ri['subtotal'];
    //                     }
    //                 }
    //             }
    //             $appliedKategoriDiscItem[$kategoriDiscItem] = $promo->id;
    //         }

    //         // ── Hitung diskon per item ──────────────────────────────
    //         $discountPercent  = 0;
    //         $discountAmounts  = 0;
    //         $grandTotal       = 0;
    //         $itemsValueApplied = [];

    //         foreach ($itemsValue as $v) {
    //             $discountAmount = 0;

    //             if ($promo->discount_type === 'percent') {
    //                 $discountPercent = $promo->discount_value;
    //                 $discountAmount  = ($v['price'] * $v['qty']) * ($discountPercent / 100);

    //                 if ($promo->potong_per_qty == 1) {
    //                     $promoUnitId = $promo->promoProducts[0]->unit;
    //                     $productUom  = ProductUom::where('product', $v['product_id'])
    //                         ->where('unit_tujuan', $promoUnitId)
    //                         ->whereNull('deleted')
    //                         ->first();

    //                     $qtyBaseItem     = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
    //                     $itemQtySmallest = !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];
    //                     $totalQtyLargest = 0;

    //                     if ($productUom && $productUom->state == 'large') {
    //                         $productUomLarge  = ProductUom::where('product', $v['product_id'])
    //                             ->where('state', 'large')
    //                             ->whereNull('deleted')
    //                             ->first();
    //                         $totalQtyLargest += $itemQtySmallest / $productUomLarge->nilai_konversi_terkecil;
    //                         $discountAmount   = ($v['price'] * $totalQtyLargest) * ($discountPercent / 100);
    //                     } else {
    //                         $discountAmount = ($v['price'] * $itemQtySmallest) * ($discountPercent / 100);
    //                     }
    //                 }
    //                 $discountAmounts += $discountAmount;
    //             }

    //             if ($promo->discount_type === 'nominal') {
    //                 $qtyBaseUnit          = getSmallestUnitV2($v['product_id'], $promo->unit, $promo->min_qty);
    //                 $minQtyPromoSmallest  = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->min_qty : 0;
    //                 $multiplier           = $promo->kelipatan == 0 ? 1 : floor($qtySmallestAllProduct / $minQtyPromoSmallest);
    //                 $discountAmount       = $promo->discount_value * $multiplier;

    //                 if ($promo->potong_per_qty == 1) {
    //                     $promoUnitId = $promo->promoProducts[0]->unit;
    //                     $productUom  = ProductUom::where('product', $v['product_id'])
    //                         ->where('unit_tujuan', $promoUnitId)
    //                         ->whereNull('deleted')
    //                         ->first();

    //                     $qtyBaseItem     = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
    //                     $itemQtySmallest = !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];
    //                     $totalQtyLargest = 0;

    //                     if ($productUom && $productUom->state == 'large') {
    //                         $productUomLarge  = ProductUom::where('product', $v['product_id'])
    //                             ->where('state', 'large')
    //                             ->whereNull('deleted')
    //                             ->first();
    //                         $totalQtyLargest += $itemQtySmallest / $productUomLarge->nilai_konversi_terkecil;
    //                         $discountAmount   = $promo->discount_value * $totalQtyLargest;
    //                     } else {
    //                         $discountAmount = $promo->discount_value * $itemQtySmallest;
    //                     }
    //                 }
    //                 $discountAmounts += $discountAmount;
    //             }

    //             if ($promo->discount_type == 'price') {
    //                 $allPrice = getHargaSemuaUnit($v['product_id'], $promo->discount_value, $promo->unit);
    //                 foreach ($allPrice as $p) {
    //                     if ($v['unit_id'] == $p['unit_id']) {
    //                         $v['price'] = $p['harga'];
    //                         break;
    //                     }
    //                 }
    //             }

    //             $subtotal              = ($v['price'] * $v['qty']) - $discountAmount;
    //             $v['subtotal']         = $subtotal;
    //             $v['discountAmount']   = $discountAmount;
    //             $v['discountPercent']  = $discountPercent;
    //             $itemsValueApplied[]   = $v;
    //             $grandTotal           += $subtotal;
    //         }

    //         // ── Additional disc ─────────────────────────────────────
    //         $grandTotalAfterDisc  = 0;
    //         foreach ($itemsValueApplied as $v) {
    //             $grandTotalAfterDisc += ($v['price'] * $v['qty']) - ($v['discountAmount'] ?? 0);
    //         }

    //         $additionalDiscAmount = 0;
    //         if (!empty($promo->additional_disc) && $promo->additional_disc > 0 && $discountAmounts > 0) {
    //             if ($promo->additional_disc_type === 'percent') {
    //                 $additionalDiscAmount = $grandTotalAfterDisc * ($promo->additional_disc / 100);
    //             } elseif ($promo->additional_disc_type === 'nominal') {
    //                 $additionalDiscAmount = $promo->additional_disc;
    //             }
    //             $discountHeader['discount_amount'] = ($discountHeader['discount_amount'] ?? 0) + $additionalDiscAmount;
    //             if (empty($discountHeader['promo_id'])) {
    //                 $discountHeader['promo_id']        = $promo->id;
    //                 $discountHeader['promo_name']      = $promo->promo_name;
    //                 $discountHeader['discount_percent'] = $promo->additional_disc_type === 'percent' ? $promo->additional_disc : 0;
    //             }
    //         }

    //         // ── Free good ───────────────────────────────────────────
    //         $discountFree = $this->calculateFreeGoods($promo, $qtySmallestAllProduct, $itemsValue[0]['product_id']);
    //         $freeGoods    = array_merge($freeGoods, $discountFree);

    //         $resultItems[] = [
    //             'promo_id'           => $promo->id,
    //             'promo_name'         => $promo->promo_name,
    //             'items'              => $itemsValueApplied,
    //             'discount_type'      => $promo->discount_type,
    //             'discount_percent'   => $discountPercent,
    //             'discount_amount'    => $discountAmounts,
    //             'grand_total'        => $grandTotal,
    //             'discount_free'      => $discountFree,
    //             'potong_grand_total' => $promo->potong_grand_total,
    //         ];
    //     }

    //     // ── Akumulasi grand total setelah disc item ──────────────────
    //     foreach ($resultItems as $r) {
    //         foreach ($r['items'] as $ri) {
    //             $grandTotalAfterItemDisc += $ri['subtotal'];
    //         }
    //     }

    //     // ── Tambah item yang tidak kena promo apapun ─────────────────
    //     $itemNonDisc = [];
    //     foreach ($items as $item) {
    //         $productInPromo = false;
    //         foreach ($resultItems as $r) {
    //             $found = collect($r['items'])->where('product_id', $item['product_id'])->first();
    //             if ($found) {
    //                 $productInPromo = true;
    //                 break;
    //             }
    //         }
    //         if (!$productInPromo) {
    //             $grandTotalAfterItemDisc += $item['price'] * $item['qty'];
    //             $itemNonDisc[]            = $item;
    //         }
    //     }

    //     // ============================================================
    //     // LOOP 2: PROMO POTONG GRAND TOTAL (potong_grand_total == 1)
    //     // ============================================================
    //     $grandTotalRunning   = $grandTotalAfterItemDisc;
    //     $appliedKategoriDisc = [];

    //     foreach ($promoHeaders as $promo) {

    //         if ($promo->potong_grand_total != 1) continue;

    //         // ── Filter channel outlet ────────────────────────────────
    //         if ($customer_id != '') {
    //             $channelMatch    = empty($promo->channel_outlet)     || $promo->channel_outlet     == $channel_outlet;
    //             $subChannelMatch = empty($promo->sub_channel_outlet) || $promo->sub_channel_outlet == $sub_channel_outlet;
    //             if (!$channelMatch || !$subChannelMatch) continue;
    //         }

    //         // ── Cek syarat ──────────────────────────────────────────
    //         if (
    //             in_array($promo->kategori_disc, ['DISC SYARAT', 'DISC SYARAT STRATA'])
    //             && count($promo->promoSyarat) > 0
    //         ) {
    //             $qtySummaryCart = 0;
    //             foreach ($promo->promoSyarat as $syarat) {
    //                 $itemQtySmallest = 0;
    //                 $valItems = collect($items)->where('product_id', $syarat->product)->all();
    //                 foreach ($valItems as $vi) {
    //                     $qtyBaseItem      = getSmallestUnitV2($vi['product_id'], $vi['unit_id'], 1);
    //                     $itemQtySmallest += !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $vi['qty'] : 0;
    //                 }
    //                 $qtySummaryCart += $itemQtySmallest;
    //             }
    //             $qtyTargetSummary = collect($promo->promoSyarat)->max('qty');
    //             if ($qtySummaryCart < $qtyTargetSummary) continue;
    //         }

    //         // ── Match produk ────────────────────────────────────────
    //         $promoProduc      = $promo->promoProducts->pluck('product')->map('strval')->toArray();
    //         $productIdsStr    = array_map('strval', array_unique($productIds));

    //         $mixTotalPromo    = 0;
    //         $itemsHasDiscount = [];
    //         foreach ($promoProduc as $v) {
    //             foreach ($productIdsStr as $k) {
    //                 if ($k == $v) {
    //                     $mixTotalPromo++;
    //                     $itemsHasDiscount[] = $v;
    //                 }
    //             }
    //         }

    //         $mix_min_promo = $promo->min_mix;
    //         $mix_max_promo = $promo->max_mix;
    //         if (!($mixTotalPromo >= $mix_min_promo && $mixTotalPromo <= $mix_max_promo)) continue;

    //         $itemsValue = [];
    //         foreach (array_unique($itemsHasDiscount) as $h) {
    //             $valItems = collect($items)->where('product_id', $h)->all();
    //             foreach ($valItems as $vi) {
    //                 $itemsValue[] = $vi;
    //             }
    //         }

    //         // ── Subtotal mentah ─────────────────────────────────────
    //         $rawSubtotal = 0;
    //         foreach ($itemsValue as $v) {
    //             $rawSubtotal += $v['price'] * $v['qty'];
    //         }

    //         $isNominalCategory     = $promo->kategori === 'nominal';
    //         $qtySmallestAllProduct = $isNominalCategory
    //             ? $rawSubtotal
    //             : $this->calculateTotalSmallestQty($itemsValue);

    //         // ── Cek applicable ──────────────────────────────────────
    //         $totalPromoAplicable = 0;
    //         $checkedProducts     = [];
    //         foreach ($itemsValue as $v) {
    //             if (in_array($v['product_id'], $checkedProducts)) continue;
    //             $checkedProducts[] = $v['product_id'];
    //             if ($this->isPromoApplicable($promo, $qtySmallestAllProduct, $v['product_id'])) {
    //                 $totalPromoAplicable++;
    //             }
    //         }
    //         if (!($totalPromoAplicable >= $mix_min_promo && $totalPromoAplicable <= $mix_max_promo)) continue;

    //         // ── DISC SYARAT STRATA: override entry lama ─────────────
    //         $kategoriDisc = $promo->kategori_disc ?? 'DEFAULT';
    //         if (
    //             in_array($kategoriDisc, ['DISC STRATA', 'DISC SYARAT STRATA'])
    //             && isset($appliedKategoriDisc[$kategoriDisc])
    //         ) {
    //             $oldPromoId = $appliedKategoriDisc[$kategoriDisc];

    //             // Hapus dari discountHeader
    //             $discountHeader = array_values(array_filter(
    //                 $discountHeader,
    //                 fn($dh) => $dh['promo_id'] != $oldPromoId
    //             ));

    //             // Hapus dari resultItems
    //             $resultItems = array_values(array_filter(
    //                 $resultItems,
    //                 fn($r) => $r['promo_id'] != $oldPromoId
    //             ));

    //             // Reset grandTotalRunning
    //             $grandTotalRunning = $grandTotalAfterItemDisc;
    //             foreach ($discountHeader as $dh) {
    //                 $grandTotalRunning -= $dh['discount_amount'];
    //             }
    //         }

    //         // ── Hitung diskon grand total ───────────────────────────
    //         $discAmountHeader  = 0;
    //         $discPercentHeader = 0;
    //         $itemsValueApplied = [];

    //         if ($promo->discount_type === 'percent') {
    //             $discPercentHeader = $promo->discount_value;

    //             if (in_array($kategoriDisc, ['DISC STRATA', 'DISC SYARAT STRATA'])) {
    //                 // ✅ FIX: basis = subtotal item terkena dikurangi disc sebelumnya yang produknya overlap
    //                 $subtotalItemsTerkena = 0;
    //                 foreach ($itemsValue as $v) {
    //                     $subtotalItemsTerkena += $v['price'] * $v['qty'];
    //                 }

    //                 // Cast product_id ke string agar array_diff tidak salah karena type mismatch
    //                 $productIdsTerkena = array_map('strval', array_column($itemsValue, 'product_id'));

    //                 $discSudahDipotong = 0;
    //                 foreach ($discountHeader as $dh) {
    //                     $promoLama = collect($promoHeaders)->where('id', $dh['promo_id'])->first();
    //                     if (!$promoLama) continue;

    //                     $produkPromoLama = array_map('strval', $promoLama->promoProducts->pluck('product')->toArray());

    //                     // ✅ FIX: ada overlap produk saja sudah cukup untuk potong disc sebelumnya
    //                     $overlap = array_intersect($produkPromoLama, $productIdsTerkena);
    //                     if (count($overlap) > 0) {
    //                         $discSudahDipotong += $dh['discount_amount'];
    //                     }
    //                 }

    //                 $basisDisc        = $subtotalItemsTerkena - $discSudahDipotong;
    //                 $discAmountHeader = $basisDisc * ($discPercentHeader / 100);
    //             } else {
    //                 // Non-strata: potong dari grandTotalRunning semua item
    //                 $discAmountHeader = $grandTotalRunning * ($discPercentHeader / 100);
    //             }

    //             // Potong per qty
    //             if ($promo->potong_per_qty == 1) {
    //                 $promoUnitId = $promo->promoProducts[0]->unit;
    //                 $productUom  = ProductUom::where('product', $itemsValue[0]['product_id'])
    //                     ->where('unit_tujuan', $promoUnitId)
    //                     ->whereNull('deleted')
    //                     ->first();

    //                 $discAmountHeader = 0;
    //                 $totalQtyLargest  = 0;
    //                 $itemQtySmallest  = 0;

    //                 foreach ($itemsValue as $v) {
    //                     $qtyBaseItem      = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
    //                     $itemQtySmallest  = !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];
    //                 }

    //                 if ($productUom && $productUom->state == 'large') {
    //                     $productUomLarge  = ProductUom::where('product', $itemsValue[0]['product_id'])
    //                         ->where('state', 'large')
    //                         ->whereNull('deleted')
    //                         ->first();
    //                     $totalQtyLargest += $itemQtySmallest / $productUomLarge->nilai_konversi_terkecil;
    //                     $discAmountHeader = ($itemsValue[0]['price'] * $totalQtyLargest) * ($discPercentHeader / 100);
    //                 } else {
    //                     $discAmountHeader = ($itemsValue[0]['price'] * $itemQtySmallest) * ($discPercentHeader / 100);
    //                 }
    //             }
    //         }

    //         if ($promo->discount_type === 'nominal') {
    //             $qtyBaseUnit         = getSmallestUnitV2($itemsValue[0]['product_id'], $promo->unit, $promo->min_qty);
    //             $minQtyPromoSmallest = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->min_qty : 0;
    //             $multiplier          = $promo->kelipatan == 0 ? 1 : floor($qtySmallestAllProduct / $minQtyPromoSmallest);
    //             $discAmountHeader    = $promo->discount_value * $multiplier;

    //             if ($promo->potong_per_qty == 1) {
    //                 $promoUnitId     = $promo->promoProducts[0]->unit;
    //                 $productUom      = ProductUom::where('product', $itemsValue[0]['product_id'])
    //                     ->where('unit_tujuan', $promoUnitId)
    //                     ->whereNull('deleted')
    //                     ->first();

    //                 $totalQtySmallest = 0;
    //                 $totalQtyLargest  = 0;
    //                 foreach ($itemsValue as $v) {
    //                     $qtyBaseItem       = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
    //                     $totalQtySmallest += !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];
    //                 }

    //                 if ($productUom && $productUom->state == 'large') {
    //                     $productUomLarge  = ProductUom::where('product', $itemsValue[0]['product_id'])
    //                         ->where('state', 'large')
    //                         ->whereNull('deleted')
    //                         ->first();
    //                     $totalQtyLargest += $totalQtySmallest / $productUomLarge->nilai_konversi_terkecil;
    //                     $discAmountHeader  = $promo->discount_value * $totalQtyLargest;
    //                 } else {
    //                     $discAmountHeader = $promo->discount_value * $totalQtySmallest;
    //                 }
    //             }
    //         }

    //         // ── Additional disc ─────────────────────────────────────
    //         $grandTotalAfterMainDisc = $grandTotalRunning - $discAmountHeader;
    //         if (!empty($promo->additional_disc) && $promo->additional_disc > 0) {
    //             $additionalDiscAmount = 0;
    //             if ($promo->additional_disc_type === 'percent') {
    //                 $additionalDiscAmount = $grandTotalAfterMainDisc * ($promo->additional_disc / 100);
    //             } elseif ($promo->additional_disc_type === 'nominal') {
    //                 $additionalDiscAmount = $promo->additional_disc;
    //             }
    //             $discAmountHeader += $additionalDiscAmount;
    //         }

    //         $grandTotalRunning -= $discAmountHeader;

    //         // ── Free good ───────────────────────────────────────────
    //         $discountFree = $this->calculateFreeGoods($promo, $qtySmallestAllProduct, $itemsValue[0]['product_id']);
    //         $freeGoods    = array_merge($freeGoods, $discountFree);

    //         // ── Susun items applied ─────────────────────────────────
    //         if ($discAmountHeader > 0) {
    //             foreach ($itemsValue as $key => $value) {
    //                 $itemsValueApplied[$key] = $value;
    //             }
    //         }

    //         $discountHeader[] = [
    //             'discount_percent'   => $discPercentHeader,
    //             'discount_amount'    => $discAmountHeader,
    //             'grand_total_before' => $grandTotalRunning + $discAmountHeader,
    //             'grand_total_after'  => $grandTotalRunning,
    //             'promo_id'           => $promo->id,
    //             'promo_name'         => $promo->promo_name,
    //             'discount_free'      => $discountFree,
    //         ];

    //         $resultItems[] = [
    //             'promo_id'           => $promo->id,
    //             'promo_name'         => $promo->promo_name,
    //             'items'              => $itemsValueApplied,
    //             'discount_type'      => $promo->discount_type,
    //             'discount_percent'   => $discPercentHeader,
    //             'discount_amount'    => $discAmountHeader,
    //             'grand_total'        => $grandTotal,
    //             'discount_free'      => $discountFree,
    //             'potong_grand_total' => $promo->potong_grand_total,
    //         ];

    //         // ✅ Set SETELAH entry ditambahkan
    //         $appliedKategoriDisc[$kategoriDisc] = $promo->id;
    //     }

    //     return [
    //         'discount_header' => $discountHeader,
    //         'result_items'    => $resultItems,
    //         'free_goods'      => $freeGoods,
    //     ];
    // }

    /**
     * Hitung grand total setelah diskon per item, TANPA double count.
     * Dihitung per baris $items: (harga x qty) - total diskon dari semua promo per item
     * yang mengenai baris tersebut.
     */
    private function calcGrandTotalAfterItemDisc($items, $resultItems)
    {
        $total = 0;
        foreach ($items as $item) {
            $price = $item['price'];
            $disc  = 0;

            foreach ($resultItems as $r) {
                // hanya promo per item (bukan potong grand total)
                if (($r['potong_grand_total'] ?? 0) == 1) continue;

                foreach ($r['items'] as $ri) {
                    if ($ri['product_id'] == $item['product_id'] && $ri['unit_id'] == $item['unit_id']) {
                        $disc += $ri['discountAmount'] ?? 0;
                        if ($r['discount_type'] == 'price') {
                            $price = $ri['price'];
                        }
                    }
                }
            }

            $total += ($price * $item['qty']) - $disc;
        }
        return $total;
    }

    public function calculatePromoV2($items = [], $promoAll = [], $productIds = [], $customer_id = '')
    {
        $resultItems   = [];
        $freeGoods     = [];
        $grandTotal    = 0;

        $customers          = [];
        $channel_outlet     = '';
        $sub_channel_outlet = '';
        if ($customer_id != '') {
            $customers          = Customer::where('id', $customer_id)->first();
            $channel_outlet     = $customers->channel_outlet;
            $sub_channel_outlet = $customers->sub_channel_outlet;
        }

        $promoHeaders    = $promoAll['promo_header'];
        $discountHeader  = [];

        $grandTotalAfterItemDisc = 0;

        // ============================================================
        // Tracking untuk DISC SYARAT STRATA di loop per item
        // ============================================================
        $appliedKategoriDiscItem = [];

        // ============================================================
        // LOOP 1: PROMO PER ITEM (potong_grand_total != 1)
        // ============================================================
        foreach ($promoHeaders as $promo) {

            if ($promo->potong_grand_total != 0) continue;

            // ── Filter channel outlet ────────────────────────────────
            if ($customer_id != '') {
                $channelMatch    = empty($promo->channel_outlet)     || $promo->channel_outlet     == $channel_outlet;
                $subChannelMatch = empty($promo->sub_channel_outlet) || $promo->sub_channel_outlet == $sub_channel_outlet;
                if (!$channelMatch || !$subChannelMatch) continue;
            }

            // ── Cek syarat ──────────────────────────────────────────
            if (
                in_array($promo->kategori_disc, ['DISC SYARAT', 'DISC SYARAT STRATA'])
                && count($promo->promoSyarat) > 0
            ) {
                $qtySummaryCart = 0;
                foreach ($promo->promoSyarat as $syarat) {
                    $itemQtySmallest = 0;
                    $valItems = collect($items)->where('product_id', $syarat->product)->all();
                    foreach ($valItems as $vi) {
                        $qtyBaseItem      = getSmallestUnitV2($vi['product_id'], $vi['unit_id'], 1);
                        $itemQtySmallest += !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $vi['qty'] : 0;
                    }
                    $qtySummaryCart += $itemQtySmallest;
                }
                $qtyTargetSummary = collect($promo->promoSyarat)->max('qty');
                if ($qtySummaryCart < $qtyTargetSummary) continue;
            }

            // ── Match produk ────────────────────────────────────────
            $promoProduc      = $promo->promoProducts->pluck('product')->map('strval')->toArray();
            $productIdsStr    = array_map('strval', array_unique($productIds));

            $mixTotalPromo    = 0;
            $itemsHasDiscount = [];
            foreach ($promoProduc as $v) {
                foreach ($productIdsStr as $k) {
                    if ($k == $v) {
                        $mixTotalPromo++;
                        $itemsHasDiscount[] = $v;
                    }
                }
            }

            $mix_min_promo = $promo->min_mix;
            $mix_max_promo = $promo->max_mix;
            if (!($mixTotalPromo >= $mix_min_promo && $mixTotalPromo <= $mix_max_promo)) continue;

            $itemsValue = [];
            foreach (array_unique($itemsHasDiscount) as $h) {
                $valItems = collect($items)->where('product_id', $h)->all();
                foreach ($valItems as $vi) {
                    $itemsValue[] = $vi;
                }
            }

            // ── Subtotal mentah ─────────────────────────────────────
            $rawSubtotal = 0;
            foreach ($itemsValue as $v) {
                $rawSubtotal += $v['price'] * $v['qty'];
            }

            $isNominalCategory     = $promo->kategori === 'nominal';
            $qtySmallestAllProduct = $isNominalCategory
                ? $rawSubtotal
                : $this->calculateTotalSmallestQty($itemsValue);

            // ── Cek applicable ──────────────────────────────────────
            $totalPromoAplicable = 0;
            $checkedProducts     = [];
            foreach ($itemsValue as $v) {
                if (in_array($v['product_id'], $checkedProducts)) continue;
                $checkedProducts[] = $v['product_id'];
                if ($this->isPromoApplicable($promo, $qtySmallestAllProduct, $v['product_id'])) {
                    $totalPromoAplicable++;
                }
            }
            if (!($totalPromoAplicable >= $mix_min_promo && $totalPromoAplicable <= $mix_max_promo)) continue;

            // ── DISC SYARAT STRATA: override entry lama ─────────────
            // (FIX: tidak perlu recalculate grandTotalAfterItemDisc di sini,
            //  karena dihitung ulang via helper setelah Loop 1)
            $kategoriDiscItem = $promo->kategori_disc ?? 'DEFAULT';
            if ($kategoriDiscItem === 'DISC SYARAT STRATA') {
                if (isset($appliedKategoriDiscItem[$kategoriDiscItem])) {
                    $resultItems = array_values(array_filter(
                        $resultItems,
                        fn($r) => $r['promo_id'] != $appliedKategoriDiscItem[$kategoriDiscItem]
                    ));
                }
                $appliedKategoriDiscItem[$kategoriDiscItem] = $promo->id;
            }

            // ── Hitung diskon per item ──────────────────────────────
            $discountPercent  = 0;
            $discountAmounts  = 0;
            $grandTotal       = 0;
            $itemsValueApplied = [];

            foreach ($itemsValue as $v) {
                $discountAmount = 0;

                if ($promo->discount_type === 'percent') {
                    $discountPercent = $promo->discount_value;
                    $discountAmount  = ($v['price'] * $v['qty']) * ($discountPercent / 100);

                    if ($promo->potong_per_qty == 1) {
                        $promoUnitId = $promo->promoProducts[0]->unit;
                        $productUom  = ProductUom::where('product', $v['product_id'])
                            ->where('unit_tujuan', $promoUnitId)
                            ->whereNull('deleted')
                            ->first();

                        $qtyBaseItem     = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
                        $itemQtySmallest = !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];
                        $totalQtyLargest = 0;

                        if ($productUom && $productUom->state == 'large') {
                            $productUomLarge  = ProductUom::where('product', $v['product_id'])
                                ->where('state', 'large')
                                ->whereNull('deleted')
                                ->first();
                            $totalQtyLargest += $itemQtySmallest / $productUomLarge->nilai_konversi_terkecil;
                            $discountAmount   = ($v['price'] * $totalQtyLargest) * ($discountPercent / 100);
                        } else {
                            $discountAmount = ($v['price'] * $itemQtySmallest) * ($discountPercent / 100);
                        }
                    }
                    $discountAmounts += $discountAmount;
                }

                if ($promo->discount_type === 'nominal') {
                    // $qtyBaseUnit          = getSmallestUnitV2($v['product_id'], $promo->unit, $promo->min_qty);
                    // $minQtyPromoSmallest  = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->min_qty : 0;
                    // $multiplier           = $promo->kelipatan == 0 ? 1 : floor($qtySmallestAllProduct / $minQtyPromoSmallest);
                    $qtyBaseUnit          = getSmallestUnitV2($v['product_id'], $promo->unit, $promo->min_qty);
                    $minQtyPromoSmallest  = !empty($qtyBaseUnit)
                        ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->min_qty
                        : $promo->min_qty; // fallback
                    $multiplier           = ($promo->kelipatan == 0 || $minQtyPromoSmallest <= 0)
                        ? 1
                        : floor($qtySmallestAllProduct / $minQtyPromoSmallest);
                    $discountAmount       = $promo->discount_value * $multiplier;

                    if ($promo->potong_per_qty == 1) {
                        $promoUnitId = $promo->promoProducts[0]->unit;
                        $productUom  = ProductUom::where('product', $v['product_id'])
                            ->where('unit_tujuan', $promoUnitId)
                            ->whereNull('deleted')
                            ->first();

                        $qtyBaseItem     = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
                        $itemQtySmallest = !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];
                        $totalQtyLargest = 0;

                        if ($productUom && $productUom->state == 'large') {
                            $productUomLarge  = ProductUom::where('product', $v['product_id'])
                                ->where('state', 'large')
                                ->whereNull('deleted')
                                ->first();
                            $totalQtyLargest += $itemQtySmallest / $productUomLarge->nilai_konversi_terkecil;
                            $discountAmount   = $promo->discount_value * $totalQtyLargest;
                        } else {
                            $discountAmount = $promo->discount_value * $itemQtySmallest;
                        }
                    }
                    $discountAmounts += $discountAmount;
                }

                if ($promo->discount_type == 'price') {
                    $allPrice = getHargaSemuaUnit($v['product_id'], $promo->discount_value, $promo->unit);
                    foreach ($allPrice as $p) {
                        if ($v['unit_id'] == $p['unit_id']) {
                            $v['price'] = $p['harga'];
                            break;
                        }
                    }
                }

                $subtotal              = ($v['price'] * $v['qty']) - $discountAmount;
                $v['subtotal']         = $subtotal;
                $v['discountAmount']   = $discountAmount;
                $v['discountPercent']  = $discountPercent;
                $itemsValueApplied[]   = $v;
                $grandTotal           += $subtotal;
            }

            // ── Additional disc ─────────────────────────────────────
            $grandTotalAfterDisc  = 0;
            foreach ($itemsValueApplied as $v) {
                $grandTotalAfterDisc += ($v['price'] * $v['qty']) - ($v['discountAmount'] ?? 0);
            }

            $additionalDiscAmount = 0;
            if (!empty($promo->additional_disc) && $promo->additional_disc > 0 && $discountAmounts > 0) {
                if ($promo->additional_disc_type === 'percent') {
                    $additionalDiscAmount = $grandTotalAfterDisc * ($promo->additional_disc / 100);
                } elseif ($promo->additional_disc_type === 'nominal') {
                    $additionalDiscAmount = $promo->additional_disc;
                }
                $discountHeader['discount_amount'] = ($discountHeader['discount_amount'] ?? 0) + $additionalDiscAmount;
                if (empty($discountHeader['promo_id'])) {
                    $discountHeader['promo_id']        = $promo->id;
                    $discountHeader['promo_name']      = $promo->promo_name;
                    $discountHeader['discount_percent'] = $promo->additional_disc_type === 'percent' ? $promo->additional_disc : 0;
                }
            }

            // ── Free good ───────────────────────────────────────────
            $discountFree = $this->calculateFreeGoods($promo, $qtySmallestAllProduct, $itemsValue[0]['product_id']);
            $freeGoods    = array_merge($freeGoods, $discountFree);

            $resultItems[] = [
                'promo_id'           => $promo->id,
                'promo_name'         => $promo->promo_name,
                'items'              => $itemsValueApplied,
                'discount_type'      => $promo->discount_type,
                'discount_percent'   => $discountPercent,
                'discount_amount'    => $discountAmounts,
                'grand_total'        => $grandTotal,
                'discount_free'      => $discountFree,
                'potong_grand_total' => $promo->potong_grand_total,
            ];
        }

        // ── FIX: grand total setelah disc item, dihitung per baris item ──
        // (menggantikan blok "Akumulasi" + "Tambah item yang tidak kena promo"
        //  yang menyebabkan double count)
        $grandTotalAfterItemDisc = $this->calcGrandTotalAfterItemDisc($items, $resultItems);

        // ============================================================
        // LOOP 2: PROMO POTONG GRAND TOTAL (potong_grand_total == 1)
        // ============================================================
        $grandTotalRunning   = $grandTotalAfterItemDisc;
        $appliedKategoriDisc = [];

        foreach ($promoHeaders as $promo) {

            if ($promo->potong_grand_total != 1) continue;

            // ── Filter channel outlet ────────────────────────────────
            if ($customer_id != '') {
                $channelMatch    = empty($promo->channel_outlet)     || $promo->channel_outlet     == $channel_outlet;
                $subChannelMatch = empty($promo->sub_channel_outlet) || $promo->sub_channel_outlet == $sub_channel_outlet;
                if (!$channelMatch || !$subChannelMatch) continue;
            }

            // ── Cek syarat ──────────────────────────────────────────
            if (
                in_array($promo->kategori_disc, ['DISC SYARAT', 'DISC SYARAT STRATA'])
                && count($promo->promoSyarat) > 0
            ) {
                $qtySummaryCart = 0;
                foreach ($promo->promoSyarat as $syarat) {
                    $itemQtySmallest = 0;
                    $valItems = collect($items)->where('product_id', $syarat->product)->all();
                    foreach ($valItems as $vi) {
                        $qtyBaseItem      = getSmallestUnitV2($vi['product_id'], $vi['unit_id'], 1);
                        $itemQtySmallest += !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $vi['qty'] : 0;
                    }
                    $qtySummaryCart += $itemQtySmallest;
                }
                $qtyTargetSummary = collect($promo->promoSyarat)->max('qty');
                if ($qtySummaryCart < $qtyTargetSummary) continue;
            }

            // ── Match produk ────────────────────────────────────────
            $promoProduc      = $promo->promoProducts->pluck('product')->map('strval')->toArray();
            $productIdsStr    = array_map('strval', array_unique($productIds));

            $mixTotalPromo    = 0;
            $itemsHasDiscount = [];
            foreach ($promoProduc as $v) {
                foreach ($productIdsStr as $k) {
                    if ($k == $v) {
                        $mixTotalPromo++;
                        $itemsHasDiscount[] = $v;
                    }
                }
            }

            $mix_min_promo = $promo->min_mix;
            $mix_max_promo = $promo->max_mix;
            if (!($mixTotalPromo >= $mix_min_promo && $mixTotalPromo <= $mix_max_promo)) continue;

            $itemsValue = [];
            foreach (array_unique($itemsHasDiscount) as $h) {
                $valItems = collect($items)->where('product_id', $h)->all();
                foreach ($valItems as $vi) {
                    $itemsValue[] = $vi;
                }
            }

            // ── Subtotal mentah ─────────────────────────────────────
            $rawSubtotal = 0;
            foreach ($itemsValue as $v) {
                $rawSubtotal += $v['price'] * $v['qty'];
            }

            $isNominalCategory     = $promo->kategori === 'nominal';
            $qtySmallestAllProduct = $isNominalCategory
                ? $rawSubtotal
                : $this->calculateTotalSmallestQty($itemsValue);

            // ── Cek applicable ──────────────────────────────────────
            $totalPromoAplicable = 0;
            $checkedProducts     = [];
            foreach ($itemsValue as $v) {
                if (in_array($v['product_id'], $checkedProducts)) continue;
                $checkedProducts[] = $v['product_id'];
                if ($this->isPromoApplicable($promo, $qtySmallestAllProduct, $v['product_id'])) {
                    $totalPromoAplicable++;
                }
            }
            if (!($totalPromoAplicable >= $mix_min_promo && $totalPromoAplicable <= $mix_max_promo)) continue;

            // ── DISC SYARAT STRATA: override entry lama ─────────────
            $kategoriDisc = $promo->kategori_disc ?? 'DEFAULT';
            if (
                in_array($kategoriDisc, ['DISC STRATA', 'DISC SYARAT STRATA'])
                && isset($appliedKategoriDisc[$kategoriDisc])
            ) {
                $oldPromoId = $appliedKategoriDisc[$kategoriDisc];

                // Hapus dari discountHeader
                $discountHeader = array_values(array_filter(
                    $discountHeader,
                    fn($dh) => $dh['promo_id'] != $oldPromoId
                ));

                // Hapus dari resultItems
                $resultItems = array_values(array_filter(
                    $resultItems,
                    fn($r) => $r['promo_id'] != $oldPromoId
                ));

                // Reset grandTotalRunning
                $grandTotalRunning = $grandTotalAfterItemDisc;
                foreach ($discountHeader as $dh) {
                    $grandTotalRunning -= $dh['discount_amount'];
                }
            }

            // ── Hitung diskon grand total ───────────────────────────
            $discAmountHeader  = 0;
            $discPercentHeader = 0;
            $itemsValueApplied = [];

            if ($promo->discount_type === 'percent') {
                $discPercentHeader = $promo->discount_value;

                if (in_array($kategoriDisc, ['DISC STRATA', 'DISC SYARAT STRATA'])) {
                    // basis = subtotal item terkena dikurangi disc sebelumnya yang produknya overlap
                    $subtotalItemsTerkena = 0;
                    foreach ($itemsValue as $v) {
                        $subtotalItemsTerkena += $v['price'] * $v['qty'];
                    }

                    // Cast product_id ke string agar array_diff tidak salah karena type mismatch
                    $productIdsTerkena = array_map('strval', array_column($itemsValue, 'product_id'));

                    $discSudahDipotong = 0;
                    foreach ($discountHeader as $dh) {
                        $promoLama = collect($promoHeaders)->where('id', $dh['promo_id'])->first();
                        if (!$promoLama) continue;

                        $produkPromoLama = array_map('strval', $promoLama->promoProducts->pluck('product')->toArray());

                        // ada overlap produk saja sudah cukup untuk potong disc sebelumnya
                        $overlap = array_intersect($produkPromoLama, $productIdsTerkena);
                        if (count($overlap) > 0) {
                            $discSudahDipotong += $dh['discount_amount'];
                        }
                    }

                    $basisDisc        = $subtotalItemsTerkena - $discSudahDipotong;
                    $discAmountHeader = $basisDisc * ($discPercentHeader / 100);
                } else {
                    // Non-strata: potong dari grandTotalRunning semua item
                    $discAmountHeader = $grandTotalRunning * ($discPercentHeader / 100);
                }

                // Potong per qty
                if ($promo->potong_per_qty == 1) {
                    $promoUnitId = $promo->promoProducts[0]->unit;
                    $productUom  = ProductUom::where('product', $itemsValue[0]['product_id'])
                        ->where('unit_tujuan', $promoUnitId)
                        ->whereNull('deleted')
                        ->first();

                    $discAmountHeader = 0;
                    $totalQtyLargest  = 0;
                    $itemQtySmallest  = 0;

                    foreach ($itemsValue as $v) {
                        $qtyBaseItem      = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
                        $itemQtySmallest  = !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];
                    }

                    if ($productUom && $productUom->state == 'large') {
                        $productUomLarge  = ProductUom::where('product', $itemsValue[0]['product_id'])
                            ->where('state', 'large')
                            ->whereNull('deleted')
                            ->first();
                        $totalQtyLargest += $itemQtySmallest / $productUomLarge->nilai_konversi_terkecil;
                        $discAmountHeader = ($itemsValue[0]['price'] * $totalQtyLargest) * ($discPercentHeader / 100);
                    } else {
                        $discAmountHeader = ($itemsValue[0]['price'] * $itemQtySmallest) * ($discPercentHeader / 100);
                    }
                }
            }

            if ($promo->discount_type === 'nominal') {
                // $qtyBaseUnit         = getSmallestUnitV2($itemsValue[0]['product_id'], $promo->unit, $promo->min_qty);
                // $minQtyPromoSmallest = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->min_qty : 0;
                // $multiplier          = $promo->kelipatan == 0 ? 1 : floor($qtySmallestAllProduct / $minQtyPromoSmallest);
                $qtyBaseUnit         = getSmallestUnitV2($itemsValue[0]['product_id'], $promo->unit, $promo->min_qty);
                $minQtyPromoSmallest = !empty($qtyBaseUnit)
                    ? $qtyBaseUnit->nilai_konversi_terkecil * $promo->min_qty
                    : $promo->min_qty; // fallback
                $multiplier          = ($promo->kelipatan == 0 || $minQtyPromoSmallest <= 0)
                    ? 1
                    : floor($qtySmallestAllProduct / $minQtyPromoSmallest);
                $discAmountHeader    = $promo->discount_value * $multiplier;

                if ($promo->potong_per_qty == 1) {
                    $promoUnitId     = $promo->promoProducts[0]->unit;
                    $productUom      = ProductUom::where('product', $itemsValue[0]['product_id'])
                        ->where('unit_tujuan', $promoUnitId)
                        ->whereNull('deleted')
                        ->first();

                    $totalQtySmallest = 0;
                    $totalQtyLargest  = 0;
                    foreach ($itemsValue as $v) {
                        $qtyBaseItem       = getSmallestUnitV2($v['product_id'], $v['unit_id'], 1);
                        $totalQtySmallest += !empty($qtyBaseItem) ? $qtyBaseItem->nilai_konversi_terkecil * $v['qty'] : $v['qty'];
                    }

                    if ($productUom && $productUom->state == 'large') {
                        $productUomLarge  = ProductUom::where('product', $itemsValue[0]['product_id'])
                            ->where('state', 'large')
                            ->whereNull('deleted')
                            ->first();
                        $totalQtyLargest += $totalQtySmallest / $productUomLarge->nilai_konversi_terkecil;
                        $discAmountHeader  = $promo->discount_value * $totalQtyLargest;
                    } else {
                        $discAmountHeader = $promo->discount_value * $totalQtySmallest;
                    }
                }
            }

            // ── Additional disc ─────────────────────────────────────
            $grandTotalAfterMainDisc = $grandTotalRunning - $discAmountHeader;
            if (!empty($promo->additional_disc) && $promo->additional_disc > 0) {
                $additionalDiscAmount = 0;
                if ($promo->additional_disc_type === 'percent') {
                    $additionalDiscAmount = $grandTotalAfterMainDisc * ($promo->additional_disc / 100);
                } elseif ($promo->additional_disc_type === 'nominal') {
                    $additionalDiscAmount = $promo->additional_disc;
                }
                $discAmountHeader += $additionalDiscAmount;
            }

            $grandTotalRunning -= $discAmountHeader;

            // ── Free good ───────────────────────────────────────────
            $discountFree = $this->calculateFreeGoods($promo, $qtySmallestAllProduct, $itemsValue[0]['product_id']);
            $freeGoods    = array_merge($freeGoods, $discountFree);

            // ── Susun items applied ─────────────────────────────────
            if ($discAmountHeader > 0) {
                foreach ($itemsValue as $key => $value) {
                    $itemsValueApplied[$key] = $value;
                }
            }

            $discountHeader[] = [
                'discount_percent'   => $discPercentHeader,
                'discount_amount'    => $discAmountHeader,
                'grand_total_before' => $grandTotalRunning + $discAmountHeader,
                'grand_total_after'  => $grandTotalRunning,
                'promo_id'           => $promo->id,
                'promo_name'         => $promo->promo_name,
                'discount_free'      => $discountFree,
            ];

            $resultItems[] = [
                'promo_id'           => $promo->id,
                'promo_name'         => $promo->promo_name,
                'items'              => $itemsValueApplied,
                'discount_type'      => $promo->discount_type,
                'discount_percent'   => $discPercentHeader,
                'discount_amount'    => $discAmountHeader,
                'grand_total'        => $grandTotal,
                'discount_free'      => $discountFree,
                'potong_grand_total' => $promo->potong_grand_total,
            ];

            // Set SETELAH entry ditambahkan
            $appliedKategoriDisc[$kategoriDisc] = $promo->id;
        }

        return [
            'discount_header' => $discountHeader,
            'result_items'    => $resultItems,
            'free_goods'      => $freeGoods,
        ];
    }

    public function showDiscountFreeProduct(Request $request)
    {
        $data = $request->all();
        $data['message'] = '';
        try {
            $data['disc'] = $this->getProductFreeGood($data);
        } catch (\Throwable $th) {
            $data['message'] = $th->getMessage();
        }

        // echo '<pre>';
        // print_r($data);die;

        return view('web.product.datainfoprogramfreegood', $data);
    }

    public function showQtySmallestProduct(Request $request)
    {
        $data = $request->all();
        $data['message'] = '';
        $data['data_uom'] = [];
        try {
            $data_uom = ProductUom::whereNull('product_uom.deleted')->where('product_uom.product', $data['produk_id'])
                ->select(['product_uom.*', 'p.name as product_name', 'p.code'])
                ->join('product as p', 'p.id', 'product_uom.product')
                ->orderBy('product_uom.level')->get();
            $units = collect($data_uom)->pluck('unit_tujuan')->unique()->values()->all();
            $unit = Unit::whereNull('deleted')
                ->whereIn('id', $units)
                ->get();

            $data_result = [];
            foreach ($data_uom as $key => $value) {
                $conversion = getSmallestUnit($value->product, $value->unit_tujuan, 1);
                $unit_name = collect($unit)->where('id', $value->unit_tujuan)->first();
                $conversion['unit'] = $value->unit_tujuan;
                $conversion['unit_name'] = $unit_name->name;
                $conversion['product'] = $value->product;
                $conversion['product_name'] = $value->product_name;
                $conversion['code'] = $value->code;
                $data_result[] = $conversion;
            }

            $data['data_uom'] = $data_result;
        } catch (\Throwable $th) {
            $data['message'] = $th->getMessage();
        }

        // echo '<pre>';
        // print_r($data);die;

        return view('web.product.datauom', $data);
    }

    public function getDiscount(Request $request)
    {
        $discount = ProductDisc::valid(
            $request->product_id,
            $request->unit_id,
            $request->customer_id,
            $request->customer_category_id,
            $request->qty
        )->first();

        return response()->json([
            'found' => $discount ? true : false,
            'data' => $discount,
        ]);
    }

    public function getProductFreeGood($params)
    {
        $data = $params;
        $product_id = $data['produk_id'];
        // $unit_id = $data['unit'];
        // $customer_id = $data['customer'];
        // $customerdb = Customer::find($customer_id);
        // $customer_category_id = $customerdb->customer_category;

        $datadb = ProductFreeGood::where('product_free_good.product', $product_id)
            // ->where('unit', $unit_id)
            // ->where(function ($q) use ($customer_id) {
            //     $q->where('customer', $customer_id)->orWhereNull('customer');
            // })
            // ->where(function ($q) use ($customer_category_id) {
            //     $q->where('customer_category', $customer_category_id)->orWhereNull('customer_category');
            // })
            ->select([
                'product_free_good.*',
                'p.name as product_name',
                'fp.name as free_product_name',
                'u.name as unit_name',
                'fu.name as free_unit_name',
                'c.nama_customer',
                'cc.category',
                'p.code',
                'fp.code as free_code',
            ])
            ->join('product as p', 'p.id', 'product_free_good.product')
            ->join('product as fp', 'fp.id', 'product_free_good.free_product')
            ->join('unit as u', 'u.id', 'product_free_good.unit')
            ->join('unit as fu', 'fu.id', 'product_free_good.free_unit')
            ->leftJoin('customer as c', 'c.id', 'product_free_good.customer')
            ->leftJoin('customer_category as cc', 'cc.id', 'product_free_good.customer_category')
            ->where('product_free_good.status_aktif', 1)
            ->whereDate('product_free_good.date_start', '<=', now())
            ->where(function ($q) {
                $q->whereDate('product_free_good.date_end', '>=', now())->orWhereNull('date_end');
            })
            // ->where('min_qty', '<=', $qty)
            // ->where(function ($q) use ($qty) {
            //     $q->where('max_qty', '>=', $qty)->orWhereNull('max_qty');
            // })
            ->get();

        return $datadb;
    }

    public function getProductPrice($product_id, $unit_id, $customer_id, $qty)
    {
        return ProductUomPrice::where('product', $product_id)
            ->where('unit', $unit_id)
            ->where(function ($q) use ($customer_id) {
                $q->where('customer', $customer_id)->orWhereNull('customer');
            })
            ->where(function ($q) use ($qty) {
                $q->where('min_qty', '<=', $qty)
                    ->where(function ($q2) use ($qty) {
                        $q2->where('max_qty', '>=', $qty)->orWhereNull('max_qty');
                    });
            })
            ->whereDate('date_start', '<=', now())
            ->orderByDesc('min_qty')
            ->first();
    }

    public function getDataDiscProduct($params)
    {
        $data = $params;
        $product_id = $data['produk_id'];
        // $unit_id = $data['unit'];
        // $customer_id = $data['customer'];
        // $customerdb = Customer::find($customer_id);
        // $customer_category_id = empty($customer_db) ? 0 : $customerdb->customer_category;

        $datadb = ProductDisc::where('product_discount.product', $product_id)
            // ->where(function ($q) use ($customer_id) {
            //     $q->where('customer', $customer_id)->orWhereNull('customer');
            // })
            // ->where(function ($q) use ($customer_category_id) {
            //     $q->where('customer_category', $customer_category_id)->orWhereNull('customer_category');
            // })
            ->select([
                'product_discount.*',
                'u.name as unit_name',
                'c.nama_customer',
                'cc.category',
                'p.name as product_name',
                'p.code',
            ])
            ->join('product as p', 'p.id', 'product_discount.product')
            ->join('unit as u', 'u.id', 'product_discount.unit')
            ->leftJoin('customer as c', 'c.id', 'product_discount.customer')
            ->leftJoin('customer_category as cc', 'cc.id', 'product_discount.customer_category')
            ->where('product_discount.status_aktif', 1)
            ->whereDate('product_discount.date_start', '<=', now())
            ->where(function ($q) {
                $q->whereDate('product_discount.date_end', '>=', now())->orWhereNull('date_end');
            })
            // ->where('min_qty', '<=', $qty)
            // ->where(function ($q) use ($qty) {
            //     $q->where('max_qty', '>=', $qty)->orWhereNull('max_qty');
            // })
            ->get();

        return $datadb;
    }

    public function getDataProduct(Request $request)
    {
        $data = $request->all();
        DB::enableQueryLog();
        $companyId = session('id_company');
        $isSuperAdmin = strtolower((string) session('akses')) === 'superadmin'
            || strtolower((string) session('username')) === 'administrator';

        $data = [
            'data' => [],
            'recordsTotal' => 0,
            'recordsFiltered' => 0,
            'draw' => $_POST['draw'] ?? 1,
        ];

        // --- Base Query ---
        $datadb = DB::table('product as m')
            ->select([
                'm.*',
                'pt.type',
                'u.name as unit_name',
                'uo.name as unit_tujuan_name',
                'uo.id as unit_tujuan_id',
                'pu.id as id_uom',

                // kolom harga dari tabel product_uom_price
                'pup.price as harga',
                'pup.min_qty',
                'pup.max_qty',
                'pup.date_start',
                'pup.date_end',
                'pup.customer_name',
                'pup.id as price_id',
                'v.nama_vendor',
                'tx.rate as tax_rate'
            ])
            ->join('product_type as pt', 'pt.id', '=', 'm.product_type')
            ->join('product_uom as pu', function ($q) {
                return $q->on('pu.product', '=', 'm.id')
                    ->where('pu.state', 'large');
            })
            ->join('unit as uo', 'uo.id', '=', 'pu.unit_tujuan')
            ->join('unit as u', 'u.id', '=', 'm.unit')
            ->leftJoin('tax as tx', 'tx.id', 'm.tax_sale')
            ->leftJoin('vendor as v', 'v.id', '=', 'm.vendor')
            ->leftJoin('product_uom_price as pup', function ($join) {
                $join->on('pup.product', '=', 'm.id')
                    ->on('pup.unit', '=', 'pu.unit_tujuan')
                    ->whereNull('pup.deleted')
                    ->where(function ($query) {
                        $query->whereNull('pup.date_end')
                            ->orWhere('pup.date_end', '>=', now());
                    })
                    ->where('pup.date_start', '<=', now())
                    ->where('pup.channel', 'RETAIL UMUM');
            })
            // ->where('m.id', 573)
            ->whereNull('m.deleted')
            ->when(!$isSuperAdmin && $companyId !== null && $companyId !== '', fn($q) => $q->where('m.company_id', $companyId));

        // if (isset($data['customer'])) {
        //     if ($data['customer'] != '') {
        //         $datadb->where('pup.customer', $data['customer']);
        //     }
        // }

        if (isset($request->principal)) {
            if ($request->principal != '') {
                $datadb->where('m.vendor', $request->principal);
            }
        }

        // echo '<pre>';
        // print_r($data);die;
        // --- Total tanpa filter ---
        $data['recordsTotal'] = $datadb->count();

        // --- Pencarian ---
        if (!empty($_POST['search']['value'])) {
            $keyword = $_POST['search']['value'];
            $datadb->where(function ($query) use ($keyword) {
                $query->where('m.name', 'like', "%{$keyword}%")
                    ->orWhere('m.remarks', 'like', "%{$keyword}%")
                    ->orWhere('m.model_number', 'like', "%{$keyword}%")
                    ->orWhere('m.code', 'like', "%{$keyword}%")
                    ->orWhere('pt.type', 'like', "%{$keyword}%")
                    ->orWhere('uo.name', 'like', "%{$keyword}%")
                    ->orWhere('v.nama_vendor', 'like', "%{$keyword}%")
                    ->orWhere('pup.customer_name', 'like', "%{$keyword}%");
            });
        }

        // --- Urutan (Sorting) ---
        if (!empty($_POST['order'][0]['dir'])) {
            $dir = $_POST['order'][0]['dir'];
            $datadb->orderBy('m.id', $dir);
        } else {
            $datadb->orderBy('m.id', 'desc');
        }

        // --- Filtered Count ---
        $data['recordsFiltered'] = $datadb->count();

        // --- Pagination ---
        if (isset($_POST['length']) && $_POST['length'] != -1) {
            $datadb->limit($_POST['length']);
        }
        if (isset($_POST['start'])) {
            $datadb->offset($_POST['start']);
        }

        // --- Eksekusi ---
        $data['data'] = $datadb->get();

        // --- Debug Query (opsional) ---
        $query = DB::getQueryLog();
        // dd($query);

        return response()->json($data);
    }

    public function getAverageTransaction(Request $request)
    {
        $data = $request->all();
        $month = date('m');
        $year = date('Y');
        $customerId = $data['customer_id'] ?? null;

        $query = DB::table('sales_order_headers as soh')
            ->select(
                'soh.customer_id',
                'c.nama_customer',
                'c.npwp',
                'c.no_ktp',
                DB::raw('COUNT(soh.id) as total_transaksi'),
                DB::raw('SUM(soh.total_amount) as total_nilai'),
                DB::raw('AVG(soh.total_amount) as avg_transaksi')
            )
            ->join('customer as c', 'c.id', 'soh.customer_id')
            ->whereMonth('soh.so_date', $month)
            ->whereYear('soh.so_date', $year)
            ->whereNull('soh.deleted')
            ->groupBy('soh.customer_id', 'c.nama_customer', 'c.npwp', 'c.no_ktp');

        if ($customerId) {
            $query = $query->where('soh.customer_id', $customerId);
        }

        $dataso = $query->first();

        // Susun nilai default dulu, supaya semua field SELALU ada
        $resultData = [
            'customer_id'     => $customerId,
            'nama_customer'   => $dataso->nama_customer ?? null,
            'total_transaksi' => (int) ($dataso->total_transaksi ?? 0),
            'total_nilai'     => (float) ($dataso->total_nilai ?? 0),
            'avg_transaksi'   => round((float) ($dataso->avg_transaksi ?? 0), 2),
            'last_transaksi'  => '-',
            'last_product'    => '-',
            'no_ktp'          => $dataso->no_ktp ?? null,
            'npwp'            => $dataso->npwp ?? null,
            'periode'         => date('Y-m'),
        ];

        $activeCustomerId = $dataso->customer_id ?? $customerId;

        // Ambil transaksi terakhir customer ini
        $lastTransaction = SalesOrderHeader::where('customer_id', $activeCustomerId)
            ->orderBy('id', 'desc')
            ->first();

        if (!empty($lastTransaction)) {
            try {
                $resultData['last_transaksi'] = date('Y-m-d', strtotime($lastTransaction->so_date));

                $detailProduct = DB::table('sales_order_details as sod')
                    ->select([
                        DB::raw("
                            CONCAT(
                                p.code, '-',
                                p.name, '-',
                                sod.qty, ' ',
                                u.name, '-',
                                sod.subtotal
                            ) as detail_string
                        ")
                    ])
                    ->join('product as p', 'p.id', 'sod.product_id')
                    ->join('unit as u', 'u.id', 'sod.unit')
                    ->where('sod.sales_order_id', $lastTransaction->id)
                    ->get();

                $resultData['last_product'] = $detailProduct->pluck('detail_string')->implode("\n");

                $resultData['no_ktp'] = $lastTransaction->no_ktp ?? $resultData['no_ktp'];
                $resultData['npwp']   = $lastTransaction->npwp ?? $resultData['npwp'];
            } catch (\Throwable $th) {
                // biarkan default kalau gagal ambil detail produk
            }
        }

        // Bungkus dua level supaya konsisten dengan yang dibaca frontend: result.data.data
        return response()->json([
            'is_valid' => true,
            'data' => [
                'is_valid' => true,
                'data' => $resultData,
            ],
        ]);
    }

    public function closingOrder(Request $request)
    {
        $data = json_decode($request->input('data'), true);
        $users_id = $data['user_id'];
        $now = $data['close_date'];

        $closing_date = Carbon::parse($now)->setTimezone('Asia/Jakarta');
        $closing_date = $closing_date->format('Y-m-d H:i:s');
        $result['is_valid'] = false;
        $result['message'] = '';
        DB::beginTransaction();
        try {

            $mobile_session = MobileSession::where('users', $users_id)
                ->where('date_process', date('Y-m-d'))
                ->first();

            if (empty($mobile_session)) {
                // DB::rollBack();
                // $result['message'] = 'Session Tidak Ditemukan';
                // return response()->json($result);
                $mobile_session = new MobileSession();
                $mobile_session->users = $users_id;
                $mobile_session->date_process = date('Y-m-d');
                $mobile_session->status = 'OPEN';
                $mobile_session->save();
                $mobilId = $mobile_session->id;

                $mobile_session = MobileSession::where('id', $mobilId)
                    ->first();
            }

            $mobile_session->total_visit = $data['total_visit'];
            $mobile_session->total_tagihan = $data['total_tagihan'];
            $mobile_session->total_retur = $data['total_retur'];
            $mobile_session->status = 'CLOSE';
            $mobile_session->updated_at = $closing_date;
            $mobile_session->save();

            DB::commit();
            $result['message'] = 'Success';
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            //throw $th;
            DB::rollBack();
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    // public function stockSubmit(Request $request)
    // {
    //     $data = json_decode($request->input('data'), true);
    //     $users_id = $data['user_id'];

    //     $result['is_valid'] = false;
    //     $result['message'] = '';

    //     // === HANDLE FILE DI LUAR TRANSAKSI ===
    //     $dbpathlampOutlet = null;
    //     $fileOutletName = null;

    //     if ($request->hasFile('files_outlet')) {
    //         $dir = 'berkas/document/stock_customer/' . date('Y') . '/' . date('m');
    //         $pathlamp = public_path() . '/' . $dir . '/';

    //         if (!File::isDirectory($pathlamp)) {
    //             File::makeDirectory($pathlamp, 0777, true, true);
    //         }

    //         $files_outlet = $request->file('files_outlet');
    //         $fileOutletName = 'outlet_' . time() . '.' . $files_outlet->getClientOriginalExtension();
    //         $files_outlet->move(public_path($dir), $fileOutletName);

    //         $dbpathlampOutlet = '/' . $dir . '/';
    //     }

    //     // === TRANSAKSI DB SAJA ===
    //     DB::beginTransaction();
    //     try {
    //         $fotoPath = $fileOutletName ? $dbpathlampOutlet . $fileOutletName : null;

    //         if (isset($data['toko_tutup']) && $data['toko_tutup'] == '1') {
    //             $detail = new StockCustomer();
    //             $detail->customer = $data['customer'];
    //             $detail->product_id = 44;
    //             $detail->qty = 0;
    //             $detail->unit = 1;
    //             $detail->unit_price = 0;
    //             $detail->discount_type = null;
    //             $detail->is_free_good = 0;
    //             $detail->status = 'draft';
    //             $detail->created_by = $users_id;
    //             $detail->foto_path = $fotoPath;
    //             $detail->toko_tutup = $data['toko_tutup'];
    //             $detail->save();
    //         }

    //         foreach ($data['details'] as $item) {
    //             [$products, $product_unit] = explode(':', $item['product_id']);
    //             $products = explode('/', $products);
    //             $product_unit = explode('/', $product_unit);

    //             $detail = new StockCustomer();
    //             $detail->customer = $data['customer'];
    //             $detail->product_id = trim($products[0]);
    //             $detail->qty = $item['qty'];
    //             $detail->unit = trim($product_unit[0]);
    //             $detail->unit_price = trim($product_unit[1]);
    //             $detail->discount_type = null;
    //             $detail->is_free_good = 0;
    //             $detail->status = 'draft';
    //             $detail->created_by = $users_id;
    //             $detail->foto_path = $fotoPath;
    //             $detail->save();
    //         }

    //         DB::commit();
    //         $result['message'] = 'Success';
    //         $result['is_valid'] = true;
    //     } catch (\Throwable $th) {
    //         DB::rollBack();

    //         // Hapus file yang sudah terupload jika DB gagal
    //         if ($fileOutletName && file_exists(public_path($dbpathlampOutlet . $fileOutletName))) {
    //             unlink(public_path($dbpathlampOutlet . $fileOutletName));
    //         }

    //         $result['message'] = $th->getMessage();
    //     }

    //     return response()->json($result);
    // }

    public function stockSubmit(Request $request)
    {
        $data = json_decode($request->input('data'), true);
        $users_id = $data['user_id'];
        $company_id = Users::where('id', $users_id)->value('company_id');

        $result['is_valid'] = false;
        $result['message'] = '';

        // === HANDLE FILE DI LUAR TRANSAKSI ===
        $dbpathlampOutlet = null;
        $fileOutletName = null;

        if ($request->hasFile('files_outlet')) {
            $dir = 'berkas/document/stock_customer/' . date('Y') . '/' . date('m');
            $pathlamp = public_path() . '/' . $dir . '/';

            if (!File::isDirectory($pathlamp)) {
                File::makeDirectory($pathlamp, 0777, true, true);
            }

            $files_outlet = $request->file('files_outlet');
            $fileOutletName = 'outlet_' . time() . '.' . $files_outlet->getClientOriginalExtension();
            $files_outlet->move(public_path($dir), $fileOutletName);

            $dbpathlampOutlet = '/' . $dir . '/';
        }

        // === TRANSAKSI DB SAJA ===
        DB::beginTransaction();
        try {
            $fotoPath = $fileOutletName ? $dbpathlampOutlet . $fileOutletName : null;

            if (isset($data['toko_tutup']) && $data['toko_tutup'] == '1') {
                $matchKeys = [
                    'customer'    => $data['customer'],
                    'product_id'  => 44,
                    'status'      => 'draft',
                ];

                $updateValues = [
                    'qty'            => 0,
                    'unit'           => 1,
                    'unit_price'     => 0,
                    'discount_type'  => null,
                    'is_free_good'   => 0,
                    'created_by'     => $users_id,
                    'toko_tutup'     => $data['toko_tutup'],
                    'company_id'     => $company_id,
                ];
                // foto_path hanya di-update kalau ada file baru diupload
                if ($fotoPath !== null) {
                    $updateValues['foto_path'] = $fotoPath;
                }

                StockCustomer::updateOrCreate($matchKeys, $updateValues);
            }

            foreach ($data['details'] as $item) {
                [$products, $product_unit] = explode(':', $item['product_id']);
                $products = explode('/', $products);
                $product_unit = explode('/', $product_unit);

                $productId = trim($products[0]);
                $unit = trim($product_unit[0]);
                $unitPrice = trim($product_unit[1]);

                $matchKeys = [
                    'customer'   => $data['customer'],
                    'product_id' => $productId,
                    'status'     => 'draft',
                ];

                $updateValues = [
                    'qty'           => $item['qty'],
                    'unit'          => $unit,
                    'unit_price'    => $unitPrice,
                    'discount_type' => null,
                    'is_free_good'  => 0,
                    'created_by'    => $users_id,
                    'company_id'    => $company_id,
                ];
                if ($fotoPath !== null) {
                    $updateValues['foto_path'] = $fotoPath;
                }

                StockCustomer::updateOrCreate($matchKeys, $updateValues);
            }

            DB::commit();
            $result['message'] = 'Success';
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            DB::rollBack();

            // Hapus file yang sudah terupload jika DB gagal
            if ($fileOutletName && file_exists(public_path($dbpathlampOutlet . $fileOutletName))) {
                unlink(public_path($dbpathlampOutlet . $fileOutletName));
            }

            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    // public function stockSubmit(Request $request)
    // {
    //     $data = json_decode($request->input('data'), true);
    //     // $files_outlet = $request->file('files_outlet');
    //     $users_id = $data['user_id'];

    //     $result['is_valid'] = false;
    //     $result['message'] = '';
    //     DB::beginTransaction();
    //     try {

    //         $dir = 'berkas/document/stock_customer/';
    //         $dir .= date('Y') . '/' . date('m');
    //         $pathlamp = public_path() . '/' . $dir . '/';
    //         // Create the directory if it doesn't exist
    //         if (!File::isDirectory($pathlamp)) {
    //             File::makeDirectory($pathlamp, 0777, true, true);
    //         }

    //         // $fileOutletName = 'outlet_' . time() . '.jpg';

    //         // $path = $files_outlet->move(public_path($dir), $fileOutletName);
    //         // $dbpathlampOutlet = '/' . $dir . '/';
    //         $dbpathlampOutlet = null;
    //         $fileOutletName = null;

    //         if ($request->hasFile('files_outlet')) {
    //             $files_outlet = $request->file('files_outlet');

    //             $fileOutletName = 'outlet_' . time() . '.' . $files_outlet->getClientOriginalExtension();
    //             $files_outlet->move(public_path($dir), $fileOutletName);

    //             $dbpathlampOutlet = '/' . $dir . '/';
    //         }

    //         if (isset($data['toko_tutup'])) {
    //             if ($data['toko_tutup'] == '1') {
    //                 $detail = new StockCustomer();
    //                 $detail->customer = $data['customer'];
    //                 $detail->product_id = 44;
    //                 $detail->qty = 0;
    //                 $detail->unit = 1;
    //                 $detail->unit_price = 0;
    //                 $detail->discount_type = null;
    //                 $detail->is_free_good = 0;
    //                 $detail->status = 'draft';
    //                 $detail->created_by = $users_id;
    //                 // $detail->foto_path = $dbpathlampOutlet . $fileOutletName;
    //                 $detail->foto_path = $fileOutletName ? $dbpathlampOutlet . $fileOutletName : null;
    //                 $detail->toko_tutup = $data['toko_tutup'];
    //                 $detail->save();
    //             }
    //         }

    //         foreach ($data['details'] as $item) {
    //             [$products, $product_unit] = explode(':', $item['product_id']);
    //             $products = explode('/', $products);
    //             $product_unit = explode('/', $product_unit);

    //             $detail = new StockCustomer();
    //             $detail->customer = $data['customer'];
    //             $detail->product_id = trim($products[0]);
    //             $detail->qty = $item['qty'];
    //             $detail->unit = trim($product_unit[0]);
    //             $detail->unit_price = trim($product_unit[1]);
    //             $detail->discount_type = null;
    //             $detail->is_free_good = 0;
    //             $detail->status = 'draft';
    //             $detail->created_by = $users_id;
    //             // $detail->foto_path = $dbpathlampOutlet . $fileOutletName;
    //             $detail->foto_path = $fileOutletName ? $dbpathlampOutlet . $fileOutletName : null;
    //             $detail->save();
    //         }

    //         DB::commit();
    //         $result['message'] = 'Success';
    //         $result['is_valid'] = true;
    //     } catch (\Throwable $th) {
    //         //throw $th;
    //         DB::rollBack();
    //         $result['message'] = $th->getMessage();
    //     }

    //     return response()->json($result);
    // }

    public function getAllSalesNotInvoice($start_date = '', $end_date = '', $state = '', $salesOrderIds = [])
    {
        $start_date = $start_date == '' ? date('Y-m-d') : date('Y-m-d', strtotime($start_date));
        $end_date = $end_date == '' ? date('Y-m-d') : date('Y-m-d', strtotime($end_date));
        $datadb = SalesOrderHeader::select([
            'sales_order_headers.*',
            'u.name as created_by_name',
            'cc.nama_customer',
            'cy.code as currency_code',
            'sales_order_headers.id as so_id',
            'sales_order_headers.tax_id as tax'
        ])
            ->with(['items'])
            ->join('users as u', 'u.id', 'sales_order_headers.created_by')
            ->join('customer as cc', 'cc.id', 'sales_order_headers.customer_id')
            ->join('currency as cy', 'cy.id', 'sales_order_headers.currency')
            ->leftJoin('sales_invoice_header as sih', function ($q) {
                return $q->on('sih.sales_order', 'sales_order_headers.id')
                    ->whereNull('sih.deleted');
            })
            ->whereIn('sales_order_headers.status', ['draft', 'submited', 'confirmed'])
            ->whereNull('sih.id')
            ->where('sales_order_headers.total_amount', '>', 0)
            ->whereNull('sales_order_headers.deleted')
            ->orderBy('sales_order_headers.id', 'desc');
        if ($state == '') {
        }
        if (!empty($salesOrderIds)) {
            $datadb->whereIn('sales_order_headers.id', $salesOrderIds);
        } else {
            $datadb->where(function ($q) use ($start_date, $end_date) {
                $q->where('sales_order_headers.so_date', '>=', $start_date)
                    ->where('sales_order_headers.so_date', '<=', $end_date);
            });
        }

        $datadb = $datadb->get()->toArray();

        return $datadb;
    }

    public function generateAll(Request $request)
    {
        $data = $request->all();
        // echo '<pre>';
        // print_r($data);
        // die;
        $salesOrderIds = $data['items_checked'];
        $result['is_valid'] = false;
        try {
            $sales_order = $this->getAllSalesNotInvoice($data['start_date'], $data['end_date'], '', $salesOrderIds);
            // echo '<pre>';
            // print_r($sales_order);
            // echo '<pre>';
            // print_r($sales_order);
            // die;
            foreach ($sales_order as $v) {
                $process = $this->saveInvoice($v);
                $process = json_decode($process->getContent(), true);
                if ($process['is_valid'] == false) {
                    $result['is_valid'] = false;
                    $result['message'] = $process['message'] . ' untuk order' . $v['so_number'];
                    return response()->json($result);
                }
            }
            $result['is_valid'] = true;
            $result['message'] = 'Data Berhasil Diproses';
        } catch (\Throwable $th) {
            $result['is_valid'] = $th->getMessage();
        }
        return response()->json($result);
    }

    public function saveInvoice($params)
    {
        $data = $params;
        $userId = session('user_id');
        $result = ['is_valid' => false];

        DB::beginTransaction();
        try {

            $piutangAcc = AccountMapping::where('module', 'SALES_INVOICE')
                ->where('account_type', 'piutang usaha')
                ->with('account') // kalau kamu pakai relasi
                ->first();

            $penjualanAcc = AccountMapping::where('module', 'SALES_INVOICE')
                ->where('account_type', 'penjualan barang')
                ->with('account')
                ->first();

            $discPenjualanAcc = AccountMapping::where('module', 'SALES_INVOICE')
                ->where('account_type', 'diskon penjualan')
                ->with('account')
                ->first();

            if (!$piutangAcc || !$penjualanAcc || !$discPenjualanAcc) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Konfigurasi akun untuk Sales Invoice belum lengkap.',
                ]);
            }

            if (empty($data['items'])) {
                DB::rollBack();
                return response()->json([
                    'is_valid' => false,
                    'message' => 'Item tidak boleh kosong.',
                ]);
            }

            $data['total_amount'] = ROUND($data['total_amount'], 0);
            $data['discount_amount'] = ROUND($data['discount_amount'], 0);

            $tax_amount = collect($data['items'])->sum('tax_amount');
            $data['tax'] = $data['tax'] == 0 || $data['tax'] == 11 ? 1 : $data['tax'];
            $tax = Tax::find($data['tax']);
            if (empty($tax)) {
                DB::rollBack();
                return response()->json([
                    'is_valid' => false,
                    'message' => 'Tax tidak ditemukan.',
                ]);
            }
            // === HEADER ===
            $header = new SalesInvoiceHeader();

            $header->invoice_number = generateNoSI(); // misal helper
            $header->created_by = $userId;
            $header->warehouse_id = 1;
            $header->status = 'DRAFT';

            $subtotal = $data['total_amount'];

            $cust_id = $data['customer_id'];

            $policyCreateInvoice = checkCustomerCreditLimit($cust_id);
            if (!$policyCreateInvoice['status']) {
                DB::rollBack();
                return response()->json([
                    'is_valid' => false,
                    'message' => $policyCreateInvoice['message']
                ]);
            }



            $data['total_amount'] = $subtotal;
            $header->invoice_date = date('Y-m-d');
            $header->sales_order = $data['so_id'];
            $header->customer_id = $cust_id;
            $header->subtotal = $subtotal;
            $header->discount_amount = 0;
            $header->tax_base = $tax->rate;
            $header->tax_id = $data['tax'];
            $header->is_packing = 1;
            $header->tax_amount = $tax_amount;
            $header->total_amount = $data['total_amount'] - $data['discount_amount'];
            $header->company_id = isset($data['company_id']) ? $data['company_id'] : 1;
            $header->save();

            $hdrId = $header->id;

            // === DETAIL ===
            $line_no = 1;
            foreach ($data['items'] as $item) {
                // Item baru atau update
                $detail = new SalesInvoiceDtl();

                $detail->invoice_id = $hdrId;
                $detail->so_detail_id = $item['id'];
                $detail->product_id = $item['product_id'];
                $detail->qty = $item['qty'];
                $detail->price = ROUND($item['unit_price'], 0);
                $detail->discount = ROUND($item['discount_amount'], 0);
                $detail->subtotal = ROUND($item['subtotal'], 0);
                $detail->tax = $item['tax'];
                $detail->tax_amount = $item['tax_amount'];
                $detail->tax_rate = $item['tax_rate'];
                $detail->type_tax = $item['tax_type'];
                $detail->company_id = isset($data['company_id']) ? $data['company_id'] : 1;
                $detail->line_no = $line_no++;
                $detail->save();

                /*mapping coa */
            }


            $discountHeaderSo = 0;
            $so = SalesOrderHeader::find($data['so_id']);
            $updateInv = SalesInvoiceHeader::where('id', $hdrId)->first();
            if ($so->payment_term == '' || $so->payment_term == 0) {
                $updateInv->due_date = date('Y-m-d');
                $updateInv->save();
            } else {
                $dueDate = date('Y-m-d', strtotime(date('Y-m-d') . ' + ' . $so->payment_term . ' days'));
                $updateInv->due_date = $dueDate;
                $updateInv->save();
            }

            $discountHeaderSo = $so->discount_amount == '' ? 0 : ROUND($so->discount_amount, 0);
            $header->discount_amount = ROUND($discountHeaderSo, 0);
            $header->total_amount = $subtotal - $discountHeaderSo; // fix di sini
            $header->save();

            $currency = $so->currency;

            $reference = $header->invoice_number;
            if ($data['id'] != '') {
                cancelAllGL($reference);
            }

            /*check credit limit */
            $cl_check = canInvoiceProcessCL($cust_id, $header->total_amount - $header->discount_amount, 0);
            if (!$cl_check['status']) {
                DB::rollBack();
                return response()->json([
                    'is_valid' => false,
                    'message' => $cl_check['message']
                ]);
            }

            postingGL($reference, $piutangAcc->account_id, $piutangAcc->account->account_name, $piutangAcc->cd, ($subtotal - $discountHeaderSo), $currency);
            postingGL($reference, $penjualanAcc->account_id, $penjualanAcc->account->account_name, $penjualanAcc->cd, ($subtotal), $currency);
            postingGL($reference, $discPenjualanAcc->account_id, $discPenjualanAcc->account->account_name, $discPenjualanAcc->cd, ($discountHeaderSo), $currency);

            DB::commit();
            $result['is_valid'] = true;
            $result['message'] = 'Sales Invoice berhasil disimpan';
            $result['so_id'] = $hdrId;
            $result['invoice_id'] = $hdrId;
            $result['invoice_number'] = $reference;
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['is_valid'] = false;
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function checkDiscount(Request $request)
    {
        $data = $request->all();
        $customersId = $data['customer_id'];
        $items = [];
        $productIds = [];

        $result['is_valid'] = false;
        $result['message'] = '';

        try {
            $is_motoris = false;
            $is_channel_price = false;
            $productChannels = [];
            foreach ($data['details'] as $i) {
                [$products, $product_unit] = explode(':', $i['product_id']);
                $products = explode('/', $products);
                $product_unit = explode('/', $product_unit);

                $params['customer'] = $customersId;
                $params['product_id'] = $products[0];
                $customers = $this->checkDataPriceCustomer($params);

                $params['unit_id'] = $product_unit[0];
                $customer_produk = $this->checkCustomerProduct($params);

                $customer_motoris = $this->checkCustomerMotoris($params);
                $is_motoris = $customer_motoris['is_motoris'];

                if (!empty($customers)) {
                    if ($customers['has_channel_price']) {
                        $channel_price = collect($customers['channel_price'])->where('unit', $product_unit[0])->first();
                        if (empty($channel_price)) {
                            $result['is_valid'] = false;
                            $result['message'] = 'Channel Price Tidak ditemukan ' . $products[0];
                            return response()->json($result);
                        }

                        $product_unit[1] = $channel_price->price;
                        $productChannels[] = $channel_price->product;
                        $is_channel_price = true;
                    }
                }

                if (!empty($customer_produk)) {
                    if ($customer_produk['has_customer_product']) {
                        $product_unit[1] = $customer_produk['customer_product'][0]->price;
                    }
                }

                $items[] = [
                    'product_id' => $products[0],
                    'unit_id' => $product_unit[0],
                    'qty' => $i['qty'],
                    'price' => doubleval(trim($product_unit[1])),
                    'has_channel_price' => $customers['has_channel_price']
                ];
                if (!in_array($products, $productChannels)) {
                    $productIds[] = $products[0];
                }
            }
            $promoItem = $this->getPromoItemAll($productIds);
            $calculatePromo = $this->calculatePromoV2($items, $promoItem, $productIds, $customersId);

            $result['is_valid'] = true;
            $result['data'] = $calculatePromo;
            // $result['data'] =  $is_motoris || $is_channel_price ? [
            //     'discount_header' => [],
            //     'discount_item'   => 0,
            //     'grand_total'     => 0,
            //     'result_items' => []
            // ]  : $calculatePromo;
        } catch (\Throwable $th) {
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function checkDiscountWeb(Request $request)
    {
        $data = $request->all();
        $customersId = $data['customer_id'];
        $items = [];
        $productIds = [];

        $result['is_valid'] = false;
        $result['message'] = '';

        // echo '<pre>';
        // print_r($data);
        // die;

        try {
            $data['customer'] = $customersId;
            $is_motoris = false;
            $is_channel_price = false;
            $productChannels = [];
            foreach ($data['details'] as $i) {
                $products = $i['product_id'];
                $product_unit = $i['unit_id'];

                $params['customer'] = $customersId;
                $params['product_id'] = $products;
                $customers = $this->checkDataPriceCustomer($params);

                $params['unit_id'] = $product_unit;
                $customer_produk = $this->checkCustomerProduct($params);

                $params['salesman'] = $data['salesman'];
                $customer_motoris = $this->checkCustomerMotoris($params);
                $is_motoris = $customer_motoris['is_motoris'];

                if (!empty($customers)) {
                    if ($customers['has_channel_price']) {
                        $channel_price = collect($customers['channel_price'])->where('unit', $i['unit_id'])->first();
                        if (empty($channel_price)) {
                            $result['is_valid'] = false;
                            $result['message'] = 'Channel Price Tidak ditemukan ' . $i['product_id'];
                            return response()->json($result);
                        }

                        $i['unit_price'] = $channel_price->price;
                        $productChannels[] = $channel_price->product;
                        $is_channel_price = true;
                    }
                }

                if (!empty($customer_produk)) {
                    if ($customer_produk['has_customer_product']) {
                        $i['unit_price'] = $customer_produk['customer_product'][0]->price;
                    }
                }

                if (!empty($sales_motoris)) {
                    if ($sales_motoris['has_motoris_price']) {
                        $i['unit_price'] = $sales_motoris['motoris'][0]->price;
                        // $is_motoris = true;
                    }
                }

                $items[] = [
                    'product_id' => $products,
                    'unit_id' => $product_unit,
                    'qty' => $i['qty'],
                    'price' => doubleval(trim($i['unit_price'])),
                    'has_channel_price' => $customers['has_channel_price']
                ];

                if (!in_array($products, $productChannels)) {
                    $productIds[] = $products;
                }
            }
            $promoItem = $this->getPromoItemAll($productIds);
            $calculatePromo = $this->calculatePromoV2($items, $promoItem, $productIds, $customersId);
            // echo $is_channel_price;
            // die;

            $result['is_valid'] = true;
            $result['data'] = $calculatePromo;
            // $result['data'] =  $is_motoris || $is_channel_price ? [
            //     'discount_header' => [],
            //     'discount_item'   => 0,
            //     'grand_total'     => 0,
            //     'result_items' => []
            // ]  : $calculatePromo;
        } catch (\Throwable $th) {
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }
}
