<?php

use App\Http\Controllers\api\Messaging\FcmController;
use App\Models\Master\AccountMapping;
use App\Models\Master\Actor;
use App\Models\Master\Currency;
use App\Models\Master\Customer;
use App\Models\Master\DocumentTransaction;
use App\Models\Master\PricePNBP;
use App\Models\Master\ProductUom;
use App\Models\Master\ProductUomPrice;
use App\Models\Master\RoutingPermission;
use App\Models\Master\RoutingReminder;
use App\Models\Master\Users;
use App\Models\Master\UsersPermission;
use App\Models\Transaction\DeliveryOrderDtl;
use App\Models\Transaction\DeliveryOrderHeader;
use App\Models\Transaction\GeneralLedger;
use App\Models\Transaction\GoodReceipt;
use App\Models\Transaction\GoodReceiptDtl;
use App\Models\Transaction\ProductAdjustmentStock;
use App\Models\Transaction\ProductAdjustmentStockDtl;
use App\Models\Transaction\ProductUomCost;
use App\Models\Transaction\SalesInvoiceDtl;
use App\Models\Transaction\SalesOrderDetail;
use App\Models\Transaction\SalesReturnDtl;
use App\Models\Transaction\SalesReturnHdr;
use App\Models\Transaction\StockCard;
use App\Models\Transaksi\NotificationCenter;
use App\RequestCertificate;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

function digit_count($length, $value)
{
    while (strlen($value) < $length) {
        $value = '0' . $value;
    }

    return $value;
}

function generateNoDocument($company_id = null)
{
    $no = 'DOC' . date('y') . strtoupper(date('M'));
    $data = DB::table('document')->where('no_document', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('no_document', 'desc')->get()->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->no_document);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    return $no;
}

function getRomawiMonth($date = '')
{
    $month = $date == '' ? date('m') : date('m', strtotime($date));
    $month = intval($month);
    $romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    return $romawi[$month];
}

/**
 * Menempelkan company_id ke sebuah model Eloquent.
 *
 * Kolom company_id di database bersifat NOT NULL DEFAULT 1, jadi menulis null
 * akan membuat INSERT/UPDATE gagal. Bila company aktif tidak diketahui
 * (session kosong / route tanpa login), kolom dibiarkan tidak berubah sehingga
 * nilai DEFAULT database yang berlaku, sama seperti sebelum scoping tenant.
 *
 * @param  mixed  $model
 * @param  mixed  $company_id  null = ambil dari session
 * @return mixed
 */
function setCompanyId($model, $company_id = null)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }

    if ($company_id !== null && $company_id !== '') {
        $model->company_id = $company_id;
    }

    return $model;
}

function generateCodeProduct($company_id = null)
{
    $no = 'PROD-' . strtoupper(date('m')) . date('y');
    $data = DB::table('product')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->where('code', 'LIKE', '%' . $no . '%')->orderBy('code', 'desc')->get()->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->code);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateCodeCustomer()
{
    $no = 'CUST' . strtoupper(date('m')) . date('y');
    $data = DB::table('customer')->where('code', 'LIKE', '%' . $no . '%')->orderBy('code', 'desc')->get()->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->code);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateCodePengajuanLimitTop($company_id = null)
{
    $no = 'PLT' . strtoupper(date('m')) . date('y');
    $data = DB::table('customer_limit_top')->where('code', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('code', 'desc')->get()->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->code);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    return $no;
}

