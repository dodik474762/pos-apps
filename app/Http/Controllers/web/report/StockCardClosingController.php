<?php

namespace App\Http\Controllers\web\report;

use App\Http\Controllers\Controller;
use App\Models\Master\Vendor;
use App\Models\Transaction\StockClosing;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StockCardClosingController extends Controller
{
    public $akses_menu = [];

    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
        $this->akses_menu = json_decode(session('akses_menu'));
    }

    public function getHeaderCss()
    {
        return array(
            'js-1' => asset('assets/js/controllers/report/stock_card_closing.js'),
            'js-2' => asset('assets/js/controllers/notification.js'),
        );
    }

    public function getTitleParent()
    {
        return "Report";
    }

    public function getTableName()
    {
        return "";
    }

    public function getTitle()
    {
        return "Stock Card Closing";
    }

    public function index(Request $request)
    {
        $data = $request->all();
        $companyId = session('id_company');
        $sessionVendorId = session('vendor_id');

        $data['tanggal'] = isset($request->tanggal) ? $request->tanggal : date('Y-m-d');

        $previousClosing = StockClosing::when($companyId !== null && $companyId !== '', fn ($q) => $q->where('company_id', $companyId))
            ->where('closing_date', '<', $data['tanggal'])
            ->orderBy('closing_date', 'desc')
            ->first();

        $data['min_date_start'] = !empty($previousClosing)
            ? Carbon::parse($previousClosing->closing_date)->addDay()->format('Y-m-d')
            : Carbon::parse($data['tanggal'])->startOfMonth()->format('Y-m-d');

        $data['date_start'] = isset($request->date_start) ? $request->date_start : $data['min_date_start'];
        if ($data['date_start'] < $data['min_date_start'] || $data['date_start'] > $data['tanggal']) {
            $data['date_start'] = $data['min_date_start'];
        }

        $data['min_tanggal'] = $data['date_start'];

        $data['history_date_start'] = Carbon::parse($data['tanggal'])->startOfMonth()->format('Y-m-d');
        $data['history_date_end'] = $data['tanggal'];

        $data['data'] = [];
        $data['title'] = $this->getTitle();
        $data['title_parent'] = $this->getTitleParent();
        $data['akses'] = $this->akses_menu;
        $data['session_vendor_id'] = $sessionVendorId;
        $data['vendors'] = Vendor::whereNull('deleted')
            ->when($companyId !== null && $companyId !== '', fn ($q) => $q->where('company_id', $companyId))
            ->when(!empty($sessionVendorId), fn ($q) => $q->where('id', $sessionVendorId))
            ->orderBy('nama_vendor')
            ->get(['id', 'nama_vendor']);

        $data['closing'] = StockClosing::when($companyId !== null && $companyId !== '', fn ($q) => $q->where('company_id', $companyId))
            ->where('closing_date', $data['tanggal'])
            ->first();

        $view = view('web.stock_card_closing.index', $data);
        $put['title_content'] = $this->getTitle();
        $put['title_top'] = $this->getTitle();
        $put['title_parent'] = $this->getTitleParent();
        $put['view_file'] = $view;
        $put['header_data'] = $this->getHeaderCss();

        return view('web.template.main', $put);
    }
}
