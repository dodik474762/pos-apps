<?php

namespace App\Http\Controllers\api\report;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class ReportPenerimaanController extends Controller
{
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
    }

    public function getData()
    {
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;

        $start_date = $_POST['start_date'] ?? date('Y-m-01');
        $end_date = $_POST['end_date'] ?? date('Y-m-d');
        $company_id = session('id_company');
        $principal = $_POST['principal'] ?? '';
        $session_vendor_id = session('vendor_id');
        if (! empty($session_vendor_id)) {
            $principal = $session_vendor_id;
        }

        $datadb = DB::table('goods_receipt_detail as grd')
            ->join('goods_receipt_header as grh', function ($q) {
                return $q->on('grh.id', 'grd.goods_receipt_header')->whereNull('grh.deleted');
            })
            ->join('purchase_order_detail as pod', function ($q) {
                return $q->on('pod.id', 'grd.purchase_order_detail')->whereNull('pod.deleted');
            })
            ->join('purchase_order as po', function ($q) {
                return $q->on('po.id', 'pod.purchase_order')->whereNull('po.deleted');
            })
            ->leftJoin('product as p_po', 'p_po.id', 'pod.product')
            ->leftJoin('product as p_gr', 'p_gr.id', 'grd.product')
            ->leftJoin('unit as u_po', 'u_po.id', 'pod.unit')
            ->leftJoin('unit as u_gr', 'u_gr.id', 'grd.unit')
            ->leftJoin('vendor as prin', 'prin.id', 'p_po.principal')
            ->leftJoin('vendor as vd', 'vd.id', 'p_po.vendor')
            ->select([
                'grd.id as detail_id',
                'po.code as po_number',
                'po.po_date',
                'p_po.code as po_product_code',
                'p_po.model_number as po_product_principal_code',
                'p_po.name as po_product_name',
                'pod.qty as po_qty',
                'u_po.name as po_unit',
                'grh.gr_number',
                'grh.received_date as gr_date',
                'p_gr.code as gr_product_code',
                'p_gr.model_number as gr_product_principal_code',
                'p_gr.name as gr_product_name',
                'grd.qty_received as gr_qty',
                DB::raw('COALESCE(u_gr.name, grd.unit_name, CAST(grd.unit AS CHAR)) as gr_unit'),
                'vd.nama_vendor as vendor',
                'prin.nama_vendor as principal',
                'grh.reference_number',
                'grh.files_path',
                'grh.files_name',
            ])
            ->whereNull('grd.deleted')
            ->where('grh.status', '<>', 'cancelled')
            ->where('po.status', '<>', 'cancelled')
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('grd.company_id', $company_id))
            ->when($principal !== '', fn ($q) => $q->where('p_po.principal', $principal))
            ->whereDate('grh.received_date', '>=', $start_date)
            ->whereDate('grh.received_date', '<=', $end_date);

        $data['recordsTotal'] = (clone $datadb)->count();

        if (! empty($_POST['search']['value'])) {
            $keyword = $_POST['search']['value'];
            $datadb->where(function ($query) use ($keyword) {
                $query->where('po.code', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('po.po_date', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('p_po.name', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('p_po.code', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('p_po.model_number', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('pod.qty', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('u_po.name', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('grh.gr_number', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('grh.received_date', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('p_gr.name', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('p_gr.code', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('p_gr.model_number', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('grd.qty_received', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('u_gr.name', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('grd.unit_name', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('vd.nama_vendor', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('prin.nama_vendor', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('grh.reference_number', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('grh.files_path', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('grh.files_name', 'LIKE', '%'.$keyword.'%');
            });
        }

        $data['recordsFiltered'] = (clone $datadb)->count();

        $dir = strtolower($_POST['order'][0]['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $col = $_POST['order'][0]['column'] ?? null;

        switch ((string) $col) {
            case '0':
                $datadb->orderBy('po.code', $dir);
                break;
            case '1':
                $datadb->orderBy('po.po_date', $dir);
                break;
            case '2':
                $datadb->orderBy('p_po.code', $dir);
                break;
            case '3':
                $datadb->orderBy('p_po.model_number', $dir);
                break;
            case '4':
                $datadb->orderBy('p_po.name', $dir);
                break;
            case '5':
                $datadb->orderBy('pod.qty', $dir);
                break;
            case '6':
                $datadb->orderBy('u_po.name', $dir);
                break;
            case '7':
                $datadb->orderBy('grh.gr_number', $dir);
                break;
            case '8':
                $datadb->orderBy('grh.received_date', $dir);
                break;
            case '9':
                $datadb->orderBy('p_gr.code', $dir);
                break;
            case '10':
                $datadb->orderBy('p_gr.model_number', $dir);
                break;
            case '11':
                $datadb->orderBy('p_gr.name', $dir);
                break;
            case '12':
                $datadb->orderBy('grd.qty_received', $dir);
                break;
            case '13':
                $datadb->orderBy('gr_unit', $dir);
                break;
            case '14':
                $datadb->orderBy('vendor', $dir);
                break;
            case '15':
                $datadb->orderBy('principal', $dir);
                break;
            case '16':
                $datadb->orderBy('grh.reference_number', $dir);
                break;
            case '17':
                $datadb->orderBy('grh.files_name', $dir);
                break;
            default:
                $datadb->orderBy('grh.received_date', 'desc')
                    ->orderBy('grh.id', 'desc')
                    ->orderBy('grd.id', 'asc');
                break;
        }

        if (isset($_POST['length']) && (int) $_POST['length'] > 0) {
            $datadb->limit((int) $_POST['length']);
            $datadb->offset((int) ($_POST['start'] ?? 0));
        }

        $data['data'] = $datadb->get()->toArray();
        $data['draw'] = $_POST['draw'] ?? 0;

        return json_encode($data);
    }

    public function getHistory()
    {
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;

        $start_date = $_POST['start_date'] ?? date('Y-m-01');
        $end_date = $_POST['end_date'] ?? date('Y-m-d');
        $company_id = session('id_company');
        $principal = $_POST['principal'] ?? '';
        $session_vendor_id = session('vendor_id');
        if (! empty($session_vendor_id)) {
            $principal = $session_vendor_id;
        }

        $received = DB::table('goods_receipt_detail as grd')
            ->join('goods_receipt_header as grh', function ($q) {
                return $q->on('grh.id', 'grd.goods_receipt_header')->whereNull('grh.deleted');
            })
            ->join('purchase_order_detail as pod', function ($q) {
                return $q->on('pod.id', 'grd.purchase_order_detail')->whereNull('pod.deleted');
            })
            ->join('purchase_order as po', function ($q) {
                return $q->on('po.id', 'pod.purchase_order')->whereNull('po.deleted');
            })
            ->leftJoin('product_uom as pu', function ($q) use ($company_id) {
                return $q->on('pu.product', 'grd.product')
                    ->on('pu.unit_tujuan', 'grd.unit')
                    ->whereNull('pu.deleted')
                    ->when($company_id !== null && $company_id !== '', fn ($qq) => $qq->where('pu.company_id', $company_id));
            })
            ->whereNull('grd.deleted')
            ->where('grh.status', '<>', 'cancelled')
            ->where('po.status', '<>', 'cancelled')
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('grd.company_id', $company_id))
            ->whereDate('grh.received_date', '>=', $start_date)
            ->whereDate('grh.received_date', '<=', $end_date)
            ->groupBy('grd.product')
            ->select([
                'grd.product as product_id',
                DB::raw('SUM(grd.qty_received * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1)) as qty_received'),
            ]);

        $sold = DB::table('sales_invoice_detail as sid')
            ->join('sales_invoice_header as sih', function ($q) {
                return $q->on('sih.id', 'sid.invoice_id')->whereNull('sih.deleted');
            })
            ->leftJoin('sales_order_details as sod', function ($q) {
                return $q->on('sod.id', 'sid.so_detail_id')->whereNull('sod.deleted');
            })
            ->leftJoin('product_uom as pu', function ($q) use ($company_id) {
                return $q->on('pu.product', 'sid.product_id')
                    ->on('pu.unit_tujuan', 'sod.unit')
                    ->whereNull('pu.deleted')
                    ->when($company_id !== null && $company_id !== '', fn ($qq) => $qq->where('pu.company_id', $company_id));
            })
            ->whereNull('sid.deleted')
            ->whereNull('sid.flag_cancel')
            ->where('sid.qty', '>', 0)
            ->where('sih.status', '<>', 'CANCELED')
            ->when($company_id !== null && $company_id !== '', fn ($q) => $q->where('sid.company_id', $company_id))
            ->whereDate('sih.invoice_date', '>=', $start_date)
            ->whereDate('sih.invoice_date', '<=', $end_date)
            ->groupBy('sid.product_id')
            ->select([
                'sid.product_id',
                DB::raw('SUM(sid.qty * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1)) as qty_sold'),
            ]);

        $datadb = DB::table('product as p')
            ->leftJoinSub($received, 'r', function ($join) {
                $join->on('r.product_id', 'p.id');
            })
            ->leftJoinSub($sold, 's', function ($join) {
                $join->on('s.product_id', 'p.id');
            })
            ->leftJoin('vendor as prin', 'prin.id', 'p.principal')
            ->leftJoin('vendor as vd', 'vd.id', 'p.vendor')
            ->leftJoin('unit as u', 'u.id', 'p.unit')
            ->select([
                'p.id as product_id',
                'p.code as product_code',
                'p.model_number as product_principal_code',
                'p.name as product_name',
                'vd.nama_vendor as vendor',
                'prin.nama_vendor as principal',
                'u.name as unit_name',
                DB::raw('COALESCE(r.qty_received, 0) as qty_received'),
                DB::raw('COALESCE(s.qty_sold, 0) as qty_sold'),
                DB::raw('(COALESCE(r.qty_received, 0) - COALESCE(s.qty_sold, 0)) as qty_difference'),
            ])
            ->where(function ($query) {
                $query->whereNotNull('r.qty_received')
                    ->orWhereNotNull('s.qty_sold');
            })
            ->when($principal !== '', fn ($q) => $q->where('p.principal', $principal));

        $data['recordsTotal'] = (clone $datadb)->count();

        if (! empty($_POST['search']['value'])) {
            $keyword = $_POST['search']['value'];
            $datadb->where(function ($query) use ($keyword) {
                $query->where('p.code', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('p.model_number', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('p.name', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('vd.nama_vendor', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('prin.nama_vendor', 'LIKE', '%'.$keyword.'%')
                    ->orWhere('u.name', 'LIKE', '%'.$keyword.'%');
            });
        }

        $data['recordsFiltered'] = (clone $datadb)->count();

        $dir = strtolower($_POST['order'][0]['dir'] ?? 'asc') === 'asc' ? 'asc' : 'desc';
        $col = $_POST['order'][0]['column'] ?? null;

        switch ((string) $col) {
            case '0':
                $datadb->orderBy('p.code', $dir);
                break;
            case '1':
                $datadb->orderBy('p.model_number', $dir);
                break;
            case '2':
                $datadb->orderBy('p.name', $dir);
                break;
            case '3':
                $datadb->orderBy('vd.nama_vendor', $dir);
                break;
            case '4':
                $datadb->orderBy('prin.nama_vendor', $dir);
                break;
            case '5':
                $datadb->orderBy('u.name', $dir);
                break;
            case '6':
                $datadb->orderBy('qty_received', $dir);
                break;
            case '7':
                $datadb->orderBy('qty_sold', $dir);
                break;
            case '8':
                $datadb->orderBy('qty_difference', $dir);
                break;
            default:
                $datadb->orderBy('p.code', 'asc');
                break;
        }

        if (isset($_POST['length']) && (int) $_POST['length'] > 0) {
            $datadb->limit((int) $_POST['length']);
            $datadb->offset((int) ($_POST['start'] ?? 0));
        }

        $data['data'] = $datadb->get()->toArray();
        $data['draw'] = $_POST['draw'] ?? 0;

        return json_encode($data);
    }
}
