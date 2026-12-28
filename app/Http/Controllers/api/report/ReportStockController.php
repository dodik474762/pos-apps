<?php

namespace App\Http\Controllers\api\report;

use App\Http\Controllers\Controller;
use App\Models\Transaction\ProductStockMove;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportStockController extends Controller
{
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
    }

    private function getPartnershipProductIds()
    {
        if (strtolower((string) session('akses')) !== 'partnership') {
            return [];
        }

        $company_id = session('id_company');
        $karyawanId = session('id_karyawan');

        if (empty($karyawanId) && session('nik')) {
            $karyawanId = DB::table('karyawan')
                ->where('nik', session('nik'))
                ->whereNull('deleted')
                ->value('id');
        }

        if (empty($karyawanId)) {
            return [];
        }

        return DB::table('karyawan_has_product')
            ->whereNull('deleted')
            ->where('karyawan', $karyawanId)
            ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
            ->whereNotNull('product')
            ->pluck('product')
            ->unique()
            ->values()
            ->toArray();
    }

    public function getData()
    {
        DB::enableQueryLog();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;

        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $tiga_bulan_lalu = date('Y-m-d', strtotime('-3 months', strtotime($tanggal)));
        $company_id = session('id_company');
        $principal = $_POST['principal'] ?? '';
        $session_vendor_id = session('vendor_id');
        if (!empty($session_vendor_id)) {
            $principal = $session_vendor_id;
        }
        $partnershipProductIds = $this->getPartnershipProductIds();
        // Filter tenant untuk subquery raw SQL. company_id selalu integer dari
        // session, jadi aman di-casting ke int sebelum disisipkan ke string query.
        $companyFilter = ($company_id !== null && $company_id !== '')
            ? ' AND pod.company_id = ' . (int) $company_id
                . ' AND po.company_id = ' . (int) $company_id
                . ' AND pu_pod.company_id = ' . (int) $company_id
            : '';

        $sales3m = DB::table('sales_invoice_detail as sid')
            ->join('sales_invoice_header as sih', function ($q) {
                return $q->on('sih.id', 'sid.invoice_id')->whereNull('sih.deleted');
            })
            ->join('sales_order_details as sod', function ($q) {
                return $q->on('sod.id', 'sid.so_detail_id')->whereNull('sod.deleted');
            })
            ->join('product_uom as uom_sale', function ($q) {
                return $q->on('uom_sale.product', 'sod.product_id')
                    ->on('uom_sale.unit_tujuan', 'sod.unit')
                    ->whereNull('uom_sale.deleted');
            })
            ->whereNull('sid.deleted')
            ->whereNull('sid.flag_cancel')
            ->where('sid.qty', '>', 0)
            ->whereBetween('sih.invoice_date', [$tiga_bulan_lalu, $tanggal])
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('sih.company_id', $company_id))
            ->groupBy('sih.warehouse_id', 'sod.product_id')
            ->select([
                'sih.warehouse_id as warehouse',
                'sod.product_id as product',
                DB::raw('SUM(sid.qty * uom_sale.nilai_konversi_terkecil) as qty'),
            ]);

        $returns3m = DB::table('sales_return_detail as srd')
            ->join('sales_return as sr', function ($q) {
                return $q->on('sr.id', 'srd.return_id')->whereNull('sr.deleted');
            })
            ->join('sales_invoice_detail as sid', function ($q) {
                return $q->on('sid.id', 'srd.invoice_detail_id')->whereNull('sid.deleted');
            })
            ->join('sales_invoice_header as sih', function ($q) {
                return $q->on('sih.id', 'sid.invoice_id')->whereNull('sih.deleted');
            })
            ->join('sales_order_details as sod', function ($q) {
                return $q->on('sod.id', 'sid.so_detail_id')->whereNull('sod.deleted');
            })
            ->join('product_uom as uom_return', function ($q) {
                return $q->on('uom_return.product', 'sod.product_id')
                    ->on('uom_return.unit_tujuan', 'sod.unit')
                    ->whereNull('uom_return.deleted');
            })
            ->whereNull('srd.deleted')
            ->where('sr.status', '<>', 'CANCELLED')
            ->whereBetween('sr.return_date', [$tiga_bulan_lalu, $tanggal])
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('sr.company_id', $company_id))
            ->groupBy('sih.warehouse_id', 'srd.product_id')
            ->select([
                'sih.warehouse_id as warehouse',
                'srd.product_id as product',
                DB::raw('-SUM(srd.qty_return * uom_return.nilai_konversi_terkecil) as qty'),
            ]);

        $sales3m = DB::query()
            ->fromSub($sales3m->unionAll($returns3m), 'u')
            ->groupBy('u.warehouse', 'u.product')
            ->select([
                'u.warehouse',
                'u.product',
                DB::raw('SUM(u.qty) as qty'),
            ]);

        $datadb = DB::query()
            ->fromSub($this->movementLedgerSubquery($tanggal, $company_id), 'm')
            ->select([
                'm.product',
                'm.warehouse',
                // 'm.unit',
                'p.code as product_code',
                'p.name as product_name',
                'w.name as warehouse_name',
                'u_large.name as unit_large_name',       // tampilkan satuan large
                'pu_large.nilai_konversi_terkecil as konversi_large',

                // QTY PO DRAFT → qty di PO sudah satuan terkecil? 
                // Jika PO masih pakai satuan asli, tetap perlu join pu_pod
                DB::raw('(
                SELECT COALESCE(SUM(pod.qty * pu_pod.nilai_konversi_terkecil), 0)
                    / NULLIF(pu_large.nilai_konversi_terkecil, 0)
                FROM purchase_order_detail pod
                JOIN purchase_order po ON po.id = pod.purchase_order
                JOIN product_uom pu_pod ON pu_pod.product = pod.product
                    AND pu_pod.unit_tujuan = pod.unit
                    AND pu_pod.deleted IS NULL
                WHERE pod.product = m.product
                AND po.warehouse = m.warehouse
                AND po.status = "draft"
                AND po.deleted IS NULL
                AND pod.deleted IS NULL' . $companyFilter . '
                AND po.po_date <= "' . $tanggal . '"
            ) as qty_po_draft'),

                // qty_in/qty_out sudah satuan terkecil → langsung bagi konversi_large
                DB::raw('SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" THEN m.qty_in ELSE 0 END)
                / NULLIF(pu_large.nilai_konversi_terkecil, 0)
            as total_masuk'),

                DB::raw('SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" THEN m.qty_out ELSE 0 END)
                / NULLIF(pu_large.nilai_konversi_terkecil, 0)
            as total_keluar'),

                DB::raw('ROUND(SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" THEN m.qty_in - m.qty_out ELSE 0 END)
                / NULLIF(pu_large.nilai_konversi_terkecil, 0))
            as stok_tersedia'),

                DB::raw('MAX(m.masuk_3bln)
                / NULLIF(pu_large.nilai_konversi_terkecil, 0)
            as masuk_3bln'),

                DB::raw('MAX(m.keluar_3bln)
                / NULLIF(pu_large.nilai_konversi_terkecil, 0)
            as keluar_3bln'),

                DB::raw('COALESCE(MAX(s3m.qty), 0)
                / NULLIF(pu_large.nilai_konversi_terkecil, 0)
            as stok_3bln'),

                // stock_future = qty_po_draft (duplikasi subquery karena alias tidak bisa direferensikan)
                DB::raw('ROUND((
    SELECT COALESCE(SUM(pod.qty * pu_pod.nilai_konversi_terkecil), 0)
        / NULLIF(pu_large.nilai_konversi_terkecil, 0)
    FROM purchase_order_detail pod
    JOIN purchase_order po ON po.id = pod.purchase_order
    JOIN product_uom pu_pod ON pu_pod.product = pod.product
        AND pu_pod.unit_tujuan = pod.unit
        AND pu_pod.deleted IS NULL
    WHERE pod.product = m.product
    AND po.warehouse = m.warehouse
    AND po.status = "draft"
    AND po.deleted IS NULL
    AND pod.deleted IS NULL' . $companyFilter . '
    AND po.po_date <= "' . $tanggal . '"
), 2) as stock_future'),

                // stock_and_intransit = stok_tersedia + stock_future
                DB::raw('ROUND(
                (
                    SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" 
                        THEN m.qty_in - m.qty_out ELSE 0 END)
                    / NULLIF(pu_large.nilai_konversi_terkecil, 0)
                    + (
                        SELECT COALESCE(SUM(pod.qty * pu_pod.nilai_konversi_terkecil), 0)
                            / NULLIF(pu_large.nilai_konversi_terkecil, 0)
                        FROM purchase_order_detail pod
                        JOIN purchase_order po ON po.id = pod.purchase_order
                        JOIN product_uom pu_pod ON pu_pod.product = pod.product
                            AND pu_pod.unit_tujuan = pod.unit
                            AND pu_pod.deleted IS NULL
                        WHERE pod.product = m.product
                        AND po.warehouse = m.warehouse
                        AND po.status = "draft"
                        AND po.deleted IS NULL
                        AND pod.deleted IS NULL' . $companyFilter . '
                        AND po.po_date <= "' . $tanggal . '"
                    )
                )
            , 2) as stock_and_intransit'),

                // avg_omset = stok_3bln (satuan large) / 25 hari kerja
                DB::raw('COALESCE(MAX(s3m.qty), 0)
                / NULLIF(pu_large.nilai_konversi_terkecil, 0)
                / 25
            as avg_omset'),

                // stock_scd = stok_tersedia / avg_omset
                DB::raw('(
                SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" THEN m.qty_in - m.qty_out ELSE 0 END)
                / NULLIF(pu_large.nilai_konversi_terkecil, 0)
            ) / NULLIF(
                COALESCE(MAX(s3m.qty), 0)
                / NULLIF(pu_large.nilai_konversi_terkecil, 0)
                / 25
            , 0)
            as stock_scd'),

                // stock_scd_and_intransit = stock_and_intransit / avg_omset
                DB::raw('(
                SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" THEN m.qty_in - m.qty_out ELSE 0 END)
                / NULLIF(pu_large.nilai_konversi_terkecil, 0)
                + (
                    SELECT COALESCE(SUM(pod.qty * pu_pod.nilai_konversi_terkecil), 0)
                        / NULLIF(pu_large.nilai_konversi_terkecil, 0)
                    FROM purchase_order_detail pod
                    JOIN purchase_order po ON po.id = pod.purchase_order
                    JOIN product_uom pu_pod ON pu_pod.product = pod.product
                        AND pu_pod.unit_tujuan = pod.unit
                        AND pu_pod.deleted IS NULL
                    WHERE pod.product = m.product
                    AND po.warehouse = m.warehouse
                    AND po.status = "draft"
                    AND po.deleted IS NULL
                    AND pod.deleted IS NULL' . $companyFilter . '
                    AND po.po_date <= "' . $tanggal . '"
                )
            ) / NULLIF(
                COALESCE(MAX(s3m.qty), 0)
                / NULLIF(pu_large.nilai_konversi_terkecil, 0)
                / 25
            , 0)
            as stock_scd_and_intransit'),
            ])
            ->join('product as p', 'p.id', 'm.product')
            ->join('warehouse as w', 'w.id', 'm.warehouse')
            ->join('unit as u', 'u.id', 'm.unit')
            // Join product_uom LARGE saja — tidak perlu pu untuk unit transaksi
            ->join('product_uom as pu_large', function ($q) {
                return $q->on('pu_large.product', 'm.product')
                    ->where('pu_large.state', 'large')
                    ->whereNull('pu_large.deleted');
            })
            ->join('unit as u_large', 'u_large.id', 'pu_large.unit_tujuan')
            ->leftJoinSub($sales3m, 's3m', function ($q) {
                return $q->on('s3m.product', 'm.product')
                    ->on('s3m.warehouse', 'm.warehouse');
            })
            // ->whereDate('m.created_at', '<=', $tanggal)
            ->where(function ($q) use ($tanggal) {
                return $q
                    ->whereDate('m.created_at', '>', '2026-07-31')
                    ->whereDate('m.created_at', '<=', $tanggal);
            })
            // ->whereRaw('CAST(m.created_at as date) > ? ', ['2026-07-31'])
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id))
            ->when($principal !== '' || !empty($partnershipProductIds), function ($q) use ($principal, $partnershipProductIds) {
                $q->where(function ($sub) use ($principal, $partnershipProductIds) {
                    if ($principal !== '') {
                        $sub->whereIn('m.product', function ($inner) use ($principal) {
                            $inner->select('id')->from('product')->where('vendor', $principal);
                        });
                    }
                    if (!empty($partnershipProductIds)) {
                        if ($principal !== '') {
                            $sub->orWhereIn('m.product', $partnershipProductIds);
                        } else {
                            $sub->whereIn('m.product', $partnershipProductIds);
                        }
                    }
                });
            })
            ->groupBy(
                'm.product',
                'm.warehouse',
                // 'm.unit',
                'p.code',
                'p.name',
                'w.name',
                // 'u.name',
                'pu_large.nilai_konversi_terkecil',
                'u_large.name'
            )
            ->orderBy('p.name')
            ->orderBy('u_large.name');

        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();

            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.product', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('m.warehouse', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('m.move_type', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('p.code', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('p.name', 'LIKE', '%' . $keyword . '%');
                });
            }

            if (isset($_POST['order'][0]['column'])) {
                switch ($_POST['order'][0]['column']) {
                    case 0:
                        $datadb->orderBy('m.product', $_POST['order'][0]['dir']);
                        break;
                    case 1:
                        $datadb->orderBy('m.warehouse', $_POST['order'][0]['dir']);
                        break;
                    case 2:
                        $datadb->orderBy('m.unit', $_POST['order'][0]['dir']);
                        break;
                    case 3:
                        $datadb->orderByRaw('total_masuk ' . $_POST['order'][0]['dir']);
                        break;
                    case 4:
                        $datadb->orderByRaw('total_keluar ' . $_POST['order'][0]['dir']);
                        break;
                    case 5:
                        $datadb->orderByRaw('stok_tersedia ' . $_POST['order'][0]['dir']);
                        break;
                    default:
                        $datadb->orderBy('m.product', 'asc');
                        break;
                }
            }

            $data['recordsFiltered'] = $datadb->get()->count();

            if (isset($_POST['length'])) {
                $datadb->limit($_POST['length']);
            }
            if (isset($_POST['start'])) {
                $datadb->offset($_POST['start']);
            }
        }

        $resultdb = [];
        $datadb = $datadb->get()->toArray();

        foreach ($datadb as $value) {
            $value->stok_tersedia           = number_format($value->stok_tersedia, 2, ',', '.');
            $value->total_masuk             = number_format($value->total_masuk, 2, ',', '.');
            $value->total_keluar            = number_format($value->total_keluar, 2, ',', '.');
            $value->stok_3bln               = number_format($value->stok_3bln, 2, ',', '.');
            $value->avg_omset               = number_format($value->avg_omset, 2, ',', '.');
            $value->stock_scd               = number_format($value->stock_scd, 2, ',', '.');
            $value->stock_scd_and_intransit = number_format($value->stock_scd_and_intransit, 2, ',', '.');
            $value->hari_kerja              = 25;
            $resultdb[] = $value;
        }

        $data['data'] = $resultdb;
        $data['draw'] = $_POST['draw'];

        $query = DB::getQueryLog();
        return json_encode($data);
    }

    public function getDataStock()
    {
        DB::enableQueryLog();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;

        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $tiga_bulan_lalu = date('Y-m-d', strtotime('-3 months', strtotime($tanggal)));
        $company_id = session('id_company');
        $principal = $_POST['principal'] ?? '';
        $session_vendor_id = session('vendor_id');
        if (!empty($session_vendor_id)) {
            $principal = $session_vendor_id;
        }
        $partnershipProductIds = $this->getPartnershipProductIds();

        $datadb = ProductStockMove::query()
            ->fromSub($this->movementLedgerSubquery($tanggal, $company_id), 'm')
            ->select([
                'm.product',
                'm.warehouse',
                'p.code as product_code',
                'p.name as product_name',
                'w.name as warehouse_name',
                'u_large.name as unit_large_name',
                'u_small.name as unit_small_name',
                'pu_large.nilai_konversi_terkecil as konversi_large',
                'pu_small.nilai_konversi_terkecil as konversi_small',
                'v.nama_vendor as principal',

                // total_masuk dalam satuan LARGE (CTN)
                DB::raw('FLOOR(
            SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" THEN m.qty_in ELSE 0 END)
            / NULLIF(pu_large.nilai_konversi_terkecil, 0)
        ) as total_masuk_ctn'),

                // sisa total_masuk dalam satuan SMALL (PCS) — sisanya setelah dibagi CTN
                DB::raw('MOD(
            SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" THEN m.qty_in ELSE 0 END),
            NULLIF(pu_large.nilai_konversi_terkecil, 0)
        ) / NULLIF(pu_small.nilai_konversi_terkecil, 0) as total_masuk_pcs'),

                // total_keluar dalam satuan LARGE (CTN)
                DB::raw('FLOOR(
            SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" THEN m.qty_out ELSE 0 END)
            / NULLIF(pu_large.nilai_konversi_terkecil, 0)
        ) as total_keluar_ctn'),

                // sisa total_keluar dalam satuan SMALL (PCS)
                DB::raw('MOD(
            SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" THEN m.qty_out ELSE 0 END),
            NULLIF(pu_large.nilai_konversi_terkecil, 0)
        ) / NULLIF(pu_small.nilai_konversi_terkecil, 0) as total_keluar_pcs'),

                // stok_tersedia murni dalam PCS (satuan terkecil)
                DB::raw('ROUND(
            SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" THEN m.qty_in - m.qty_out ELSE 0 END)
            / NULLIF(pu_small.nilai_konversi_terkecil, 0)
        ) as stok_tersedia_pcs'),
            ])
            ->with(['products.uomFromLarge.units'])
            ->join('product as p', 'p.id', 'm.product')
            ->join('warehouse as w', 'w.id', 'm.warehouse')
            ->join('unit as u', 'u.id', 'm.unit')
            ->leftJoin('vendor as v', 'p.vendor', 'v.id')

            // Join LARGE
            ->join('product_uom as pu_large', function ($q) {
                return $q->on('pu_large.product', 'm.product')
                    ->where('pu_large.state', 'large')
                    ->whereNull('pu_large.deleted');
            })
            ->join('unit as u_large', 'u_large.id', 'pu_large.unit_tujuan')

            // Join SMALL
            ->join('product_uom as pu_small', function ($q) {
                return $q->on('pu_small.product', 'm.product')
                    ->where('pu_small.state', 'small')
                    ->whereNull('pu_small.deleted');
            })
            ->join('unit as u_small', 'u_small.id', 'pu_small.unit_tujuan')

            ->where(function ($q) use ($tanggal) {
                return $q
                    ->whereDate('m.created_at', '>', '2026-07-31')
                    ->whereDate('m.created_at', '<=', $tanggal);
            })
            // ->whereDate('m.created_at', '<=', $tanggal)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id))
            ->when($principal !== '' || !empty($partnershipProductIds), function ($q) use ($principal, $partnershipProductIds) {
                $q->where(function ($sub) use ($principal, $partnershipProductIds) {
                    if ($principal !== '') {
                        $sub->whereIn('m.product', function ($inner) use ($principal) {
                            $inner->select('id')->from('product')->where('vendor', $principal);
                        });
                    }
                    if (!empty($partnershipProductIds)) {
                        if ($principal !== '') {
                            $sub->orWhereIn('m.product', $partnershipProductIds);
                        } else {
                            $sub->whereIn('m.product', $partnershipProductIds);
                        }
                    }
                });
            })
            ->groupBy(
                'm.product',
                'm.warehouse',
                'p.code',
                'p.name',
                'w.name',
                'v.nama_vendor',
                'pu_large.nilai_konversi_terkecil',
                'u_large.name',
                'pu_small.nilai_konversi_terkecil',
                'u_small.name'
            )
            ->orderBy('p.name')
            ->orderBy('u_large.name');

        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();

            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.product', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('m.warehouse', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('m.move_type', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('p.code', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('p.name', 'LIKE', '%' . $keyword . '%');
                });
            }

            if (isset($_POST['order'][0]['column'])) {
                switch ($_POST['order'][0]['column']) {
                    case 0:
                        $datadb->orderBy('m.product', $_POST['order'][0]['dir']);
                        break;
                    case 1:
                        $datadb->orderBy('m.warehouse', $_POST['order'][0]['dir']);
                        break;
                    case 2:
                        $datadb->orderBy('m.unit', $_POST['order'][0]['dir']);
                        break;
                    case 3:
                        $datadb->orderByRaw('total_masuk ' . $_POST['order'][0]['dir']);
                        break;
                    case 4:
                        $datadb->orderByRaw('total_keluar ' . $_POST['order'][0]['dir']);
                        break;
                    case 5:
                        $datadb->orderByRaw('stok_tersedia ' . $_POST['order'][0]['dir']);
                        break;
                    default:
                        $datadb->orderBy('m.product', 'asc');
                        break;
                }
            }

            $data['recordsFiltered'] = $datadb->get()->count();

            if (isset($_POST['length'])) {
                $datadb->limit($_POST['length']);
            }
            if (isset($_POST['start'])) {
                $datadb->offset($_POST['start']);
            }
        }

        $resultdb = [];
        $datadb = $datadb->get()->toArray();

        foreach ($datadb as &$value) {
            // Format: "5 CTN 3 PCS"
            $value['total_masuk_display']  = $value['total_masuk_ctn'] . ' ' . $value['unit_large_name']
                . ' ' . $value['total_masuk_pcs'] . ' ' . $value['unit_small_name'];

            $value['total_keluar_display'] = $value['total_keluar_ctn'] . ' ' . $value['unit_large_name']
                . ' ' . $value['total_keluar_pcs'] . ' ' . $value['unit_small_name'];

            // Stok tersedia murni PCS
            $value['stok_tersedia'] = number_format($value['stok_tersedia_pcs'], 0, ',', '.')
                . ' ' . $value['unit_small_name'];

            // UOM string
            $uoms = collect($value['products']['uom_from_large'] ?? [])
                ->sortByDesc('level')
                ->pluck('units.name')
                ->filter()
                ->values();
            $value['uom_product'] = $uoms->implode('-');

            $resultdb[] = $value;
        }

        $data['data'] = $resultdb;
        $data['draw'] = $_POST['draw'];

        $query = DB::getQueryLog();
        return json_encode($data);
    }

    // public function getDataStockDetail(Request $request)
    // {
    //     DB::enableQueryLog();
    //     $data = $request->all();
    //     $data['data'] = [];
    //     $data['recordsTotal'] = 0;
    //     $data['recordsFiltered'] = 0;

    //     $tanggal = $_POST['tanggal'] ?? date('Y-m-d');

    //     $datadb = ProductStockMove::from('product_stock_move as m')
    //         ->select([
    //             'm.product',
    //             'm.warehouse',
    //             'p.code as product_code',
    //             'p.name as product_name',
    //             'w.name as warehouse_name',
    //             'v.nama_vendor as principal',

    //             // Nama satuan per level
    //             'u_ctn.name as unit_ctn_name', // level 4
    //             'u_pck.name as unit_pck_name', // level 3
    //             'u_rtg.name as unit_rtg_name', // level 2
    //             'u_pcs.name as unit_pcs_name', // level 1

    //             // Nilai konversi ke satuan terkecil per level
    //             'pu_ctn.nilai_konversi_terkecil as konversi_ctn', // level 4
    //             'pu_pck.nilai_konversi_terkecil as konversi_pck', // level 3
    //             'pu_rtg.nilai_konversi_terkecil as konversi_rtg', // level 2
    //             'pu_pcs.nilai_konversi_terkecil as konversi_pcs', // level 1

    //             // Stok tersedia dalam satuan terkecil (raw)
    //             DB::raw('ROUND(
    //             SUM(CASE WHEN DATE(m.created_at) <= "' . $tanggal . '" THEN m.qty_in - m.qty_out ELSE 0 END)
    //         ) as stok_tersedia_raw'),
    //             // 'm.price'
    //             // TAMBAH subquery price terlama (non-zero preferred)
    //             DB::raw('COALESCE(
    //     (SELECT m2.price FROM product_stock_move m2 
    //      WHERE m2.product = m.product AND m2.warehouse = m.warehouse 
    //        AND m2.price > 0 AND DATE(m2.created_at) <= "' . $tanggal . '"
    //      ORDER BY m2.created_at ASC LIMIT 1),
    //     (SELECT m2.price FROM product_stock_move m2 
    //      WHERE m2.product = m.product AND m2.warehouse = m.warehouse 
    //        AND DATE(m2.created_at) <= "' . $tanggal . '"
    //      ORDER BY m2.created_at ASC LIMIT 1)
    // ) as price')
    //         ])
    //         ->with(['products.uomFromLarge.units'])
    //         ->join('product as p', 'p.id', 'm.product')
    //         ->join('warehouse as w', 'w.id', 'm.warehouse')
    //         ->join('unit as u', 'u.id', 'm.unit')
    //         ->leftJoin('vendor as v', 'p.vendor', 'v.id')

    //         // Join level 4 = CTN
    //         ->leftJoin('product_uom as pu_ctn', function ($q) {
    //             $q->on('pu_ctn.product', 'm.product')
    //                 ->where('pu_ctn.level', 4)
    //                 ->whereNull('pu_ctn.deleted');
    //         })
    //         ->leftJoin('unit as u_ctn', 'u_ctn.id', 'pu_ctn.unit_tujuan')

    //         // Join level 3 = PCK
    //         ->leftJoin('product_uom as pu_pck', function ($q) {
    //             $q->on('pu_pck.product', 'm.product')
    //                 ->where('pu_pck.level', 3)
    //                 ->whereNull('pu_pck.deleted');
    //         })
    //         ->leftJoin('unit as u_pck', 'u_pck.id', 'pu_pck.unit_tujuan')

    //         // Join level 2 = RTG
    //         ->leftJoin('product_uom as pu_rtg', function ($q) {
    //             $q->on('pu_rtg.product', 'm.product')
    //                 ->where('pu_rtg.level', 2)
    //                 ->whereNull('pu_rtg.deleted');
    //         })
    //         ->leftJoin('unit as u_rtg', 'u_rtg.id', 'pu_rtg.unit_tujuan')

    //         // Join level 1 = PCS
    //         ->leftJoin('product_uom as pu_pcs', function ($q) {
    //             $q->on('pu_pcs.product', 'm.product')
    //                 ->where('pu_pcs.level', 1)
    //                 ->whereNull('pu_pcs.deleted');
    //         })
    //         ->leftJoin('unit as u_pcs', 'u_pcs.id', 'pu_pcs.unit_tujuan')

    //         ->where(function ($q) use ($tanggal) {
    //             return $q
    //                 ->whereDate('m.created_at', '>', '2026-07-31')
    //                 ->whereDate('m.created_at', '<=', $tanggal);
    //         })
    //         // ->where('p.code', 'PROD-07260001')
    //         ->where('m.id', '>', '18013')
    //         // ->whereRaw('CAST(m.created_at as date) > ? ', ['2026-07-31'])
    //         ->groupBy(
    //             'm.product',
    //             'm.warehouse',
    //             'p.code',
    //             'p.name',
    //             'w.name',
    //             'v.nama_vendor',
    //             'pu_ctn.nilai_konversi_terkecil',
    //             'u_ctn.name',
    //             'pu_pck.nilai_konversi_terkecil',
    //             'u_pck.name',
    //             'pu_rtg.nilai_konversi_terkecil',
    //             'u_rtg.name',
    //             'pu_pcs.nilai_konversi_terkecil',
    //             'u_pcs.name',
    //             // 'm.price'
    //         )
    //         ->orderBy('p.name');

    //     if (isset($_POST)) {
    //         $data['recordsTotal'] = $datadb->get()->count();

    //         if (isset($_POST['search']['value'])) {
    //             $keyword = $_POST['search']['value'];
    //             $datadb->where(function ($query) use ($keyword) {
    //                 $query->where('p.code', 'LIKE', '%' . $keyword . '%')
    //                     ->orWhere('p.name', 'LIKE', '%' . $keyword . '%')
    //                     ->orWhere('v.nama_vendor', 'LIKE', '%' . $keyword . '%')
    //                     ->orWhere('w.name', 'LIKE', '%' . $keyword . '%');
    //             });
    //         }

    //         if (isset($_POST['order'][0]['column'])) {
    //             switch ($_POST['order'][0]['column']) {
    //                 case 1:
    //                     $datadb->orderBy('p.code', $_POST['order'][0]['dir']);
    //                     break;
    //                 case 2:
    //                     $datadb->orderBy('p.name', $_POST['order'][0]['dir']);
    //                     break;
    //                 case 3:
    //                     $datadb->orderBy('v.nama_vendor', $_POST['order'][0]['dir']);
    //                     break;
    //                 default:
    //                     $datadb->orderBy('p.name', 'asc');
    //                     break;
    //             }
    //         }

    //         $data['recordsFiltered'] = $datadb->get()->count();

    //         if (isset($_POST['length'])) {
    //             $datadb->limit($_POST['length']);
    //         }
    //         if (isset($_POST['start'])) {
    //             $datadb->offset($_POST['start']);
    //         }
    //     }

    //     $resultdb = [];
    //     $datadb = $datadb->get()->toArray();
    //     // echo '<pre>';
    //     // print_r($datadb);
    //     // die;

    //     foreach ($datadb as &$value) {

    //         // echo '<pre>';
    //         // print_r($value);
    //         // die;
    //         $stok_raw = (int) ($value['stok_tersedia_raw'] ?? 0);
    //         $price = (float) ($value['price'] ?? 0);

    //         /*
    // |--------------------------------------------------------------------------
    // | BUILD LEVEL SATUAN DINAMIS
    // |--------------------------------------------------------------------------
    // */

    //         $levels = collect([
    //             [
    //                 'alias'     => 'ctn',
    //                 'level'     => 4,
    //                 'unit_name' => $value['unit_ctn_name'] ?? null,
    //                 'konversi'  => (int) ($value['konversi_ctn'] ?? 0),
    //             ],
    //             [
    //                 'alias'     => 'pck',
    //                 'level'     => 3,
    //                 'unit_name' => $value['unit_pck_name'] ?? null,
    //                 'konversi'  => (int) ($value['konversi_pck'] ?? 0),
    //             ],
    //             [
    //                 'alias'     => 'rtg',
    //                 'level'     => 2,
    //                 'unit_name' => $value['unit_rtg_name'] ?? null,
    //                 'konversi'  => (int) ($value['konversi_rtg'] ?? 0),
    //             ],
    //             [
    //                 'alias'     => 'pcs',
    //                 'level'     => 1,
    //                 'unit_name' => $value['unit_pcs_name'] ?? null,
    //                 'konversi'  => (int) ($value['konversi_pcs'] ?? 0),
    //             ],
    //         ])
    //             ->filter(function ($item) {
    //                 return $item['konversi'] > 0;
    //             })
    //             ->sortByDesc('konversi')
    //             ->values();

    //         /*
    // |--------------------------------------------------------------------------
    // | RESET QTY
    // |--------------------------------------------------------------------------
    // */

    //         $value['qty_ctn'] = 0;
    //         $value['qty_pck'] = 0;
    //         $value['qty_rtg'] = 0;
    //         $value['qty_pcs'] = 0;

    //         /*
    // |--------------------------------------------------------------------------
    // | TOTAL LEVEL TERSEDIA
    // |--------------------------------------------------------------------------
    // */

    //         $totalLevel = $levels->count();

    //         $sisa = $stok_raw;

    //         /*
    // |--------------------------------------------------------------------------
    // | 4 LEVEL
    // |--------------------------------------------------------------------------
    // | CTN - PCK - RTG - PCS
    // |--------------------------------------------------------------------------
    // */

    //         if ($totalLevel == 4) {

    //             $lvl1 = $levels[0];
    //             $lvl2 = $levels[1];
    //             $lvl3 = $levels[2];
    //             $lvl4 = $levels[3];

    //             // CTN
    //             $value['qty_ctn'] = intdiv($stok_raw, $lvl1['konversi']);
    //             $sisa = $sisa % $lvl1['konversi'];

    //             // PCK
    //             // $value['qty_pck'] = intdiv($sisa, $lvl2['konversi']);
    //             // $sisa = $sisa % $lvl2['konversi'];

    //             $value['qty_pck'] = intdiv($stok_raw, $lvl2['konversi']);
    //             $sisa = $sisa % $lvl2['konversi'];

    //             // RTG
    //             // $value['qty_rtg'] = intdiv($sisa, $lvl3['konversi']);
    //             // $sisa = $sisa % $lvl3['konversi'];
    //             $value['qty_rtg'] = intdiv($stok_raw, $lvl3['konversi']);
    //             $sisa = $sisa % $lvl3['konversi'];

    //             // PCS
    //             // $value['qty_pcs'] = $sisa;
    //             $value['qty_pcs'] = $stok_raw;

    //             // overwrite nama unit
    //             $value['unit_ctn_name'] = $lvl1['unit_name'];
    //             $value['unit_pck_name'] = $lvl2['unit_name'];
    //             $value['unit_rtg_name'] = $lvl3['unit_name'];
    //             $value['unit_pcs_name'] = $lvl4['unit_name'];
    //         }

    //         /*
    // |--------------------------------------------------------------------------
    // | 3 LEVEL
    // |--------------------------------------------------------------------------
    // | terbesar = CTN
    // | tengah = PCK
    // | kecil = PCS
    // |--------------------------------------------------------------------------
    // */ elseif ($totalLevel == 3) {

    //             $lvl1 = $levels[0];
    //             $lvl2 = $levels[1];
    //             $lvl3 = $levels[2];

    //             // CTN
    //             $value['qty_ctn'] = intdiv($stok_raw, $lvl1['konversi']);
    //             $sisa = $sisa % $lvl1['konversi'];


    //             // PCK
    //             // $value['qty_pck'] = intdiv($sisa, $lvl2['konversi']);
    //             // $sisa = $sisa % $lvl2['konversi'];
    //             $value['qty_pck'] = intdiv($stok_raw, $lvl2['konversi']);
    //             $sisa = $sisa % $lvl2['konversi'];

    //             // PCS
    //             // $value['qty_pcs'] = $sisa;
    //             $value['qty_pcs'] = $stok_raw;

    //             // overwrite nama unit
    //             $value['unit_ctn_name'] = $lvl1['unit_name'];
    //             $value['unit_pck_name'] = $lvl2['unit_name'];
    //             $value['unit_pcs_name'] = $lvl3['unit_name'];
    //         }

    //         /*
    // |--------------------------------------------------------------------------
    // | 2 LEVEL
    // |--------------------------------------------------------------------------
    // | terbesar = CTN
    // | kecil = PCS
    // |--------------------------------------------------------------------------
    // */ elseif ($totalLevel == 2) {

    //             $lvl1 = $levels[0];
    //             $lvl2 = $levels[1];

    //             // CTN
    //             $value['qty_ctn'] = intdiv($stok_raw, $lvl1['konversi']);
    //             $sisa = $sisa % $lvl1['konversi'];

    //             // PCS
    //             // $value['qty_pcs'] = $sisa;
    //             $value['qty_pcs'] = $stok_raw;

    //             // overwrite nama unit
    //             $value['unit_ctn_name'] = $lvl1['unit_name'];
    //             $value['unit_pcs_name'] = $lvl2['unit_name'];
    //         }

    //         /*
    // |--------------------------------------------------------------------------
    // | 1 LEVEL
    // |--------------------------------------------------------------------------
    // */ elseif ($totalLevel == 1) {

    //             $lvl1 = $levels[0];

    //             $value['qty_pcs'] = $stok_raw;

    //             // overwrite nama unit
    //             $value['unit_pcs_name'] = $lvl1['unit_name'];
    //         }

    //         /*
    // |--------------------------------------------------------------------------
    // | TOTAL HARGA
    // |--------------------------------------------------------------------------
    // | price diasumsikan harga satuan terbesar
    // |--------------------------------------------------------------------------
    // */

    //         $largestLevel = $levels->first();

    //         $harga_per_pcs = 0;

    //         if (
    //             $largestLevel &&
    //             $largestLevel['konversi'] > 0
    //         ) {

    //             $harga_per_pcs =
    //                 $price / $largestLevel['konversi'];
    //         }

    //         $value['total_harga'] = round(
    //             $harga_per_pcs * $stok_raw,
    //             2
    //         );

    //         /*
    // |--------------------------------------------------------------------------
    // | FORMAT UOM PRODUCT
    // |--------------------------------------------------------------------------
    // */

    //         $uoms = collect($value['products']['uom_from_large'] ?? [])
    //             ->sortByDesc('level')
    //             ->pluck('units.name')
    //             ->filter()
    //             ->values();

    //         $value['uom_product'] = $uoms->implode('-');

    //         $resultdb[] = $value;
    //     }

    //     $data['data'] = $resultdb;
    //     $data['draw'] = $_POST['draw'];

    //     $query = DB::getQueryLog();
    //     return json_encode($data);
    // }

    /**
     * PERUBAHAN UTAMA DARI VERSI ASLI:
     * 1. Query hanya dieksekusi 1x untuk data, count total & filtered pakai clone query
     *    dengan ->count() Eloquent (COUNT di DB), bukan ->get()->count() (ambil semua baris lalu hitung di PHP).
     * 2. whereDate() diganti range datetime langsung supaya index di created_at kepakai.
     * 3. $tanggal tidak lagi disisipkan sebagai string mentah ke DB::raw() -> pakai parameter binding (fix SQL Injection).
     * 4. Struktur query dipisah jadi query dasar (base) lalu di-clone untuk count, supaya tidak duplikasi kode.
     */


    public function getDataStockDetail(Request $request)
    {
        DB::enableQueryLog();

        $data = $request->all();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;

        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }

        $tanggalMulai = '2026-07-31 23:59:59';
        $tanggalAkhir = $tanggal . ' 23:59:59';
        $company_id = session('id_company');
        $principal = $_POST['principal'] ?? '';
        $session_vendor_id = session('vendor_id');
        if (!empty($session_vendor_id)) {
            $principal = $session_vendor_id;
        }
        $partnershipProductIds = $this->getPartnershipProductIds();
        // Filter tenant untuk subquery raw SQL (harga & harga historis).
        // Tiap scope punya filter sendiri karena aliasnya berbeda.
        $pupCompanyFilter = ($company_id !== null && $company_id !== '')
            ? ' AND pup.company_id = ' . (int) $company_id
            : '';
        $puCompanyFilter = ($company_id !== null && $company_id !== '')
            ? ' AND pu.company_id = ' . (int) $company_id
            : '';
        $m2CompanyFilter = ($company_id !== null && $company_id !== '')
            ? ' AND m2.company_id = ' . (int) $company_id
            : '';

        // ============================================================
        // QUERY RINGAN untuk recordsTotal — tanpa join uom/unit, tanpa subquery price
        // ============================================================
        $data['recordsTotal'] = DB::query()
            ->fromSub($this->movementLedgerSubquery($tanggal, $company_id), 'm')
            ->where('m.created_at', '>', $tanggalMulai)
            ->where('m.created_at', '<=', $tanggalAkhir)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id))
            ->when($principal !== '' || !empty($partnershipProductIds), function ($q) use ($principal, $partnershipProductIds) {
                $q->where(function ($sub) use ($principal, $partnershipProductIds) {
                    if ($principal !== '') {
                        $sub->whereIn('m.product', function ($inner) use ($principal) {
                            $inner->select('id')->from('product')->where('vendor', $principal);
                        });
                    }
                    if (!empty($partnershipProductIds)) {
                        if ($principal !== '') {
                            $sub->orWhereIn('m.product', $partnershipProductIds);
                        } else {
                            $sub->whereIn('m.product', $partnershipProductIds);
                        }
                    }
                });
            })
            ->select(DB::raw('COUNT(DISTINCT m.product, m.warehouse) as aggregate'))
            ->value('aggregate') ?? 0;

        // ============================================================
        // QUERY RINGAN untuk recordsFiltered — cuma join yang dipakai search (product, warehouse, vendor)
        // ============================================================
        $filteredCountQuery = DB::query()
            ->fromSub($this->movementLedgerSubquery($tanggal, $company_id), 'm')
            ->join('product as p', 'p.id', 'm.product')
            ->join('warehouse as w', 'w.id', 'm.warehouse')
            ->leftJoin('vendor as v', 'p.vendor', 'v.id')
            ->where('m.created_at', '>', $tanggalMulai)
            ->where('m.created_at', '<=', $tanggalAkhir)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id))
            ->when($principal !== '' || !empty($partnershipProductIds), function ($q) use ($principal, $partnershipProductIds) {
                $q->where(function ($sub) use ($principal, $partnershipProductIds) {
                    if ($principal !== '') {
                        $sub->whereIn('m.product', function ($inner) use ($principal) {
                            $inner->select('id')->from('product')->where('vendor', $principal);
                        });
                    }
                    if (!empty($partnershipProductIds)) {
                        if ($principal !== '') {
                            $sub->orWhereIn('m.product', $partnershipProductIds);
                        } else {
                            $sub->whereIn('m.product', $partnershipProductIds);
                        }
                    }
                });
            });

        if (isset($_POST['search']['value']) && $_POST['search']['value'] !== '') {
            $keyword = $_POST['search']['value'];
            $filteredCountQuery->where(function ($query) use ($keyword) {
                $query->where('p.code', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('p.name', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('v.nama_vendor', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('w.name', 'LIKE', '%' . $keyword . '%');
            });
        }

        $data['recordsFiltered'] = $filteredCountQuery
            ->select(DB::raw('COUNT(DISTINCT m.product, m.warehouse) as aggregate'))
            ->value('aggregate') ?? 0;

        // ============================================================
        // QUERY UTAMA (yang berat, dengan semua join+subquery) — HANYA dijalankan sekali, untuk data yang ditampilkan
        // ============================================================
        $baseQuery = ProductStockMove::query()
            ->fromSub($this->movementLedgerSubquery($tanggal, $company_id), 'm')
            ->select([
                'm.product',
                'm.warehouse',
                'p.code as product_code',
                'p.name as product_name',
                'w.name as warehouse_name',
                'v.nama_vendor as principal',

                'u_ctn.name as unit_ctn_name',
                'u_pck.name as unit_pck_name',
                'u_rtg.name as unit_rtg_name',
                'u_pcs.name as unit_pcs_name',

                'pu_ctn.nilai_konversi_terkecil as konversi_ctn',
                'pu_pck.nilai_konversi_terkecil as konversi_pck',
                'pu_rtg.nilai_konversi_terkecil as konversi_rtg',
                'pu_pcs.nilai_konversi_terkecil as konversi_pcs',

                DB::raw('ROUND(
            SUM(CASE WHEN m.created_at <= ? THEN m.qty_in - m.qty_out ELSE 0 END)
        ) as stok_tersedia_raw'),

                DB::raw('COALESCE(
            (SELECT pup.price FROM product_uom_price pup
             WHERE pup.product = m.product
               AND pup.deleted IS NULL
               AND pup.date_start <= ?
               AND (pup.date_end IS NULL OR pup.date_end >= ?)
               AND (pup.channel = \'RETAIL UMUM\' OR pup.channel IS NULL)
               AND pup.customer IS NULL' . $pupCompanyFilter . '
               AND pup.unit = (SELECT pu.unit_tujuan FROM product_uom pu
                               WHERE pu.product = m.product AND pu.deleted IS NULL' . $puCompanyFilter . '
                               ORDER BY pu.level DESC LIMIT 1)
             ORDER BY pup.date_start DESC, pup.id DESC LIMIT 1),
            (SELECT m2.price FROM product_stock_move m2
             WHERE m2.product = m.product AND m2.warehouse = m.warehouse
               AND m2.price > 0 AND m2.created_at <= ?' . $m2CompanyFilter . '
             ORDER BY m2.created_at ASC LIMIT 1),
            (SELECT m2.price FROM product_stock_move m2
             WHERE m2.product = m.product AND m2.warehouse = m.warehouse
               AND m2.created_at <= ?' . $m2CompanyFilter . '
             ORDER BY m2.created_at ASC LIMIT 1)
        ) as price'),
            ])
            ->addBinding([$tanggalAkhir, $tanggal, $tanggal, $tanggalAkhir, $tanggalAkhir], 'select')
            ->with(['products.uomFromLarge.units'])
            ->join('product as p', 'p.id', 'm.product')
            ->join('warehouse as w', 'w.id', 'm.warehouse')
            ->join('unit as u', 'u.id', 'm.unit')
            ->leftJoin('vendor as v', 'p.vendor', 'v.id')

            ->leftJoin('product_uom as pu_ctn', function ($q) {
                $q->on('pu_ctn.product', 'm.product')
                    ->where('pu_ctn.level', 4)
                    ->whereNull('pu_ctn.deleted');
            })
            ->leftJoin('unit as u_ctn', 'u_ctn.id', 'pu_ctn.unit_tujuan')

            ->leftJoin('product_uom as pu_pck', function ($q) {
                $q->on('pu_pck.product', 'm.product')
                    ->where('pu_pck.level', 3)
                    ->whereNull('pu_pck.deleted');
            })
            ->leftJoin('unit as u_pck', 'u_pck.id', 'pu_pck.unit_tujuan')

            ->leftJoin('product_uom as pu_rtg', function ($q) {
                $q->on('pu_rtg.product', 'm.product')
                    ->where('pu_rtg.level', 2)
                    ->whereNull('pu_rtg.deleted');
            })
            ->leftJoin('unit as u_rtg', 'u_rtg.id', 'pu_rtg.unit_tujuan')

            ->leftJoin('product_uom as pu_pcs', function ($q) {
                $q->on('pu_pcs.product', 'm.product')
                    ->where('pu_pcs.level', 1)
                    ->whereNull('pu_pcs.deleted');
            })
            ->leftJoin('unit as u_pcs', 'u_pcs.id', 'pu_pcs.unit_tujuan')

            ->where('m.created_at', '>', $tanggalMulai)
            ->where('m.created_at', '<=', $tanggalAkhir)
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('m.company_id', $company_id))
            ->when($principal !== '' || !empty($partnershipProductIds), function ($q) use ($principal, $partnershipProductIds) {
                $q->where(function ($sub) use ($principal, $partnershipProductIds) {
                    if ($principal !== '') {
                        $sub->whereIn('m.product', function ($inner) use ($principal) {
                            $inner->select('id')->from('product')->where('vendor', $principal);
                        });
                    }
                    if (!empty($partnershipProductIds)) {
                        if ($principal !== '') {
                            $sub->orWhereIn('m.product', $partnershipProductIds);
                        } else {
                            $sub->whereIn('m.product', $partnershipProductIds);
                        }
                    }
                });
            })
            // ->where('p.id', '1372')
            ->groupBy(
                'm.product',
                'm.warehouse',
                'p.code',
                'p.name',
                'w.name',
                'v.nama_vendor',
                'pu_ctn.nilai_konversi_terkecil',
                'u_ctn.name',
                'pu_pck.nilai_konversi_terkecil',
                'u_pck.name',
                'pu_rtg.nilai_konversi_terkecil',
                'u_rtg.name',
                'pu_pcs.nilai_konversi_terkecil',
                'u_pcs.name'
            );

        $datadb = clone $baseQuery;

        if (isset($_POST['search']['value']) && $_POST['search']['value'] !== '') {
            $keyword = $_POST['search']['value'];
            $datadb->where(function ($query) use ($keyword) {
                $query->where('p.code', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('p.name', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('v.nama_vendor', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('w.name', 'LIKE', '%' . $keyword . '%');
            });
        }

        if (isset($_POST['order'][0]['column'])) {
            switch ($_POST['order'][0]['column']) {
                case 1:
                    $datadb->orderBy('p.code', $_POST['order'][0]['dir']);
                    break;
                case 2:
                    $datadb->orderBy('p.name', $_POST['order'][0]['dir']);
                    break;
                case 3:
                    $datadb->orderBy('v.nama_vendor', $_POST['order'][0]['dir']);
                    break;
                default:
                    $datadb->orderBy('p.name', 'asc');
                    break;
            }
        } else {
            $datadb->orderBy('p.name', 'asc');
        }

        if (isset($_POST['length']) && (int) $_POST['length'] > 0) {
            $datadb->limit((int) $_POST['length']);
        }
        if (isset($_POST['start'])) {
            $datadb->offset((int) $_POST['start']);
        }

        // === Eksekusi query berat HANYA SEKALI, untuk baris yang benar-benar ditampilkan ===
        $datadb = $datadb->get()->toArray();

        $resultdb = [];

        foreach ($datadb as &$value) {

            $stok_raw = (int) ($value['stok_tersedia_raw'] ?? 0);
            $price = (float) ($value['price'] ?? 0);

            $levels = collect([
                [
                    'alias'     => 'ctn',
                    'level'     => 4,
                    'unit_name' => $value['unit_ctn_name'] ?? null,
                    'konversi'  => (int) ($value['konversi_ctn'] ?? 0),
                ],
                [
                    'alias'     => 'pck',
                    'level'     => 3,
                    'unit_name' => $value['unit_pck_name'] ?? null,
                    'konversi'  => (int) ($value['konversi_pck'] ?? 0),
                ],
                [
                    'alias'     => 'rtg',
                    'level'     => 2,
                    'unit_name' => $value['unit_rtg_name'] ?? null,
                    'konversi'  => (int) ($value['konversi_rtg'] ?? 0),
                ],
                [
                    'alias'     => 'pcs',
                    'level'     => 1,
                    'unit_name' => $value['unit_pcs_name'] ?? null,
                    'konversi'  => (int) ($value['konversi_pcs'] ?? 0),
                ],
            ])
                ->filter(function ($item) {
                    return $item['konversi'] > 0;
                })
                ->sortByDesc('konversi')
                ->values();

            $value['qty_ctn'] = 0;
            $value['qty_pck'] = 0;
            $value['qty_rtg'] = 0;
            $value['qty_pcs'] = 0;

            $totalLevel = $levels->count();
            $sisa = $stok_raw;

            if ($totalLevel == 4) {
                $lvl1 = $levels[0];
                $lvl2 = $levels[1];
                $lvl3 = $levels[2];
                $lvl4 = $levels[3];

                $value['qty_ctn'] = intdiv($stok_raw, $lvl1['konversi']);
                $sisa = $sisa % $lvl1['konversi'];

                $value['qty_pck'] = intdiv($stok_raw, $lvl2['konversi']);
                $sisa = $sisa % $lvl2['konversi'];

                $value['qty_rtg'] = intdiv($stok_raw, $lvl3['konversi']);
                $sisa = $sisa % $lvl3['konversi'];

                $value['qty_pcs'] = $stok_raw;

                $value['unit_ctn_name'] = $lvl1['unit_name'];
                $value['unit_pck_name'] = $lvl2['unit_name'];
                $value['unit_rtg_name'] = $lvl3['unit_name'];
                $value['unit_pcs_name'] = $lvl4['unit_name'];
            } elseif ($totalLevel == 3) {
                $lvl1 = $levels[0];
                $lvl2 = $levels[1];
                $lvl3 = $levels[2];

                $value['qty_ctn'] = intdiv($stok_raw, $lvl1['konversi']);
                $sisa = $sisa % $lvl1['konversi'];

                $value['qty_pck'] = intdiv($stok_raw, $lvl2['konversi']);
                $sisa = $sisa % $lvl2['konversi'];

                $value['qty_pcs'] = $stok_raw;

                $value['unit_ctn_name'] = $lvl1['unit_name'];
                $value['unit_pck_name'] = $lvl2['unit_name'];
                $value['unit_pcs_name'] = $lvl3['unit_name'];
            } elseif ($totalLevel == 2) {
                $lvl1 = $levels[0];
                $lvl2 = $levels[1];

                $value['qty_ctn'] = intdiv($stok_raw, $lvl1['konversi']);
                $sisa = $sisa % $lvl1['konversi'];

                $value['qty_pcs'] = $stok_raw;

                $value['unit_ctn_name'] = $lvl1['unit_name'];
                $value['unit_pcs_name'] = $lvl2['unit_name'];
            } elseif ($totalLevel == 1) {
                $lvl1 = $levels[0];

                $value['qty_pcs'] = $stok_raw;
                $value['unit_pcs_name'] = $lvl1['unit_name'];
            }

            $largestLevel = $levels->first();
            $harga_per_pcs = 0;

            if ($largestLevel && $largestLevel['konversi'] > 0) {
                $harga_per_pcs = $price / $largestLevel['konversi'];
            }

            $value['total_harga'] = round($harga_per_pcs * $stok_raw, 2);

            $uoms = collect($value['products']['uom_from_large'] ?? [])
                ->sortByDesc('level')
                ->pluck('units.name')
                ->filter()
                ->values();

            $value['uom_product'] = $uoms->implode('-');

            $resultdb[] = $value;
        }

        // echo '<pre>';
        // print_r($resultdb);
        // die;
        $data['data'] = $resultdb;
        $data['draw'] = $_POST['draw'] ?? 0;

        $query = DB::getQueryLog();

        return json_encode($data);
    }
    /**
     * Ledger mutasi stok dari tabel transaksi (Good Receipt, Delivery Order,
     * Sales Return, Adjustment) + saldo awal stock_cards, disamakan dengan
     * proses pengambilan data History Transaksi pada Stock Card Closing.
     */
    private function movementLedgerSubquery(string $tanggal, $company_id)
    {
        $cutoffStart = '2026-08-01';
        $hasCompany = $company_id !== null && $company_id !== '';

        $latestDates = DB::table('stock_cards')
            ->select('item_code', 'wh_code', DB::raw('MAX(trans_date) as max_date'))
            ->whereDate('trans_date', '<', $cutoffStart)
            ->when($hasCompany, fn ($q) => $q->where('company_id', $company_id))
            ->groupBy('item_code', 'wh_code');

        $latestIds = DB::table('stock_cards as sc2')
            ->joinSub($latestDates, 'ld', function ($join) {
                $join->on('ld.item_code', '=', 'sc2.item_code')
                    ->on('ld.wh_code', '=', 'sc2.wh_code')
                    ->on('ld.max_date', '=', 'sc2.trans_date');
            })
            ->when($hasCompany, fn ($q) => $q->where('sc2.company_id', $company_id))
            ->groupBy('sc2.item_code', 'sc2.wh_code')
            ->select('sc2.item_code', 'sc2.wh_code', DB::raw('MAX(sc2.id) as id'));

        $opening = DB::table('stock_cards as sc')
            ->joinSub($latestIds, 'li', function ($join) {
                $join->on('li.id', '=', 'sc.id');
            })
            ->join('product as p', function ($join) {
                $join->on('p.code', '=', 'sc.item_code')
                    ->on('p.company_id', '=', 'sc.company_id')
                    ->whereNull('p.deleted');
            })
            ->when($hasCompany, fn ($q) => $q->where('sc.company_id', $company_id))
            ->selectRaw("p.id as product, CAST(sc.wh_code AS UNSIGNED) as warehouse,
                COALESCE((SELECT pu.unit_tujuan FROM product_uom pu
                    WHERE pu.product = p.id AND pu.state = 'small' AND pu.deleted IS NULL
                    ORDER BY pu.id LIMIT 1), p.unit) as unit,
                'opening_balance' as move_type, ? as created_at,
                sc.closing_balance as qty_in, 0 as qty_out, sc.company_id as company_id", [$cutoffStart]);

        $gr = DB::table('goods_receipt_detail as grd')
            ->join('goods_receipt_header as gr', function ($join) {
                $join->on('gr.id', '=', 'grd.goods_receipt_header')->whereNull('gr.deleted');
            })
            ->join('product_uom as pu', function ($join) {
                $join->on('pu.product', '=', 'grd.product')
                    ->on('pu.unit_tujuan', '=', 'grd.unit')
                    ->whereNull('pu.deleted');
            })
            ->when($hasCompany, fn ($q) => $q->where('grd.company_id', $company_id))
            ->whereNull('grd.deleted')
            ->where('gr.status', '<>', 'cancelled')
            ->whereDate('gr.received_date', '>=', $cutoffStart)
            ->whereDate('gr.received_date', '<=', $tanggal)
            ->selectRaw("grd.product as product, gr.warehouse as warehouse, grd.unit as unit,
                'good_receipt' as move_type, gr.received_date as created_at,
                grd.qty_received * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1) as qty_in,
                0 as qty_out, grd.company_id as company_id");

        $deliveryOrder = DB::table('delivery_order_detail as dod')
            ->join('delivery_order_header as doh', function ($join) {
                $join->on('doh.id', '=', 'dod.do_id')->whereNull('doh.deleted');
            })
            ->join('product_uom as pu', function ($join) {
                $join->on('pu.product', '=', 'dod.product_id')
                    ->on('pu.unit_tujuan', '=', 'dod.uom')
                    ->whereNull('pu.deleted');
            })
            ->when($hasCompany, fn ($q) => $q->where('dod.company_id', $company_id))
            ->whereNull('dod.deleted')
            ->where('doh.status', '<>', 'CANCELED')
            ->whereDate('doh.do_date', '>=', $cutoffStart)
            ->whereDate('doh.do_date', '<=', $tanggal)
            ->selectRaw("dod.product_id as product, doh.warehouse_id as warehouse, dod.uom as unit,
                'delivery_order' as move_type, doh.do_date as created_at,
                0 as qty_in,
                dod.qty * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1) as qty_out,
                dod.company_id as company_id");

        $salesReturn = DB::table('sales_return_detail as srd')
            ->join('sales_return as sr', function ($join) {
                $join->on('sr.id', '=', 'srd.return_id')->whereNull('sr.deleted');
            })
            ->leftJoin('sales_invoice_detail as sid', function ($join) {
                $join->on('sid.id', '=', 'srd.invoice_detail_id')->whereNull('sid.deleted');
            })
            ->leftJoin('sales_invoice_header as sih', function ($join) {
                $join->on('sih.id', '=', 'sid.invoice_id')->whereNull('sih.deleted');
            })
            ->leftJoin('sales_order_details as sod', function ($join) {
                $join->on('sod.id', '=', 'sid.so_detail_id')->whereNull('sod.deleted');
            })
            ->join('product_uom as pu', function ($join) {
                $join->on('pu.product', '=', 'srd.product_id')
                    ->on('pu.unit_tujuan', '=', 'sod.unit')
                    ->whereNull('pu.deleted');
            })
            ->when($hasCompany, fn ($q) => $q->where('srd.company_id', $company_id))
            ->whereNull('srd.deleted')
            ->where('sr.status', '<>', 'CANCELLED')
            ->whereDate('sr.return_date', '>=', $cutoffStart)
            ->whereDate('sr.return_date', '<=', $tanggal)
            ->selectRaw("srd.product_id as product, sih.warehouse_id as warehouse, sod.unit as unit,
                'sales_return' as move_type, sr.return_date as created_at,
                srd.qty_return * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1) as qty_in,
                0 as qty_out, srd.company_id as company_id");

        $adjustment = DB::table('product_adjustment_stock_dtl as pad')
            ->join('product_adjustment_stock_header as pah', function ($join) {
                $join->on('pah.id', '=', 'pad.header_id')->whereNull('pah.deleted');
            })
            ->join('product_uom as pu', function ($join) {
                $join->on('pu.product', '=', 'pad.product')
                    ->on('pu.unit_tujuan', '=', 'pad.unit')
                    ->whereNull('pu.deleted');
            })
            ->when($hasCompany, fn ($q) => $q->where('pad.company_id', $company_id))
            ->whereNull('pad.deleted')
            ->whereDate('pah.created_at', '>=', $cutoffStart)
            ->whereDate('pah.created_at', '<=', $tanggal)
            ->selectRaw("pad.product as product, pah.warehouse as warehouse, pad.unit as unit,
                'adjustment stock' as move_type, pah.created_at as created_at,
                COALESCE(pad.qty, 0) * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1) as qty_in,
                0 as qty_out, pad.company_id as company_id");

        $union = $opening->unionAll($gr)
            ->unionAll($deliveryOrder)
            ->unionAll($salesReturn)
            ->unionAll($adjustment);

        $tigaBulanLalu = date('Y-m-d', strtotime('-3 months', strtotime($tanggal)));

        $daily = DB::query()
            ->fromSub($union, 'x')
            ->selectRaw("x.product, x.warehouse, DATE(x.created_at) as trans_date, x.company_id,
                MAX(x.unit) as unit, GROUP_CONCAT(DISTINCT x.move_type) as move_type,
                SUM(CASE WHEN x.move_type = 'adjustment stock' THEN 0 ELSE x.qty_in END) as qty_in,
                SUM(x.qty_out) as qty_out,
                SUM(CASE WHEN x.move_type = 'adjustment stock' THEN x.qty_in ELSE 0 END) as adjust_qty,
                SUM(CASE WHEN x.move_type = 'adjustment stock' THEN 1 ELSE 0 END) as has_adjustment")
            ->whereDate('x.created_at', '>=', $cutoffStart)
            ->whereDate('x.created_at', '<=', $tanggal)
            ->groupByRaw('x.product, x.warehouse, DATE(x.created_at), x.company_id');

        $withLastAdjustment = DB::query()
            ->fromSub($daily, 'dd')
            ->selectRaw("dd.product, dd.warehouse, dd.trans_date, dd.company_id, dd.unit, dd.move_type,
                dd.qty_in, dd.qty_out, dd.adjust_qty, dd.has_adjustment,
                MAX(CASE WHEN dd.has_adjustment > 0 THEN dd.trans_date END)
                    OVER (PARTITION BY dd.product, dd.warehouse, dd.company_id) as last_adjust_date");

        $summary = DB::query()
            ->fromSub($withLastAdjustment, 'w')
            ->selectRaw("w.product, w.warehouse, w.company_id, MAX(w.unit) as unit,
                MAX(w.move_type) as move_type, MAX(w.trans_date) as created_at,
                SUM(CASE
                    WHEN w.last_adjust_date IS NOT NULL AND w.trans_date = w.last_adjust_date THEN w.adjust_qty
                    WHEN w.last_adjust_date IS NOT NULL AND w.trans_date > w.last_adjust_date THEN w.qty_in - w.qty_out
                    WHEN w.last_adjust_date IS NULL THEN w.qty_in - w.qty_out
                    ELSE 0 END) as stok_balance,
                SUM(w.qty_out) as total_out,
                SUM(CASE WHEN w.trans_date >= ? THEN w.qty_in ELSE 0 END) as masuk_3bln,
                SUM(CASE WHEN w.trans_date >= ? THEN w.qty_out ELSE 0 END) as keluar_3bln", [$tigaBulanLalu, $tigaBulanLalu])
            ->groupByRaw('w.product, w.warehouse, w.company_id');

        return DB::query()
            ->fromSub($summary, 's')
            ->selectRaw('s.product, s.warehouse, s.unit, s.move_type, s.created_at,
                s.stok_balance + s.total_out as qty_in,
                s.total_out as qty_out,
                s.company_id, s.masuk_3bln, s.keluar_3bln');
    }

}