function generateVPN($company_id = null)
{
    $no = 'VP' . strtoupper(date('m')) . date('y');
    $data = DB::table('vendor_payment_header')
        ->where('payment_number', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('payment_number', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->payment_number);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generatePRN($company_id = null)
{
    $no = 'RE-' . strtoupper(date('m')) . date('y');
    $data = DB::table('purchase_return')
        ->where('code', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('code', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->code);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateCodePresence($company_id = null)
{
    $no = 'AB-' . strtoupper(date('m')) . date('y');
    $data = DB::table('purchase_return')->where('code', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('code', 'desc')->get()->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->code);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoPO($company_id = null)
{
    $no = 'PO' . strtoupper(date('m')) . date('y');
    $data = DB::table('purchase_order')
        ->where('code', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('code', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->code);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoSO($company_id = null)
{
    $no = 'SO' . strtoupper(date('m')) . date('y');
    $data = DB::table('sales_order_headers')
        ->where('so_number', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('so_number', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->so_number);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoAdjStock($company_id = null)
{
    $no = 'ADJ' . strtoupper(date('m')) . date('y');
    $data = DB::table('product_adjustment_stock_header')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->where('code', 'LIKE', '%' . $no . '%')->orderBy('code', 'desc')->get()->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->code);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoDO($company_id = null)
{
    $no = 'DO' . strtoupper(date('m')) . date('y');
    $data = DB::table('delivery_order_header')
        ->where('do_number', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('do_number', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->do_number);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoSI($company_id = null)
{
    $no = 'SI' . strtoupper(date('m')) . date('y');
    $data = DB::table('sales_invoice_header')
        ->where('invoice_number', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('invoice_number', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->invoice_number);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoSP($company_id = null)
{
    $no = 'SP' . strtoupper(date('m')) . date('y');
    $data = DB::table('sales_payment_header')
        ->where('payment_code', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('payment_code', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->payment_code);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoPL($company_id = null)
{
    $no = 'PL' . strtoupper(date('m')) . date('y');
    $data = DB::table('packing_list')
        ->where('packing_list_no', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('packing_list_no', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->packing_list_no);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoPLTagihan($company_id = null)
{
    $no = 'PT' . strtoupper(date('m')) . date('y');
    $data = DB::table('packing_list_salesman')
        ->where('packing_list_no', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('packing_list_no', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->packing_list_no);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoReceivedCashier($company_id = null)
{
    $no = 'RCC' . strtoupper(date('m')) . date('y');
    $data = DB::table('receive_payment_header')
        ->where('code', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('code', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->code);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoReturn($company_id = null)
{
    $no = 'SR' . strtoupper(date('m')) . date('y');
    $data = DB::table('sales_return')
        ->where('return_number', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('return_number', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->return_number);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoCN($company_id = null)
{
    $no = 'CN' . strtoupper(date('m')) . date('y');
    $data = DB::table('credit_note')
        ->where('credit_note_number', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('credit_note_number', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->credit_note_number);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoJournal($prefix = 'JV', $company_id = null)
{
    $no = $prefix . strtoupper(date('m')) . date('y');
    $data = DB::table('journal_headers')
        ->where('journal_no', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('journal_no', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->journal_no);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoReturOther($company_id = null)
{
    $no = 'RH' . strtoupper(date('m')) . date('y');
    $data = DB::table('sales_retur_of_consigment')
        ->where('return_number', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('return_number', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->return_number);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateNoRoutePlan($company_id = null)
{
    $no = 'RP' . strtoupper(date('m')) . date('y');
    if ($company_id === null || $company_id === '') {
        $company_id = session('id_company');
    }
    $data = DB::table('sales_plan_header')->where('plan_code', 'LIKE', '%' . $no . '%')
        ->where('company_id', $company_id)
        ->orderBy('plan_code', 'desc')->get()->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->plan_code);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generatePlanCode()
{
    $no = 'SO' . strtoupper(date('m')) . date('y');
    $data = DB::table('sales_plan_header')->where('plan_code', 'LIKE', '%' . $no . '%')->orderBy('plan_code', 'desc')->get()->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->plan_code);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generateGrNumber($company_id = null)
{
    $no = 'GR' . strtoupper(date('m')) . date('y');
    $data = DB::table('goods_receipt_header')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->where('gr_number', 'LIKE', '%' . $no . '%')->orderBy('gr_number', 'desc')->get()->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->gr_number);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function generatePINumber($company_id = null)
{
    $no = 'PI' . strtoupper(date('m')) . date('y');
    $data = DB::table('purchase_invoice_header')
        ->where('invoice_number', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('invoice_number', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->invoice_number);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    // dd($no);
    return $no;
}

function cekStatusRequest($id_req)
{
    $data_status = [];
    $data_req = RequestCertificate::with(['RequestContract'])->find($id_req);

    foreach ($data_req->RequestContract as $key => $value) {
        $data_status[] = $value->status;
    }

    $statusCount = [];
    foreach ($data_status as $status) {
        $statusCount[$status] = isset($statusCount[$status]) ? $statusCount[$status] + 1 : 1;
    }
    // dd($data_status);
    // Check for DRAFT status and != DRAFT
    if (in_array('DRAFT', $data_status) && array_diff($data_status, ['DRAFT'])) {
        return 'ON PROCESS';
    }
    // jika masih ada status APPROVE maka buat APPROVE saja
    if (in_array('APPROVE', $data_status)) {
        return 'ON PROCESS';
    }
    // jika masih ada status DONE maka buat DONE saja
    if (in_array('DONE', $data_status)) {
        return 'DONE';
    }
    // jika masih ada status COMPLETE maka buat COMPLETE saja
    if (in_array('COMPLETE', $data_status)) {
        return 'COMPLETE';
    }

    $mostFrequentStatus = '';
    $maxCount = 0;
    foreach ($statusCount as $status => $count) {
        if ($count > $maxCount) {
            $maxCount = $count;
            $mostFrequentStatus = $status;
        }
    }
    // dd($statusCount);
    // Periksa apakah semua jumlah status sama
    $uniqueCounts = array_unique(array_values($statusCount));
    // dd($mostFrequentStatus);
    if (count($uniqueCounts) == 1) {
        return $mostFrequentStatus;
    }

    // dd($mostFrequentStatus);
    return $mostFrequentStatus;
}

function generateNoPayment($company_id = null)
{
    $no = 'PAY' . strtoupper(date('m')) . date('y');
    $data = DB::table('payment_invoice')
        ->where('no_payment', 'LIKE', '%' . $no . '%')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->orderBy('no_payment', 'desc')
        ->get()
        ->toArray();

    $seq = 1;
    if (! empty($data)) {
        $data = current($data);
        $seq = str_replace($no, '', $data->no_payment);
        $seq = intval($seq) + 1;
    }

    $seq = digit_count(4, $seq);
    $no .= $seq;

    return $no;
}

function sendFonteNotification($phoneNumber, $message)
{
    $client = new Client;
    $apiKey = env('FONTE_API_KEY');
    // dd($apiKey);
    try {
        $response = $client->post('https://api.fonnte.com/send', [
            'headers' => [
                'Authorization' => $apiKey,
            ],
            'form_params' => [
                'target' => $phoneNumber,
                'message' => $message,
                'countryCode' => '62',
            ],
        ]);

        $status = json_decode($response->getBody(), true);
        Log::info('Fonnte API Response: ' . json_encode($status));

        if (! $status['status']) {
            throw new \Exception('Failed to send WhatsApp message.');
        }
    } catch (\Exception $e) {
        throw new \Exception('Fonnte API error: ' . $e->getMessage());
    }
}

function cari_biaya_barang($nilai_barang)
{
    // Contoh data array yang diberikan
    $data_biaya = PricePNBP::get()->toArray();

    // Lakukan pencarian
    foreach ($data_biaya as $row) {
        if ($nilai_barang >= $row['batas_bawah'] && $nilai_barang <= $row['batas_atas']) {
            return $row['biaya'];
        }
    }

    // Jika tidak ditemukan data yang cocok
    return 'Nilai barang tidak ditemukan dalam rentang yang ada.';
}

function getEmployee($user_id = 0)
{
    $kry = Users::where('users.id', $user_id)
        ->select(['k.*'])
        ->join('karyawan as k', 'k.nik', 'users.nik')
        ->whereNull('k.deleted')
        ->first();

    return $kry;
}

function routingCreate($menu = 0, $prevState = null, $group = null, $from_id = 0)
{
    $data = RoutingPermission::where('routing_permission.menu', $menu)
        ->where(
            'routing_permission.prev_state',
            $prevState
        )
        ->where(
            'routing_permission.group',
            $group
        )
        ->select(['routing_permission.*', 'm.nama as nama_menu'])
        ->join('menu as m', 'm.id', 'routing_permission.menu')
        ->whereNull('routing_permission.deleted')
        ->where('routing_permission.is_active', '1');
    if ($from_id != 0) {
        $data = $data->where('routing_permission.routing_header', $from_id);
    }
    $data = $data->first();

    if (! empty($data)) {
        $apiFcm = new FcmController;
        $params['user_id'] = $data->users;
        $params['title'] = 'Informasi';
        $params['body'] = 'Terdapat Pemberitahuan Approval Module ' . $data->nama_menu . ' Silakan Buka dan Approval Melalui Web';
        $fcm = $apiFcm->sendFcmNotificationSystem($params);
    }

    return $data;
}

function routingAcc($users = 0, $menu = 0, $prev_step = '', $group = null, $from_id = 0)
{
    $data = RoutingPermission::where('routing_permission.menu', $menu)
        ->select(['routing_permission.*', 'm.nama as nama_menu'])
        ->join('menu as m', 'm.id', 'routing_permission.menu')
        ->where('routing_permission.prev_state', $prev_step)
        ->where(
            'routing_permission.group',
            $group
        )
        ->whereNull('routing_permission.deleted')
        ->where('routing_permission.is_active', '1')
        ->orderBy('routing_permission.state', 'asc');
    if ($from_id != 0) {
        $data->where('routing_permission.routing_header', $from_id);
    }
    $data = $data->first();

    if (! empty($data)) {
        $apiFcm = new FcmController;
        $params['user_id'] = $data->users;
        $params['title'] = 'Informasi';
        $params['body'] = 'Terdapat Pemberitahuan Approval Module ' . $data->nama_menu . ' Silakan Buka dan Approval Melalui Web';
        $apiFcm->sendFcmNotificationSystem($params);
    }

    return $data;
}

function checkIsLastRouting($users = 0, $menu = 0, $prev_step = '', $group = null, $from_id = 0)
{
    $data = RoutingPermission::where('routing_permission.menu', $menu)
        ->select(['routing_permission.*', 'm.nama as nama_menu'])
        ->where(
            'routing_permission.group',
            $group
        )
        ->join('menu as m', 'm.id', 'routing_permission.menu')
        ->whereNull('routing_permission.deleted')
        ->where('routing_permission.is_active', '1')
        ->orderBy('routing_permission.state', 'desc');
    if ($from_id != 0) {
        $data->where('routing_permission.routing_header', $from_id);
    }
    $data = $data->first();

    if (! empty($data)) {
        if ($data->prev_state == $prev_step) {
            return true;
        }

        return false;
    }

    return false;
}

function createLogTransaction($users = 0, $code = '0', $desc = '', $remarks = null, $state = null)
{
    $actor = new Actor;
    $actor->users = $users;
    $actor->content = $desc;
    $actor->action = $desc;
    $actor->save();
    $actorId = $actor->id;

    $log = new DocumentTransaction;
    $log->actors = $actorId;
    $log->no_document = $code;
    $log->remarks = $remarks;
    $log->state = $state;
    setCompanyId($log, session('id_company'));
    $log->save();
}

function routingReminder($users = 0, $menu = 0, $code = '', $state = 'COMPLETED', $primary = 0, $remarks = '', $from_id = 0)
{
    $routingReminder = RoutingReminder::whereNull('routing_reminder.deleted')
        ->select(['routing_reminder.*', 'm.nama as nama_menu'])
        ->join('menu as m', 'm.id', 'routing_reminder.menu')
        ->where('routing_reminder.menu', $menu);

    $routingReminder = $routingReminder->get()->toArray();
    // echo '<pre>';
    // print_r($routingReminder);die;

    $resultRoutingMessage['is_valid'] = true;
    NotificationCenter::where('notification_center.menu', $menu)->where('no_document', $code)
        ->where('notification_center.primary_key', $primary)
        ->whereNull('notification_center.read_date')
        ->delete();
    $remindersSave = [];
    foreach ($routingReminder as $key => $value) {
        $notificationCenter = new NotificationCenter;
        $notificationCenter->menu = $menu;
        $notificationCenter->no_document = $code;
        $notificationCenter->primary_key = $primary;
        $notificationCenter->state = $state;
        $notificationCenter->creator = $users;
        $notificationCenter->to_users = $value['users'];
        $notificationCenter->remarks = $remarks;
        $notificationCenter->redirect_link = $remarks . '/detail?id=' . $primary;
        $notificationCenter->save();
        $remindersSave[] = $notificationCenter->id;

        try {
            $apiFcm = new FcmController;
            $params['user_id'] = $value['users'];
            $params['title'] = 'Informasi';
            $params['body'] = 'Terdapat Pemberitahuan Reminder Module ' . $value['nama_menu'] . ' Silakan Buka dan Reminder Melalui Web';
            $resultRoutingMessage['fcm_result'] = $apiFcm->sendFcmNotificationSystem($params);
        } catch (\Throwable $th) {
            $resultRoutingMessage['fcm_result'] = $th->getMessage();
        }
    }

    $resultRoutingMessage['notif_center_ids'] = $remindersSave;

    return $resultRoutingMessage;
}

function reminderToCreatorTransaction($users = 0, $menu = 0, $code = '', $state = 'COMPLETED', $primary = 0, $remarks = '', $to_users = 0)
{
    NotificationCenter::where('notification_center.menu', $menu)->where('no_document', $code)
        ->where('notification_center.primary_key', $primary)
        ->select(['notification_center.*', 'm.nama as nama_menu'])
        ->join('menu as m', 'm.id', 'notification_center.menu')
        ->whereNull('notification_center.read_date')
        ->where('notification_center.to_users', $users)
        ->delete();

    $notificationCenter = new NotificationCenter;
    $notificationCenter->menu = $menu;
    $notificationCenter->no_document = $code;
    $notificationCenter->primary_key = $primary;
    $notificationCenter->state = $state;
    $notificationCenter->creator = $users;
    $notificationCenter->to_users = $to_users;
    $notificationCenter->remarks = $remarks;
    $notificationCenter->redirect_link = $remarks . '/ubah?id=' . $primary;
    $notificationCenter->save();

    $apiFcm = new FcmController;
    $params['user_id'] = $to_users;
    $params['title'] = 'Informasi';
    $params['body'] = 'Terdapat Pemberitahuan Reminder Module ' . $remarks . ' Silakan Buka dan Reminder Melalui Web';
    $apiFcm->sendFcmNotificationSystem($params);
}

function reminderToRolesTransaction($users = 0, $menu = 0, $code = '', $state = 'UPDATED', $primary = 0, $remarks = '', $group = '')
{
    if ($group != '') {
        $dataGroup = Users::whereNull('users.deleted')
            ->join('users_group as ug', 'ug.id', 'users.user_group')
            ->where('ug.group', $group)
            ->select(['users.*'])
            ->get()->toArray();

        $idUsers = collect($dataGroup)->pluck('id')->toArray();
        NotificationCenter::where('notification_center.menu', $menu)->where('no_document', $code)
            ->where('notification_center.primary_key', $primary)
            ->select(['notification_center.*', 'm.nama as nama_menu'])
            ->join('menu as m', 'm.id', 'notification_center.menu')
            ->whereNull('notification_center.read_date')
            ->whereIn('notification_center.to_users', $idUsers)
            ->delete();

        foreach ($idUsers as $key => $value) {
            $to_users = $value;
            $notificationCenter = new NotificationCenter;
            $notificationCenter->menu = $menu;
            $notificationCenter->no_document = $code;
            $notificationCenter->primary_key = $primary;
            $notificationCenter->state = $state;
            $notificationCenter->creator = $users;
            $notificationCenter->to_users = $to_users;
            $notificationCenter->remarks = $remarks;
            $notificationCenter->redirect_link = $remarks . '/detail?id=' . $primary . '&backto=dashboard';
            $notificationCenter->save();

            $apiFcm = new FcmController;
            $params['user_id'] = $to_users;
            $params['title'] = 'Informasi';
            $params['body'] = 'Terdapat Pemberitahuan Reminder Module ' . $remarks . ' Silakan Buka dan Reminder Melalui Web';
            $apiFcm->sendFcmNotificationSystem($params);
        }
    }
}

function updateReadNotification($menu = 0, $primary = 0)
{
    NotificationCenter::where('menu', $menu)
        ->where('primary_key', $primary)
        ->whereNull('read_date')
        ->where('to_users', session('user_id'))
        ->update(['read_date' => date('Y-m-d H:i:s')]);
}

function setSessionUserFromApp($user_id = 0)
{
    $userdata = DB::table('users as usr')
        ->select([
            'usr.*',
            'ha.group as akses',
            'kry.company',
            'ut.nama_company',
            'kry.nama_lengkap',
            'kry.group as group_karyawan',
            'dic.keterangan as group_karyawan_name',
        ])
        ->join('karyawan as kry', 'kry.nik', 'usr.nik')
        ->join('company as ut', 'ut.id', 'kry.company')
        ->join('users_group as ha', 'ha.id', '=', 'usr.user_group')
        ->leftJoin('dictionary as dic', 'dic.term_id', '=', 'kry.group')
        ->where('usr.id', $user_id)
        ->whereNull('usr.deleted')
        ->first();

    if (! empty($userdata)) {
        $dataMenu = UsersPermission::where('users_permissions.users_group', $userdata->user_group)
            ->select([
                'users_permissions.*',
                'am.nama as menu',
            ])
            ->join('menu as am', 'am.id', '=', 'users_permissions.menu')
            ->whereNull('users_permissions.deleted')
            ->get()->toArray();

        $result_akses = [];
        foreach ($dataMenu as $key => $value) {
            $value['id_menu'] = strtolower(str_replace(' ', '_', $value['menu']));
            $result_akses[$value['id_menu']] = $value;
        }

        Session::put('user_id', $userdata->id);
        Session::put('group', $userdata->group_karyawan);
        Session::put('group_karyawan', $userdata->group_karyawan);
        Session::put('group_karyawan_name', $userdata->group_karyawan_name);
        Session::put('nama_lengkap', $userdata->nama_lengkap);
        Session::put('username', $userdata->username);
        Session::put('akses', $userdata->akses);
        Session::put('nik', $userdata->nik);
        Session::put('id_company', $userdata->company ?? '');
        Session::put('area_kerja', $userdata->nama_company ?? '');
        Session::put('akses_menu', json_encode($result_akses));
    }
}

function terbilang($angka)
{
    $angka = (int) round($angka);

    if ($angka < 0) {
        return 'minus ' . terbilang(abs($angka));
    }

    $huruf = [
        '',
        'satu',
        'dua',
        'tiga',
        'empat',
        'lima',
        'enam',
        'tujuh',
        'delapan',
        'sembilan',
        'sepuluh',
        'sebelas',
    ];

    if ($angka === 0) {
        return 'nol';
    }

    return trim(_terbilang($angka, $huruf));
}

function _terbilang(int $n, array $huruf): string
{
    if ($n < 12) {
        return $huruf[$n];
    } elseif ($n < 20) {
        return $huruf[$n - 10] . ' belas';
    } elseif ($n < 100) {
        return $huruf[intdiv($n, 10)] . ' puluh ' . _terbilang($n % 10, $huruf);
    } elseif ($n < 200) {
        return 'seratus ' . _terbilang($n - 100, $huruf);
    } elseif ($n < 1000) {
        return $huruf[intdiv($n, 100)] . ' ratus ' . _terbilang($n % 100, $huruf);
    } elseif ($n < 2000) {
        return 'seribu ' . _terbilang($n - 1000, $huruf);
    } elseif ($n < 1000000) {
        return _terbilang(intdiv($n, 1000), $huruf) . ' ribu ' . _terbilang($n % 1000, $huruf);
    } elseif ($n < 1000000000) {
        return _terbilang(intdiv($n, 1000000), $huruf) . ' juta ' . _terbilang($n % 1000000, $huruf);
    } elseif ($n < 1000000000000) {
        return _terbilang(intdiv($n, 1000000000), $huruf) . ' miliar ' . _terbilang($n % 1000000000, $huruf);
    } else {
        return _terbilang(intdiv($n, 1000000000000), $huruf) . ' triliun ' . _terbilang($n % 1000000000000, $huruf);
    }
}

function postingGL($reference = '', $account_id = 0, $account_name = '', $dc = '', $amount = 0, $currency = 1, $desc = '', $user_id = '', $company_id = null)
{
    $postingDate = now();

    if ($company_id === null) {
        $company_id = session('id_company');
    }

    $exist = GeneralLedger::where('reference', $reference)->where('account_id', $account_id)
        ->where('dc', $dc)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->first();

    $userId = 0;
    $post = empty($exist) ? new GeneralLedger : $exist;
    $post->posting_date = $postingDate;
    $post->reference = $reference;
    $post->account_id = $account_id;
    $post->account_name = $account_name;
    $post->dc = $dc;
    $post->amount = $amount;
    $post->currency = $currency;
    $post->description = $desc;
    $post->created_by = $user_id == '' ? $userId : $user_id;
    if (empty($exist) && $company_id !== null && $company_id !== '') {
        $post->company_id = $company_id;
    }
    $post->save();
}

function cancelGL($reference = '', $account_id = 0, $account_name = '', $dc = '', $amount = 0, $currency = 1, $desc = '', $company_id = null)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }

    GeneralLedger::where('reference', $reference)->where('account_id', $account_id)
        ->where('dc', $dc)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->delete();
}

function cancelAllGL($reference = '', $company_id = null)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }

    GeneralLedger::where('reference', $reference)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->delete();
}

function updateAllGL($reference = '', $to_reference = '', $company_id = null)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }

    GeneralLedger::where('reference', $to_reference)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->update(['reference' => $reference]);
}

function getGeneralLedger($reference = '', $company_id = null)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }

    $general_ledgers = DB::table('general_ledgers as gl')
        ->join('coa as c', 'c.id', '=', 'gl.account_id')
        ->select('gl.*', 'c.account_code', 'c.account_name as account_name_coa')
        ->where('gl.reference', 'like', "%{$reference}%")
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('gl.company_id', $company_id))
        ->orderBy('gl.posting_date')
        ->orderBy('gl.id')
        ->get();

    return $general_ledgers;
}

function hitungKonversiKeSatuanTerkecil($product_uom, $unit, &$cache = [])
{
    if (isset($cache[$unit])) {
        return $cache[$unit];
    }

    $uom = $product_uom->firstWhere('unit_tujuan', $unit);

    if (!$uom) {
        return 0;
    }

    // Base case: satuan terkecil (tidak punya parent / level 1)
    if (!$uom->nilai_konversi_terkecil) {
        $cache[$unit] = 1;
        return 1;
    }

    // Recursive case: nilai_konversi (ke parent) dikali konversi parent ke satuan terkecil
    $nilaiKeParent = $uom->nilai_konversi_terkecil;
    $parentKeTerkecil = hitungKonversiKeSatuanTerkecil($product_uom, $uom->nilai_konversi_terkecil, $cache);

    $hasil = $nilaiKeParent * $parentKeTerkecil;
    $cache[$unit] = $hasil;

    return $hasil;
}

function konversiSatuan($productId, $unitDari, $unitKe, $qty = 1, $company_id = null)
{
    $product_uom = ProductUom::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->whereNull('deleted')
        ->where('product', $productId)
        ->orderBy('level')
        ->get();

    $cache = [];

    $konversiDari = hitungKonversiKeSatuanTerkecil($product_uom, $unitDari, $cache);
    $konversiKe = hitungKonversiKeSatuanTerkecil($product_uom, $unitKe, $cache);

    if (!$konversiDari || !$konversiKe) {
        return null;
    }

    // qty dalam satuan terkecil, lalu dikonversi ke satuan tujuan
    return ($qty * $konversiDari) / $konversiKe;
}

function totalKeSatuanTerkecil($product_uom, array $inputs)
{
    $total = 0;

    foreach ($inputs as $input) {
        $uom = $product_uom->firstWhere('unit_tujuan', $input['unit']);

        if (!$uom) {
            continue;
        }

        $total += $input['qty'] * $uom->nilai_konversi_terkecil;
    }

    return $total;
}

function pecahDariSatuanTerkecil($product_uom, $totalTerkecil)
{
    // Urutkan dari konversi TERBESAR ke TERKECIL
    $uomUrut = $product_uom->sortByDesc('nilai_konversi_terkecil');

    $hasil = [];
    $sisa = $totalTerkecil;

    foreach ($uomUrut as $uom) {
        $konversi = $uom->nilai_konversi_terkecil;

        if (!$konversi) {
            continue;
        }

        $qtyUnitIni = intdiv((int) round($sisa), (int) $konversi);
        $hasil[$uom->unit_tujuan] = $qtyUnitIni;

        $sisa -= $qtyUnitIni * $konversi;
    }

    return $hasil;
}

function normalisasiQtyUom($productId, array $inputs, $company_id = null)
{
    $product_uom = ProductUom::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->whereNull('deleted')
        ->where('product', $productId)
        ->orderBy('level')
        ->get();

    $totalTerkecil = totalKeSatuanTerkecil($product_uom, $inputs);

    return pecahDariSatuanTerkecil($product_uom, $totalTerkecil);
}

function hitungHargaPerSatuan($price, $product_uom, $unitTerbesar, $unitTujuan, &$cache = [])
{
    $konversiTerbesar = hitungKonversiKeSatuanTerkecil($product_uom, $unitTerbesar, $cache);
    $konversiTujuan = hitungKonversiKeSatuanTerkecil($product_uom, $unitTujuan, $cache);

    if (!$konversiTerbesar) {
        return 0;
    }

    return ($price / $konversiTerbesar) * $konversiTujuan;
}

function getSmallestUnit($productId, $fromUnitId, $qty = 1, $company_id = null)
{
    $multiplier = 1;
    $currentUnit = $fromUnitId;

    while (true) {
        // Ambil konversi dari unit saat ini
        $conversion = DB::table('product_uom')
            ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
            ->where('product', $productId)
            ->where('unit_tujuan', $currentUnit)
            ->whereNull('deleted')
            ->first();

        if (! $conversion || $conversion->level == 1) {
            // tidak ada konversi lebih lanjut, unit saat ini = unit terkecil
            $baseUnit = $currentUnit;
            break;
        }

        // Kalikan nilai konversi
        $multiplier *= $conversion->nilai_konversi;

        // Lanjut ke level berikutnya
        $currentUnit = $conversion->unit_dasar;
    }

    return [
        'base_unit' => $baseUnit,
        'multiplier' => $multiplier,
        'qty_in_base_unit' => $qty * $multiplier,
    ];
}

function getHargaSemuaUnit($productId, $hargaUnit, $unitId, $company_id = null)
{
    $result = [];

    // Simpan harga unit ini
    $unitName = DB::table('unit')->where('id', $unitId)->value('name');
    $result[] = [
        'unit_id'   => $unitId,
        'unit_name' => $unitName,
        'harga'     => $hargaUnit,
    ];

    // Cari konversi dari unit ini ke unit lebih kecil
    // unit_tujuan = unitId ini, unit_dasar = unit lebih kecil
    $conversion = DB::table('product_uom')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->where('product', $productId)
        ->where('unit_tujuan', $unitId)
        ->whereNull('deleted')
        ->first();

    if ($conversion && $conversion->level != 1) {
        // Harga unit lebih kecil = harga sekarang / nilai_konversi
        $hargaUnitLebihKecil = $hargaUnit / $conversion->nilai_konversi;

        // Rekursi ke unit lebih kecil
        $subResult = getHargaSemuaUnit(
            $productId,
            $hargaUnitLebihKecil,
            $conversion->unit_dasar,
            $company_id
        );

        $result = array_merge($result, $subResult);
    }

    return $result;
}


function getSmallestUnitV2($productId, $fromUnitId, $qty = 1, $company_id = null)
{
    // Ambil konversi dari unit saat ini
    $conversion = DB::table('product_uom')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->where('product', $productId)
        ->where('unit_tujuan', $fromUnitId)
        ->whereNull('deleted')
        ->first();

    return $conversion;
}



function getLargestUnit($productId, $fromUnitId, $qty = 1, $company_id = null)
{
    // Ambil semua konversi unit untuk produk terkait
    $data_product_uom = DB::table('product_uom')
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->where('product', $productId)
        ->whereNull('deleted')
        ->orderBy('level')
        ->get();
    // echo '<pre>';
    // print_r($data_product_uom);
    // die;

    if ($data_product_uom->isEmpty()) {
        return [
            'largest_unit' => $fromUnitId,
            'largest_unit_name' => '',
            'multiplier' => 1,
            'qty_in_largest_unit' => $qty,
        ];
    }

    // Cari baris dengan state = 'large' (unit terbesar)
    $largest = $data_product_uom->firstWhere('state', 'large');

    if (! $largest) {
        // Kalau tidak ada 'large', ambil level tertinggi
        $largest = $data_product_uom->sortByDesc('level')->first();
    }

    $largestUnit = $largest->unit_tujuan;

    // Hitung total multiplier dari unit kecil ke unit terbesar
    $multiplier = 1;
    foreach ($data_product_uom as $value) {
        $multiplier *= $value->nilai_konversi;
        if ($value->unit_tujuan == $largestUnit) {
            break;
        }
    }

    // Ambil nama unit terbesar (opsional)
    $unit_tujuan = DB::table('unit')->where('id', $largestUnit)->first();

    return [
        'largest_unit' => $largestUnit,
        'largest_unit_name' => $unit_tujuan->name ?? '',
        'multiplier' => $multiplier,
        'qty_in_largest_unit' => $qty / $multiplier,
    ];
}

function stockUpdate($reference_id = 0, $warehouse = 0, $product = 0, $baseUnit = 0, $convertedQty = 0, $value = [], $type = '', $move_type = '', $company_id = null, $allowNegative = false)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }
    $warehouseId = $warehouse;

    $product_uom_large = ProductUom::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->whereNull('deleted')
        ->where('product', $product)
        ->where('state', 'large')
        ->first();

    $product_uom_small = ProductUom::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->whereNull('deleted')
        ->where('product', $product)
        ->where('state', 'small')
        ->first();

    $baseUnit = $product_uom_small->unit_tujuan ?? $baseUnit;

    $stock = DB::table('product_stock')
        ->where('product', $product)
        ->where('unit', $baseUnit)
        ->where('warehouse', $warehouseId)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->first();

    // Guard stok minus: hanya untuk transaksi yang mengurangi stok
    if ($type !== 'add' && ! $allowNegative) {
        $available = (float) ($stock->qty ?? 0);
        if ($available < (float) $convertedQty) {
            $productName = DB::table('product')->where('id', $product)->value('name');
            throw new \Exception("Stok {$productName} tidak cukup. Tersedia {$available}, diminta {$convertedQty}.");
        }
    }

    $sell_price     = 0;
    $purchase_price = 0;

    if ($product_uom_large) {
        $product_price = ProductUomPrice::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
            ->where('product', $product)
            ->where('unit', $product_uom_large->unit_tujuan)
            ->where('date_start', '<=', date('Y-m-d'))
            ->orderBy('id', 'desc')
            ->first();

        $product_cost = ProductUomCost::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
            ->where('product', $product)
            ->where('unit_id', $product_uom_large->unit_tujuan)
            ->where('date_start', '<=', date('Y-m-d'))
            ->where('is_active', '1')
            ->orderBy('id', 'desc')
            ->first();

        $sell_price     = $product_price->price  ?? 0;
        $purchase_price = $product_cost->cost    ?? 0;
    }

    if ($stock) {
        DB::table('product_stock')
            ->where('id', $stock->id)
            ->update([
                'qty' => $type == 'add' ? $stock->qty + $convertedQty : $stock->qty - $convertedQty,
                'updated_at' => now(),
            ]);
    } else {
        $stockInsert = [
            'product' => $product,
            'unit' => $baseUnit,
            'warehouse' => $warehouseId,
            'qty' => $type == 'add' ? $convertedQty : $convertedQty * -1,
            'avg_cost' => $value['price'] ?? 0,
            'created_at' => now(),
        ];
        // company_id NOT NULL: hanya diisi bila company aktif diketahui, kalau tidak
        // database memakai DEFAULT sehingga perilaku sama seperti sebelum scoping tenant.
        if ($company_id !== null && $company_id !== '') {
            $stockInsert['company_id'] = $company_id;
        }
        DB::table('product_stock')->insert($stockInsert);
    }

    $stockMoveInsert = [
        'product' => $product,
        'unit' => $baseUnit,
        'warehouse' => $warehouseId,
        'qty_in' => $type == 'add' ? $convertedQty : 0,
        'qty_out' => $type == 'add' ? 0 : $convertedQty,
        'move_type' => $move_type,
        'reference_id' => $reference_id,
        'price' => $sell_price,
        'purchase_price' => $purchase_price,
        'created_at' => now(),
    ];
    if ($company_id !== null && $company_id !== '') {
        $stockMoveInsert['company_id'] = $company_id;
    }
    DB::table('product_stock_move')->insert($stockMoveInsert);
}

// function stockUpdate($reference_id = 0, $warehouse = 0, $product = 0, $baseUnit = 0, $convertedQty = 0, $value = [], $type = '', $move_type = '')
// {
//     // Update stok di gudang
//     $warehouseId = $warehouse; // sesuaikan, atau ambil dari form GR

//     $stock = DB::table('product_stock')
//         ->where('product', $value['product'])
//         ->where('unit', $baseUnit)
//         ->where('warehouse', $warehouseId)
//         ->first();

//     $product_uom_large = ProductUom::whereNull('deleted')
//         ->where('product', $value['product'])
//         ->where('state', 'large')
//         ->first();

//     $sell_price     = 0;
//     $purchase_price = 0;

//     if ($product_uom_large) {
//         $product_price = ProductUomPrice::where('product', $value['product'])
//             ->where('unit', $product_uom_large->unit_tujuan)
//             ->where('date_start', '<=', date('Y-m-d'))
//             ->orderBy('id', 'desc')
//             ->first();

//         $product_cost = ProductUomCost::where('product', $value['product'])
//             ->where('unit_id', $product_uom_large->unit_tujuan)
//             ->where('date_start', '<=', date('Y-m-d'))
//             ->where('is_active', '1')
//             ->orderBy('id', 'desc')
//             ->first();

//         $sell_price     = $product_price->price  ?? 0;
//         $purchase_price = $product_cost->cost    ?? 0;
//     }

//     if ($stock) {
//         // Update qty existing
//         DB::table('product_stock')
//             ->where('id', $stock->id)
//             ->update([
//                 'qty' => $type == 'add' ? $stock->qty + $convertedQty : $stock->qty - $convertedQty,
//                 'updated_at' => now(),
//             ]);
//     } else {
//         // Insert baru
//         DB::table('product_stock')->insert([
//             'product' => $value['product'],
//             'unit' => $baseUnit,
//             'warehouse' => $warehouseId,
//             'qty' => $type == 'add' ? $convertedQty : $convertedQty * -1,
//             'avg_cost' => $value['price'] ?? 0,
//             'created_at' => now(),
//         ]);
//     }

//     DB::table('product_stock_move')->insert([
//         'product' => $value['product'],
//         'unit' => $baseUnit,
//         'warehouse' => $warehouseId,
//         'qty_in' => $type == 'add' ? $convertedQty : 0,
//         'qty_out' => $type == 'add' ? 0 : $convertedQty,
//         'move_type' => $move_type,
//         'reference_id' => $reference_id,
//         'price' => $sell_price,
//         'purchase_price' => $purchase_price,
//         'created_at' => now(),
//     ]);
// }

function stockRollback($reference_id = 0, $warehouse = 0, $product = 0, $baseUnit = 0, $convertedQty = 0, $value = [], $type = '', $company_id = null)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }
    $warehouseId = $warehouse;

    // Ambil data stok
    $stock = DB::table('product_stock')
        ->where('product', $product)
        ->where('unit', $baseUnit)
        ->where('warehouse', $warehouseId)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->first();

    if ($stock) {
        // Rollback qty (kebalikan dari type)
        DB::table('product_stock')
            ->where('id', $stock->id)
            ->update([
                'qty' => $type == 'add'
                    ? $stock->qty - $convertedQty   // jika sebelumnya add, rollback = kurangi
                    : $stock->qty + $convertedQty,  // jika sebelumnya reduce, rollback = tambah
                'updated_at' => now(),
            ]);
    }

    // Catat pergerakan rollback di product_stock_move
    $stockMoveInsert = [
        'product' => $product,
        'unit' => $baseUnit,
        'warehouse' => $warehouseId,
        'qty_in' => $type == 'add' ? 0 : $convertedQty,   // jika sebelumnya add, rollback = keluar
        'qty_out' => $type == 'add' ? $convertedQty : 0,  // jika sebelumnya reduce, rollback = masuk
        'move_type' => 'rollback',
        'reference_id' => $reference_id,
        'price' => $value['price'] ?? 0,
        'created_at' => now(),
    ];
    // company_id NOT NULL: hanya diisi bila company aktif diketahui.
    if ($company_id !== null && $company_id !== '') {
        $stockMoveInsert['company_id'] = $company_id;
    }
    DB::table('product_stock_move')->insert($stockMoveInsert);
}

function canInvoiceProcessCL($customer, $total = 0, $exclude_id = 0, $company_id = null)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }
    $datadb = Customer::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->where('id', $customer)
        ->first();

    if (!$datadb) {
        return [
            'status' => false,
            'message' => 'Customer tidak ditemukan',
        ];
    }

    $credit_limit = $datadb->credit_limit;

    if ($credit_limit == 0) {
        return [
            'status' => true,
            'message' => 'Customer tidak memiliki batas kredit',
        ];
    }

    $totalOutstanding = DB::table('sales_invoice_header')
        ->whereNull('deleted')
        ->where('customer_id', $customer)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->whereRaw('(total_amount - amount_paid) > 0');

    if ($exclude_id) {
        $totalOutstanding->where('id', '!=', $exclude_id);
    }

    $totalOutstanding = $exclude_id == 0 || $exclude_id == '' ? 0 : $totalOutstanding->sum(DB::raw('total_amount - amount_paid'));

    $totalWithNew = $total + $totalOutstanding;

    if ($totalWithNew > $credit_limit) {
        return [
            'status' => false,
            'message' => 'Customer telah mencapai batas kredit maksimal (Rp ' . number_format($credit_limit, 0, ',', '.') . '), total outstanding ' . $totalOutstanding . ' + invoice baru (Rp ' . number_format($totalWithNew, 0, ',', '.') . ') ID : ' . $exclude_id,
        ];
    }

    return [
        'status' => true,
        'message' => 'Customer masih memiliki sisa batas kredit',
    ];
}

function checkCustomerCreditLimit($customer = 0, $exclude_id = '', $company_id = null)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }
    $datadb = Customer::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->where('id', $customer)
        ->first();

    $credit_limit = 0;
    if ($datadb) {
        $credit_limit = $datadb->credit_limit;
    }

    if ($credit_limit == 0) {
        return [
            'status' => true,
            'message' => 'Customer tidak memiliki batas kredit',
        ];
    }

    //jika payment terms bukan CASH
    if ($datadb->payment_terms != 3) {
        $min_invoice = 0;
        if ($datadb) {
            $min_invoice = $datadb->min_invoice;
        }

        if ($min_invoice == 0) {
            return [
                'status' => true,
                'message' => 'Customer tidak memiliki batas minimal invoice',
            ];
        }

        //count invoice outstanding
        $countInvoiceOutstanding = DB::table('sales_invoice_header')
            // ->whereIn('status', ['DRAFT', 'POSTED', 'PARTIAL PAID'])
            // ->whereIn('status', ['POSTED', 'PARTIAL PAID'])
            ->whereRaw('(total_amount - amount_paid) > 0')
            ->whereNull('deleted')
            ->where('customer_id', $customer)
            ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id));
        if ($exclude_id != '') {
            $countInvoiceOutstanding->where('id', '!=', $exclude_id);
        }
        $countInvoiceOutstanding = $countInvoiceOutstanding->count();

        if ($countInvoiceOutstanding > $min_invoice) {
            return [
                'status' => false,
                'message' => 'Customer telah mencapai batas minimal invoice yaitu : ' . $min_invoice . ' dengan total invoice outstanding sebesar : ' . $countInvoiceOutstanding,
            ];
        }
    }

    // cek piutang belum tertagih
    $totalOutstanding = DB::table('sales_invoice_header')
        // ->whereIn('status', ['DRAFT', 'POSTED', 'PARTIAL PAID'])
        ->whereNull('deleted')
        ->where('customer_id', $customer)
        ->whereRaw('(total_amount - amount_paid) > 0');

    if ($exclude_id != '') {
        $totalOutstanding->where('id', '!=', $exclude_id);
    }
    $totalOutstanding = $totalOutstanding->sum(DB::raw('total_amount - amount_paid'));

    $invOutstanding = DB::table('sales_invoice_header')
        ->whereNull('deleted')
        ->where('customer_id', $customer)
        ->whereRaw('(total_amount - amount_paid) > 0');

    if ($exclude_id != '') {
        $invOutstanding->where('id', '!=', $exclude_id);
    }
    $invOutstanding = $invOutstanding->get();

    $invGroups = [];
    foreach ($invOutstanding as $inv) {
        $invGroups[$inv->invoice_number] = $inv->total_amount - $inv->amount_paid;
    }


    if ($totalOutstanding >= $credit_limit) {
        return [
            'status' => false,
            'message' => 'Customer telah mencapai batas kredit maksimal yaitu : ' . $credit_limit .
                ' dengan total piutang belum tertagih sebesar : ' . $totalOutstanding . ' dengan rincian sebagai berikut : ' . json_encode($invGroups),
        ];
    } else {
        return [
            'status' => true,
            'message' => 'Customer masih memiliki sisa batas kredit sebesar : ' . ($credit_limit - $totalOutstanding),
        ];
    }
}

// ====== HELPER: CREATE AUTO SALES RETURN ======
function createAutoReturn($invoiceId, $items, $returnType = 'REFUND', $userId, $customerId, $reason = 'Auto return dari delivery confirm', $postGl = true, $platform = null)
{
    $company_id = Users::where('id', $userId)->value('company_id');

    $penjualanAcc = AccountMapping::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('module', 'SALES_RETURN')->where('account_type', 'penjualan barang')->with('account')->first();
    $ppnKeluaranAcc = AccountMapping::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('module', 'SALES_RETURN')->where('account_type', 'ppn keluaran')->with('account')->first();
    $discAcc = AccountMapping::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('module', 'SALES_RETURN')->where('account_type', 'diskon penjualan')->with('account')->first();
    $depositAcc = AccountMapping::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('module', 'SALES_RETURN')->where('account_type', 'deposit pelanggan')->with('account')->first();
    $piutangAcc = AccountMapping::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('module', 'SALES_RETURN')->where('account_type', 'piutang usaha')->with('account')->first();

    if ($postGl && (!$penjualanAcc || !$ppnKeluaranAcc || !$discAcc || !$depositAcc || !$piutangAcc)) {
        throw new \Exception('Konfigurasi akun untuk Sales Return belum lengkap.');
    }

    $header = new SalesReturnHdr();
    $header->return_number     = generateNoReturn();
    $header->created_by        = $userId;
    $header->status            = 'POSTED'; // langsung posted karena dari mobile
    $header->return_date       = now()->format('Y-m-d');
    $header->customer_id       = $customerId;
    $header->return_type       = $returnType;
    $header->refund_amount     = 0;
    $header->deposit_amount    = 0;
    $header->total_return_value = 0;
    $header->reason            = $reason;
    $header->platform          = $platform;
    $header->types            = 'good';
    $header->invoice_id        = $invoiceId;
    $header->company_id        = $company_id;
    $header->save();

    $hdrId     = $header->id;
    $reference = $header->return_number;

    $totalAmount = 0;
    $disc_total  = 0;
    $net_total   = 0;
    $tax_total   = 0;

    foreach ($items as $item) {
        $invDtl = SalesInvoiceDtl::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->find($item['invoice_detail_id']);
        if (empty($invDtl)) continue;

        $qtyReturn  = (float)$item['qty_return'];
        $unitPrice  = (float)$invDtl->price;
        $originalQty = (float)($invDtl->original_qty ?? $invDtl->qty);

        // Hitung disc & tax proporsional
        $discAmount = ($originalQty > 0)
            ? round($invDtl->discount / $originalQty * $qtyReturn)
            : 0;
        $taxAmount = !empty($invDtl->tax_rate)
            ? round(($unitPrice * $qtyReturn - $discAmount) * ($invDtl->tax_rate / 100))
            : (($originalQty > 0) ? round($invDtl->tax_amount / $originalQty * $qtyReturn) : 0);
        $subtotal = ($unitPrice * $qtyReturn) - $discAmount;
        //  + $taxAmount;

        $detail = new SalesReturnDtl();
        $detail->return_id         = $hdrId;
        $detail->product_id        = $invDtl->product_id;
        $detail->qty_return        = $qtyReturn;
        $detail->unit_price        = $unitPrice;
        $detail->discount_amount   = $discAmount;
        $detail->tax_amount        = $taxAmount;
        $detail->type_tax          = $invDtl->type_tax ?? 'include';
        $detail->tax_rate          = $invDtl->tax_rate ?? 0;
        $detail->tax               = $invDtl->tax ?? 0;
        $detail->invoice_detail_id = $invDtl->id;
        $detail->company_id        = $company_id;
        $detail->save();

        // Update return_qty di invoice detail
        $invDtl->return_qty = ($invDtl->return_qty ?? 0) + $qtyReturn;
        $invDtl->save();

        // Update stock
        $so_detail = SalesOrderDetail::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->find($invDtl->so_detail_id);
        if ($so_detail) {
            $qtyBaseUnit = getSmallestUnit($invDtl->product_id, $so_detail->unit, $qtyReturn);
            $productUomLevel1 = ProductUom::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('product', $invDtl->product_id)->where('level', '1')->first();
            if ($productUomLevel1) {
                stockUpdate($hdrId, $item['warehouse_id'], $invDtl->product_id, $productUomLevel1->unit_tujuan, $qtyBaseUnit['qty_in_base_unit'], $item, 'add', 'sales_return');
            }
        }

        $disc_total  += $discAmount;
        $tax_total   += $taxAmount;
        $totalAmount += ($unitPrice * $qtyReturn);
        $net_total   += $subtotal;
    }

    // Update header total
    $header->total_return_value = $net_total;
    $header->deposit_amount     = $returnType == 'DEPOSIT' ? $net_total : 0;
    $header->refund_amount      = $returnType == 'REFUND' ? $net_total : 0;
    $header->save();

    // Posting GL. Untuk auto return koreksi admin, GL tidak diposting lagi karena
    // invoice koreksi sudah diposting ulang dengan nilai final.
    if ($postGl) {
        $currency   = Currency::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('code', 'IDR')->first();
        $currencyId = $currency->id;

        postingGL($reference, $penjualanAcc->account_id, $penjualanAcc->account->account_name, $penjualanAcc->cd, $totalAmount, $currencyId, '', $company_id);
        // postingGL($reference, $ppnKeluaranAcc->account_id, $ppnKeluaranAcc->account->account_name, $ppnKeluaranAcc->cd, $tax_total, $currencyId);
        postingGL($reference, $discAcc->account_id, $discAcc->account->account_name, $discAcc->cd, $disc_total, $currencyId, '', $company_id);

        if ($returnType == 'REFUND') {
            postingGL($reference, $piutangAcc->account_id, $piutangAcc->account->account_name, $piutangAcc->cd, $net_total, $currencyId, '', $company_id);
        }
        if ($returnType == 'DEPOSIT') {
            postingGL($reference, $depositAcc->account_id, $depositAcc->account->account_name, $depositAcc->cd, $net_total, $currencyId, '', $company_id);
        }
    }

    return $hdrId;
}

function getMaxReturCustomer($customer = 0, $company_id = null)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }
    $datadb = DB::table('customer')->where('id', $customer)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->first();
    // ambil sales retur dalam satu bulan

    $total_refund = DB::table('sales_return')
        ->where('customer_id', $customer)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->whereMonth('created_at', date('m'))
        ->whereYear('created_at', date('Y'))
        ->whereNull('deleted')
        ->where('status', '!=', 'CANCELLED')
        ->sum('refund_amount');

    if ($total_refund >= $datadb->max_retur) {
        return false;
    }

    return true;
}

function getMaxReturKaryawan($karyawan = 0, $company_id = null)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }
    $datadb = DB::table('karyawan')->where('id', $karyawan)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->first();

    $total_refund = DB::table('sales_return as sr')
        ->join('sales_invoice_header as sih', 'sih.id', 'sr.invoice_id')
        ->join('delivery_order_header as doh', 'doh.id', 'sih.do_id')
        ->join('sales_order_headers as soh', 'soh.id', 'doh.so_id')
        ->where('soh.salesman', $karyawan)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('sr.company_id', $company_id))
        ->whereMonth('sr.created_at', date('m'))
        ->whereYear('sr.created_at', date('Y'))
        ->whereNull('sr.deleted')
        ->where('sr.status', '!=', 'CANCELLED')
        ->sum('sr.refund_amount');

    if ($total_refund >= $datadb->max_retur) {
        return false;
    }

    return true;
}

function sanitizeDecimal($value): float
{
    // Hapus NBSP (\xC2\xA0 / \u00a0), spasi biasa, titik ribuan, dan karakter non-numerik
    // kecuali minus dan koma/titik desimal
    $clean = preg_replace('/[\x{00A0}\x{202F}\x{2009}\s]/u', '', (string) $value);
    // Jika format ribuan pakai titik (1.000.000) → hapus titik ribuan
    // Jika desimal pakai koma (1.500,50) → ganti koma jadi titik
    $clean = preg_replace('/\.(?=\d{3}(?:[.,]|$))/', '', $clean);
    $clean = str_replace(',', '.', $clean);

    return doubleval($clean);
}

// function recalculateFrom(
//     string $itemCode,
//     string $fromDate,
//     ?string $toDate = null,
//     string $wh_code = '1',
//     ?float $openingBalance = null,
//     ?string $productId = null
// ): void {

//     // 1. Saldo awal sebelum $fromDate
//     // Kalau opening balance tidak dikirim, ambil dari stock card sebelumnya
//     // echo $openingBalance;die;
//     $itemCode = $productId === null ? $itemCode : DB::table('product')->where('id', $productId)->first()->code;
//     if ($openingBalance === null) {
//         $previousCard = StockCard::where('item_code', $itemCode)
//             ->where('trans_date', '<', $fromDate)
//             ->where('wh_code', $wh_code)
//             ->orderByDesc('trans_date')
//             ->orderByDesc('id')
//             ->first();

//         $runningBalance = $previousCard->closing_balance ?? 0;
//     } else {
//         // Pakai opening balance dari parameter
//         $runningBalance = $openingBalance;
//     }

//     // 2. Hapus stock_cards dalam rentang fromDate - toDate saja
//     StockCard::where('item_code', $itemCode)
//         ->where('trans_date', '>=', $fromDate)
//         ->where('wh_code', $wh_code)
//         ->when($toDate, fn($q) => $q->where('trans_date', '<=', $toDate))
//         ->delete();

//     if ($openingBalance != 0) {
//         StockCard::create([
//             'item_code'        => $itemCode,
//             'opening_balance'  => $openingBalance,
//             'qty_in'           => 0,
//             'qty_out'          => 0,
//             'qty_adjust'       => 0,
//             'qty_transfer_out' => $openingRepairBalance ?? 0,
//             'qty_transfer_in'  => 0,
//             'qty_return_in'    => 0,
//             'trans_date'       => $fromDate,
//             'closing_balance'  => $openingBalance,
//             'reference_type'   => 'opening_balance',
//             'reference_id'     => 0,
//             'note'             => 'Opening Balance',
//             'wh_code'          => $wh_code,
//             'type_stock'       => 'rm',
//         ]);
//     }

//     // 3. Ambil ulang transaksi dari tabel sumber, dalam rentang tsb
//     $purchases = mapPurchases($itemCode, $fromDate, $toDate, $wh_code);
//     $sales = mapSales($itemCode, $fromDate, $toDate, $wh_code);
//     $adjust = mapAdjustments($itemCode, $fromDate, $toDate, $wh_code);
//     $returns = mapReturnsIn($itemCode, $fromDate, $toDate, $wh_code);
//     $cancelDo = mapCancelDo($itemCode, $fromDate, $toDate, $wh_code);
//     // echo '<pre>';
//     // print_r($sales);
//     // die;

//     $transactions = collect()
//         ->merge($purchases)
//         ->merge($sales)
//         ->merge($adjust)
//         ->merge($returns)
//         ->merge($cancelDo)
//         ->sortBy([
//             ['trans_date', 'asc'],
//             ['created_at', 'asc'],
//         ])
//         ->values();

//     // 4. Insert ulang dengan running balance
//     foreach ($transactions as $trx) {
//         $movement = $trx['qty_in'] - $trx['qty_out'] + $trx['qty_adjust']
//             - $trx['qty_transfer_out'] + $trx['qty_transfer_in'] + $trx['qty_return_in'];

//         $closingBalance = $runningBalance + $movement;

//         StockCard::create([
//             'item_code'        => $itemCode,
//             'opening_balance'  => $runningBalance,
//             'qty_in'           => $trx['qty_in'],
//             'qty_out'          => $trx['qty_out'],
//             'qty_adjust'       => $trx['qty_adjust'],
//             'qty_transfer_out' => $trx['qty_transfer_out'],
//             'qty_transfer_in'  => $trx['qty_transfer_in'],
//             'qty_return_in'    => $trx['qty_return_in'],
//             'trans_date'       => $trx['trans_date'],
//             'closing_balance'  => $closingBalance,
//             'reference_type'   => $trx['reference_type'],
//             'reference_id'     => $trx['reference_id'],
//             'note'             => $trx['note'],
//             'wh_code'          => $wh_code,
//             'type_stock'       => 'rm',
//         ]);

//         $runningBalance = $closingBalance;
//     }

//     // 6. Kalau ada toDate, lanjutkan propagasi balance ke baris setelahnya
//     if ($toDate) {
//         propagateBalanceAfter($itemCode, $toDate, $runningBalance, $wh_code);
//     }
// }


/*
 * PATCH VALUASI STOCK CARD (moving average)
 *
 * Cara pasang di file helper:
 *  1. HAPUS recalculateFrom() dan propagateBalanceAfter() yang lama, ganti dengan versi di bawah.
 *  2. TAMBAHKAN: costMovement(), getMasterCostBase(), getOriginalDoCost().
 *  3. UBAH mapPurchases() sesuai bagian "PERUBAHAN mapPurchases" di paling bawah.
 *  4. Tambahkan 7 kolom baru ke $fillable model StockCard:
 *     opening_value, unit_cost, value_in, value_out, closing_value, avg_cost, cost_source
 *     (nominal_value juga harus ada di $fillable kalau belum).
 */

/**
 * Cost master (product_uom_cost) dalam satuan TERKECIL.
 * Hanya dipakai sebagai fallback (GR tanpa harga, saldo awal lama, keluar saat avg masih 0).
 * Prioritas: baris aktif terbaru dengan date_start <= tanggal; kalau tidak ada, baris aktif paling awal.
 */
function getMasterCostBase(string $itemCode, ?string $date = null, $company_id = null): float
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }
    static $cache = [];

    $date = $date ? substr($date, 0, 10) : date('Y-m-d');
    $key  = $itemCode . '|' . $date;
    if (isset($cache[$key])) {
        return $cache[$key];
    }

    $base = DB::table('product_uom_cost as c')
        ->join('product as p', 'p.id', '=', 'c.product')
        ->leftJoin('product_uom as pu', 'pu.id', '=', 'c.product_uom')
        ->where('p.code', $itemCode)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('c.company_id', $company_id))
        ->where('c.is_active', '1')
        ->select('c.cost', 'pu.nilai_konversi_terkecil as conv');

    $row = (clone $base)->where('c.date_start', '<=', $date)
        ->orderByDesc('c.date_start')->orderByDesc('c.id')->first()
        ?? (clone $base)->orderBy('c.date_start')->orderBy('c.id')->first();

    $conv = ($row && (float) $row->conv > 0) ? (float) $row->conv : 1;

    return $cache[$key] = $row ? ((float) $row->cost / $conv) : 0.0;
}

/**
 * Cost keluar dari DO asli (dipakai saat Cancel DO supaya barang balik di cost yang sama).
 */
function getOriginalDoCost(string $itemCode, $doId, $company_id = null): float
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }
    return (float) (StockCard::where('item_code', $itemCode)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->where('reference_type', DeliveryOrderHeader::class)
        ->where('reference_id', $doId)
        ->where('qty_out', '>', 0)
        ->orderByDesc('id')
        ->value('unit_cost') ?? 0);
}

/**
 * Hitung nilai 1 movement dengan moving average, sekaligus memajukan state berjalan.
 *
 * $s = ['qty' => float, 'value' => float, 'avg' => float]   (by reference)
 * $m = qty_in, qty_out, qty_adjust, qty_transfer_out, qty_transfer_in, qty_return_in,
 *      item_code, trans_date, is_purchase (bool), purchase_value (?float), orig_cost (?float)
 */
function costMovement(array &$s, array $m): array
{
    $company_id = $m['company_id'] ?? null;
    $adj      = (float) ($m['qty_adjust'] ?? 0);
    $qtyPlus  = (float) $m['qty_in'] + (float) $m['qty_transfer_in'] + (float) $m['qty_return_in'] + max($adj, 0);
    $qtyMinus = (float) $m['qty_out'] + (float) $m['qty_transfer_out'] + abs(min($adj, 0));

    $openingValue = $s['value'];
    $valueIn      = 0.0;
    $valueOut     = 0.0;
    $unitCost     = 0.0;
    $source       = 'avg';

    // ---- MASUK ----
    if ($qtyPlus > 0) {
        $purchaseValue = (float) ($m['purchase_value'] ?? 0);
        $origCost      = (float) ($m['orig_cost'] ?? 0);

        if (! empty($m['is_purchase']) && $purchaseValue > 0) {
            // GR: nilai aktual dari harga beli -> ikut membentuk avg baru
            $valueIn  = round($purchaseValue, 4);
            $unitCost = $valueIn / $qtyPlus;
            $source   = 'purchase';
        } else {
            if ($origCost > 0) {
                $unitCost = $origCost;              // cancel DO: kembali di cost DO asli
                $source   = 'original';
            } elseif ($s['avg'] > 0) {
                $unitCost = $s['avg'];              // retur, adjust +, GR tanpa harga
                $source   = 'avg';
            } else {
                $unitCost = getMasterCostBase($m['item_code'], $m['trans_date'], $company_id);
                $source   = $unitCost > 0 ? 'master' : 'zero';
            }
            $valueIn = round($qtyPlus * $unitCost, 4);
        }

        $s['qty']  += $qtyPlus;
        $s['value'] = round($s['value'] + $valueIn, 4);
        if ($s['qty'] > 0) {
            $s['avg'] = $s['value'] / $s['qty'];
        }
    }

    // ---- KELUAR ----
    if ($qtyMinus > 0) {
        if ($s['avg'] > 0) {
            $unitCost = $s['avg'];
            $source   = 'avg';
        } else {
            $unitCost = getMasterCostBase($m['item_code'], $m['trans_date'], $company_id);
            $source   = $unitCost > 0 ? 'master' : 'zero';
        }
        $valueOut = round($qtyMinus * $unitCost, 4);

        $s['qty']  -= $qtyMinus;
        $s['value'] = round($s['value'] - $valueOut, 4);
    }

    // stok habis -> buang sisa pembulatan (avg terakhir tetap disimpan)
    if (abs($s['qty']) < 0.00005) {
        $s['qty']   = 0.0;
        $s['value'] = 0.0;
    }

    return [
        'opening_value' => $openingValue,
        'unit_cost'     => round($unitCost, 4),
        'value_in'      => $valueIn,
        'value_out'     => $valueOut,
        'nominal_value' => round($valueIn - $valueOut, 4),
        'closing_value' => $s['value'],
        'avg_cost'      => round($s['avg'], 4),
        'cost_source'   => $source,
    ];
}

function recalculateFrom(
    string $itemCode,
    string $fromDate,
    ?string $toDate = null,
    string $wh_code = '1',
    ?float $openingBalance = null,
    ?string $productId = null,
    $company_id = null
): void {

    if ($company_id === null || $company_id === '') {
        throw new \Exception('company_id tidak boleh null.');
    }

    // 1. State awal (qty + nilai + avg) sebelum $fromDate
    $itemCode = $productId === null ? $itemCode : DB::table('product')->where('id', $productId)->first()->code;
    if ($openingBalance === null) {
        $previousCard = StockCard::where('item_code', $itemCode)
            ->where('trans_date', '<', $fromDate)
            ->where('wh_code', $wh_code)
            ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
            ->orderByDesc('trans_date')
            ->orderByDesc('id')
            ->first();

        $state = [
            'qty'   => (float) ($previousCard->closing_balance ?? 0),
            'value' => (float) ($previousCard->closing_value ?? 0),
            'avg'   => (float) ($previousCard->avg_cost ?? 0),
        ];
    } else {
        $state = ['qty' => (float) $openingBalance, 'value' => 0.0, 'avg' => 0.0];
    }

    // echo '<pre>';
    // print_r($state);
    // die;

    // Saldo awal ada qty tapi belum bernilai (data lama sebelum fitur valuasi) -> nilai dari cost master
    if ($state['qty'] > 0 && $state['value'] <= 0) {
        if ($state['avg'] <= 0) {
            $state['avg'] = getMasterCostBase($itemCode, $fromDate, $company_id);
        }
        $state['value'] = round($state['qty'] * $state['avg'], 4);
    }

    // echo '<pre>';
    // print_r($state);
    // die;

    // 2. Hapus stock_cards dalam rentang fromDate - toDate saja
    StockCard::where('item_code', $itemCode)
        ->where('trans_date', '>=', $fromDate)
        ->where('wh_code', $wh_code)
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->when($toDate, fn($q) => $q->where('trans_date', '<=', $toDate))
        ->delete();

    if ($openingBalance != 0) {
        StockCard::create([
            'item_code'        => $itemCode,
            'opening_balance'  => $openingBalance,
            'qty_in'           => 0,
            'qty_out'          => 0,
            'qty_adjust'       => 0,
            'qty_transfer_out' => $openingRepairBalance ?? 0,
            'qty_transfer_in'  => 0,
            'qty_return_in'    => 0,
            'trans_date'       => $fromDate,
            'closing_balance'  => $openingBalance,
            'reference_type'   => 'opening_balance',
            'reference_id'     => 0,
            'note'             => 'Opening Balance',
            'wh_code'          => $wh_code,
            'type_stock'       => 'rm',
            // valuasi
            'opening_value'    => 0,
            'unit_cost'        => $state['avg'],
            'value_in'         => 0,
            'value_out'        => 0,
            'nominal_value'    => 0,
            'closing_value'    => $state['value'],
            'avg_cost'         => $state['avg'],
            'cost_source'      => 'master',
            'company_id'       => $company_id,
        ]);
    }

    // 3. Ambil ulang transaksi dari tabel sumber
    $purchases = mapPurchases($itemCode, $fromDate, $toDate, $wh_code, $company_id);
    $sales     = mapSales($itemCode, $fromDate, $toDate, $wh_code, $company_id);
    $adjust    = mapAdjustments($itemCode, $fromDate, $toDate, $wh_code, $company_id);
    $returns   = mapReturnsIn($itemCode, $fromDate, $toDate, $wh_code, $company_id);
    $rejectReturns = mapRejectReturns($itemCode, $fromDate, $toDate, $wh_code, $company_id);
    $cancelDo  = mapCancelDo($itemCode, $fromDate, $toDate, $wh_code, $company_id);

    $transactions = collect()
        ->merge($purchases)
        ->merge($sales)
        ->merge($adjust)
        ->merge($returns)
        ->merge($rejectReturns)
        ->merge($cancelDo)
        ->sortBy([
            ['trans_date', 'asc'],
            ['created_at', 'asc'],
        ])
        ->values();

    // echo '<pre>';
    // print_r($transactions);
    // die;
    // 4. Insert ulang dengan running balance + running value
    foreach ($transactions as $trx) {
        $isPurchase = $trx['reference_type'] === GoodReceipt::class;
        $isCancelDo = $trx['reference_type'] === DeliveryOrderHeader::class && (float) $trx['qty_in'] > 0;

        $openingQty = $state['qty'];

        $cost = costMovement($state, array_merge($trx, [
            'item_code'      => $itemCode,
            'is_purchase'    => $isPurchase,
            'purchase_value' => $trx['purchase_value'] ?? null,
            'orig_cost'      => $isCancelDo ? getOriginalDoCost($itemCode, $trx['reference_id'], $company_id) : null,
            'company_id'     => $company_id,
        ]));

        // echo '<pre>';
        // print_r($cost);
        // die;

        StockCard::create(array_merge([
            'item_code'        => $itemCode,
            'opening_balance'  => $openingQty,
            'qty_in'           => $trx['qty_in'],
            'qty_out'          => $trx['qty_out'],
            'qty_adjust'       => $trx['qty_adjust'],
            'qty_transfer_out' => $trx['qty_transfer_out'],
            'qty_transfer_in'  => $trx['qty_transfer_in'],
            'qty_return_in'    => $trx['qty_return_in'],
            'trans_date'       => $trx['trans_date'],
            'closing_balance'  => $state['qty'],
            'reference_type'   => $trx['reference_type'],
            'reference_id'     => $trx['reference_id'],
            'note'             => $trx['note'],
            'wh_code'          => $wh_code,
            'type_stock'       => 'rm',
            'company_id'       => $company_id,
        ], $cost));
    }

    // 5. Propagasi qty + nilai ke baris setelah $toDate
    if ($toDate) {
        propagateBalanceAfter($itemCode, $toDate, $state, $wh_code, $company_id);
    }
}

function propagateBalanceAfter(string $itemCode, string $afterDate, array $state, $wh_code = '1', $company_id = null): void
{
    $cardsAfter = StockCard::where('item_code', $itemCode)
        ->where('trans_date', '>', $afterDate)
        ->where('wh_code', $wh_code)
        ->where('company_id', $company_id)
        ->orderBy('trans_date')
        ->orderBy('id')
        ->lockForUpdate()
        ->get();
    // echo '<pre>';
    // print_r($cardsAfter);
    // die;

    foreach ($cardsAfter as $card) {
        $before     = $state;
        $isPurchase = $card->reference_type === GoodReceipt::class;
        $isCancelDo = $card->reference_type === DeliveryOrderHeader::class && (float) $card->qty_in > 0;

        $cost = costMovement($state, [
            'item_code'        => $itemCode,
            'trans_date'       => $card->trans_date,
            'qty_in'           => $card->qty_in,
            'qty_out'          => $card->qty_out,
            'qty_adjust'       => $card->qty_adjust,
            'qty_transfer_out' => $card->qty_transfer_out,
            'qty_transfer_in'  => $card->qty_transfer_in,
            'qty_return_in'    => $card->qty_return_in,
            'is_purchase'      => $isPurchase,
            'purchase_value'   => $isPurchase ? (float) $card->value_in : null,
            'orig_cost'        => $isCancelDo ? getOriginalDoCost($itemCode, $card->reference_id, $company_id) : null,
        ]);

        // Rantai sudah konsisten (qty & nilai) -> semua baris setelahnya juga konsisten, boleh berhenti
        if (
            abs((float) $card->opening_balance - $before['qty']) < 0.00005
            && abs((float) $card->closing_balance - $state['qty']) < 0.00005
            && abs((float) $card->opening_value - $before['value']) < 0.0001
            && abs((float) $card->closing_value - $state['value']) < 0.0001
        ) {
            break;
        }

        $updateValues = array_merge([
            'opening_balance' => $before['qty'],
            'closing_balance' => $state['qty'],
        ], $cost);
        if ($company_id !== null) {
            $updateValues['company_id'] = $company_id;
        }

        $card->forceFill($updateValues)->save();
    }
}

/*
 * =====================================================================
 * PERUBAHAN mapPurchases()
 * =====================================================================
 * 1) Di ->select([...]) tambahkan satu baris (SESUAIKAN nama kolom harga GR detail):
 *
 *      DB::raw('SUM(goods_receipt_detail.qty_received * goods_receipt_detail.price) as total_value'),
 *
 * 2) Di ->map(fn($p) => [...]) tambahkan:
 *
 *      'purchase_value' => $p->total_value,
 *
 * Asumsi: "price" = harga per satuan transaksi GR (satuan yg sama dgn kolom `unit`).
 * Kalau harga di GR sudah net/gross diskon atau pajak, sesuaikan rumusnya di sini.
 */

function monthlyReportWithRangeDate(string $dateStart, string $dateEnd, $material = true, $type_stock = 'rm', $item_code = '', $company_id = null)
{
    if ($company_id === null) {
        $company_id = session('id_company');
    }
    $itemCodes = StockCard::distinct()->where('type_stock', $type_stock)
        ->when($item_code, fn($q) => $q->where('item_code', $item_code))
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
        ->pluck('item_code');

    $report = [];

    foreach ($itemCodes as $itemCode) {
        // Opening = closing terakhir sebelum periode
        $prevCard = StockCard::where('item_code', $itemCode)
            ->where('trans_date', '<', $dateStart)
            ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
            ->orderByDesc('trans_date')->orderByDesc('id')
            ->first();
        $opening = $prevCard->closing_balance ?? 0;

        // Sum mutasi dalam periode
        $sum = StockCard::where('stock_cards.item_code', $itemCode)
            ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
            ->whereBetween('stock_cards.trans_date', [$dateStart, $dateEnd])
            ->selectRaw("
            SUM(stock_cards.qty_in) as total_in,
            SUM(stock_cards.qty_out) as total_out,
            SUM(stock_cards.qty_adjust) as total_adjust,
            SUM(stock_cards.qty_transfer_out) as total_transfer_out,
            SUM(stock_cards.qty_transfer_in) as total_transfer_in,
            SUM(stock_cards.qty_return_in) as total_return_in
        ")
            ->first();

        // echo '<pre>';
        // print_r($sum);die;

        $itemMst = DB::table('product')
            ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
            ->where('code', $itemCode)
            ->first();


        $closing = $material ? $opening
            + $sum->total_in - $sum->total_out + $sum->total_adjust
            - $sum->total_transfer_out + $sum->total_transfer_in + $sum->total_return_in :
            $opening
            + $sum->total_in - $sum->total_out + $sum->total_adjust
            - $sum->total_transfer_out + $sum->total_transfer_in + $sum->total_return_in;

        $report[] = [
            'item_code' => $itemCode,
            'date_start' => $dateStart,
            'date_end' => $dateEnd,
            'opening_balance' => $opening,
            'total_in' => $sum->total_in,
            'total_out' => $sum->total_out,
            'total_adjust' => $sum->total_adjust,
            'total_transfer_out' => $sum->total_transfer_out,
            'total_transfer_in' => $sum->total_transfer_in,
            'total_return_in' => $sum->total_return_in,
            'closing_balance' => $closing,
            'item_name' => $itemMst->Inv_Name ?? '',
            'item_abbrev' => $itemMst->Inv_Abbrev ?? '',
            'item_partno' => $itemMst->Inv_partno ?? '',
        ];
    }

    return $report;
}

// function mapPurchases(string $itemCode, string $fromDate, ?string $toDate, $wh_code = '1', $company_id = null)
// {
//     return GoodReceiptDtl::query()
//         ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('goods_receipt_detail.company_id', $company_id))
//         ->join('product as p', function ($q) {
//             return $q->on('p.id', '=', 'goods_receipt_detail.product');
//         })
//         ->join('goods_receipt_header as gr', function ($q) {
//             return $q->on('gr.id', '=', 'goods_receipt_detail.goods_receipt_header')
//                 ->whereNull('gr.deleted');
//         })
//         ->join('product_uom as pu', function ($q) {
//             return $q->on('pu.product', '=', 'goods_receipt_detail.product')
//                 ->on('pu.unit_tujuan', '=', 'goods_receipt_detail.unit');
//         })
//         ->join('purchase_order_detail as pod', 'pod.id', '=', 'goods_receipt_detail.purchase_order_detail')
//         ->where('p.code', $itemCode)
//         ->whereNull('goods_receipt_detail.deleted')
//         ->where(function ($q) use ($wh_code) {
//             if ($wh_code == '1') {
//                 return $q->whereNull('gr.warehouse')
//                     ->orWhere('gr.warehouse', $wh_code);
//             }

//             return $q->where('gr.warehouse', $wh_code);
//         })
//         ->whereDate('gr.received_date', '>=', $fromDate)
//         ->when($toDate, fn($q) => $q->whereDate('gr.received_date', '<=', $toDate))
//         ->select([
//             'gr.id',
//             'gr.gr_number',
//             'gr.created_at',
//             DB::raw('SUM(goods_receipt_detail.qty_received * pu.nilai_konversi_terkecil) as qty'),
//             'p.code as item_code',
//             'gr.received_date as trans_date',
//         ])
//         ->groupBy('gr.id', 'gr.gr_number', 'p.code', 'gr.created_at', 'gr.received_date')
//         ->orderBy('gr.received_date')
//         ->get()
//         ->map(fn($p) => [
//             'trans_date' => $p->trans_date,
//             'created_at' => $p->created_at,
//             'qty_in' => $p->qty,
//             'qty_out' => 0,
//             'qty_adjust' => 0,
//             'qty_transfer_out' => 0,
//             'qty_transfer_in' => 0,
//             'qty_return_in' => 0,
//             'reference_type' => GoodReceipt::class,
//             'reference_id' => $p->id,
//             'note' => $p->gr_number,
//         ]);
// }


/**
 * Pengganti mapPurchases() di file helper.
 *
 * Perubahan dibanding versi lama:
 *  1. join ke purchase_order_detail (pod) untuk mengambil harga asli PO.
 *  2. kolom baru total_value -> dikirim sebagai 'purchase_value' ke costMovement().
 *     Nilai = qty_received * harga PO, setelah diskon persen, dikurangi diskon nominal
 *     yang DIPRORATA (qty_received / qty PO). Pajak (PPN) tidak dimasukkan.
 *  3. product_uom di-join dengan whereNull('pu.deleted') supaya baris UOM yang sudah
 *     dihapus tidak menggandakan SUM.
 *  4. konversi satuan memakai COALESCE(NULLIF(nilai_konversi_terkecil,0),1), konsisten
 *     dengan hitungKonversiKeSatuanTerkecil() (kosong/0 dianggap satuan dasar = 1).
 *
 * total_value adalah NILAI TOTAL (bukan harga satuan), sedangkan qty sudah dalam
 * satuan terkecil, jadi unit_cost = purchase_value / qty otomatis per satuan terkecil.
 */
function mapPurchases(string $itemCode, string $fromDate, ?string $toDate, $wh_code = '1', $company_id = null)
{
    return GoodReceiptDtl::query()
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('goods_receipt_detail.company_id', $company_id))
        ->join('product as p', function ($q) {
            return $q->on('p.id', '=', 'goods_receipt_detail.product');
        })
        ->join('goods_receipt_header as gr', function ($q) {
            return $q->on('gr.id', '=', 'goods_receipt_detail.goods_receipt_header')
                ->whereNull('gr.deleted');
        })
        ->join('product_uom as pu', function ($q) {
            return $q->on('pu.product', '=', 'goods_receipt_detail.product')
                ->on('pu.unit_tujuan', '=', 'goods_receipt_detail.unit')
                ->whereNull('pu.deleted');
        })
        ->join('purchase_order_detail as pod', function ($q) {
            return $q->on('pod.id', '=', 'goods_receipt_detail.purchase_order_detail');
        })
        ->where('p.code', $itemCode)
        ->whereNull('goods_receipt_detail.deleted')
        ->where(function ($q) use ($wh_code) {
            if ($wh_code == '1') {
                return $q->whereNull('gr.warehouse')
                    ->orWhere('gr.warehouse', $wh_code);
            }

            return $q->where('gr.warehouse', $wh_code);
        })
        ->whereDate('gr.received_date', '>=', $fromDate)
        ->when($toDate, fn($q) => $q->whereDate('gr.received_date', '<=', $toDate))
        ->select([
            'gr.id',
            'gr.gr_number',
            'gr.created_at',
            // qty dalam satuan terkecil
            DB::raw('SUM(goods_receipt_detail.qty_received * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1)) as qty'),
            // nilai pembelian bersih (setelah diskon, diskon nominal diprorata), tanpa PPN
            DB::raw('SUM(
                goods_receipt_detail.qty_received * pod.purchase_price * (1 - IFNULL(pod.diskon_persen, 0) / 100)
                - IFNULL(pod.diskon_nominal, 0) * goods_receipt_detail.qty_received / NULLIF(pod.qty, 0)
            ) as total_value'),
            'p.code as item_code',
            'gr.received_date as trans_date',
        ])
        ->groupBy('gr.id', 'gr.gr_number', 'p.code', 'gr.created_at', 'gr.received_date')
        ->orderBy('gr.received_date')
        ->get()
        ->map(fn($p) => [
            'trans_date' => $p->trans_date,
            'created_at' => $p->created_at,
            'qty_in' => $p->qty,
            'qty_out' => 0,
            'qty_adjust' => 0,
            'qty_transfer_out' => 0,
            'qty_transfer_in' => 0,
            'qty_return_in' => 0,
            'reference_type' => GoodReceipt::class,
            'reference_id' => $p->id,
            'note' => $p->gr_number,
            'purchase_value' => $p->total_value,
        ]);
}


/*
 * TARUH DI: file helper yang sama dengan costMovement() / recalculateFrom()
 * (file yang berisi stockUpdate, mapPurchases, mapSales, dst).
 * Letakkan tepat di bawah fungsi propagateBalanceAfter(). Fungsi lama TIDAK dihapus,
 * jadi bisa dibandingkan dulu dengan hasil moving average.
 *
 * Prasyarat: mapPurchases() sudah diganti (file mapPurchases.php) supaya 'purchase_value' terisi.
 * StockCard::$fillable sudah memuat: opening_value, unit_cost, value_in, value_out,
 * nominal_value, closing_value, avg_cost, cost_source.
 */

/**
 * Total qty & nilai dari antrean lapisan FIFO.
 * Dipisah jadi fungsi sendiri (bukan closure) supaya selalu membaca antrean terbaru.
 */
function fifoTotals(array $layers): array
{
    $qty = 0.0;
    $value = 0.0;
    foreach ($layers as $l) {
        $qty   += $l['qty'];
        $value += $l['qty'] * $l['cost'];
    }

    return [$qty, $value];
}

/**
 * Hitung 1 movement dengan FIFO.
 *
 * $layers    = antrean lapisan [['qty' => , 'cost' => ], ...], terlama di indeks 0 (by reference)
 * $doLayers  = lapisan yang diambil tiap DO, kunci reference_id DO (by reference),
 *              dipakai supaya cancel DO mengembalikan barang ke cost asalnya
 * $m         = qty_in, qty_out, qty_adjust, qty_transfer_out, qty_transfer_in, qty_return_in,
 *              item_code, trans_date, reference_id, company_id,
 *              is_purchase, purchase_value, is_do, is_cancel_do
 */
function costMovementFifo(array &$layers, array &$doLayers, array $m): array
{
    $company_id = $m['company_id'] ?? null;
    $adj      = (float) ($m['qty_adjust'] ?? 0);
    $qtyPlus  = (float) $m['qty_in'] + (float) $m['qty_transfer_in'] + (float) $m['qty_return_in'] + max($adj, 0);
    $qtyMinus = (float) $m['qty_out'] + (float) $m['qty_transfer_out'] + abs(min($adj, 0));
    $refId    = $m['reference_id'] ?? null;

    [, $openingValue] = fifoTotals($layers);
    $valueIn  = 0.0;
    $valueOut = 0.0;
    $unitCost = 0.0;
    $source   = 'fifo';

    // cost cadangan untuk barang masuk tanpa harga: lapisan terakhir, lalu cost master
    $fallbackCost = function () use (&$layers, $m, $company_id) {
        $last = $layers ? $layers[array_key_last($layers)]['cost'] : 0;
        if ($last > 0) {
            return [$last, 'fifo'];
        }
        $c = getMasterCostBase($m['item_code'], $m['trans_date'], $company_id);

        return [$c, $c > 0 ? 'master' : 'zero'];
    };

    // ---- MASUK ----
    if ($qtyPlus > 0) {
        $pv = (float) ($m['purchase_value'] ?? 0);

        if (! empty($m['is_purchase']) && $pv > 0) {
            // GR: lapisan baru dengan harga beli asli
            $valueIn  = round($pv, 4);
            $unitCost = $valueIn / $qtyPlus;
            $layers[] = ['qty' => $qtyPlus, 'cost' => $unitCost];
            $source   = 'purchase';
        } elseif (! empty($m['is_cancel_do']) && ! empty($doLayers[$refId])) {
            // Cancel DO: kembalikan ke lapisan asal DO tersebut, di depan antrean
            $need = $qtyPlus;
            $back = [];
            while ($need > 1e-9 && ! empty($doLayers[$refId])) {
                $l = array_shift($doLayers[$refId]);
                $t = min($need, $l['qty']);
                $back[] = ['qty' => $t, 'cost' => $l['cost']];
                if ($l['qty'] - $t > 1e-9) {
                    array_unshift($doLayers[$refId], ['qty' => $l['qty'] - $t, 'cost' => $l['cost']]);
                }
                $need -= $t;
            }
            if (isset($doLayers[$refId]) && empty($doLayers[$refId])) {
                unset($doLayers[$refId]);
            }
            if ($need > 1e-9) {
                [$c] = $fallbackCost();
                $back[] = ['qty' => $need, 'cost' => $c];
            }
            $layers   = array_merge($back, $layers);
            $valueIn  = round(array_sum(array_map(fn($l) => $l['qty'] * $l['cost'], $back)), 4);
            $unitCost = $valueIn / $qtyPlus;
            $source   = 'original';
        } else {
            // retur penjualan, adjust +, transfer in, GR tanpa harga
            [$unitCost, $source] = $fallbackCost();
            $layers[] = ['qty' => $qtyPlus, 'cost' => $unitCost];
            $valueIn  = round($qtyPlus * $unitCost, 4);
        }
    }

    // ---- KELUAR ----
    if ($qtyMinus > 0) {
        $need  = $qtyMinus;
        $taken = [];
        while ($need > 1e-9 && $layers) {
            $take = min($need, $layers[0]['qty']);
            $taken[] = ['qty' => $take, 'cost' => $layers[0]['cost']];
            $layers[0]['qty'] -= $take;
            $need -= $take;
            if ($layers[0]['qty'] <= 1e-9) {
                array_shift($layers);
            }
        }
        if ($need > 1e-9) {
            // stok minus: bagian yang tidak tertutup lapisan memakai cost master
            $c = getMasterCostBase($m['item_code'], $m['trans_date'], $company_id);
            $taken[] = ['qty' => $need, 'cost' => $c];
            $source  = 'master';
        } else {
            $source = 'fifo';
        }
        $valueOut = round(array_sum(array_map(fn($t) => $t['qty'] * $t['cost'], $taken)), 4);
        $unitCost = $valueOut / $qtyMinus;

        // simpan lapisan yang diambil DO supaya cancel DO bisa mengembalikannya
        if ($refId !== null && ! empty($m['is_do'])) {
            $doLayers[$refId] = array_merge($doLayers[$refId] ?? [], $taken);
        }
    }

    [$qty, $value] = fifoTotals($layers);

    return [
        'opening_value' => round($openingValue, 4),
        'unit_cost'     => round($unitCost, 4),
        'value_in'      => $valueIn,
        'value_out'     => $valueOut,
        'nominal_value' => round($valueIn - $valueOut, 4),
        'closing_value' => round($value, 4),
        'avg_cost'      => $qty > 0 ? round($value / $qty, 4) : 0,
        'cost_source'   => $source,
    ];
}


// Ganti SELURUH recalculateFromFifo() di helper dengan fungsi di bawah ini.

/**
 * Hitung ulang kartu stok satu produk dengan FIFO, dengan rentang tanggal.
 *
 * Antrean FIFO selalu dibangun dari transaksi paling awal (di memori), karena lapisan
 * tidak bisa direkonstruksi dari tengah. $fromDate / $toDate hanya mengatur kartu mana
 * yang DIHAPUS dan DITULIS ULANG ke stock_cards:
 *
 *  - $fromDate        : kartu sebelum tanggal ini tidak disentuh (tetap seperti tersimpan).
 *                       Null = tulis ulang semua.
 *  - $toDate          : batas akhir penulisan. Hanya berlaku bila $propagate = false.
 *  - $propagate = true  (default): semua kartu SETELAH $fromDate ditulis ulang, termasuk
 *                       yang melewati $toDate. Ini yang benar untuk FIFO, karena perubahan
 *                       di tengah menggeser cost semua transaksi sesudahnya.
 *  - $propagate = false : berhenti di $toDate. Kartu setelahnya TIDAK diperbarui,
 *                       jadi bisa tidak konsisten sampai direcalculate lagi.
 *
 * Kalau ada perubahan data di tanggal sebelum $fromDate (GR diinput mundur, dsb),
 * pakai $fromDate yang lebih awal, karena kartu sebelum $fromDate dianggap sudah benar.
 *
 * Kartu bertipe 'opening_balance' (saldo awal manual) tidak dihapus dan dijadikan
 * lapisan pertama dengan cost-nya sendiri (atau cost master bila kosong).
 *
 * Contoh:
 *   recalculateFromFifo($code, '1', $company_id, null, '2026-10-01', '2026-10-31');
 *   recalculateFromFifo('', '1', $company_id, $productId); // semua riwayat
 */
function recalculateFromFifo(
    string $itemCode,
    string $wh_code = '1',
    $company_id = null,
    ?string $productId = null,
    ?string $fromDate = null,
    ?string $toDate = null,
    bool $propagate = true
): void {
    if ($company_id === null || $company_id === '') {
        throw new \Exception('company_id tidak boleh null.');
    }

    if ($productId !== null) {
        $itemCode = (string) DB::table('product')->where('id', $productId)->value('code');
    }
    if ($itemCode === '') {
        throw new \Exception('Kode produk tidak ditemukan.');
    }

    $fromDate = $fromDate ? substr($fromDate, 0, 10) : null;
    $toDate   = $toDate ? substr($toDate, 0, 10) : null;
    $stopAt   = (! $propagate && $toDate) ? $toDate : null; // berhenti memutar ulang di sini

    DB::transaction(function () use ($itemCode, $wh_code, $company_id, $fromDate, $stopAt) {
        $layers   = [];
        $doLayers = [];

        // 1. Saldo awal manual -> lapisan pertama
        $openingCards = StockCard::where('item_code', $itemCode)
            ->where('wh_code', $wh_code)
            ->where('company_id', $company_id)
            ->where('reference_type', 'opening_balance')
            ->orderBy('id')
            ->get();
        foreach ($openingCards as $oc) {
            $qty = (float) $oc->closing_balance;
            if ($qty <= 0) {
                continue;
            }
            $cost = (float) $oc->avg_cost > 0
                ? (float) $oc->avg_cost
                : getMasterCostBase($itemCode, $oc->trans_date, $company_id);
            $layers[] = ['qty' => $qty, 'cost' => $cost];
        }

        // 2. Hapus kartu yang akan ditulis ulang (kecuali saldo awal)
        $del = StockCard::where('item_code', $itemCode)
            ->where('wh_code', $wh_code)
            ->where('company_id', $company_id)
            ->where('reference_type', '!=', 'opening_balance');
        if ($fromDate) {
            $del->whereDate('trans_date', '>=', $fromDate);
        }
        if ($stopAt) {
            $del->whereDate('trans_date', '<=', $stopAt);
        }
        $del->delete();

        // 3. Ambil transaksi sumber: SELALU dari awal supaya antrean FIFO benar
        $all = '1970-01-01';
        $transactions = collect()
            ->merge(mapPurchases($itemCode, $all, $stopAt, $wh_code, $company_id))
            ->merge(mapSales($itemCode, $all, $stopAt, $wh_code, $company_id))
            ->merge(mapAdjustments($itemCode, $all, $stopAt, $wh_code, $company_id))
            ->merge(mapReturnsIn($itemCode, $all, $stopAt, $wh_code, $company_id))
            ->merge(mapRejectReturns($itemCode, $all, $stopAt, $wh_code, $company_id))
            ->merge(mapCancelDo($itemCode, $all, $stopAt, $wh_code, $company_id))
            ->sortBy([
                ['trans_date', 'asc'],
                ['created_at', 'asc'],
            ])
            ->values();

        // 4. Replay. Semua transaksi dihitung (untuk memajukan antrean),
        //    tapi hanya yang tanggalnya >= $fromDate yang ditulis.
        foreach ($transactions as $trx) {
            $isPurchase = $trx['reference_type'] === GoodReceipt::class;
            $isDo       = $trx['reference_type'] === DeliveryOrderHeader::class && (float) $trx['qty_out'] > 0;
            $isCancelDo = $trx['reference_type'] === DeliveryOrderHeader::class && (float) $trx['qty_in'] > 0;

            [$openingQty] = fifoTotals($layers);

            $cost = costMovementFifo($layers, $doLayers, array_merge($trx, [
                'item_code'    => $itemCode,
                'company_id'   => $company_id,
                'is_purchase'  => $isPurchase,
                'is_do'        => $isDo,
                'is_cancel_do' => $isCancelDo,
            ]));

            [$closingQty] = fifoTotals($layers);

            if ($fromDate && substr((string) $trx['trans_date'], 0, 10) < $fromDate) {
                continue; // sebelum rentang: kartu lama dibiarkan
            }

            StockCard::create(array_merge([
                'item_code'        => $itemCode,
                'opening_balance'  => $openingQty,
                'qty_in'           => $trx['qty_in'],
                'qty_out'          => $trx['qty_out'],
                'qty_adjust'       => $trx['qty_adjust'],
                'qty_transfer_out' => $trx['qty_transfer_out'],
                'qty_transfer_in'  => $trx['qty_transfer_in'],
                'qty_return_in'    => $trx['qty_return_in'],
                'trans_date'       => $trx['trans_date'],
                'closing_balance'  => $closingQty,
                'reference_type'   => $trx['reference_type'],
                'reference_id'     => $trx['reference_id'],
                'note'             => $trx['note'],
                'wh_code'          => $wh_code,
                'type_stock'       => 'rm',
                'company_id'       => $company_id,
            ], $cost));
        }
    });
}


/**
 * Pengganti mapSales() dan mapCancelDo() di file helper.
 *
 * Perubahan: join ke product_stock (ps) DIHAPUS. Join itu hanya lewat kolom product,
 * jadi kalau satu produk punya lebih dari satu baris product_stock (beda unit/gudang),
 * baris mutasi terduplikasi dan SUM(qty_out) / SUM(qty_in) berlipat ganda.
 * Kolom opening_stock dan current_stock tidak dipakai oleh hasil map(), jadi aman dibuang.
 * Selain itu move_type dipindah ke WHERE biasa agar lebih jelas.
 */
function mapSales(string $itemCode, string $fromDate, ?string $toDate, $wh_code = '1', $company_id = null)
{
    return DB::table('product_stock_move as psm')
        ->join('product as p', 'p.id', '=', 'psm.product')
        ->join('delivery_order_header as doh', 'doh.id', '=', 'psm.reference_id')
        ->where('p.code', $itemCode)
        ->where('psm.move_type', 'delivery_order')
        ->whereDate('psm.created_at', '>=', $fromDate)
        ->when($toDate, fn($q) => $q->whereDate('psm.created_at', '<=', $toDate))
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('psm.company_id', $company_id))
        ->select([
            'psm.reference_id',
            'p.code as item_code',
            'psm.product',
            'psm.created_at',
            'doh.do_number',
            DB::raw('SUM(psm.qty_in) as qty_in'),
            DB::raw('SUM(psm.qty_out) as qty_out'),
        ])
        ->groupBy('psm.product', 'doh.do_number', 'psm.reference_id', 'p.code', 'psm.created_at')
        ->orderBy('psm.created_at')
        ->get()
        ->map(fn($p) => [
            'trans_date'       => $p->created_at,
            'created_at'       => $p->created_at,
            'qty_in'           => 0,
            'qty_out'          => $p->qty_out,
            'qty_adjust'       => 0,
            'qty_transfer_out' => 0,
            'qty_transfer_in'  => 0,
            'qty_return_in'    => 0,
            'reference_type'   => DeliveryOrderHeader::class,
            'reference_id'     => $p->reference_id,
            'note'             => 'Out : ' . $p->do_number,
        ]);
}

