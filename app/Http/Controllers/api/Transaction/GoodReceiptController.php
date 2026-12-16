<?php

namespace App\Http\Controllers\api\Transaction;

use App\Http\Controllers\Controller;
use App\Models\Master\AccountMapping;
use App\Models\Master\Currency;
use App\Models\Master\ProductUom;
use App\Models\Transaction\GoodReceipt;
use App\Models\Transaction\GoodReceiptDtl;
use App\Models\Transaction\PurchaseOrder;
use App\Models\Transaction\PurchaseOrderDetail;
use App\Services\ClosingDateValidationService;
use App\Services\Accounting\GoodReceiptJournalService;
use App\Services\Accounting\JournalValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class GoodReceiptController extends Controller
{
    public function getTableName()
    {
        return 'goods_receipt_header';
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
                'v.nama_vendor',
                'c.code as currency_code',
            ])
            ->join('users as u', 'u.id', 'm.created_by')
            ->join('vendor as v', 'v.id', 'm.vendor')
            ->join('currency as c', 'c.id', 'm.currency')
            ->whereNull('m.deleted')
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id))
            ->orderBy('m.id', 'desc');
        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();
            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.gr_number', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.received_date', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.status', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('v.nama_vendor', 'LIKE', '%' . $keyword . '%');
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

        // echo '<pre>';
        // print_r($data);die;
        $users = session('user_id');
        $company_id = session('id_company');
        $result['is_valid'] = false;

        if ($message = ClosingDateValidationService::validate($data['received_date'] ?? null, $company_id)) {
            $result['message'] = $message;

            return response()->json($result);
        }

        DB::beginTransaction();
        try {
            // code...
            $currency = Currency::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('code', 'IDR')->first();
            $po = PurchaseOrder::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($data['purchase_order']);
            if (empty($po)) {
                DB::rollBack();
                $result['message'] = 'Purchase Order tidak ditemukan';

                return response()->json($result);
            }
            $warehouse = $po->warehouse;

            if (empty($currency)) {
                DB::rollBack();
                $result['message'] = 'Currency IDR tidak ditemukan';

                return response()->json($result);
            }

            $inventoryAccount = AccountMapping::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->where('module', 'GOOD_RECEIPT')
                ->where('account_type', 'inventory')
                ->with('account') // kalau kamu pakai relasi
                ->first();

            $grirAccount = AccountMapping::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->where('module', 'GOOD_RECEIPT')
                ->where('account_type', 'grir')
                ->with('account')
                ->first();

            if (! $inventoryAccount || ! $grirAccount) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Konfigurasi akun untuk Good Receipt belum lengkap.',
                ]);
            }

            if ($data['id'] == '') {
                $roles = new GoodReceipt();
                $roles->gr_number = generateGrNumber($company_id);
                $roles->created_by = $users;
                setCompanyId($roles, $company_id);
            } else {
                $roles = GoodReceipt::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($data['id']);
                if (empty($roles)) {
                    DB::rollBack();
                    $result['message'] = 'Data Penerimaan Barang tidak ditemukan';

                    return response()->json($result);
                }
            }
            $roles->received_date = $data['received_date'];
            $roles->purchase_order = $data['purchase_order'];
            $roles->remarks = $data['remarks'];
            $roles->reference_number = $data['reference_number'] ?? null;
            $roles->vendor = $data['vendor'];
            $roles->received_by = $data['received_by'];
            $roles->status = 'open';
            $roles->warehouse = '1';
            $roles->total_qty = $data['total_qty'];
            $roles->currency = $currency->id;
            if ($request->hasFile('files')) {
                $file = $request->file('files');
                $dir = 'berkas/document/good_receipt/'.date('Y').'/'.date('m');
                if (! File::isDirectory(public_path($dir))) {
                    File::makeDirectory(public_path($dir), 0777, true, true);
                }
                $fileName = 'gr_'.time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
                $file->move(public_path($dir), $fileName);
                $roles->files_path = '/'.$dir.'/'.$fileName;
                $roles->files_name = $file->getClientOriginalName();
            }
            $roles->save();
            $hdrId = $roles->id;
            $gr_number = $roles->gr_number;

            if ($data['id'] != '') {
                cancelAllGL($gr_number, $company_id);
            }

            $grand_total = 0;
            $totalFullyReceived = 0;
            $totalPartlyReceived = 0;
            $disc_total = 0;
            $ppnTotal = 0;
            $poGrandTotal = 0;
            foreach ($data['items'] as $key => $value) {
                if ($value['remove'] == '1') {
                    $items = GoodReceiptDtl::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($value['id_detail']);
                    if (empty($items)) {
                        DB::rollBack();
                        $result['message'] = 'Detail Penerimaan Barang tidak ditemukan';

                        return response()->json($result);
                    }
                    if ($items->status != 'open') {
                        DB::rollBack();
                        $result['message'] = 'Tidak dapat dihapus karena status sudah tidak open';

                        return response()->json($result);
                    }
                    $items->deleted = now();
                    $items->save();
                } else {
                    if ($value['id_detail'] == '') {
                        $items = new GoodReceiptDtl;
                        setCompanyId($items, $company_id);
                        $status = '';
                    } else {
                        $items = GoodReceiptDtl::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($value['id_detail']);
                        if (empty($items)) {
                            DB::rollBack();
                            $result['message'] = 'Detail Penerimaan Barang tidak ditemukan';

                            return response()->json($result);
                        }
                        $status = $items->status;
                    }

                    $update = PurchaseOrderDetail::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('id', $value['id'])->first();
                    if (empty($update)) {
                        DB::rollBack();
                        $result['message'] = 'Data PO Item ' . $value['product'] . ' tidak ditemukan';

                        return response()->json($result);
                    }

                    if ($data['id'] != '') {
                        // Cek data lama di detail GR
                        $oldDetail = GoodReceiptDtl::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($value['id_detail']);
                        if ($oldDetail) {
                            // Hitung qty dalam base unit
                            $qtyBaseUnitOld = getSmallestUnit($oldDetail->product, $oldDetail->unit, $oldDetail->qty_received, $company_id);
                            $qtyBaseUnitOld = $qtyBaseUnitOld['qty_in_base_unit'];

                            // Rollback stok lama
                            $valueRollback = [
                                'product' => $oldDetail->product,
                                'price' => $update->purchase_price ?? 0,
                            ];

                            $productUomLevel1 = ProductUom::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('product', $oldDetail->product)->where('level', '1')->first();

                            // rollback stok lama (kebalikan dari add)
                            stockRollback(
                                $hdrId,
                                $warehouse,
                                $oldDetail->product,
                                $productUomLevel1->unit_tujuan,
                                $qtyBaseUnitOld,
                                $valueRollback,
                                'add', // karena sebelumnya 'add', rollback-nya kebalikannya
                                $company_id
                            );
                            // recalculateFrom('0', date('Y-m-d'), date('Y-m-d'), $warehouse, null, $oldDetail->product);
                        }
                    }

                    $purchase_price = $update->purchase_price;
                    $subtotal = $purchase_price * $value['qty_received'];
                    $diskon_persentase = ($update->diskon_persen / 100) * $subtotal;
                    $diskon_nominal = $update->diskon_nominal;
                    $tax_amount = $update->tax_rate / 100 * ($subtotal - $diskon_persentase - $diskon_nominal);
                    $value['subtotal'] = $subtotal - $diskon_persentase - $diskon_nominal + $tax_amount;

                    $disc_total += ($diskon_persentase + $diskon_nominal);
                    $ppnTotal += $tax_amount;
                    $grandTotalPo = $purchase_price * $update->qty;
                    $poGrandTotal += $grandTotalPo;

                    $items->goods_receipt_header = $hdrId;
                    $items->purchase_order_detail = $value['id'];
                    $items->product = $value['product'];
                    $items->unit = $value['unit'];
                    $items->unit_name = $value['unit_name'];
                    $items->qty_received = $value['qty_received'];
                    $items->lot_number = $value['lot_number'];
                    $items->expired_date = $value['expired_date'];
                    $items->subtotal = $subtotal;
                    $items->status = 'open';
                    $items->save();

                    if ($value['id_detail'] != '') {
                        if ($status != 'open') {
                            DB::rollBack();
                            $result['message'] = 'Tidak dapat diubah karena status sudah tidak open';

                            return response()->json($result);
                        }
                    }

                    $total_oustanding_qty_po = $data['id'] == '' ? intval($value['qty_outstanding']) - intval($value['qty_received']) :
                        intval($update->qty) - intval($value['qty_received']);

                    if ($total_oustanding_qty_po < 0) {
                        DB::rollBack();
                        $result['message'] = 'Qty outstanding tidak mencukupi';

                        return response()->json($result);
                    }


                    $update->qty_received = $data['id'] == '' ? $update->qty_received + $value['qty_received'] : $value['qty_received'];

                    if ($total_oustanding_qty_po == 0) {
                        $update->status = 'received';
                        $totalFullyReceived += 1;
                    }

                    if ($total_oustanding_qty_po > 0) {
                        $update->status = 'partial-received';
                        $totalPartlyReceived += 1;
                    }
                    $update->save();

                    $qtyBaseUnit = getSmallestUnit($value['product'], $value['unit'], $value['qty_received'], $company_id);
                    $productUomLevel1 = ProductUom::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('product', $value['product'])->where('level', '1')->first();
                    $qtyBaseUnit = $qtyBaseUnit['qty_in_base_unit'];

                    $value['price'] = $purchase_price;
                    stockUpdate($hdrId, $warehouse, $value['product'], $productUomLevel1->unit_tujuan, $qtyBaseUnit, $value, 'add', 'good_receipt', $company_id);
                    // recalculateFrom('0', date('Y-m-d'), date('Y-m-d'), $warehouse, null, $value['product']);
                    $grand_total += $subtotal;

                    $reference = $gr_number . '-' . $value['id'];
                    postingGL($reference, $inventoryAccount->account_id, $inventoryAccount->account->account_name, $inventoryAccount->cd, $subtotal, $update->currency, '', '', $company_id);
                    postingGL($reference, $grirAccount->account_id, $grirAccount->account->account_name, $grirAccount->cd, ($subtotal), $update->currency, '', '', $company_id);
                }
            }

            if ($totalFullyReceived == count($data['items'])) {
                $po->status = 'received';
            }
            if ($totalPartlyReceived == count($data['items'])) {
                $po->status = 'partial-received';
            }
            $po->save();

            $update = GoodReceipt::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($hdrId);
            if (! empty($update)) {
                $update->total_amount = $grand_total;
                $update->save();
            }

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            // throw $th;
            $result['message'] = $th->getMessage();
            DB::rollBack();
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


            $inventoryAccount = AccountMapping::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->where('module', 'GOOD_RECEIPT')
                ->where('account_type', 'inventory')
                ->with('account') // kalau kamu pakai relasi
                ->first();

            $grirAccount = AccountMapping::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->where('module', 'GOOD_RECEIPT')
                ->where('account_type', 'grir')
                ->with('account')
                ->first();

            $menu = GoodReceipt::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($data['id']);
            if (empty($menu)) {
                DB::rollBack();
                $result['message'] = 'Data Penerimaan Barang tidak ditemukan';

                return response()->json($result);
            }

            $journalService = new GoodReceiptJournalService();
            $activeJournal = $journalService->getActiveJournal($data['id'], $company_id);
            if (! empty($activeJournal)) {
                DB::rollBack();
                $result['message'] = 'Tidak dapat dihapus karena jurnal ' . $activeJournal->journal_no
                    . ' masih berstatus ' . $activeJournal->status
                    . '. Jurnal harus direversal terlebih dahulu.';

                return response()->json($result);
            }

            $now = date('Y-m-d');
            if ($now > $menu->received_date) {
                DB::rollBack();
                $result['message'] = 'Tidak dapat dihapus karena tanggal sudah lewat';
                return response()->json($result);
            }

            if ($menu->status != 'open') {
                DB::rollBack();
                $result['message'] = 'Tidak dapat dihapus karena status sudah tidak open';

                return response()->json($result);
            }
            $menu->deleted = date('Y-m-d H:i:s');
            $menu->deleted_by = session('user_id');
            $menu->save();

            $items = GoodReceiptDtl::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('goods_receipt_header', $data['id'])->get();
            $po = PurchaseOrder::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($menu->purchase_order);
            $warehouse = $po->warehouse;

            $totalFullyReceived = 0;
            $totalPartlyReceived = 0;
            $totalOpen = 0;
            foreach ($items as $value) {
                // Cek data lama di detail GR
                $oldDetail = GoodReceiptDtl::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($value->id);
                if ($oldDetail) {
                    // Hitung qty dalam base unit
                    $qtyBaseUnitOld = getSmallestUnit($oldDetail->product, $oldDetail->unit, $oldDetail->qty_received, $company_id);
                    $qtyBaseUnitOld = $qtyBaseUnitOld['qty_in_base_unit'];

                    // Rollback stok lama
                    $valueRollback = [
                        'product' => $oldDetail->product,
                        'price' => $update->purchase_price ?? 0,
                    ];

                    $productUomLevel1 = ProductUom::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('product', $oldDetail->product)->where('level', '1')->first();

                    // rollback stok lama (kebalikan dari add)
                    stockRollback(
                        $menu->id,
                        $warehouse,
                        $oldDetail->product,
                        $productUomLevel1->unit_tujuan,
                        $qtyBaseUnitOld,
                        $valueRollback,
                        'add', // karena sebelumnya 'add', rollback-nya kebalikannya
                        $company_id
                    );

                    // recalculateFrom('0', date('Y-m-d'), date('Y-m-d'), $warehouse, null, $oldDetail->product);
                }


                $value->deleted = date('Y-m-d H:i:s');
                $value->deleted_by = session('user_id');
                $value->save();

                $update = PurchaseOrderDetail::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('id', $value->purchase_order_detail)->first();
                if (empty($update)) {
                    continue;
                }
                $update->qty_received = $update->qty_received - $value->qty_received;

                if ($update->qty - $update->qty_received == 0) {
                    $update->status = 'received';
                    $totalFullyReceived += 1;
                }

                if ($update->qty - $update->qty_received > 0) {
                    $update->status = 'partial-received';
                    $totalPartlyReceived += 1;
                }
                if ($update->qty_received == 0) {
                    $update->status = 'open';
                    $totalOpen += 1;
                }
                $update->save();

                $reference = $menu->gr_number . '-' . $value->purchase_order_detail;
                cancelGL($reference, $inventoryAccount->account_id, $inventoryAccount->account->account_name, $inventoryAccount->cd, $value->subtotal, $menu->currency, '', $company_id);
                cancelGL($reference, $grirAccount->account_id, $grirAccount->account->account_name, $grirAccount->cd, $value->subtotal, $menu->currency, '', $company_id);
            }


            $po = PurchaseOrder::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($menu->purchase_order);
            if ($totalFullyReceived == count($items->toArray())) {
                $po->status = 'received';
            }
            if ($totalPartlyReceived == count($items->toArray())) {
                $po->status = 'partial-received';
            }
            if ($totalOpen == count($items->toArray())) {
                $po->status = 'draft';
            }
            $po->save();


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
                'po.code as po_code',
                'po.vendor',
                'v.nama_vendor',
                'po.status as status_po'
            ])
            ->join('purchase_order as po', 'po.id', 'm.purchase_order')
            ->join('vendor as v', 'v.id', 'po.vendor')
            ->where('m.id', $id)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id));
        $data = $datadb->first();
        $query = DB::getQueryLog();

        return response()->json($data);
    }

    public function delete(Request $request)
    {
        $data = $request->all();

        $company_id = session('id_company');

        $gr = GoodReceipt::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
            ->select(['id', 'gr_number', 'status'])
            ->where('id', $data['id'] ?? null)
            ->first();

        $data['gr_number'] = empty($gr) ? '' : $gr->gr_number;
        $data['gr_status'] = empty($gr) ? '' : $gr->status;
        $data['is_open'] = ! empty($gr) && $gr->status == 'open';

        $journalService = new GoodReceiptJournalService();
        $journal = $journalService->getJournalForGoodReceipt($data['id'] ?? null);
        $activeJournal = $journalService->getActiveJournal($data['id'] ?? null, $company_id);

        $data['journal_no'] = empty($journal) ? '' : $journal->journal_no;
        $data['journal_status'] = empty($journal) ? '' : $journal->status;
        $data['has_active_journal'] = ! empty($activeJournal);

        return view('web.good_receipt.modal.confirmdelete', $data);
    }

    public function showModalPostJurnal(Request $request)
    {
        $data = $request->all();

        $company_id = session('id_company');

        $gr = GoodReceipt::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
            ->select(['id', 'gr_number', 'received_date', 'total_amount', 'status'])
            ->where('id', $data['id'] ?? null)
            ->whereNull('deleted')
            ->first();

        $data['gr_number'] = empty($gr) ? '' : $gr->gr_number;
        $data['gr_total'] = empty($gr) ? (float) 0 : (float) $gr->total_amount;
        $data['gr_status'] = empty($gr) ? '' : $gr->status;

        return view('web.good_receipt.modal.confirmpostjurnal', $data);
    }

    /**
     * Journal Engine: membuat dan memposting jurnal penerimaan barang untuk satu
     * Good Receipt.
     *   Dr INVENTORY (gabungan per akun)
     *   Cr GRNI
     *
     * Ini murni pengakuan barang masuk gudang. Hutang ke supplier belum
     * diakui di sini dan baru diakui saat Purchase Invoice diposting.
     * submit(), stockUpdate() dan postingGL() legacy tidak diubah.
     */
    public function postJurnal(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;

        try {
            $id = $data['id'] ?? null;
            if (empty($id)) {
                $result['message'] = 'ID penerimaan barang wajib diisi.';

                return response()->json($result);
            }

            $journalService = new GoodReceiptJournalService();
            $company_id = session('id_company');

            // Status penerimaan diubah hanya setelah jurnal berhasil dibuat dan
            // diposting, supaya barang tidak ditandai selesai tanpa jurnal.
            $journal = DB::transaction(function () use ($id, $journalService, $company_id) {
                $journal = $journalService->postFromGoodReceipt($id, session('user_id'));

                $gr = GoodReceipt::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('id', $id)->first();
                if (! empty($gr)) {
                    $gr->status = 'completed';
                    $gr->save();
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

    public function showDataPOItem(Request $request)
    {
        $data = $request->all();

        return view('web.good_receipt.modal.dataproductpo', $data);
    }

    public function getListItemOutstandingPO(Request $request)
    {
        $data = $request->all();
        $company_id = session('id_company');

        try {
            $data['po_details_outstanding'] = DB::table('purchase_order_detail as pod')
                ->join('purchase_order as po', 'po.id', '=', 'pod.purchase_order')
                ->join('product as p', 'p.id', '=', 'pod.product') // opsional: kalau ada tabel products
                ->join('unit as u', 'u.id', '=', 'pod.unit')       // opsional: kalau ada tabel satuan
                ->select(
                    'pod.id',
                    'pod.purchase_order',
                    'po.code as po_code',
                    'pod.product',
                    'p.name as product_name',
                    'p.code as product_code',
                    'pod.unit',
                    'u.name as unit_name',
                    'pod.qty',
                    'pod.qty_received',
                    DB::raw('(pod.qty - IFNULL(pod.qty_received, 0)) as outstanding_qty'),
                    'pod.purchase_price',
                    'pod.subtotal',
                    'pod.status'
                )
                ->where('po.status', '!=', 'cancelled')
                ->where('pod.status', '!=', 'received')
                ->whereRaw('(pod.qty - IFNULL(pod.qty_received, 0)) > 0')
                ->where('po.id', $data['po'])
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('pod.company_id', $company_id))
                ->orderBy('po.id', 'desc')
                ->get();
        } catch (\Throwable $th) {
            echo $th->getMessage();
            exit;
        }

        return view('web.good_receipt.dataproductpo', $data);
    }
}
