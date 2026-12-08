<?php

namespace App\Http\Controllers\api\Transaction;

use App\Http\Controllers\Controller;
use App\Models\Master\Product;
use App\Models\Master\ProductUom;
use App\Models\Transaction\DeliveryOrderDtl;
use App\Models\Transaction\DeliveryOrderHeader;
use App\Models\Transaction\DeliveryOrderStatusLog;
use App\Models\Transaction\SalesOrderDetail;
use App\Models\Transaction\SalesOrderHeader;
use App\Services\ClosingDateValidationService;
use App\Services\Accounting\DeliveryOrderJournalService;
use App\Services\Accounting\JournalValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeliveryOrderController extends Controller
{
    public function getTableName()
    {
        return 'delivery_order_header';
    }

    public function getData()
    {
        DB::enableQueryLog();
        $company_id = session('id_company');
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;
        $datadb = DB::table($this->getTableName() . ' as m')
            ->select([
                'm.*',
                'u.name as created_by_name',
                'cc.nama_customer',
                'so.so_number',
                'w.name as warehouse_name',
            ])
            ->join('users as u', 'u.id', 'm.created_by')
            ->join('customer as cc', 'cc.id', 'm.customer_id')
            ->join('sales_order_headers as so', 'so.id', 'm.so_id')
            ->join('warehouse as w', 'w.id', 'm.warehouse_id')
            ->whereNull('m.deleted')
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id))
            ->orderBy('m.id', 'desc');
        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();
            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.do_number', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.do_date', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.status', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('so.so_number', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('w.name', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('cc.nama_customer', 'LIKE', '%' . $keyword . '%');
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

    public function getDataSo()
    {
        DB::enableQueryLog();
        $company_id = session('id_company');
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;
        $datadb = DB::table('sales_order_headers as m')
            ->select([
                'm.*',
                'u.name as created_by_name',
                'cc.nama_customer',
                'c.code as currency_code',
                'cc.address',
                'sih.invoice_number',
                'sih.invoice_date',
            ])
            ->join('users as u', 'u.id', 'm.created_by')
            ->join('customer as cc', 'cc.id', 'm.customer_id')
            ->join('currency as c', 'c.id', 'm.currency')
            ->join('sales_invoice_header as sih', function ($q) {
                return $q->on('sih.sales_order', 'm.id')->whereNull('sih.deleted');
            })
            ->leftJoin('delivery_order_header as doh', function ($q) {
                return $q->on('doh.so_id', 'm.id')->whereNull('doh.deleted');
            })
            ->whereNull('doh.id')
            ->whereNull('m.deleted')
            ->whereIn('m.status', ['draft', 'partial', 'submited'])
            ->where('m.total_amount', '>', 0)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id))
            ->orderBy('m.id', 'desc');
        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();
            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.so_number', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.so_date', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('sih.invoice_number', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('sih.invoice_date', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.status', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('cc.nama_customer', 'LIKE', '%' . $keyword . '%');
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
        $company_id = session('id_company');
        $data = $request->all();

        $exceptPoDetailId = [];
        if (! empty($data['itemsChoose'])) {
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
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id))
            ->orderBy('m.id', 'desc');

        if (! empty($exceptPoDetailId)) {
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

    public function submit(Request $request)
    {
        $data = $request->all();
        $userId = session('user_id');
        $company_id = session('id_company');
        $result = ['is_valid' => false];

        if ($message = ClosingDateValidationService::validate($data['do_date'] ?? null, $company_id)) {
            $result['message'] = $message;

            return response()->json($result);
        }

        // echo '<pre>';
        // print_r($data);
        // die;
        DB::beginTransaction();
        try {

            // === HEADER ===
            $header = empty($data['id'])
                ? new DeliveryOrderHeader()
                : DeliveryOrderHeader::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($data['id']);

            if (empty($data['id'])) {
                $header->do_number = generateNoDO($company_id); // misal helper
                $header->created_by = $userId;
                $header->status = 'DRAFT';
                setCompanyId($header, $company_id);
            }

            list($cust_id, $cust_name) = explode('//', $data['customer_id']);

            $sales_orderdb = SalesOrderHeader::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($data['so_id']);
            $data['warehouse_id'] = $sales_orderdb->warehouse;

            $header->do_date = $data['do_date'];
            $header->so_id = $data['so_id'];
            $header->customer_id = $cust_id;
            $header->warehouse_id = $data['warehouse_id'];
            $header->total_item = 0; // akan dihitung ulang di bawah
            $header->total_qty = 0; // akan dihitung ulang di bawah
            $header->save();

            $hdrId = $header->id;

            // === DETAIL ===
            $line_no = 1;
            foreach ($data['items'] as $item) {
                // Skip baris yang ditandai untuk dihapus
                if (!empty($item['remove']) && $item['remove'] == 1) {
                    if (!empty($item['id'])) {
                        $exist = DeliveryOrderDtl::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($item['id']);
                        if ($exist && $exist->status !== 'DRAFT') {
                            DB::rollBack();
                            return response()->json([
                                'is_valid' => false,
                                'message' => 'Tidak dapat dihapus karena status sudah bukan draft'
                            ]);
                        }
                        if ($exist) {
                            $exist->deleted = now();
                            $exist->deleted_by = $userId;
                            $exist->save();
                        }
                    }
                    continue;
                }

                // Item baru atau update
                $detail = empty($item['id'])
                    ? new DeliveryOrderDtl()
                    : DeliveryOrderDtl::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($item['id']);

                /*cek stock */
                $stock = DB::table('product_stock')
                    ->where('product', $item['product_id'])
                    ->where('warehouse', $data['warehouse_id'])
                    ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                    ->lockForUpdate()
                    ->first();
                if (empty($stock)) {
                    $productsDb = Product::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($item['product_id']);
                    DB::rollBack();
                    return response()->json([
                        'is_valid' => false,
                        'message' => 'Stock ' . $productsDb->name . ' belum diisi, input di adjustment stock terlebih dahulu',
                    ]);
                }

                // konversi DULU
                $qtyBaseUnit = getSmallestUnitV2($item['product_id'], $item['uom'], $item['qty'], $company_id);
                $qtyDeduct = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $item['qty'] : 0;

                if ($stock && ($stock->qty - $qtyDeduct < 0)) {
                    $productsDb = Product::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($item['product_id']);
                    DB::rollBack();
                    return response()->json([
                        'is_valid' => false,
                        'message' => 'Stock ' . $productsDb->name  . ' habis, qty order : ' . $item['qty'] . ' ' . $item['uom'] . ', stok tersedia : ' . $stock->qty . ' ',
                    ]);
                }

                $detail->do_id = $hdrId;
                $detail->so_detail_id = $item['so_detail_id'];
                $detail->product_id = $item['product_id'];
                $detail->qty = $item['qty'];
                $detail->uom = $item['uom'];
                $detail->note = $item['note'];
                $detail->line_no = $line_no++;
                setCompanyId($detail, $company_id);
                $detail->save();

                $qtyBaseUnit = getSmallestUnitV2($item['product_id'], $item['uom'], $item['qty'], $company_id);
                $productUomLevel1 =  $qtyBaseUnit;
                // $qtyBaseUnit = $qtyBaseUnit['qty_in_base_unit'];
                $qtyBaseUnit = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $item['qty'] : 0;

                $item['product'] = $item['product_id'];
                stockUpdate(
                    $hdrId,
                    $data['warehouse_id'],
                    $item['product_id'],
                    $productUomLevel1->unit_tujuan,
                    $qtyBaseUnit,
                    $item,
                    'min',
                    'delivery_order',
                    $company_id
                );

                // recalculateFrom('0', date('Y-m-d'), date('Y-m-d'), $data['warehouse_id'], null, $item['product_id']);
            }

            $total_item = collect($data['items'])->where('remove', 0)->count();
            $total_qty = collect($data['items'])->where('remove', 0)->sum('qty');
            // Update total header
            $header->total_item = $total_item;
            $header->total_qty = $total_qty;
            $header->save();

            $so = SalesOrderHeader::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($data['so_id']);
            $so->status = 'confirmed';
            $so->save();

            $dev_status_log = DeliveryOrderStatusLog::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('do_id', $hdrId)->first();
            if (empty($dev_status_log)) {
                $dev_status_log = new DeliveryOrderStatusLog();
                $dev_status_log->do_id = $hdrId;
                $dev_status_log->status_from = 'DRAFT';
                $dev_status_log->status_to = 'DRAFT';
                $dev_status_log->changed_by = $userId;
                $dev_status_log->changed_at = now();
                setCompanyId($dev_status_log, $company_id);
                $dev_status_log->save();
            }

            DB::commit();
            $result['is_valid'] = true;
            $result['message'] = 'Delivery Order berhasil disimpan';
            $result['so_id'] = $hdrId;
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['is_valid'] = false;
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function generate(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;
        $userId = session('user_id');
        $company_id = session('id_company');

        if ($message = ClosingDateValidationService::validate($data['do_date'] ?? null, $company_id)) {
            $result['message'] = $message;

            return response()->json($result);
        }

        DB::beginTransaction();
        try {
            if (empty($data['items_checked'])) {
                DB::rollBack();
                $result['message'] = 'Tidak ada item SO dipilih';
                return response()->json($result);
            }

            $soIds = collect($data['items_checked'])->pluck('id')->toArray();

            $so = SalesOrderHeader::whereIn('sales_order_headers.id', $soIds)
                ->select(['sales_order_headers.*'])
                ->whereNull('sales_order_headers.deleted')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('sales_order_headers.company_id', $company_id))
                ->with(['items'])
                ->get();

            if (empty($so)) {
                DB::rollBack();
                $result['message'] = 'SO Tidak Ditemukan';
                return response()->json($result);
            }

            foreach ($so as $key => $value) {
                // === HEADER ===
                $header = new DeliveryOrderHeader();
                $header->do_number = generateNoDO($company_id); // misal helper
                $header->created_by = $userId;
                $header->status = 'DRAFT';
                setCompanyId($header, $company_id);

                $sales_orderdb = SalesOrderHeader::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($value->id);
                $data['warehouse_id'] = $sales_orderdb->warehouse;

                $cust_id = $value->customer_id;
                $header->do_date = $data['do_date'];
                $header->so_id = $value->id;
                $header->customer_id = $cust_id;
                $header->warehouse_id = $data['warehouse_id'];
                $header->total_item = 0; // akan dihitung ulang di bawah
                $header->total_qty = 0; // akan dihitung ulang di bawah
                $header->save();

                $hdrId = $header->id;

                // === DETAIL ===
                $line_no = 1;
                $totalQty = 0;
                foreach ($value->items as $item) {

                    // Item baru atau update
                    $detail = new DeliveryOrderDtl();

                    /*cek stock */
                    $stock = DB::table('product_stock')
                        ->where('product', $item->product_id)
                        ->where('warehouse', $data['warehouse_id'])
                        ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                        ->lockForUpdate()
                        ->first();
                    if (empty($stock)) {
                        $productsDb = Product::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($item->product_id);
                        DB::rollBack();
                        return response()->json([
                            'is_valid' => false,
                            'message' => 'Stock ' . $productsDb->name . ' belum diisi, input di adjustment stock terlebih dahulu',
                        ]);
                    }

                    $qtyBaseUnit = getSmallestUnitV2($item->product_id, $item->unit, $item->qty, $company_id);
                    $qtyDeduct = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $item->qty : 0;

                    if ($stock && ($stock->qty - $qtyDeduct < 0)) {
                        $productsDb = Product::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($item->product_id);
                        DB::rollBack();
                        return response()->json([
                            'is_valid' => false,
                            'message' => 'Stock ' . $productsDb->name  . ' habis, qty order : ' . $item->qty . ' ' . $item->unit . ', stok tersedia : ' . $stock->qty . ' ',
                        ]);
                    }

                    $detail->do_id = $hdrId;
                    $detail->so_detail_id = $item->id;
                    $detail->product_id = $item->product_id;
                    $detail->qty = $item->qty;
                    $detail->uom = $item->unit;
                    $detail->note = $item->is_free_good == 1 ? 'FREE GOOD' : null;
                    $detail->line_no = $line_no++;
                    setCompanyId($detail, $company_id);
                    $detail->save();

                    $qtyBaseUnit = getSmallestUnitV2($item->product_id, $item->unit, $item->qty, $company_id);
                    $productUomLevel1 =  $qtyBaseUnit;
                    $qtyBaseUnit = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $item->qty : 0;

                    $pushItem['product'] = $item->product_id;
                    stockUpdate(
                        $hdrId,
                        $data['warehouse_id'],
                        $item->product_id,
                        $productUomLevel1->unit_tujuan,
                        $qtyBaseUnit,
                        $pushItem,
                        'min',
                        'delivery_order',
                        $company_id
                    );
                    $totalQty += $item->qty;

                    // recalculateFrom('0', date('Y-m-d'), date('Y-m-d'), $data['warehouse_id'], null, $item->product_id);
                }

                $total_item = count($value->items);
                $total_qty = $totalQty;

                // Update total header
                $header->total_item = $total_item;
                $header->total_qty = $total_qty;
                $header->save();

                $so = SalesOrderHeader::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($value->id);
                $so->status = 'confirmed';
                $so->save();

                $dev_status_log = DeliveryOrderStatusLog::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('do_id', $hdrId)->first();
                if (empty($dev_status_log)) {
                    $dev_status_log = new DeliveryOrderStatusLog();
                    $dev_status_log->do_id = $hdrId;
                    $dev_status_log->status_from = 'DRAFT';
                    $dev_status_log->status_to = 'DRAFT';
                    $dev_status_log->changed_by = $userId;
                    $dev_status_log->changed_at = now();
                    setCompanyId($dev_status_log, $company_id);
                    $dev_status_log->save();
                }
            }

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            //throw $th;
            DB::rollBack();
            $result['is_valid'] = false;
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function confirmDelete(Request $request)
    {
        $data = $request->all();
        $company_id = session('id_company');
        $result['is_valid'] = false;
        DB::beginTransaction();
        try {
            // code...
            $menu = DeliveryOrderHeader::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($data['id']);
            if (empty($menu)) {
                DB::rollBack();
                $result['message'] = 'Delivery order tidak ditemukan.';

                return response()->json($result);
            }

            // Jurnal HPP yang masih aktif (DRAFT atau POSTED) harus direversal
            // terlebih dahulu, baru Delivery Order boleh dihapus.
            $journalService = new DeliveryOrderJournalService();
            $activeJournal = $journalService->getActiveJournal($menu->id, $company_id);
            if (! empty($activeJournal)) {
                DB::rollBack();
                $result['message'] = 'Delivery Order ' . $menu->do_number
                    . ' tidak dapat dihapus karena jurnal HPP ' . $activeJournal->journal_no
                    . ' masih berstatus ' . $activeJournal->status
                    . '. Lakukan reversal jurnal terlebih dahulu pada menu Transaksi > Jurnal.';

                return response()->json($result);
            }

            $menu->deleted = date('Y-m-d H:i:s');
            $menu->deleted_by = session('user_id');
            $menu->save();

            $wh_id = $menu->warehouse_id;

            $delivery_dtl = DeliveryOrderDtl::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('do_id', $data['id'])->get();
            foreach ($delivery_dtl as $item) {
                $item->deleted = date('Y-m-d H:i:s');
                $item->deleted_by = session('user_id');
                $item->save();

                $qtyBaseUnit = getSmallestUnit($item->product_id, $item->uom, $item->qty, $company_id);
                $productUomLevel1 = ProductUom::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('product', $item->product_id)->where('level', '1')->first();
                $qtyBaseUnit = $qtyBaseUnit['qty_in_base_unit'];

                $value['product'] = $item->product_id;
                stockUpdate(
                    $data['id'],
                    $wh_id,
                    $item->product_id,
                    $productUomLevel1->unit_tujuan,
                    $qtyBaseUnit,
                    $value,
                    'add',
                    'cancel_delivery_order',
                    $company_id
                );

                // recalculateFrom('0', date('Y-m-d'), date('Y-m-d'), $wh_id, null, $item->product_id);
            }

            DeliveryOrderStatusLog::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('do_id', $data['id'])->delete();

            $so = SalesOrderHeader::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($menu->so_id);
            $so->status = 'draft';
            $so->save();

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
        $company_id = session('id_company');
        $datadb = DB::table($this->getTableName() . ' as m')
            ->select([
                'm.*',
                'so.so_number',
                'c.nama_customer'
            ])
            ->join('sales_order_headers as so', 'so.id', 'm.so_id')
            ->join('customer as c', 'c.id', 'm.customer_id')
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id))
            ->where('m.id', $id);
        $data = $datadb->first();
        $query = DB::getQueryLog();

        return response()->json($data);
    }

    public function delete(Request $request)
    {
        $data = $request->all();
        $company_id = session('id_company');

        $do = DeliveryOrderHeader::select(['id', 'do_number', 'status'])
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
            ->where('id', $data['id'] ?? null)
            ->first();

        $data['do_number'] = empty($do) ? '' : $do->do_number;
        $data['do_status'] = empty($do) ? '' : $do->status;
        $data['is_draft'] = ! empty($do) && $do->status == 'DRAFT';

        $journalService = new DeliveryOrderJournalService();
        $journal = $journalService->getJournalForDeliveryOrder($data['id'] ?? null, $company_id);
        $activeJournal = $journalService->getActiveJournal($data['id'] ?? null, $company_id);

        $data['journal_no'] = empty($journal) ? '' : $journal->journal_no;
        $data['journal_status'] = empty($journal) ? '' : $journal->status;
        $data['has_active_journal'] = ! empty($activeJournal);

        return view('web.delivery_order.modal.confirmdelete', $data);
    }

    public function showModalPostJurnal(Request $request)
    {
        $data = $request->all();
        $company_id = session('id_company');

        $do = DeliveryOrderHeader::select(['id', 'do_number', 'do_date', 'status'])
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
            ->where('id', $data['id'] ?? null)
            ->first();

        $data['do_number'] = empty($do) ? '' : $do->do_number;

        return view('web.delivery_order.modal.confirmpostjurnal', $data);
    }

    public function showModalSO(Request $request)
    {
        $data = $request->all();

        return view('web.delivery_order.modal.dataso', $data);
    }

    /**
     * Journal Engine: membuat dan memposting jurnal HPP untuk satu Delivery Order.
     *   Dr COGS / Cr INVENTORY
     * Status DO tidak diubah karena tidak tersedia status POSTED.
     */
    public function postJurnal(Request $request)
    {
        $data = $request->all();
        $company_id = session('id_company');
        $result['is_valid'] = false;

        try {
            $id = $data['id'] ?? null;
            if (empty($id)) {
                $result['message'] = 'ID delivery order wajib diisi.';
                return response()->json($result);
            }

            // Kontrol posted berdasarkan post_date (bukan status).
            $doCheck = DeliveryOrderHeader::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('id', $id)->first();
            if (! empty($doCheck) && $doCheck->post_date != '') {
                $result['message'] = 'Tidak dapat diposting karena sudah posted';
                return response()->json($result);
            }

            $journalService = new DeliveryOrderJournalService();

            // post_date hanya diisi setelah jurnal berhasil dibuat dan diposting,
            // supaya DO tidak ditandai sudah posted tanpa jurnal.
            $journal = DB::transaction(function () use ($id, $journalService, $company_id) {
                $journal = $journalService->postFromDeliveryOrder($id, session('user_id'));

                $dopost = DeliveryOrderHeader::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('id', $id)->first();
                if (! empty($dopost)) {
                    $dopost->post_date = date('Y-m-d H:i:s');
                    $dopost->post_by = session('user_id');
                    $dopost->save();
                }

                return $journal;
            });

            $result['is_valid'] = true;
            $result['journal_no'] = $journal->journal_no ?? null;
            $result['status'] = $journal->status ?? null;
        } catch (JournalValidationException $e) {
            $result['message'] = $e->getMessage();
        } catch (\Throwable $th) {
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function getSoDetail(Request $request)
    {
        $data = $request->all();
        $company_id = session('id_company');
        $datadb = SalesOrderDetail::where('sales_order_details.sales_order_id', $data['so_id'])
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('sales_order_details.company_id', $company_id))
            ->select([
                'sales_order_details.*',
                'u.name as unit_name',
                'p.code as product_code',
                'p.name as product_name'
            ])
            ->join('product as p', 'p.id', 'sales_order_details.product_id')
            ->join('unit as u', 'u.id', 'sales_order_details.unit')
            ->whereNull('sales_order_details.deleted')
            ->get();

        $data['data'] = $datadb;

        return view('web.delivery_order.datasodetail', $data);
    }
}