// function mapSales(string $itemCode, string $fromDate, ?string $toDate, $wh_code = '1', $company_id = null)
// {
//     // return DeliveryOrderDtl::query()
//     //     ->join('product as p', function ($q) {
//     //         return $q->on('p.id', '=', 'delivery_order_detail.product_id');
//     //     })
//     //     ->join('delivery_order_header as doh', function ($q) {
//     //         return $q->on('doh.id', '=', 'delivery_order_detail.do_id')
//     //             ->whereNull('doh.deleted');
//     //     })
//     //     ->join('product_uom as pu', function ($q) {
//     //         return $q->on('pu.product', '=', 'delivery_order_detail.product_id')
//     //             ->on('pu.unit_tujuan', '=', 'delivery_order_detail.uom');
//     //     })
//     //     ->join('sales_order_details as sod', function ($q) {
//     //         return $q->on('sod.id', '=', 'delivery_order_detail.so_detail_id')
//     //             ->whereNull('sod.deleted');
//     //     })
//     //     ->join('sales_order_headers as soh', function ($q) {
//     //         return $q->on('soh.id', '=', 'sod.sales_order_id')
//     //             ->whereNull('soh.deleted');
//     //     })
//     //     ->where('p.code', $itemCode)
//     //     ->whereNull('delivery_order_detail.deleted')
//     //     ->where(function ($q) use ($wh_code) {
//     //         if ($wh_code == '1') {
//     //             return $q->whereNull('doh.warehouse_id')
//     //                 ->orWhere('doh.warehouse_id', $wh_code);
//     //         }

