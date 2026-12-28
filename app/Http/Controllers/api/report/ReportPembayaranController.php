<?php

namespace App\Http\Controllers\api\report;

use App\Http\Controllers\Controller;
use App\Models\Transaction\SalesOrderHeader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportPembayaranController extends Controller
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

    public function getData(Request $request)
    {
        DB::enableQueryLog();
        $data = $request->all();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;

        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $date_start = $_POST['date_start'] ?? date('Y-m-01');
        $date_end = $_POST['date_end'] ?? date('Y-m-d');
        $principal = $_POST['principal'] ?? '';
        $session_vendor_id = session('vendor_id');
        if (!empty($session_vendor_id)) {
            $principal = $session_vendor_id;
        }
        $partnershipProductIds = $this->getPartnershipProductIds();

        $datadb = SalesOrderHeader::from('sales_order_headers as m')
            ->select([
                'm.id',
                'm.salesman',
                'm.so_date',
                'c.nama_customer',
                'c.code as customer_code',
                'c.channel_outlet',
                'm.remarks',
                'm.check_in_time',
                'm.check_out_time',
                'k.nama_lengkap as salesman_name',
                'usr.name as salesman_nik',
                'm.status',
                'm.platform',
                'kec.name as kecamatan',
                'kab.name as kabupaten',
                'dv.cicle_type',
                DB::raw('(sih.total_amount - sih.amount_paid) AS outstanding_amount'),
                DB::raw('DATEDIFF(CURDATE(), sih.invoice_date) AS umur_faktur'),
                DB::raw('DATEDIFF(CURDATE(), sih.due_date) AS overdue'),
                DB::raw('
                    CASE
                        WHEN DATEDIFF(CURDATE(), sih.due_date) <= 0 THEN "Belum Jatuh Tempo"
                        WHEN DATEDIFF(CURDATE(), sih.due_date) BETWEEN 1 AND 3 THEN "0-3 Hari"
                        WHEN DATEDIFF(CURDATE(), sih.due_date) BETWEEN 4 AND 6 THEN "4-6 Hari"
                        WHEN DATEDIFF(CURDATE(), sih.due_date) BETWEEN 7 AND 14 THEN "7-14 Hari"
                        WHEN DATEDIFF(CURDATE(), sih.due_date) BETWEEN 15 AND 20 THEN "15-20 Hari"
                        ELSE "21 Hari ke Atas"
                    END AS cluster_overdue
                '),
                'sih.invoice_date',
                'sih.due_date',
                'sih.total_amount',
                'sih.amount_paid',
                'sih.invoice_number',
                'spd.allocated_amount as payment_amount',
                'spd.outstanding_amount',
                'sph.payment_date',
                'sih.id as invoice_id',
                'sph.payment_code',
                DB::raw('(spd.outstanding_amount - spd.allocated_amount) as sisa_payment')
            ])
            ->join('customer as c', 'c.id', 'm.customer_id')
            ->join('sales_invoice_header as sih', function ($q) {
                return $q->on('sih.sales_order', 'm.id')->whereNull('sih.deleted');
            })
            ->leftJoin('sales_payment_detail as spd', function ($q) {
                return $q->on('spd.invoice_id', 'sih.id')->whereNull('spd.deleted');
            })
            ->leftJoin('sales_payment_header as sph', function ($q) {
                return $q->on('sph.id', 'spd.payment_id')->whereNull('sph.deleted');
            })
            ->leftJoin('users as usr', 'usr.id', 'm.salesman')
            ->leftJoin('karyawan as k', 'k.nik', 'usr.nik')
            ->leftJoin('region as kec', 'kec.id', 'c.kecamatan')
            ->leftJoin('region as kab', 'kab.id', 'c.kota')
            ->leftJoin('daily_visit as dv', function ($q) {
                return $q->on('dv.date_visit', 'm.so_date')
                    ->on('dv.users', 'm.salesman')
                    ->whereNull('dv.deleted');
            })
            // ->where('m.id', '3143')
            // ->where('usr.name', 'SLS-005')
            // ->where('sih.invoice_number', 'SI08260494')
            ->whereNull('m.deleted')
            ->whereNull('sih.deleted');

        if ($principal !== '' || !empty($partnershipProductIds)) {
            $datadb->where(function ($outer) use ($principal, $partnershipProductIds) {
                if ($principal !== '') {
                    $outer->whereExists(function ($q) use ($principal) {
                        $q->select(DB::raw(1))
                            ->from('sales_invoice_detail as sid')
                            ->whereColumn('sid.invoice_id', 'sih.id')
                            ->whereIn('sid.product_id', function ($sub) use ($principal) {
                                $sub->select('id')->from('product')->where('vendor', $principal);
                            })
                            ->whereNull('sid.deleted');
                    });
                }
                if (!empty($partnershipProductIds)) {
                    $method = $principal !== '' ? 'orWhereExists' : 'whereExists';
                    $outer->{$method}(function ($q) use ($partnershipProductIds) {
                        $q->select(DB::raw(1))
                            ->from('sales_invoice_detail as sid')
                            ->whereColumn('sid.invoice_id', 'sih.id')
                            ->whereIn('sid.product_id', $partnershipProductIds)
                            ->whereNull('sid.deleted');
                    });
                }
            });
        }

        if ($date_start !== '' && $date_end !== '') {
            $datadb->whereBetween('sph.payment_date', [$date_start, $date_end]);
        }

        if (isset($data['customer_id'])) {
            if ($data['customer_id'] != '') {
                $datadb->where('sih.customer_id', $data['customer_id']);
            }
        }
        // if (isset($data['types']) && $data['types'] == 'per-penjual') {
        //     $datadb->where('m.total_amount', '>', 0);
        // } else {
        //     $datadb->having('outstanding_amount', '>', 0);
        // }

        // if (isset($data['types'])) {
        //     if ($data['types'] == 'per-penjual') {
        //         $datadb->whereBetween('sih.invoice_date', [$date_start, $date_end])
        //             ->whereNotNull('usr.name')
        //             ->orderBy('usr.name', 'asc');
        //     } else {
        //         $datadb->whereDate('sih.invoice_date', '<=', $tanggal);
        //     }
        // } else {
        //     $datadb->whereDate('sih.invoice_date', '<=', $tanggal);
        // }

        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();

            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.salesman', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('m.so_date', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('c.nama_customer', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('c.code', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('c.channel_outlet', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('m.remarks', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('m.check_in_time', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('m.check_out_time', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('sih.invoice_number', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('usr.name', 'LIKE', '%' . $keyword . '%');
                });
            }

            if (isset($_POST['order'][0]['column'])) {
                switch ($_POST['order'][0]['column']) {
                    case 0:
                        $datadb->orderBy('m.salesman', $_POST['order'][0]['dir']);
                        break;
                    case 1:
                        $datadb->orderBy('m.so_date', $_POST['order'][0]['dir']);
                        break;
                    case 2:
                        if (isset($_POST['types']) && $_POST['types'] == 'per-penjual') {
                            $datadb->orderBy('usr.name', $_POST['order'][0]['dir']);
                        } else {
                            $datadb->orderBy('sih.invoice_date', $_POST['order'][0]['dir']);
                        }
                        break;
                    case 3:
                        $datadb->orderBy('sih.invoice_number', $_POST['order'][0]['dir'])
                            ->orderBy('sph.payment_date');
                        break;
                    case 4:
                        $datadb->orderBy('c.channel_outlet', $_POST['order'][0]['dir']);
                        break;
                    case 5:
                        $datadb->orderByRaw('m.check_in_time ' . $_POST['order'][0]['dir']);
                        break;
                    case 6:
                        $datadb->orderByRaw('m.check_out_time ' . $_POST['order'][0]['dir']);
                        break;
                    case 7:
                        $datadb->orderByRaw('m.salesman ' . $_POST['order'][0]['dir']);
                        break;
                    default:
                        $datadb->orderBy('m.salesman', 'asc');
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
            $resultdb[] = $value;
        }
        $data['data'] = $resultdb;
        $data['draw'] = isset($_POST['draw']) ? $_POST['draw'] : '';
        $data['session'] = $principal;

        $query = DB::getQueryLog();
        return json_encode($data);
    }

    public function getDataPerProduct(Request $request)
    {
        DB::enableQueryLog();
        $data = $request->all();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;

        $date_start = $_POST['date_start'] ?? date('Y-m-01');
        $date_end = $_POST['date_end'] ?? date('Y-m-d');
        $principal = $_POST['principal'] ?? '';
        $session_vendor_id = session('vendor_id');
        if (!empty($session_vendor_id)) {
            $principal = $session_vendor_id;
        }
        $partnershipProductIds = $this->getPartnershipProductIds();

        $invoiceTotal = DB::table('sales_invoice_detail')
            ->select('invoice_id', DB::raw('SUM(subtotal) as invoice_subtotal'))
            ->whereNull('deleted')
            ->whereNull('flag_cancel')
            ->groupBy('invoice_id');

        $datadb = SalesOrderHeader::from('sales_order_headers as m')
            ->select([
                'spd.id',
                'sph.payment_date',
                'sph.payment_code',
                'sph.payment_method',
                'c.code as customer_code',
                'c.nama_customer',
                'sih.invoice_number',
                'sih.invoice_date',
                'v.nama_vendor as principal',
                'p.code as product_code',
                'p.name as product_name',
                'p.category as category_product',
                'sid.qty',
                'u.name as unit_name',
                'sid.price',
                'sid.discount',
                'sid.subtotal',
                DB::raw('ROUND(CASE WHEN IFNULL(it.invoice_subtotal, 0) > 0 THEN (spd.allocated_amount * sid.subtotal / it.invoice_subtotal) ELSE 0 END, 2) as product_payment_amount'),
                'spd.allocated_amount',
                'spd.outstanding_amount',
            ])
            ->join('customer as c', 'c.id', 'm.customer_id')
            ->join('sales_invoice_header as sih', function ($q) {
                return $q->on('sih.sales_order', 'm.id')->whereNull('sih.deleted');
            })
            ->join('sales_invoice_detail as sid', function ($q) {
                return $q->on('sid.invoice_id', 'sih.id')
                    ->whereNull('sid.deleted')
                    ->whereNull('sid.flag_cancel');
            })
            ->join('product as p', 'p.id', 'sid.product_id')
            ->leftJoin('vendor as v', 'v.id', 'p.vendor')
            ->leftJoin('sales_order_details as sod', function ($q) {
                return $q->on('sod.id', 'sid.so_detail_id')->whereNull('sod.deleted');
            })
            ->leftJoin('unit as u', 'u.id', 'sod.unit')
            ->join('sales_payment_detail as spd', function ($q) {
                return $q->on('spd.invoice_id', 'sih.id')->whereNull('spd.deleted');
            })
            ->join('sales_payment_header as sph', function ($q) {
                return $q->on('sph.id', 'spd.payment_id')->whereNull('sph.deleted');
            })
            ->leftJoinSub($invoiceTotal, 'it', function ($q) {
                return $q->on('it.invoice_id', 'sih.id');
            })
            ->whereNull('m.deleted')
            ->whereNull('sih.deleted');

        if ($principal !== '' || !empty($partnershipProductIds)) {
            $datadb->where(function ($sub) use ($principal, $partnershipProductIds) {
                if ($principal !== '') {
                    $sub->where('p.vendor', $principal);
                }
                if (!empty($partnershipProductIds)) {
                    if ($principal !== '') {
                        $sub->orWhereIn('p.id', $partnershipProductIds);
                    } else {
                        $sub->whereIn('p.id', $partnershipProductIds);
                    }
                }
            });
        }

        if ($date_start !== '' && $date_end !== '') {
            $datadb->whereBetween('sih.invoice_date', [$date_start, $date_end]);
        }

        if (isset($data['customer_id']) && $data['customer_id'] != '') {
            $datadb->where('sih.customer_id', $data['customer_id']);
        }

        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();

            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('sph.payment_code', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('sph.payment_date', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('sih.invoice_number', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('c.nama_customer', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('c.code', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('p.code', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('p.name', 'LIKE', '%' . $keyword . '%')
                        ->orWhere('p.category', 'LIKE', '%' . $keyword . '%');
                });
            }

            if (isset($_POST['order'][0]['column'])) {
                switch ($_POST['order'][0]['column']) {
                    case 1:
                        $datadb->orderBy('sph.payment_date', $_POST['order'][0]['dir']);
                        break;
                    case 2:
                        $datadb->orderBy('sph.payment_code', $_POST['order'][0]['dir']);
                        break;
                    case 3:
                        $datadb->orderBy('c.code', $_POST['order'][0]['dir']);
                        break;
                    case 4:
                        $datadb->orderBy('c.nama_customer', $_POST['order'][0]['dir']);
                        break;
                    case 5:
                        $datadb->orderBy('sih.invoice_number', $_POST['order'][0]['dir']);
                        break;
                    case 6:
                        $datadb->orderBy('sih.invoice_date', $_POST['order'][0]['dir']);
                        break;
                    case 7:
                        $datadb->orderBy('v.nama_vendor', $_POST['order'][0]['dir']);
                        break;
                    case 8:
                        $datadb->orderBy('p.code', $_POST['order'][0]['dir']);
                        break;
                    case 9:
                        $datadb->orderBy('p.name', $_POST['order'][0]['dir']);
                        break;
                    case 10:
                        $datadb->orderBy('p.category', $_POST['order'][0]['dir']);
                        break;
                    case 11:
                        $datadb->orderBy('sid.qty', $_POST['order'][0]['dir']);
                        break;
                    case 12:
                        $datadb->orderBy('u.name', $_POST['order'][0]['dir']);
                        break;
                    case 13:
                        $datadb->orderBy('sid.price', $_POST['order'][0]['dir']);
                        break;
                    case 14:
                        $datadb->orderBy('sid.discount', $_POST['order'][0]['dir']);
                        break;
                    case 15:
                        $datadb->orderBy('sid.subtotal', $_POST['order'][0]['dir']);
                        break;
                    case 16:
                        $datadb->orderBy('product_payment_amount', $_POST['order'][0]['dir']);
                        break;
                    default:
                        $datadb->orderBy('sph.payment_date', 'desc');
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
            $resultdb[] = $value;
        }
        $data['data'] = $resultdb;
        $data['draw'] = isset($_POST['draw']) ? $_POST['draw'] : '';
        $data['session'] = $principal;

        $query = DB::getQueryLog();
        return json_encode($data);
    }

    public function getDataPerInvoice(Request $request)
    {
        DB::enableQueryLog();
        $data = $request->all();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;

        $date_start = $_POST['date_start'] ?? date('Y-m-01');
        $date_end = $_POST['date_end'] ?? date('Y-m-d');
        $principal = $_POST['principal'] ?? '';
        $session_vendor_id = session('vendor_id');
        if (!empty($session_vendor_id)) {
            $principal = $session_vendor_id;
        }
        $partnershipProductIds = $this->getPartnershipProductIds();
        $company_id = session('id_company');

        $receiveSub = DB::table('receive_payment_detail as rpd')
            ->join('receive_payment_header as rph', function ($q) {
                return $q->on('rph.id', 'rpd.receive_id')->whereNull('rph.deleted');
            })
            ->whereNull('rpd.deleted')
            ->select([
                'rpd.invoice_id',
                'rpd.amount_paid',
                DB::raw('MAX(rph.receive_date) as receive_date'),
            ])
            ->groupBy('rpd.invoice_id', 'rpd.amount_paid');

        $datadb = DB::table('sales_payment_detail as spd')
            ->select([
                'spd.id',
                'sih.invoice_number',
                'sih.invoice_date',
                'spd.outstanding_amount as total_invoice',
                'sph.payment_code',
                'sph.payment_date',
                'spd.allocated_amount as total_bayar',
                'rp.receive_date',
                'rp.amount_paid as terima_uang_kasir',
                DB::raw('(spd.outstanding_amount - spd.allocated_amount) as sisa_piutang_ar'),
                DB::raw('(spd.outstanding_amount - IFNULL(rp.amount_paid, 0)) as sisa_piutang_kasir'),
            ])
            ->join('sales_payment_header as sph', function ($q) {
                return $q->on('sph.id', 'spd.payment_id')->whereNull('sph.deleted');
            })
            ->join('sales_invoice_header as sih', function ($q) {
                return $q->on('sih.id', 'spd.invoice_id')->whereNull('sih.deleted');
            })
            ->leftJoinSub($receiveSub, 'rp', function ($q) {
                return $q->on('rp.invoice_id', 'spd.invoice_id')
                    ->on('rp.amount_paid', 'spd.allocated_amount');
            })
            ->whereNull('spd.deleted');

        if ($company_id !== null && $company_id !== '') {
            $datadb->where('spd.company_id', $company_id);
        }

        if ($principal !== '' || !empty($partnershipProductIds)) {
            $datadb->where(function ($outer) use ($principal, $partnershipProductIds) {
                if ($principal !== '') {
                    $outer->whereExists(function ($q) use ($principal) {
                        $q->select(DB::raw(1))
                            ->from('sales_invoice_detail as sid')
                            ->whereColumn('sid.invoice_id', 'sih.id')
                            ->whereIn('sid.product_id', function ($sub) use ($principal) {
                                $sub->select('id')->from('product')->where('vendor', $principal);
                            })
                            ->whereNull('sid.deleted');
                    });
                }
                if (!empty($partnershipProductIds)) {
                    $method = $principal !== '' ? 'orWhereExists' : 'whereExists';
                    $outer->{$method}(function ($q) use ($partnershipProductIds) {
                        $q->select(DB::raw(1))
                            ->from('sales_invoice_detail as sid')
                            ->whereColumn('sid.invoice_id', 'sih.id')
                            ->whereIn('sid.product_id', $partnershipProductIds)
                            ->whereNull('sid.deleted');
                    });
                }
            });
        }

        if ($date_start !== '' && $date_end !== '') {
            $datadb->whereBetween('sph.payment_date', [$date_start, $date_end]);
        }

        if (isset($data['customer_id']) && $data['customer_id'] != '') {
            $datadb->where('sih.customer_id', $data['customer_id']);
        }

        $data['recordsTotal'] = (clone $datadb)->get()->count();

        if (isset($_POST['search']['value']) && $_POST['search']['value'] !== '') {
            $keyword = $_POST['search']['value'];
            $datadb->where(function ($query) use ($keyword) {
                $query->where('sih.invoice_number', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('sih.invoice_date', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('sph.payment_code', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('sph.payment_date', 'LIKE', '%' . $keyword . '%');
            });
        }

        if (isset($_POST['order'][0]['column'])) {
            $dir = $_POST['order'][0]['dir'] === 'desc' ? 'desc' : 'asc';
            switch ($_POST['order'][0]['column']) {
                case 0:
                    $datadb->orderBy('sih.invoice_number', $dir);
                    break;
                case 1:
                    $datadb->orderBy('sih.invoice_date', $dir);
                    break;
                case 2:
                    $datadb->orderBy('total_invoice', $dir);
                    break;
                case 3:
                    $datadb->orderBy('sph.payment_code', $dir);
                    break;
                case 4:
                    $datadb->orderBy('sph.payment_date', $dir);
                    break;
                case 5:
                    $datadb->orderBy('total_bayar', $dir);
                    break;
                case 6:
                    $datadb->orderBy('terima_uang_kasir', $dir);
                    break;
                case 7:
                    $datadb->orderBy('rp.receive_date', $dir);
                    break;
                case 8:
                    $datadb->orderBy('sisa_piutang_ar', $dir);
                    break;
                case 9:
                    $datadb->orderBy('sisa_piutang_kasir', $dir);
                    break;
                default:
                    $datadb->orderBy('sph.payment_date', 'desc');
                    break;
            }
        } else {
            $datadb->orderBy('sph.payment_date', 'desc');
        }

        $data['recordsFiltered'] = (clone $datadb)->get()->count();

        if (isset($_POST['length'])) {
            $datadb->limit((int) $_POST['length']);
        }
        if (isset($_POST['start'])) {
            $datadb->offset((int) $_POST['start']);
        }

        $data['data'] = $datadb->get()->toArray();
        $data['draw'] = isset($_POST['draw']) ? $_POST['draw'] : '';
        $data['session'] = $principal;

        $query = DB::getQueryLog();
        return json_encode($data);
    }
}
