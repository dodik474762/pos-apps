<?php

namespace App\Http\Controllers\web\Transaction;

use App\Http\Controllers\api\Transaction\PackingListController as TransactionPackingListController;
use App\Http\Controllers\Controller;
use App\Models\Master\CompanyModel;
use App\Models\Master\ProductUom;
use App\Models\Master\Tax;
use App\Models\Transaction\PackingList;
use App\Models\Transaction\PackingListDo;
use App\Models\Transaction\PackingListDtl;
use App\Models\Transaction\PackingListReturn;
use App\Models\Transaction\PackingListReturnDtl;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PackingListController extends Controller
{
    public $akses_menu = [];

    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
        $this->akses_menu = json_decode(session('akses_menu'));
    }

    public function getHeaderCss()
    {
        return [
            'js-1' => asset('assets/js/controllers/transaction/packing_list.js'),
            'js-2' => asset('assets/js/controllers/notification.js'),
        ];
    }

    public function getTitleParent()
    {
        return 'Transaksi';
    }

    public function getTableName()
    {
        return '';
    }

    public function getTitle()
    {
        return 'Packing List';
    }

    public function getTitleSr()
    {
        return 'Packing List Pickup Retur';
    }

    public function index()
    {
        $data['data'] = [];
        $data['title'] = $this->getTitle();
        $data['title_parent'] = $this->getTitleParent();
        $data['akses'] = $this->akses_menu;
        // echo '<pre>';
        // print_r($data);die;
        $view = view('web.packing_list.index', $data);
        $put['title_content'] = $this->getTitle();
        $put['title_top'] = $this->getTitle();
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();

        return view('web.template.main', $put);
    }

    public function report()
    {
        $data['data'] = [];
        $data['title'] = $this->getTitle();
        $data['title_parent'] = 'Report';
        $data['akses'] = $this->akses_menu;
        // echo '<pre>';
        // print_r($data);die;
        $view = view('web.packing_list.report', $data);
        $put['title_content'] = $this->getTitle();
        $put['title_top'] = $this->getTitle();
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();

        return view('web.template.main', $put);
    }

    public function reportItemReceived()
    {
        $data['data'] = [];
        $data['title'] = "Laporan Barang Diterima";
        $data['title_parent'] = 'Report';
        $data['akses'] = $this->akses_menu;
        // echo '<pre>';
        // print_r($data);
        // die;
        $view = view('web.packing_list.report-item-received', $data);
        $put['title_content'] = $this->getTitle();
        $put['title_top'] = $this->getTitle();
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();

        return view('web.template.main', $put);
    }

    public function index_sr()
    {
        $data['data'] = [];
        $data['title'] = $this->getTitleSr();
        $data['title_parent'] = $this->getTitleParent();
        $data['akses'] = $this->akses_menu;
        // echo '<pre>';
        // print_r($data);die;
        $view = view('web.packing_list.index_sr', $data);
        $put['title_content'] = $this->getTitleSr();
        $put['title_top'] = $this->getTitleSr();
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();

        return view('web.template.main', $put);
    }

    public function getKendaraan()
    {
        $id_company = session('id_company');
        $datadb = DB::table('vehicle')->whereNull('deleted')
            ->where('company_id', $id_company)
            ->get();
        return $datadb;
    }

    public function add(Request $request)
    {
        $data = $request->all();
        $data['data'] = [];
        $data['code'] = generateNoPO();
        $data['title'] = 'Form ' . $this->getTitle();
        $data['title_parent'] = $this->getTitleParent();
        $company_id = session('id_company');
        $data['taxes'] = Tax::where('is_active', 1)
            ->whereNull('deleted')
            ->where('tax_type', 'Output')
            ->where('company_id', $company_id)
            ->orderBy('tax_name')
            ->get(['id', 'tax_name', 'rate']);
        $data['list_users'] = User::whereNull('deleted')->get(['id', 'name']);
        $data['list_kendaraan'] = $this->getKendaraan();
        // $data['warehouses'] = Warehouse::whereNull('deleted')->get();
        $data['details'] = [];
        $data['general_ledgers'] = [];
        $view = view('web.packing_list.formadd', $data);
        $put['title_content'] = $this->getTitle();
        $put['title_top'] = 'Form ' . $this->getTitle();
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();

        return view('web.template.main', $put);
    }

    public function add_sr(Request $request)
    {
        $data = $request->all();
        $data['data'] = [];
        $data['code'] = generateNoPO();
        $data['title'] = 'Form ' . $this->getTitleSr();
        $data['title_parent'] = $this->getTitleParent();
        $company_id = session('id_company');
        $data['taxes'] = Tax::where('is_active', 1)
            ->whereNull('deleted')
            ->where('tax_type', 'Output')
            ->where('company_id', $company_id)
            ->orderBy('tax_name')
            ->get(['id', 'tax_name', 'rate']);
        $data['list_kendaraan'] = $this->getKendaraan();
        $data['list_users'] = User::whereNull('deleted')->get(['id', 'name']);
        $data['details'] = [];
        $data['general_ledgers'] = [];
        $view = view('web.packing_list.formaddsr', $data);
        $put['title_content'] = $this->getTitleSr();
        $put['title_top'] = 'Form ' . $this->getTitleSr();
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();

        return view('web.template.main', $put);
    }

    public function ubah(Request $request)
    {
        $api = new TransactionPackingListController;
        $data = $request->all();
        $data['list_kendaraan'] = $this->getKendaraan();

        $data['view_mode'] = isset($data['view']) && $data['view'] == 1;
        $data['data'] = $api->getDetailData($data['id'])->original;
        $company_id = session('id_company');
        $data['taxes'] = Tax::where('is_active', 1)
            ->whereNull('deleted')
            ->where('tax_type', 'Output')
            ->where('company_id', $company_id)
            ->orderBy('tax_name')
            ->get(['id', 'tax_name', 'rate']);
        $data['details'] = PackingListDo::where('packing_list_do.packing_list_id', $data['id'])
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('packing_list_do.company_id', $company_id))
            ->select(['packing_list_do.*', 'c.code as customer_code', 'c.nama_customer', 'doh.do_number', 'doh.do_date', 'c.id as customer_id'])
            ->with(['detail', 'detail.deliveryDetail', 'detail.deliveryDetail.units', 'detail.product'])
            ->leftJoin('delivery_order_header as doh', 'doh.id', 'packing_list_do.delivery_order_id')
            ->leftJoin('customer as c', 'c.id', 'doh.customer_id')
            ->get();
        // $data['grouped'] = $data['details']
        //     ->pluck('detail')
        //     ->flatten()
        //     ->groupBy([
        //         fn($item) => $item->product->product_code,
        //         fn($item) => $item->deliveryDetail->units->name ?? '',
        //     ]);
        $data['grouped'] = $data['details']
            ->pluck('detail')
            ->flatten()
            ->unique(function ($item) {
                return $item->packing_list_id . '-'
                    . $item->delivery_order_id . '-'
                    . $item->product_id . '-'
                    . $item->qty_do . '-'
                    . $item->qty_packed . '-'
                    . $item->delivery_detail_id;
            })
            ->values()
            ->groupBy([
                fn($item) => $item->product->product_code,
                fn($item) => $item->deliveryDetail->units->name ?? '',
            ]);
        $data['list_users'] = User::whereNull('deleted')->get(['id', 'name']);

        $data['title'] = 'Form ' . $this->getTitle();
        $data['title_parent'] = $this->getTitleParent();
        $view = view('web.packing_list.formadd', $data);
        $put['title_content'] = $this->getTitle();
        $put['title_top'] = 'Form ' . $this->getTitle();
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();

        return view('web.template.main', $put);
    }

    public function receive(Request $request)
    {
        $api = new TransactionPackingListController;
        $data = $request->all();
        $data['list_kendaraan'] = $this->getKendaraan();

        $data['data'] = $api->getDetailData($data['id'])->original;
        $company_id = session('id_company');
        $data['taxes'] = Tax::where('is_active', 1)
            ->whereNull('deleted')
            ->where('tax_type', 'Output')
            ->where('company_id', $company_id)
            ->orderBy('tax_name')
            ->get(['id', 'tax_name', 'rate']);
        $data['details'] = PackingListDo::where('packing_list_do.packing_list_id', $data['id'])
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('packing_list_do.company_id', $company_id))
            ->select(['packing_list_do.*', 'c.code as customer_code', 'c.nama_customer', 'doh.do_number', 'doh.do_date', 'c.id as customer_id'])
            ->with(['detail', 'detail.deliveryDetail', 'detail.deliveryDetail.units', 'detail.product'])
            ->leftJoin('delivery_order_header as doh', 'doh.id', 'packing_list_do.delivery_order_id')
            ->leftJoin('customer as c', 'c.id', 'doh.customer_id')
            ->get();
        // $data['grouped'] = $data['details']
        //     ->pluck('detail')
        //     ->flatten()
        //     ->groupBy([
        //         fn($item) => $item->product->product_code,
        //         fn($item) => $item->deliveryDetail->units->name ?? '',
        //     ]);
        $data['grouped'] = $data['details']
            ->pluck('detail')
            ->flatten()
            ->unique(function ($item) {
                return $item->packing_list_id . '-'
                    . $item->delivery_order_id . '-'
                    . $item->product_id . '-'
                    . $item->qty_do . '-'
                    . $item->qty_packed . '-'
                    . $item->delivery_detail_id;
            })
            ->values()
            ->groupBy([
                fn($item) => $item->product->product_code,
                fn($item) => $item->deliveryDetail->units->name ?? '',
            ]);
        $data['list_users'] = User::whereNull('deleted')->get(['id', 'name']);

        $data['title'] = 'Form ' . $this->getTitle();
        $data['title_parent'] = $this->getTitleParent();
        $view = view('web.packing_list.form-receive', $data);
        $put['title_content'] = $this->getTitle();
        $put['title_top'] = 'Form ' . $this->getTitle();
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();

        return view('web.template.main', $put);
    }

    public function ubah_sr(Request $request)
    {
        $api = new TransactionPackingListController;
        $data = $request->all();
        $data['data'] = $api->getDetailData($data['id'])->original;
        $company_id = session('id_company');
        $data['taxes'] = Tax::where('is_active', 1)
            ->whereNull('deleted')
            ->where('tax_type', 'Output')
            ->where('company_id', $company_id)
            ->orderBy('tax_name')
            ->get(['id', 'tax_name', 'rate']);
        $data['details'] = PackingListReturn::where('packing_list_sales_return.packing_list_id', $data['id'])
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('packing_list_sales_return.company_id', $company_id))
            ->select(['packing_list_sales_return.*', 'c.code as customer_code', 'c.nama_customer', 'sr.return_number as do_number', 'sr.return_date as do_date', 'c.id as customer_id'])
            ->with(['detail', 'detail.returnDetail', 'detail.returnDetail.invoice.so_detail.units', 'detail.product'])
            ->leftJoin('sales_return as sr', 'sr.id', 'packing_list_sales_return.sales_return_id')
            ->leftJoin('customer as c', 'c.id', 'sr.customer_id')
            ->get();
        // echo '<pre>';
        // print_r($data['details']);die;
        $data['grouped'] = $data['details']
            ->pluck('detail')
            ->flatten()
            ->groupBy([
                fn($item) => $item->product->product_code,
                fn($item) => $item->returnDetail->invoice->so_detail->units->name ?? '',
            ]);
        // echo '<pre>';
        // print_r($data['details']);die;
        $data['list_users'] = User::whereNull('deleted')->get(['id', 'name']);

        $data['title'] = 'Form ' . $this->getTitle();
        $data['title_parent'] = $this->getTitleParent();
        $view = view('web.packing_list.formaddsr', $data);
        $put['title_content'] = $this->getTitle();
        $put['title_top'] = 'Form ' . $this->getTitle();
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();

        return view('web.template.main', $put);
    }

    public function getCustomer($salesmanId)
    {
        $periodYear = intval(date('Y'));  // misal dari form input
        $periodMonth = intval(date('m'));   // misal dari form input
        $company_id = session('id_company');

        $customers = DB::table('sales_plan_detail as d')
            ->join('sales_plan_header as h', 'h.id', '=', 'd.header_id')
            ->join('customer as c', 'c.id', '=', 'd.customer_id')
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('h.company_id', $company_id))
            ->where('h.salesman', $salesmanId)
            ->where('h.period_year', $periodYear)
            ->where('h.period_month', $periodMonth)
            ->whereNull('h.deleted')
            ->select('d.customer_id as id', 'c.nama_customer')
            ->distinct()
            ->get();

        return $customers;
    }

    public function getListInvoicePl($id)
    {
        $company_id = session('id_company');
        $plInvoice = PackingListDo::where('packing_list_do.packing_list_id', $id)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('packing_list_do.company_id', $company_id))
            ->select([
                'packing_list_do.*',
                'c.code as customer_code',
                'c.nama_customer',
                'doh.do_number',
                'doh.do_date',
                'sih.invoice_number',
                'sih.total_amount',
                'sih.amount_paid',
                'top.remarks as top_name',
                'sih.due_date',
                'sih.id as invoice_id'
            ])
            ->with(['detail', 'detail.deliveryDetail', 'detail.deliveryDetail.units', 'detail.product'])
            ->join('delivery_order_header as doh', 'doh.id', 'packing_list_do.delivery_order_id')
            ->join('sales_order_headers as soh', 'soh.id', 'doh.so_id')
            ->join('sales_invoice_header as sih', function ($q) {
                return $q->on('sih.sales_order', 'soh.id')
                    ->whereNull('sih.deleted');
            })
            ->join('customer as c', 'c.id', 'doh.customer_id')
            ->join('term_of_payment as top', 'top.id', 'c.payment_terms')
            // ->where('doh.do_number', 'DO11250004')
            ->get();

        return $plInvoice;
    }

    public function cetak(Request $request)
    {
        $data = $request->all();
        $company_id = session('id_company');
        $company = CompanyModel::where('id', $company_id)->first();
        $data = PackingList::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('id', $data['id'])->first();
        // echo '<pre>';
        // print_r($data);die;
        $details = $this->getListInvoicePl($data->id);
        // echo '<pre>';
        // print_r($details);die;
        $doIds = $details->pluck('delivery_order_id')->toArray();

        $packingListDetail = PackingListDtl::whereIn('packing_list_detail.delivery_order_id', $doIds)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('packing_list_detail.company_id', $company_id))
            ->select([
                'packing_list_detail.*',
                'doh.do_number',
            ])
            ->with(['product', 'deliveryDetail'])
            ->join('product as p', 'p.id', 'packing_list_detail.product_id')
            ->join('delivery_order_header as doh', 'doh.id', 'packing_list_detail.delivery_order_id')
            ->where('packing_list_detail.packing_list_id', $data->id)
            // ->whereIn('p.code', ['P26JAN0063'])
            // ->where('doh.id', 664)
            // ->where('p.id', 40)
            ->orderBy('p.vendor', 'asc')
            ->orderBy('p.code', 'asc')
            ->get();

        $grouped = collect($packingListDetail)->groupBy('product_id')->toArray();
        // echo '<pre>';
        // print_r($grouped);
        // die;
        $groupedItem = [];
        foreach ($grouped as $key => $value) {
            $items = $value;
            $totalInSmallQty = 0;
            $remark = '';
            $groupByItemUom = collect($items)->groupBy('delivery_detail.uom');
            $uomIds = $groupByItemUom->keys()->toArray();
            $units = DB::table('unit')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->whereIn('id', $uomIds)->get();

            foreach ($items as $v) {
                $remark .= $v['remark'] . ' / ';
                $delivery_detail = $v['delivery_detail'];
                $qtyBaseUnit = getSmallestUnitV2($delivery_detail['product_id'], $delivery_detail['uom'], $v['qty_packed'], $company_id);
                $qtyProductInSmall = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $v['qty_packed'] : 0;
                $totalInSmallQty += $qtyProductInSmall;
            }


            $inputs = [];
            foreach ($items as $v) {
                $inputs[] = ['unit' => $v['delivery_detail']['uom'], 'qty' => $v['qty_packed']];
            }
            $hasilNormalisasi = normalisasiQtyUom($key, $inputs, $company_id);

            $levelSmallestUnit = DB::table('product_uom')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->where('product', $key)->where('level', '1')->first();
            $largestUnit = getLargestUnit($key, $levelSmallestUnit->unit_dasar, $totalInSmallQty, $company_id);

            $qtyOriginal = $largestUnit['qty_in_largest_unit'];
            $qtyLarges = ceil($qtyOriginal);

            $isAssembly = ($qtyOriginal != floor($qtyOriginal));

            // === Ambil daftar unit (id => nama) milik product ini, urut dari level terbesar ke terkecil ===
            $allProductUom = DB::table('product_uom')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->where('product', $key)
                ->orderByDesc('level')
                ->get();
            // echo '<pre>';
            // print_r($allProductUom);
            // die;

            $unitNames = DB::table('unit')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->whereIn('id', $allProductUom->pluck('unit_tujuan')->toArray())
                ->pluck('name', 'id');


            // === Bangun string assembly dari hasil normalisasi, skip yang qty = 0 ===
            $assemblyParts = [];
            foreach ($allProductUom as $uom) {
                $unitCode = $uom->unit_tujuan;
                $qtyUnit = $hasilNormalisasi[$unitCode] ?? 0;

                if ($qtyUnit > 0) {
                    $namaUnit = $unitNames[$unitCode] ?? $unitCode;
                    $assemblyParts[] = $qtyUnit . ' ' . $namaUnit;
                }
            }
            $assemblyNameNormalized = implode(' / ', $assemblyParts);

            $groupedUom = [];
            $assemblysItem = [];
            foreach ($groupByItemUom->toArray() as $key_uom => $u) {
                $items = $u;
                $qty = collect($items)->sum('qty_packed');
                $unit_name = collect($units)->where('id', $key_uom)->first();
                $groupedUom[] = [
                    'unit' => $key_uom,
                    'units' => $unit_name,
                    'qty' => $qty,
                ];
                $assemblysItem[] = $qty . ' ' . $unit_name->name;
            }

            // echo '<pre>';
            // print_r($hasil);
            // print_r($inputs);
            // print_r($assemblysItem);
            // print_r($groupByItemUom);
            // die;
            $groupedItem[] = [
                'product_id' => $key,
                'product_code' => $items[0]['product']['code'],
                'product_name' => $items[0]['product']['name'],
                'remarks' => $remark,
                'conversion' => $largestUnit,
                'assembly' => $isAssembly,
                'groupedUom' => $groupedUom,
                // 'assembly_name' => implode('/', $assemblysItem)
                'assembly_name' => $assemblyNameNormalized
            ];
        }
        $qr = '';



        $productSatuan = ProductUom::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('product', '1')->get()->toArray();

        $bod = DB::table('users as u')
            ->join('karyawan as k', 'k.nik', 'u.nik')
            ->join('users_group as ug', 'ug.id', 'u.user_group')
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('k.company', $company_id))
            ->where('ug.group', 'BOD')
            ->whereNull('u.deleted')
            ->select(['k.nama_lengkap', 'k.nik'])
            ->first();

        // Kalkulasi total, subtotal, dsb bisa disiapkan di sini

        $pdf = Pdf::loadView('web.packing_list.print.po-print', compact('data', 'company', 'qr', 'details', 'packingListDetail', 'grouped', 'groupedItem', 'bod'))
            ->setOption('isPhpEnabled', true)
            // ->setPaper([0, 0, 684, 792]);
            ->setPaper('a4', 'portrait');

        return $pdf->stream('PL-' . $data->payment_code . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $company_id = session('id_company');
        $company = CompanyModel::where('id', $company_id)->first();
        $data = PackingList::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
            ->where('id', $request->get('id'))
            ->firstOrFail();

        $details = $this->getListInvoicePl($data->id);
        $doIds = $details->pluck('delivery_order_id')->toArray();

        $packingListDetail = PackingListDtl::whereIn('packing_list_detail.delivery_order_id', $doIds)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('packing_list_detail.company_id', $company_id))
            ->select([
                'packing_list_detail.*',
                'doh.do_number',
            ])
            ->with(['product', 'deliveryDetail'])
            ->join('product as p', 'p.id', 'packing_list_detail.product_id')
            ->join('delivery_order_header as doh', 'doh.id', 'packing_list_detail.delivery_order_id')
            ->where('packing_list_detail.packing_list_id', $data->id)
            ->orderBy('p.vendor', 'asc')
            ->orderBy('p.code', 'asc')
            ->get();

        $grouped = collect($packingListDetail)->groupBy('product_id')->toArray();
        $groupedItem = [];
        foreach ($grouped as $key => $value) {
            $items = $value;
            $totalInSmallQty = 0;
            $remark = '';
            $groupByItemUom = collect($items)->groupBy('delivery_detail.uom');
            $uomIds = $groupByItemUom->keys()->toArray();
            $units = DB::table('unit')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->whereIn('id', $uomIds)->get();

            foreach ($items as $v) {
                $remark .= $v['remark'] . ' / ';
                $delivery_detail = $v['delivery_detail'];
                $qtyBaseUnit = getSmallestUnitV2($delivery_detail['product_id'], $delivery_detail['uom'], $v['qty_packed'], $company_id);
                $qtyProductInSmall = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $v['qty_packed'] : 0;
                $totalInSmallQty += $qtyProductInSmall;
            }

            $inputs = [];
            foreach ($items as $v) {
                $inputs[] = ['unit' => $v['delivery_detail']['uom'], 'qty' => $v['qty_packed']];
            }
            $hasilNormalisasi = normalisasiQtyUom($key, $inputs, $company_id);

            $levelSmallestUnit = DB::table('product_uom')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->where('product', $key)->where('level', '1')->first();
            $largestUnit = getLargestUnit($key, $levelSmallestUnit->unit_dasar, $totalInSmallQty, $company_id);

            $qtyOriginal = $largestUnit['qty_in_largest_unit'];
            $isAssembly = ($qtyOriginal != floor($qtyOriginal));

            $allProductUom = DB::table('product_uom')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->where('product', $key)
                ->orderByDesc('level')
                ->get();

            $unitNames = DB::table('unit')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->whereIn('id', $allProductUom->pluck('unit_tujuan')->toArray())
                ->pluck('name', 'id');

            $assemblyParts = [];
            foreach ($allProductUom as $uom) {
                $unitCode = $uom->unit_tujuan;
                $qtyUnit = $hasilNormalisasi[$unitCode] ?? 0;

                if ($qtyUnit > 0) {
                    $namaUnit = $unitNames[$unitCode] ?? $unitCode;
                    $assemblyParts[] = $qtyUnit . ' ' . $namaUnit;
                }
            }
            $assemblyNameNormalized = implode(' / ', $assemblyParts);

            $groupedItem[] = [
                'product_id' => $key,
                'product_code' => $items[0]['product']['code'],
                'product_name' => $items[0]['product']['name'],
                'remarks' => $remark,
                'conversion' => $largestUnit,
                'assembly' => $isAssembly,
                'assembly_name' => $assemblyNameNormalized,
            ];
        }

        $bod = DB::table('users as u')
            ->join('karyawan as k', 'k.nik', 'u.nik')
            ->join('users_group as ug', 'ug.id', 'u.user_group')
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('k.company', $company_id))
            ->where('ug.group', 'BOD')
            ->whereNull('u.deleted')
            ->select(['k.nama_lengkap', 'k.nik'])
            ->first();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Packing List');

        $columnWidths = [
            'A' => 5, 'B' => 14, 'C' => 18, 'D' => 14, 'E' => 24,
            'F' => 8, 'G' => 12, 'H' => 15, 'I' => 15, 'J' => 10,
            'K' => 10, 'L' => 15, 'M' => 12,
        ];
        foreach ($columnWidths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->mergeCells('A1:M1');
        $sheet->setCellValue('A1', $company->nama_company ?? '');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->mergeCells('A2:M2');
        $sheet->setCellValue('A2', trim(strip_tags($company->alamat ?? '')));
        $sheet->getStyle('A2')->getFont()->setSize(10);

        $sheet->mergeCells('A3:M3');
        $sheet->setCellValue('A3', 'PACKING LIST');
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $sheet->mergeCells('A4:M4');
        $sheet->setCellValue('A4', 'No: ' . $data->packing_list_no);
        $sheet->getStyle('A4')->getFont()->setBold(true);
        $sheet->getStyle('A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $sheet->setCellValue('A6', 'No. Kendaraan: ' . ($data->vehicle_no ?? '-'));
        $sheet->mergeCells('G6:M6');
        $sheet->setCellValue('G6', 'Tanggal Packing: ' . date('d/m/Y', strtotime($data->packing_date)));
        $sheet->setCellValue('A7', 'Sopir: ' . ($data->driver_name ?? '-'));
        $sheet->mergeCells('G7:M7');
        $sheet->setCellValue('G7', 'Ekspedisi: ' . ($data->expedition_name ?? '-'));
        $sheet->setCellValue('A8', 'Keterangan: ' . ($data->remarks ?? '-'));

        $sheet->mergeCells('A10:M10');
        $sheet->setCellValue('A10', 'Detail Delivery Order');
        $sheet->getStyle('A10')->getFont()->setBold(true)->setSize(12);

        $headerRow = 11;
        $headers = ['No', 'DO', 'No. Faktur', 'Kode Cust', 'Customer', 'TOP', 'Jth Tempo', 'Total Faktur', 'Outstanding', 'Tunai', 'Transfer', 'Remark', 'WH Check'];
        $column = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($column . $headerRow, $header);
            $column++;
        }

        $sheet->getStyle('A' . $headerRow . ':M' . $headerRow)->getFont()->setBold(true);
        $sheet->getStyle('A' . $headerRow . ':M' . $headerRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF0F0F0');
        $sheet->getStyle('A' . $headerRow . ':M' . $headerRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);

        $row = $headerRow + 1;
        $no = 1;
        $totalOutstanding = 0;
        foreach ($details as $item) {
            $outstanding = ($item->total_amount ?? 0) - ($item->amount_paid ?? 0);
            $totalOutstanding += $outstanding;

            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $item->do_number ?? '');
            $sheet->setCellValue('C' . $row, $item->invoice_number ?? '');
            $sheet->setCellValue('D' . $row, $item->customer_code ?? '');
            $sheet->setCellValue('E' . $row, $item->nama_customer ?? '');
            $sheet->setCellValue('F' . $row, $item->top_name ?? '');
            $sheet->setCellValue('G' . $row, !empty($item->due_date) ? date('d/m/Y', strtotime($item->due_date)) : '-');
            $sheet->setCellValue('H' . $row, (float) ($item->total_amount ?? 0));
            $sheet->setCellValue('I' . $row, (float) $outstanding);
            $sheet->setCellValue('L' . $row, $item->remarks ?? '');
            $sheet->setCellValue('M' . $row, !empty($item->receive_wh_date) ? date('d/m/Y', strtotime($item->receive_wh_date)) : '-');
            $row++;
        }

        if ($details->count() > 0) {
            $firstDetailRow = $headerRow + 1;
            $lastDetailRow = $row - 1;
            $sheet->getStyle('A' . $firstDetailRow . ':M' . $lastDetailRow)->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
            $sheet->getStyle('H' . $firstDetailRow . ':I' . $lastDetailRow)->getNumberFormat()->setFormatCode('#,##0');
        }

        $sheet->mergeCells('A' . $row . ':E' . $row);
        $sheet->mergeCells('F' . $row . ':H' . $row);
        $sheet->setCellValue('F' . $row, 'Total Rp');
        $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->setCellValue('I' . $row, (float) $totalOutstanding);
        $sheet->mergeCells('J' . $row . ':L' . $row);
        $sheet->setCellValue('J' . $row, 'Total DO');
        $sheet->getStyle('J' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->setCellValue('M' . $row, $details->count() . ' Customer');
        $sheet->getStyle('A' . $row . ':M' . $row)->getFont()->setBold(true);
        $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('A' . $headerRow . ':M' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $row += 2;

        $signGroups = [
            ['start' => 'A', 'end' => 'C', 'title' => 'Dibuat Oleh', 'name' => '(__________________)', 'role' => ''],
            ['start' => 'D', 'end' => 'F', 'title' => 'Kolektor', 'name' => '(__________________)', 'role' => ''],
            ['start' => 'G', 'end' => 'I', 'title' => 'Kasir', 'name' => '(__________________)', 'role' => ''],
            ['start' => 'J', 'end' => 'K', 'title' => 'Admin AR', 'name' => '(__________________)', 'role' => ''],
            ['start' => 'L', 'end' => 'M', 'title' => 'Disetujui Oleh', 'name' => $bod->nama_lengkap ?? '-', 'role' => 'BOD'],
        ];
        $signTitleRow = $row;
        $signNameRow = $row + 4;
        $signRoleRow = $row + 5;
        foreach ($signGroups as $sign) {
            $sheet->mergeCells($sign['start'] . $signTitleRow . ':' . $sign['end'] . $signTitleRow);
            $sheet->setCellValue($sign['start'] . $signTitleRow, $sign['title']);
            $sheet->mergeCells($sign['start'] . $signNameRow . ':' . $sign['end'] . $signNameRow);
            $sheet->setCellValue($sign['start'] . $signNameRow, $sign['name']);
            if ($sign['role'] !== '') {
                $sheet->mergeCells($sign['start'] . $signRoleRow . ':' . $sign['end'] . $signRoleRow);
                $sheet->setCellValue($sign['start'] . $signRoleRow, $sign['role']);
            }
            $sheet->getStyle($sign['start'] . $signTitleRow . ':' . $sign['end'] . $signRoleRow)
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $row = $signRoleRow + 2;

        $sheet->mergeCells('A' . $row . ':M' . $row);
        $sheet->setCellValue('A' . $row, 'Daftar Produk');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $row++;

        $productHeaderRow = $row;
        $sheet->setCellValue('A' . $productHeaderRow, 'No');
        $sheet->setCellValue('B' . $productHeaderRow, 'Kode Produk');
        $sheet->mergeCells('C' . $productHeaderRow . ':E' . $productHeaderRow);
        $sheet->setCellValue('C' . $productHeaderRow, 'Nama Produk');
        $sheet->setCellValue('F' . $productHeaderRow, 'Qty Pack');
        $sheet->setCellValue('G' . $productHeaderRow, 'Satuan');
        $sheet->mergeCells('H' . $productHeaderRow . ':M' . $productHeaderRow);
        $sheet->setCellValue('H' . $productHeaderRow, 'Remark');
        $sheet->getStyle('A' . $productHeaderRow . ':M' . $productHeaderRow)->getFont()->setBold(true);
        $sheet->getStyle('A' . $productHeaderRow . ':M' . $productHeaderRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF0F0F0');
        $sheet->getStyle('A' . $productHeaderRow . ':M' . $productHeaderRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);

        $row++;
        $productNo = 1;
        foreach ($groupedItem as $item) {
            $sheet->setCellValue('A' . $row, $productNo++);
            $sheet->setCellValue('B' . $row, $item['product_code'] ?? '-');
            $sheet->mergeCells('C' . $row . ':E' . $row);
            $sheet->setCellValue('C' . $row, $item['product_name'] ?? '-');
            $sheet->setCellValue('F' . $row, (float) ($item['conversion']['qty_in_largest_unit'] ?? 0));
            $sheet->setCellValue('G' . $row, $item['conversion']['largest_unit_name'] ?? '-');
            $productRemark = $item['assembly'] == 1 ? "Assembly\n" . ($item['assembly_name'] ?? '') : ($item['assembly_name'] ?? '');
            $sheet->mergeCells('H' . $row . ':M' . $row);
            $sheet->setCellValue('H' . $row, trim($productRemark));
            $sheet->getStyle('A' . $row . ':M' . $row)->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
            $row++;
        }

        $lastProductRow = $row - 1;
        if ($lastProductRow >= $productHeaderRow) {
            $sheet->getStyle('A' . $productHeaderRow . ':M' . $lastProductRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }
        if ($lastProductRow > $productHeaderRow) {
            $sheet->getStyle('F' . ($productHeaderRow + 1) . ':F' . $lastProductRow)->getNumberFormat()->setFormatCode('#,##0.00');
        }

        $fileName = 'PL-' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $data->packing_list_no) . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function cetak_sr(Request $request)
    {
        $data = $request->all();
        $company_id = session('id_company');
        $company = CompanyModel::where('id', $company_id)->first();
        $data = PackingList::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('id', $data['id'])->first();
        // echo '<pre>';
        // print_r($data);die;
        $details = PackingListReturn::where('packing_list_sales_return.packing_list_id', $data['id'])
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('packing_list_sales_return.company_id', $company_id))
            ->select([
                'packing_list_sales_return.*',
                'c.code as customer_code',
                'c.nama_customer',
                'sr.return_number as do_number',
                'sr.return_date as do_date',
                'c.id as customer_id',
                'sih.invoice_number',
                'sih.total_amount',
            ])
            ->with(['detail', 'detail.returnDetail', 'detail.returnDetail.invoice.so_detail.units', 'detail.product'])
            ->leftJoin('sales_return as sr', 'sr.id', 'packing_list_sales_return.sales_return_id')
            ->join('sales_invoice_header as sih', 'sih.id', 'sr.invoice_id')
            ->leftJoin('customer as c', 'c.id', 'sr.customer_id')
            ->get();
        // echo '<pre>';
        // print_r($data['details']);die;

        $doIds = $details->pluck('sales_return_id')->toArray();
        $packingListDetail = PackingListReturnDtl::whereIn('packing_list_sales_return_detail.sales_return_id', $doIds)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('packing_list_sales_return_detail.company_id', $company_id))
            ->select([
                'packing_list_sales_return_detail.*',
                'sr.return_number as do_number',
                'sih.invoice_number',
                'sih.total_amount',
            ])
            ->with(['product'])
            ->join('sales_return as sr', 'sr.id', 'packing_list_sales_return_detail.sales_return_id')
            ->join('sales_invoice_header as sih', 'sih.id', 'sr.invoice_id')
            ->where('packing_list_sales_return_detail.packing_list_id', $data->id)
            ->get();

        $grouped = $details
            ->pluck('detail')
            ->flatten()
            ->groupBy([
                fn($item) => $item->product->product_code,
                fn($item) => $item->returnDetail->invoice->so_detail->units->name
            ]);

        $productLargest = [];
        foreach ($grouped as $key => $value) {
            foreach ($value as $items) {
                foreach ($items as $item) {
                    if (strtolower($item->returnDetail->invoice->so_detail->units->name) != 'karton' && strtolower($item->returnDetail->invoice->so_detail->units->name) != 'box') {
                        $largestUnit = getLargestUnit($item->product->id, $item->returnDetail->id, $item->qty_packed, $company_id);
                        $qtyLarge = $largestUnit['qty_in_largest_unit'];
                        $productLargest[$item->product->code] = isset($productLargest[$item->product->code]) ? $productLargest[$item->product->code] + $qtyLarge : $qtyLarge;
                    }
                }
            }
        }
        // $qr = base64_encode(QrCode::format('png')->size(80)->generate($data->payment_code));
        $qr = '';



        $productSatuan = ProductUom::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('product', '1')->get()->toArray();

        // Kalkulasi total, subtotal, dsb bisa disiapkan di sini

        $pdf = Pdf::loadView('web.packing_list.print.po-print-sr', compact('data', 'company', 'qr', 'details', 'packingListDetail', 'grouped'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream('PL-' . $data->payment_code . '.pdf');
    }

    public function cetakSj(Request $request)
    {
        $data = $request->all();
        $company_id = session('id_company');
        $company = CompanyModel::where('id', $company_id)->first();
        $data = PackingList::when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))->where('id', $data['id'])->first();
        if ($data->sj_number == '') {
            $data->sj_number = str_replace('PL', 'SJ', $data->packing_list_no);
            $data->sj_date = date('Y-m-d H:i:s');
            $data->sj_by = session('user_id');
            $data->save();
        }
        // echo '<pre>';
        // print_r($data);die;
        $details = PackingListDo::where('packing_list_do.packing_list_id', $data->id)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('packing_list_do.company_id', $company_id))
            ->select([
                'packing_list_do.*',
                'c.code as customer_code',
                'c.nama_customer',
                'doh.do_number',
                'doh.do_date',
                'sih.invoice_number',
                'sih.total_amount',
                'sih.amount_paid',
                'kel.name as kelurahan'
            ])
            ->with(['detail', 'detail.deliveryDetail', 'detail.deliveryDetail.units', 'detail.product'])
            ->join('delivery_order_header as doh', 'doh.id', 'packing_list_do.delivery_order_id')
            ->join('sales_order_headers as soh', 'soh.id', 'doh.so_id')
            ->join('sales_invoice_header as sih', function ($q) {
                return $q->on('sih.sales_order', 'soh.id')
                    ->whereNull('sih.deleted');
            })
            ->join('customer as c', 'c.id', 'doh.customer_id')
            ->leftJoin('region as kel', 'kel.id', 'c.kelurahan')
            // ->where('doh.do_number', 'DO11250004')
            ->get();
        // echo '<pre>';
        // print_r($details);die;
        $doIds = $details->pluck('delivery_order_id')->toArray();
        $packingListDetail = PackingListDtl::whereIn('packing_list_detail.delivery_order_id', $doIds)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('packing_list_detail.company_id', $company_id))
            ->select([
                'packing_list_detail.*',
                'doh.do_number',
            ])
            ->with(['product', 'deliveryDetail'])
            ->join('delivery_order_header as doh', 'doh.id', 'packing_list_detail.delivery_order_id')
            ->where('packing_list_detail.packing_list_id', $data->id)
            ->get();

        $grouped = collect($packingListDetail)->groupBy('product_id')->toArray();
        $groupedItem = [];
        foreach ($grouped as $key => $value) {
            $items = $value;
            $totalInSmallQty = 0;
            $remark = '';
            $groupByItemUom = collect($items)->groupBy('delivery_detail.uom');
            $uomIds = $groupByItemUom->keys()->toArray();
            $units = DB::table('unit')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->whereIn('id', $uomIds)->get();

            foreach ($items as $v) {
                $remark .= $v['remark'] . ' / ';
                $delivery_detail = $v['delivery_detail'];
                $qtyBaseUnit = getSmallestUnitV2($delivery_detail['product_id'], $delivery_detail['uom'], $v['qty_packed'], $company_id);
                $qtyProductInSmall = !empty($qtyBaseUnit) ? $qtyBaseUnit->nilai_konversi_terkecil * $v['qty_packed'] : 0;
                $totalInSmallQty += $qtyProductInSmall;
            }

            $levelSmallestUnit = DB::table('product_uom')
                ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('company_id', $company_id))
                ->where('product', $key)->where('level', '1')->first();
            $largestUnit = getLargestUnit($key, $levelSmallestUnit->unit_dasar, $totalInSmallQty, $company_id);

            $qtyOriginal = $largestUnit['qty_in_largest_unit'];
            $qtyLarges = ceil($qtyOriginal);

            $isAssembly = ($qtyOriginal != floor($qtyOriginal));

            $groupedUom = [];
            $assemblysItem = [];
            foreach ($groupByItemUom->toArray() as $key_uom => $u) {
                $items = $u;
                $qty = collect($items)->sum('qty_packed');
                $unit_name = collect($units)->where('id', $key_uom)->first();
                $groupedUom[] = [
                    'unit' => $key_uom,
                    'units' => $unit_name,
                    'qty' => $qty,
                ];
                $assemblysItem[] = $qty . ' ' . $unit_name->name;
            }


            $groupedItem[] = [
                'product_id' => $key,
                'product_code' => $items[0]['product']['code'],
                'product_name' => $items[0]['product']['name'],
                'remarks' => $remark,
                'conversion' => $largestUnit,
                'assembly' => $isAssembly,
                'groupedUom' => $groupedUom,
                'assembly_name' => implode('/', $assemblysItem)
            ];
        }
        $qr = '';



        // $productSatuan = ProductUom::where('product', '1')->get()->toArray();

        // Kalkulasi total, subtotal, dsb bisa disiapkan di sini

        $pdf = Pdf::loadView('web.packing_list.print.sj-print', compact('data', 'company', 'qr', 'details', 'packingListDetail', 'grouped', 'groupedItem'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream('SJ-' . $data->payment_code . '.pdf');
    }
}