//     //         return $q->where('doh.warehouse_id', $wh_code);
//     //     })
//     //     ->whereDate('doh.do_date', '>=', $fromDate)
//     //     ->where('doh.status', '!=', 'CANCELED')
//     //     ->whereNull('doh.deleted')
//     //     ->when($toDate, fn($q) => $q->whereDate('doh.do_date', '<=', $toDate))
//     //     ->select([
//     //         'doh.id',
//     //         'doh.do_number',
//     //         'doh.created_at',
//     //         DB::raw('SUM(delivery_order_detail.qty * pu.nilai_konversi_terkecil) as qty'),
//     //         'p.code as item_code',
//     //         'doh.do_date as trans_date',
//     //     ])
//     //     ->groupBy('doh.id', 'doh.do_number', 'p.code', 'doh.created_at', 'doh.do_date')
//     //     ->orderBy('doh.do_date')
//     //     ->get()
//     //     ->map(fn($p) => [
//     //         'trans_date' => $p->trans_date,
//     //         'created_at' => $p->created_at,
//     //         'qty_in' => 0,
//     //         'qty_out' => $p->qty,
//     //         'qty_adjust' => 0,
//     //         'qty_transfer_out' => 0,
//     //         'qty_transfer_in' => 0,
//     //         'qty_return_in' => 0,
//     //         'reference_type' => DeliveryOrderHeader::class,
//     //         'reference_id' => $p->id,
//     //         'note' => $p->do_number,
//     //     ]);

