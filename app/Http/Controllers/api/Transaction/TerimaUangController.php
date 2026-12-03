<?php

namespace App\Http\Controllers\api\Transaction;

use App\Http\Controllers\Controller;
use App\Models\Master\AccountMapping;
use App\Models\Master\Currency;
use App\Models\Transaction\PackingList;
use App\Models\Transaction\PackingListDo;
use App\Models\Transaction\PackingListSalesman;
use App\Models\Transaction\PackingListSalesmanInvoice;
use App\Models\Transaction\ReceivePaymentDetail;
use App\Models\Transaction\ReceivePaymentHeader;
use App\Models\Transaction\SalesOrderHeader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TerimaUangController extends Controller
{
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
    }

    public function submit(Request $request)
    {
        $data = $request->all();
        $userId = session('user_id');
        $company_id = session('id_company');
        $result = ['is_valid' => false];


        // echo "<pre>";
        // print_r($data);
        // die;
        DB::beginTransaction();
        try {

            $kasBesar = AccountMapping::where('module', 'RECEIVED_CASH')
                ->where('account_type', 'kas besar')
                ->where('remarks', $data['type'])
                ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                ->with('account') // kalau kamu pakai relasi
                ->first();

            $terimaUangAcc = AccountMapping::where('module', 'RECEIVED_CASH')
                ->where('account_type', $data['type'] == 'pending' ? 'penerimaan uang' : 'bank')
                ->where('remarks', $data['type'])
                ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                ->with('account')
                ->first();


            if (!$kasBesar || !$terimaUangAcc) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Konfigurasi akun untuk Terima Uang belum lengkap.',
                ]);
            }

            $exisReceived = ReceivePaymentHeader::where('salesman', $data['salesman'])->where('visit_date', $data['visit_date'])
                ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                ->first();
            $header = empty($exisReceived) ? new ReceivePaymentHeader() : $exisReceived;

            // Tentukan set invoice yang termasuk PL terpilih agar submit satu PL
            // tidak menghapus data PL lain pada salesman & tanggal yang sama.
            $packingList = $data['packing_list'] ?? null;
            $plInvoiceIds = [];
            if (!empty($packingList) && $packingList !== 'admin') {
                if (substr($packingList, 0, 2) === 'PL') {
                    $pl = PackingList::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                        ->where('packing_list_no', $packingList)->first();
                    if ($pl) {
                        $plInvoiceIds = PackingListDo::join('delivery_order_header as doh', 'doh.id', 'packing_list_do.delivery_order_id')
                            ->join('sales_order_headers as soh', 'soh.id', 'doh.so_id')
                            ->join('sales_invoice_header as sih', function ($q) {
                                return $q->on('sih.sales_order', 'doh.so_id')->whereNull('sih.deleted');
                            })
                            ->where('packing_list_do.packing_list_id', $pl->id)
                            ->pluck('sih.id')->toArray();
                    }
                } elseif (substr($packingList, 0, 2) === 'PT') {
                    $pl = PackingListSalesman::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                        ->where('packing_list_no', $packingList)->first();
                    if ($pl) {
                        $plInvoiceIds = PackingListSalesmanInvoice::where('packing_list_id', $pl->id)
                            ->pluck('invoice_id')->toArray();
                    }
                }
            }

            if (empty($exisReceived)) {
                $header->code = generateNoReceivedCashier($company_id);
                $header->created_by = $userId;
                $header->status = 'PENDING';
                if ($company_id !== null && $company_id !== '') {
                    $header->company_id = $company_id;
                }
            } else {
                if ($header->status == 'POSTED') {
                    DB::rollBack();
                    return response()->json([
                        'is_valid' => false,
                        'message' => 'Data sudah di posting',
                    ]);
                }
                $header->status = strtoupper($data['type']);
            }


            $header->receive_date = date('Y-m-d');
            $header->salesman = $data['salesman'];
            $header->visit_date = $data['visit_date'];
            $header->total_amount = empty($exisReceived) ? 0 : $header->total_amount;
            $header->type_trans = 'salesman';
            if (!empty($packingList)) {
                $header->pl_number = $packingList;
            }
            $header->save();

            $hdrId = $header->id;


            $total_amount = 0;

            $isPackingListSelected = !empty($packingList) && $packingList !== 'admin';
            if ($isPackingListSelected && !empty($plInvoiceIds)) {
                ReceivePaymentDetail::where('receive_id', $hdrId)
                    ->whereIn('invoice_id', $plInvoiceIds)
                    ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                    ->delete();
            } elseif (!$isPackingListSelected) {
                // perilaku asli: submit tanpa PL mengganti seluruh detail header
                ReceivePaymentDetail::where('receive_id', $hdrId)
                    ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                    ->delete();
            } else {
                $submittedInvoiceIds = collect($data['items'])->pluck('invoice_id')->filter()->all();
                if (!empty($submittedInvoiceIds)) {
                    ReceivePaymentDetail::where('receive_id', $hdrId)
                        ->whereIn('invoice_id', $submittedInvoiceIds)
                        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                        ->delete();
                }
            }

            $line = (int) (ReceivePaymentDetail::where('receive_id', $hdrId)
                ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                ->max('line_no') ?? 0) + 1;
            foreach ($data['items'] as $key => $value) {
                $value['amount_paid'] = $value['amount_paid'] == '' ? 0 : $value['amount_paid'];
                $detail = new ReceivePaymentDetail();
                $detail->receive_id = $hdrId;
                $detail->invoice_id = $value['invoice_id'];
                $detail->amount_paid = $value['amount_paid'];
                $detail->payment_type = $value['payment_type'] ?? 'CASH';
                $detail->line_no = $line++;
                if ($company_id !== null && $company_id !== '') {
                    $detail->company_id = $company_id;
                }
                $detail->save();

                $total_amount += $value['amount_paid'];
            }

            $total_amount = (float) ReceivePaymentDetail::where('receive_id', $hdrId)
                ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                ->sum('amount_paid');
            $header->total_amount = $total_amount;
            $header->save();

            $reference = $header->code;
            if (!empty($exisReceived)) {
                if ($data['type'] == 'pending') {
                    cancelAllGL($reference);
                }
            }

            $currency = Currency::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('code', 'IDR')->first();
            $currencyId = $currency->id;
            postingGL($reference, $kasBesar->account_id, $kasBesar->account->account_name, $kasBesar->cd, ($total_amount), $currencyId);
            postingGL($reference, $terimaUangAcc->account_id, $terimaUangAcc->account->account_name, $terimaUangAcc->cd, ($total_amount), $currencyId);

            DB::commit();
            $result['is_valid'] = true;
            $result['message'] = 'Terima Uang berhasil disimpan';
            $result['so_id'] = $hdrId;
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['is_valid'] = false;
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }
}
