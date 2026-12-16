<?php

namespace App\Http\Controllers\api\Transaction;

use App\Http\Controllers\Controller;
use App\Models\Master\AccountMapping;
use App\Models\Master\Coa;
use App\Models\Master\Currency;
use App\Models\Master\ProductUom;
use App\Models\Transaction\PurchaseInvoiceDtl;
use App\Models\Transaction\PurchaseReturn;
use App\Models\Transaction\PurchaseReturnDtl;
use App\Services\Accounting\JournalValidationException;
use App\Services\Accounting\PurchaseReturnJournalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseReturnController extends Controller
{
    public function getTableName()
    {
        return 'purchase_return';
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
                'w.name as warehouse_name',
            ])
            ->join('users as u', 'u.id', 'm.created_by')
            ->join('vendor as v', 'v.id', 'm.vendor')
            ->join('warehouse as w', 'w.id', 'm.warehouse')
            ->join('currency as c', 'c.id', 'm.currency')
            ->whereNull('m.deleted')
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id))
            ->orderBy('m.id', 'desc');
        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();
            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.code', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.return_date', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.status', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('v.nama_vendor', 'LIKE', '%' . $keyword . '%');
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

    public function submit(Request $request)
    {
        $data = $request->all();
        // echo '<pre>';
        // print_r($data);die;
        $userId = session('user_id');
        $company_id = session('id_company');
        $result = ['is_valid' => false];

        DB::beginTransaction();
        try {
            // Ambil currency IDR
            $currency = Currency::where('code', 'IDR')->first();
            if (empty($currency)) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Currency IDR tidak ditemukan.',
                ]);
            }
            $currency_id = $currency->id;

            // Ambil konfigurasi akun
            if ($data['return_type'] == 'FROM_INVOICE') {
                // Return dari invoice

                $hutangAccount = AccountMapping::where('module', 'PURCHASE_RETURN')
                    ->where('account_type', 'hutang usaha')
                    ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                    ->with('account')->first();

                $ppnAccount = AccountMapping::where('module', 'PURCHASE_RETURN')
                    ->where('account_type', 'ppn masukan')
                    ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                    ->with('account')->first();

                $invAccount = AccountMapping::where('module', 'PURCHASE_RETURN')
                    ->where('account_type', 'inventory')
                    ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                    ->with('account')->first();
            } else {
                // Return dari GR (perpetual)
                $returnAccount = AccountMapping::where('module', 'PURCHASE_RETURN')
                    ->where('account_type', 'inventory')
                    ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                    ->with('account')->first();

                $hutangAccount = AccountMapping::where('module', 'PURCHASE_RETURN')
                    ->where('account_type', 'grir')
                    ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                    ->with('account')->first();
            }

            if (! $hutangAccount || ($data['return_type'] == 'FROM_INVOICE' && (! $ppnAccount))) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Konfigurasi akun untuk Purchase Return belum lengkap.',
                ]);
            }

            // Simpan atau update header Purchase Return
            $hdr = $data['id'] == '' ? new PurchaseReturn : PurchaseReturn::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($data['id']);
            if ($data['id'] == '') {
                $hdr->code = generatePRN($company_id); // fungsi auto generate nomor retur pembelian
                $hdr->created_by = $userId;
                if ($company_id !== null && $company_id !== '') {
                    $hdr->company_id = $company_id;
                }
            } elseif (empty($hdr)) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Data Purchase Return tidak ditemukan.',
                ]);
            }

            $hdr->return_type = $data['return_type'];
            $hdr->reference_id = $data['reference_id'];
            $hdr->return_date = $data['return_date'];
            $hdr->reason = $data['reason'];
            $hdr->status = 'draft';
            $hdr->total_amount = $data['total_amount'];
            $hdr->warehouse = $data['warehouse_id'];
            $hdr->vendor = $data['vendor'];
            $hdr->currency = $currency_id;
            $hdr->updated_at = now();
            $hdr->save();

            $hdrId = $hdr->id;
            $returnNumber = $hdr->code;

            // Hapus detail lama jika ada
            PurchaseReturnDtl::where('purchase_return_id', $hdrId)
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->delete();
            // Simpan detail baru
            foreach ($data['items'] as $key => $value) {
                $detail = new PurchaseReturnDtl;
                $detail->purchase_return_id = $hdrId;
                $detail->product = $value['item_id'];
                $detail->qty = $value['qty'];
                $detail->unit = $value['unit'];
                $detail->unit_price = $value['unit_price'];
                $detail->reason = $value['reason_detail'] ?? null;
                $detail->reference_detail_id = $value['reference_detail'] ?? null;
                $detail->created_at = now();
                $detail->return_type = $data['return_type'];
                if ($company_id !== null && $company_id !== '') {
                    $detail->company_id = $company_id;
                }
                $detail->save();

                $amount = floatval($value['qty']) * floatval($value['unit_price']);

                // Posting ke General Ledger
                $reference = $returnNumber . '-ITEM-' . $value['item_id'];

                if ($data['return_type'] == 'FROM_INVOICE') {
                    // Return dari invoice
                    $invoice_dtl = PurchaseInvoiceDtl::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($value['reference_detail']);
                    if (empty($invoice_dtl)) {
                        DB::rollBack();

                        return response()->json([
                            'is_valid' => false,
                            'message' => 'Detail Purchase Invoice tidak ditemukan.',
                        ]);
                    }
                    $ppn = $invoice_dtl->tax;
                    $discount_percent = $invoice_dtl->discount_percent;
                    $discount_amount = $invoice_dtl->discount_amount / $invoice_dtl->qty;
                    $diskon_total_percent = $discount_percent * $amount / 100;

                    $discountAmount = $diskon_total_percent + $discount_amount;
                    $subtotal = $amount - $discountAmount;
                    $ppnAmount = $ppn * $subtotal / 100;
                    $grand_total = $subtotal + $ppnAmount;

                    // Debit Hutang Usaha (mengurangi kewajiban)
                    postingGL($reference, $hutangAccount->account_id, $hutangAccount->account->account_name, $hutangAccount->cd, $grand_total, $currency_id);

                    // Kredit Inventory
                    postingGL($reference, $invAccount->account_id, $invAccount->account->account_name, $invAccount->cd, $subtotal, $currency_id);

                    // Kredit PPN Masukan
                    if ($ppnAmount > 0) {
                        postingGL($reference, $ppnAccount->account_id, $ppnAccount->account->account_name, $ppnAccount->cd, $ppnAmount, $currency_id);
                    }
                } else {
                    // Return dari GR (perpetual)
                    // Debit GR/IR (mengurangi kewajiban)
                    postingGL($reference, $hutangAccount->account_id, $hutangAccount->account->account_name, $hutangAccount->cd, $amount, $currency_id);

                    // Kredit Persediaan
                    postingGL($reference, $returnAccount->account_id, $returnAccount->account->account_name, $returnAccount->cd, $amount, $currency_id);
                }

                $value['product'] = $value['item_id'];
                $qtyBaseUnit = getSmallestUnit($value['item_id'], $value['unit'], $value['qty']);
                $productUomLevel1 = ProductUom::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('product', $value['item_id'])->where('level', '1')->first();
                $qtyBaseUnit = $qtyBaseUnit['qty_in_base_unit'];
                // stockUpdate($hdrId, $data['warehouse_id'], $value['item_id'], $productUomLevel1->unit_tujuan, $qtyBaseUnit, $value, 'min', 'purchase_return');
            }

            DB::commit();
            $result['is_valid'] = true;
            $result['message'] = 'Purchase Return berhasil disimpan.';
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function confirmDelete(Request $request)
    {
        $id = $request->id; // ID Purchase Return yang akan dihapus
        $userId = session('user_id');
        $company_id = session('id_company');

        $result = ['is_valid' => false];

        DB::beginTransaction();
        try {
            // Cek data header
            $hdr = PurchaseReturn::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->find($id);
            if (! $hdr) {
                return response()->json([
                    'is_valid' => false,
                    'message' => 'Data Purchase Return tidak ditemukan.',
                ]);
            }

            // Cek apakah status masih draft atau sudah diposting
            if ($hdr->status !== 'DRAFT') {
                return response()->json([
                    'is_valid' => false,
                    'message' => 'Hanya data dengan status draft yang dapat dihapus.',
                ]);
            }

            // Journal Engine: purchase return yang sudah punya jurnal aktif tidak
            // boleh dihapus karena general ledger sudah menerima dampaknya.
            // Jurnal harus direversal lebih dulu lewat menu Transaksi > Jurnal.
            $activeJournal = (new PurchaseReturnJournalService())->getActiveJournal($hdr->id);
            if (! empty($activeJournal)) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Tidak dapat dihapus karena jurnal ' . $activeJournal->journal_no
                        . ' masih berstatus ' . $activeJournal->status
                        . '. Jurnal harus direversal terlebih dahulu.',
                ]);
            }

            $hdrId = $hdr->id;
            $returnNumber = $hdr->code;

            // Ambil detail
            $details = PurchaseReturnDtl::where('purchase_return_id', $hdrId)
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->get();

            foreach ($details as $detail) {
                // 🔹 Kembalikan stok (karena sebelumnya retur mengurangi stok)
                $qtyBaseUnit = getSmallestUnit($detail->product, $detail->unit, $detail->qty);
                $productUomLevel1 = ProductUom::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('product', $detail->product)->where('level', '1')->first();
                $qtyBaseUnit = $qtyBaseUnit['qty_in_base_unit'];

                // Tambahkan kembali stok (reverse dari "min")
                // stockUpdate(
                //     $hdrId,
                //     $hdr->warehouse,
                //     $detail->product,
                //     $productUomLevel1->unit_tujuan,
                //     $qtyBaseUnit,
                //     $detail,
                //     'add',
                //     'purchase_return_delete'
                // );

                // 🔹 Hapus jurnal GL terkait
                $reference = $returnNumber . '-ITEM-' . $detail->product;
                cancelAllGL($reference);
            }

            // 🔹 Hapus detail
            PurchaseReturnDtl::where('purchase_return_id', $hdrId)
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->delete();

            // 🔹 Hapus header
            $hdr->delete();

            DB::commit();

            $result['is_valid'] = true;
            $result['message'] = 'Purchase Return berhasil dihapus.';
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = $th->getMessage();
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
                'v.nama_vendor',
            ])
            ->join('vendor as v', 'v.id', 'm.vendor')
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

        $header = PurchaseReturn::where('id', $data['id'] ?? null)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
            ->whereNull('deleted')
            ->first();

        $data['id'] = empty($header) ? ($data['id'] ?? '') : $header->id;
        $data['return_number'] = empty($header) ? '' : $header->code;
        $data['return_status'] = empty($header) ? '' : $header->status;
        $data['return_type'] = empty($header) ? '' : $header->return_type;
        $data['is_draft'] = ! empty($header) && $header->status == 'DRAFT';

        // Journal Engine: tampilkan nomor jurnal supaya user tahu harus reversal dulu.
        $journalService = new PurchaseReturnJournalService();
        $activeJournal = $journalService->getActiveJournal($data['id']);
        $data['has_active_journal'] = ! empty($activeJournal);
        $data['journal_no'] = empty($activeJournal) ? '' : $activeJournal->journal_no;
        $data['journal_status'] = empty($activeJournal) ? '' : $activeJournal->status;

        return view('web.purchase_return.modal.confirmdelete', $data);
    }

    /**
     * Journal Engine: modal konfirmasi posting jurnal purchase return.
     */
    public function showModalPostJurnal(Request $request)
    {
        $data = $request->all();
        $company_id = session('id_company');

        $header = PurchaseReturn::where('id', $data['id'] ?? null)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
            ->whereNull('deleted')
            ->first();

        $data['return_number'] = empty($header) ? '' : $header->code;
        $data['return_total'] = empty($header) ? (float) 0 : (float) $header->total_amount;
        $data['return_status'] = empty($header) ? '' : $header->status;
        $data['return_type'] = empty($header) ? '' : $header->return_type;
        $data['vendor_name'] = empty($header)
            ? ''
            : DB::table('vendor')->where('id', $header->vendor)->value('nama_vendor');

        // Ringkasan per baris supaya user dapat meninjau akun tujuan sebelum jurnal dibuat.
        $rows = [];
        if (! empty($header)) {
            $details = PurchaseReturnDtl::where('purchase_return_id', $header->id)
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->orderBy('id')
                ->get();

            foreach ($details as $detail) {
                $product = DB::table('product')->where('id', $detail->product)->whereNull('deleted')->first();
                if (empty($product)) {
                    continue;
                }

                $source = strtoupper(trim((string) ($detail->return_type ?: $header->return_type)));
                $isFromInvoice = $source === PurchaseReturnJournalService::SOURCE_INVOICE;
                $isNonStock = (int) $product->is_stock === 0;

                $key = ($isFromInvoice ? 'AP' : 'GRNI') . '|' . ($isNonStock ? 'EXPENSE' : 'INVENTORY');
                $rows[$key] = [
                    'debit_role' => $isFromInvoice ? 'AP' : 'GRNI',
                    'credit_role' => $isNonStock ? 'EXPENSE' : 'INVENTORY',
                    'source' => $isFromInvoice ? 'Purchase Invoice' : 'Receiving',
                    'items' => ($rows[$key]['items'] ?? 0) + 1,
                    'products' => $rows[$key]['products'] ?? [],
                ];
                if (! in_array($product->name, $rows[$key]['products'], true)) {
                    $rows[$key]['products'][] = $product->name;
                }
            }
        }

        $data['journal_rows'] = array_values($rows);
        $data['detail_count'] = empty($header)
            ? 0
            : PurchaseReturnDtl::where('purchase_return_id', $header->id)
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->count();

        return view('web.purchase_return.modal.confirmpostjurnal', $data);
    }

    /**
     * Journal Engine: membuat dan mempost jurnal purchase return.
     *   Dr AP    / Cr INVENTORY  - invoice sudah masuk, AP sudah diakui
     *   Dr GRNI  / Cr INVENTORY  - baru Receiving, AP belum diakui
     *   Dr AP atau Dr GRNI / Cr EXPENSE - barang non stok yang sudah dibebankan
     *
     * Nilai perolehan diambil dari dokumen asal (Purchase Invoice atau Receiving)
     * diprorate terhadap qty retur, bukan dihitung ulang dari harga beli.
     * Status diubah menjadi POSTED hanya setelah jurnal berhasil dibuat.
     * submit() dan postingGL() legacy tidak diubah.
     */
    public function postJurnal(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;
        $company_id = session('id_company');

        try {
            $id = $data['id'] ?? null;
            if (empty($id)) {
                $result['message'] = 'ID purchase return wajib diisi.';

                return response()->json($result);
            }

            $journalService = new PurchaseReturnJournalService();

            $journal = DB::transaction(function () use ($id, $journalService, $company_id) {
                $journal = $journalService->postFromPurchaseReturn($id, session('user_id'));

                $header = PurchaseReturn::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('id', $id)->first();
                if (! empty($header) && $header->status != 'POSTED') {
                    $header->status = 'POSTED';
                    $header->save();
                }

                // AP Subledger: retur pembelian terbentuk dari jurnal yang baru di-post,
                // sehingga nominal subledger pasti sama dengan yang masuk ke general_ledgers.
                (new \App\Services\Accounting\ApSubledgerService())->syncFromJournal($journal);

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

    public function getReferences(Request $request)
    {
        $vendor = $request->get('vendor');
        $returnType = $request->get('return_type'); // FROM_GR / FROM_INVOICE
        $company_id = session('id_company');

        if ($returnType === 'FROM_GR') {
            // Ambil semua Goods Receipt milik supplier ini
            $references = DB::table('goods_receipt_header')
                ->select(
                    'goods_receipt_header.id',
                    'goods_receipt_header.gr_number as reference_number',
                    'goods_receipt_header.received_date as reference_date',
                    'goods_receipt_header.total_amount'
                )
                ->where('goods_receipt_header.vendor', $vendor)
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('goods_receipt_header.company_id', $company_id))
                ->join('purchase_order as po', 'po.id', '=', 'goods_receipt_header.purchase_order')
                ->whereNotIn('po.status', ['invoiced', 'closed', 'canceled'])
                ->whereNull('goods_receipt_header.deleted')
                ->orderByDesc('goods_receipt_header.received_date')
                ->get();
        } elseif ($returnType === 'FROM_INVOICE') {
            // Ambil semua Purchase Invoice milik supplier ini
            $references = DB::table('purchase_invoice_header')
                ->select('id', 'invoice_number as reference_number', 'invoice_date as reference_date', 'total_amount')
                ->where('vendor', $vendor)
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->whereNull('deleted')
                ->orderByDesc('invoice_date')
                ->get();
        } else {
            $references = collect([]);
        }

        return response()->json($references);
    }

    public function getReferencesDetail(Request $request)
    {
        $id = $request->get('id');
        $type = $request->get('type'); // FROM_GR atau FROM_INVOICE
        $company_id = session('id_company');

        if ($type === 'FROM_GR') {
            $subReturn = DB::table('purchase_return_detail')
                ->select('reference_detail_id', DB::raw('SUM(qty) as total_qty_returned'))
                ->where('return_type', 'FROM_GR')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->groupBy('reference_detail_id');

            $details = DB::table('goods_receipt_detail as grd')
                ->join('product as p', 'p.id', '=', 'grd.product')
                ->join('unit as u', 'u.id', '=', 'grd.unit')
                ->join('purchase_order_detail as pod', 'pod.id', '=', 'grd.purchase_order_detail')
                ->leftJoinSub($subReturn, 'prd', function ($join) {
                    $join->on('prd.reference_detail_id', '=', 'grd.id');
                })
                ->where('grd.goods_receipt_header', $id)
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('grd.company_id', $company_id))
                ->whereNull('grd.deleted')
                ->select(
                    'grd.id as gr_detail_id',
                    'p.id as item_id',
                    'p.name as item_name',
                    'u.name as unit_name',
                    'u.id as unit',
                    'grd.qty_received as qty',
                    'pod.purchase_price as unit_price',
                    DB::raw('COALESCE(prd.total_qty_returned, 0) as qty_returned')
                )
                ->get();

            $productIds = $details->pluck('item_id')->unique()->values();
            $uomMap = [];
            if ($productIds->isNotEmpty()) {
                $uoms = DB::table('product_uom as pu')
                    ->join('unit as u', 'u.id', '=', 'pu.unit_tujuan')
                    ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('pu.company_id', $company_id))
                    ->whereIn('pu.product', $productIds)
                    ->whereNull('pu.deleted')
                    ->select(
                        'pu.product',
                        'pu.unit_tujuan as unit_id',
                        'u.name as unit_name',
                        'pu.nilai_konversi_terkecil as factor'
                    )
                    ->orderBy('pu.level')
                    ->get();

                foreach ($uoms as $uom) {
                    $uomMap[$uom->product][$uom->unit_id] = [
                        'unit_id' => (int) $uom->unit_id,
                        'unit_name' => $uom->unit_name,
                        'factor' => (float) ($uom->factor > 0 ? $uom->factor : 1),
                    ];
                }
            }

            foreach ($details as $row) {
                $units = array_values($uomMap[$row->item_id] ?? []);
                $grUnitId = (int) $row->unit;

                if (! collect($units)->contains(fn ($unit) => $unit['unit_id'] === $grUnitId)) {
                    $units[] = [
                        'unit_id' => $grUnitId,
                        'unit_name' => $row->unit_name,
                        'factor' => 1,
                    ];
                }

                $row->units = $units;
                $grFactor = 1;
                foreach ($units as $unit) {
                    if ($unit['unit_id'] === $grUnitId) {
                        $grFactor = $unit['factor'];
                        break;
                    }
                }
                $row->gr_factor = $grFactor;
            }
        } elseif ($type === 'FROM_INVOICE') {
            $subReturn = DB::table('purchase_return_detail')
                ->select('reference_detail_id', DB::raw('SUM(qty) as total_qty_returned'))
                ->where('return_type', 'FROM_INVOICE')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->groupBy('reference_detail_id');

            $details = DB::table('purchase_invoice_detail as pid')
                ->join('product as p', 'p.id', '=', 'pid.product')
                ->join('purchase_order_detail as pod', 'pod.id', '=', 'pid.purchase_order_detail_id')
                ->join('unit as u', 'u.id', '=', 'pod.unit')
                ->leftJoinSub($subReturn, 'prd', function ($join) {
                    $join->on('prd.reference_detail_id', '=', 'pid.id');
                })
                ->where('pid.purchase_invoice_id', $id)
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('pid.company_id', $company_id))
                ->whereNull('pid.deleted')
                ->select(
                    'pid.id as invoice_detail_id',
                    'p.id as item_id',
                    'p.name as item_name',
                    'u.name as unit_name',
                    'u.id as unit',
                    'pid.qty as qty',
                    'pod.purchase_price as unit_price',
                    DB::raw('COALESCE(prd.total_qty_returned, 0) as qty_returned')
                )
                ->get();
        } else {
            $details = collect([]);
        }

        return response()->json($details);
    }

    public function loadInvoices(Request $request)
    {
        $data = $request->all();
        $vendorId = $data['vendor'];
        $company_id = session('id_company');
        try {
            // code...
            $data['invoices'] = DB::table('purchase_invoice_header as h')
                ->leftJoin('vendor_payment_detail as d', function ($join) use ($company_id) {
                    $join->on('d.purchase_invoice_id', '=', 'h.id')
                        ->whereNull('d.deleted');
                    if ($company_id !== null && $company_id !== '') {
                        $join->where('d.company_id', $company_id);
                    }
                })
                ->select(
                    'h.id',
                    'h.invoice_number',
                    'h.invoice_date',
                    'h.total_amount',
                    DB::raw('COALESCE(SUM(d.amount_paid), 0) as total_paid'),
                    DB::raw('(h.total_amount - COALESCE(SUM(d.amount_paid), 0)) as outstanding')
                )
                ->where('h.vendor', $vendorId)
                ->whereNull('h.deleted')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('h.company_id', $company_id))
                ->groupBy('h.id', 'h.invoice_number', 'h.invoice_date', 'h.total_amount')
                ->having('outstanding', '>', 0)
                ->get();

            // echo '<pre>';
            // print_r($data);die;

            return view('web.purchase_return.datainvoice', $data);
        } catch (\Throwable $th) {
            return $th->getMessage();
        }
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
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('pod.company_id', $company_id))
                ->where('po.status', '!=', 'cancelled')
                ->where('pod.status', '!=', 'received')
                ->whereRaw('(pod.qty - IFNULL(pod.qty_received, 0)) > 0')
                ->where('po.id', $data['po'])
                ->orderBy('po.id', 'desc')
                ->get();
        } catch (\Throwable $th) {
            echo $th->getMessage();
            exit;
        }

        return view('web.purchase_return.dataproductpo', $data);
    }
}