//     return DB::table('product_stock_move as psm')
//         ->join('product as p', 'p.id', '=', 'psm.product')
//         ->join('product_stock as ps', 'ps.product', '=', 'p.id')
//         ->join('delivery_order_header as doh', 'doh.id', '=', 'psm.reference_id')
//         ->where('p.code', $itemCode)
//         ->whereDate('psm.created_at', '>=', $fromDate)
//         ->when($toDate, fn($q) => $q->whereDate('psm.created_at', '<=', $toDate))
//         ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('psm.company_id', $company_id))
//         ->select([
//             'psm.reference_id',
//             'p.name as product_name',
//             'p.code as item_code',
//             'psm.product',
//             'psm.created_at',
//             'doh.do_number',
//             'ps.qty as opening_stock',
//             DB::raw('SUM(psm.qty_in) as qty_in'),
//             DB::raw('SUM(psm.qty_out) as qty_out'),
//             DB::raw('SUM(psm.qty_in - psm.qty_out) as current_stock'),
//         ])
//         ->where('psm.move_type', 'delivery_order')
//         ->groupBy('psm.product', 'doh.do_number', 'psm.reference_id', 'p.code', 'p.name', 'ps.qty', 'psm.created_at')
//         ->orderBy('psm.created_at')
//         ->get()
//         ->map(fn($p) => [
//             'trans_date'       => $p->created_at,
//             'created_at'       => $p->created_at,
//             'qty_in'           => 0,
//             'qty_out'          => $p->qty_out,
//             'qty_adjust'       => 0,
//             'qty_transfer_out' => 0,
//             'qty_transfer_in'  => 0,
//             'qty_return_in'    => 0,
//             'reference_type'   => DeliveryOrderHeader::class,
//             'reference_id'     => $p->reference_id,
//             'note'             => 'Out : ' . $p->do_number,
//         ]);
// }

// function mapCancelDo(string $itemCode, string $fromDate, ?string $toDate, $wh_code = '1', $company_id = null)
// {
//     return DB::table('product_stock_move as psm')
//         ->join('product as p', 'p.id', '=', 'psm.product')
//         ->join('product_stock as ps', 'ps.product', '=', 'p.id')
//         ->join('delivery_order_header as doh', 'doh.id', '=', 'psm.reference_id')
//         ->where('p.code', $itemCode)
//         ->whereDate('psm.created_at', '>=', $fromDate)
//         ->when($toDate, fn($q) => $q->whereDate('psm.created_at', '<=', $toDate))
//         ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('psm.company_id', $company_id))
//         ->select([
//             'psm.reference_id',
//             'p.name as product_name',
//             'p.code as item_code',
//             'psm.product',
//             'psm.created_at',
//             'doh.do_number',
//             'ps.qty as opening_stock',
//             DB::raw('SUM(psm.qty_in) as qty_in'),
//             DB::raw('SUM(psm.qty_out) as qty_out'),
//             DB::raw('SUM(psm.qty_in - psm.qty_out) as current_stock'),
//         ])
//         ->where('psm.move_type', 'cancel_delivery_order')
//         ->groupBy('psm.product', 'doh.do_number', 'psm.reference_id', 'p.code', 'p.name', 'ps.qty', 'psm.created_at')
//         ->orderBy('psm.created_at')
//         ->get()
//         ->map(fn($p) => [
//             'trans_date'       => $p->created_at,
//             'created_at'       => $p->created_at,
//             'qty_in'           => $p->qty_in,
//             'qty_out'          => 0,
//             'qty_adjust'       => 0,
//             'qty_transfer_out' => 0,
//             'qty_transfer_in'  => 0,
//             'qty_return_in'    => 0,
//             'reference_type'   => DeliveryOrderHeader::class,
//             'reference_id'     => $p->reference_id,
//             'note'             => 'Cancel DO : ' . $p->do_number,
//         ]);
// }


function mapCancelDo(string $itemCode, string $fromDate, ?string $toDate, $wh_code = '1', $company_id = null)
{
    return DB::table('product_stock_move as psm')
        ->join('product as p', 'p.id', '=', 'psm.product')
        ->join('delivery_order_header as doh', 'doh.id', '=', 'psm.reference_id')
        ->where('p.code', $itemCode)
        ->where('psm.move_type', 'cancel_delivery_order')
        ->whereDate('psm.created_at', '>=', $fromDate)
        ->when($toDate, fn($q) => $q->whereDate('psm.created_at', '<=', $toDate))
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('psm.company_id', $company_id))
        ->select([
            'psm.reference_id',
            'p.code as item_code',
            'psm.product',
            'psm.created_at',
            'doh.do_number',
            DB::raw('SUM(psm.qty_in) as qty_in'),
            DB::raw('SUM(psm.qty_out) as qty_out'),
        ])
        ->groupBy('psm.product', 'doh.do_number', 'psm.reference_id', 'p.code', 'psm.created_at')
        ->orderBy('psm.created_at')
        ->get()
        ->map(fn($p) => [
            'trans_date'       => $p->created_at,
            'created_at'       => $p->created_at,
            'qty_in'           => $p->qty_in,
            'qty_out'          => 0,
            'qty_adjust'       => 0,
            'qty_transfer_out' => 0,
            'qty_transfer_in'  => 0,
            'qty_return_in'    => 0,
            'reference_type'   => DeliveryOrderHeader::class,
            'reference_id'     => $p->reference_id,
            'note'             => 'Cancel DO : ' . $p->do_number,
        ]);
}

function mapAdjustments(string $itemCode, string $fromDate, ?string $toDate, $wh_code = '1', $company_id = null)
{
    return ProductAdjustmentStockDtl::query()
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('product_adjustment_stock_dtl.company_id', $company_id))
        ->join('product as p', function ($q) {
            return $q->on('p.id', '=', 'product_adjustment_stock_dtl.product');
        })
        ->join('product_adjustment_stock_header as poh', function ($q) {
            return $q->on('poh.id', '=', 'product_adjustment_stock_dtl.header_id')
                ->whereNull('poh.deleted');
        })
        ->join('product_uom as pu', function ($q) {
            return $q->on('pu.product', '=', 'product_adjustment_stock_dtl.product')
                ->on('pu.unit_tujuan', '=', 'product_adjustment_stock_dtl.unit');
        })
        ->where('p.code', $itemCode)
        ->whereNull('poh.deleted')
        ->where(function ($q) use ($wh_code) {
            if ($wh_code == '1') {
                return $q->whereNull('poh.warehouse')
                    ->orWhere('poh.warehouse', $wh_code);
            }

            return $q->where('poh.warehouse', $wh_code);
        })
        ->whereDate('poh.created_at', '>=', $fromDate)
        ->when($toDate, fn($q) => $q->whereDate('poh.created_at', '<=', $toDate))
        ->select([
            'poh.id',
            'poh.code as adj_number',
            'poh.created_at',
            DB::raw('SUM(product_adjustment_stock_dtl.qty * pu.nilai_konversi_terkecil) as qty'),
            'p.code as item_code',
            'poh.created_at as trans_date',
        ])
        ->groupBy('poh.id', 'poh.code', 'p.code', 'poh.created_at', 'poh.created_at')
        ->orderBy('poh.created_at')
        ->get()
        ->map(fn($p) => [
            'trans_date' => $p->trans_date,
            'created_at' => $p->created_at,
            'qty_in' => 0,
            'qty_out' => 0,
            'qty_adjust' => $p->qty,
            'qty_transfer_out' => 0,
            'qty_transfer_in' => 0,
            'qty_return_in' => 0,
            'reference_type' => ProductAdjustmentStock::class,
            'reference_id' => $p->id,
            'note' => $p->adj_number,
        ]);
}

function mapReturnsIn(string $itemCode, string $fromDate, ?string $toDate, $wh_code = '1', $company_id = null)
{
    return SalesReturnDtl::query()
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('sales_return_detail.company_id', $company_id))
        ->join('product as p', function ($q) {
            return $q->on('p.id', '=', 'sales_return_detail.product_id');
        })
        ->join('sales_return as sr', function ($q) {
            return $q->on('sr.id', '=', 'sales_return_detail.return_id')
                ->whereNull('sr.deleted');
        })
        ->join('sales_invoice_detail as sid', function ($q) {
            return $q->on('sid.id', '=', 'sales_return_detail.invoice_detail_id')
                ->whereNull('sid.deleted');
        })
        ->join('sales_invoice_header as sih', function ($q) {
            return $q->on('sih.id', '=', 'sid.invoice_id')
                ->whereNull('sih.deleted');
        })
        ->join('sales_order_details as sod', function ($q) {
            return $q->on('sod.id', '=', 'sid.so_detail_id')
                ->whereNull('sod.deleted');
        })
        ->join('sales_order_headers as soh', function ($q) {
            return $q->on('soh.id', '=', 'sod.sales_order_id')
                ->whereNull('soh.deleted');
        })
        ->join('product_uom as pu', function ($q) {
            return $q->on('pu.product', '=', 'sales_return_detail.product_id')
                ->on('pu.unit_tujuan', '=', 'sod.unit');
        })
        ->where('p.code', $itemCode)
        ->whereNull('sr.deleted')
        ->where(function ($q) use ($wh_code) {
            if ($wh_code == '1') {
                return $q->whereNull('sih.warehouse_id')
                    ->orWhere('sih.warehouse_id', $wh_code);
            }

            return $q->where('sih.warehouse_id', $wh_code);
        })
        ->whereDate('sr.return_date', '>=', $fromDate)
        ->when($toDate, fn($q) => $q->whereDate('sr.return_date', '<=', $toDate))
        ->select([
            'sr.id',
            'sr.return_number',
            'sr.created_at',
            DB::raw('SUM(sales_return_detail.qty_return * pu.nilai_konversi_terkecil) as qty'),
            'p.code as item_code',
            'sr.return_date as trans_date',
        ])
        ->groupBy('sr.id', 'sr.return_number', 'p.code', 'sr.created_at', 'sr.return_date')
        ->orderBy('sr.return_date')
        ->get()
        ->map(fn($p) => [
            'trans_date' => $p->trans_date,
            'created_at' => $p->created_at,
            'qty_in' => 0,
            'qty_out' => 0,
            'qty_adjust' => 0,
            'qty_transfer_out' => 0,
            'qty_transfer_in' => 0,
            'qty_return_in' => $p->qty,
            'reference_type' => SalesReturnHdr::class,
            'reference_id' => $p->id,
            'note' => $p->return_number,
        ]);
}

function mapRejectReturns(string $itemCode, string $fromDate, ?string $toDate, $wh_code = '1', $company_id = null)
{
    return DB::table('product_stock_move as psm')
        ->join('product as p', 'p.id', '=', 'psm.product')
        ->leftJoin('sales_return as sr', 'sr.id', '=', 'psm.reference_id')
        ->where('p.code', $itemCode)
        ->where('psm.move_type', 'reject_return')
        ->whereDate('psm.created_at', '>=', $fromDate)
        ->when($toDate, fn($q) => $q->whereDate('psm.created_at', '<=', $toDate))
        ->when($wh_code !== null && $wh_code !== '', fn($q) => $q->where('psm.warehouse', $wh_code))
        ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('psm.company_id', $company_id))
        ->select([
            'psm.reference_id',
            'p.code as item_code',
            'psm.created_at',
            'sr.return_number',
            DB::raw('SUM(psm.qty_out) as qty_out'),
        ])
        ->groupBy('psm.reference_id', 'p.code', 'psm.created_at', 'sr.return_number')
        ->orderBy('psm.created_at')
        ->get()
        ->map(fn($p) => [
            'trans_date'       => $p->created_at,
            'created_at'       => $p->created_at,
            'qty_in'           => 0,
            'qty_out'          => $p->qty_out,
            'qty_adjust'       => 0,
            'qty_transfer_out' => 0,
            'qty_transfer_in'  => 0,
            'qty_return_in'    => 0,
            'reference_type'   => SalesReturnHdr::class,
            'reference_id'     => $p->reference_id,
            'note'             => 'Reject Return : ' . ($p->return_number ?? ''),
        ]);
}

// function propagateBalanceAfter(string $itemCode, string $afterDate, float $startingBalance, $wh_code = '01'): void
// {
//     $runningBalance = $startingBalance;

//     $cardsAfter = StockCard::where('item_code', $itemCode)
//         ->where('trans_date', '>', $afterDate)
//         ->where('wh_code', $wh_code)
//         ->orderBy('trans_date')
//         ->orderBy('id')
//         ->lockForUpdate()
//         ->get();

//     foreach ($cardsAfter as $card) {
//         // Kalau opening_balance sudah sama & closing_balance juga sudah sama,
//         // artinya rantai sudah konsisten dari titik ini -> bisa berhenti lebih awal (opsional optimasi)
//         $movement = $card->qty_in - $card->qty_out + $card->qty_adjust
//             - $card->qty_transfer_out + $card->qty_transfer_in + $card->qty_return_in;

//         $newClosing = $runningBalance + $movement;

//         if ($card->opening_balance == $runningBalance && $card->closing_balance == $newClosing) {
//             // sudah konsisten, dan karena semua baris setelahnya berantai dari sini,
//             // aman untuk berhenti di sini
//             break;
//         }

//         $card->opening_balance = $runningBalance;
//         $card->closing_balance = $newClosing;
//         $card->save();

//         $runningBalance = $newClosing;
//     }
// }
