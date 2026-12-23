<?php

namespace App\Http\Controllers\api\Transaction;

use App\Http\Controllers\Controller;
use App\Models\Master\Currency;
use App\Models\Transaction\SalesPlanDetail;
use App\Models\Transaction\SalesPlanDetailRoute;
use App\Models\Transaction\SalesPlanHeader;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Imports\SalesPlanImport;
use App\Models\Transaction\DailyVisit;
use App\Models\Transaction\DailyVisitCustomer;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class SalesPlanController extends Controller
{
    public function getTableName()
    {
        return 'sales_plan_header';
    }

    public function getData()
    {
        DB::enableQueryLog();
        $company_id = session('id_company');
        $isSuperAdmin = strtolower((string) session('akses')) === 'superadmin'
            || strtolower((string) session('username')) === 'administrator';
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;
        $datadb = DB::table($this->getTableName() . ' as m')
            ->select([
                'm.*',
                'u.name as created_by_name',
                'us.name as salesname_nik',
                'k.nama_lengkap as salesname',
            ])
            ->join('users as u', 'u.id', 'm.created_by')
            ->join('users as us', 'us.id', 'm.salesman')
            ->leftJoin('karyawan as k', 'k.nik', 'us.nik')
            ->whereNull('m.deleted')
            ->when(!$isSuperAdmin, fn($q) => $q->where('m.company_id', $company_id))
            ->orderBy('m.id', 'desc');
        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();
            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.plan_code', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.period_year', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.period_month', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.status', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.description', 'LIKE', '%' . $keyword . '%');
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
        $data = $request->all();

        $exceptPoDetailId = [];
        if (!empty($data['itemsChoose'])) {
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
            ->orderBy('m.id', 'desc');

        if (!empty($exceptPoDetailId)) {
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
        // echo '<pre>';
        // print_r($data);
        // die;
        $userId = session('user_id');
        $result = ['is_valid' => false];

        DB::beginTransaction();
        try {
            // Pastikan currency default ada
            $currency = Currency::where('code', 'IDR')->first();
            if (!$currency) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Currency IDR tidak ditemukan',
                ]);
            }

            $salesmanId = $data['salesman'] ?? null;
            $periodYear = $data['period_year'] ?? null;
            $periodMonth = $data['period_month'] ?? null;

            if (empty($salesmanId) || empty($periodYear) || empty($periodMonth)) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Salesman, Period Year dan Period Month wajib diisi',
                ]);
            }

            $company_id = DB::table('users')->where('id', $salesmanId)->value('company_id');

            // === HEADER ===
            $header = empty($data['id'])
                ? new SalesPlanHeader
                : SalesPlanHeader::find($data['id']);

            if (empty($data['id'])) {
                $header->plan_code = generateNoRoutePlan($company_id); // misal helper
                $header->created_by = $userId;
                $header->status = 'DRAFT';
            }

            $existingPlan = SalesPlanHeader::whereNull('deleted')
                ->where('company_id', $company_id)
                ->where('salesman', $salesmanId)
                ->where('period_year', $periodYear)
                ->where('period_month', $periodMonth)
                ->when(!empty($data['id']), fn($q) => $q->where('id', '<>', $data['id']))
                ->first();

            if ($existingPlan) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Salesman ini sudah memiliki Sales Plan pada periode tersebut',
                ]);
            }

            $header->salesman = $data['salesman'];
            $header->period_year = $data['period_year'];
            $header->period_month = $data['period_month'] ?? null;
            $header->description = $data['description'] ?? null;
            $header->company_id = $company_id;
            $header->save();

            $hdrId = $header->id;

            // === DETAIL ===
            foreach ($data['items'] ?? [] as $item) {
                // Skip baris yang ditandai untuk dihapus
                if (!empty($item['remove']) && $item['remove'] == 1) {
                    if (!empty($item['id'])) {
                        $exist = SalesPlanDetailRoute::find($item['id']);
                        // if ($exist && $exist->status !== 'DRAFT') {
                        //     DB::rollBack();

                        //     return response()->json([
                        //         'is_valid' => false,
                        //         'message' => 'Tidak dapat dihapus karena status sudah bukan draft',
                        //     ]);
                        // }
                        // if ($exist) {
                        // $exist->deleted = now();
                        // $exist->deleted_by = $userId;
                        // $exist->save();
                        // }
                        $exist->delete();
                    }

                    continue;
                }

                // Item baru atau update
                $detail = empty($item['id'])
                    ? new SalesPlanDetailRoute
                    : SalesPlanDetailRoute::find($item['id']);

                $customerName = $item['customer_name'] ?? '';
                [$cust_id, $cust_name] = array_pad(explode('//', $customerName), 2, null);
                if (empty($cust_id)) {
                    $cust_id = $item['customer_id'] ?? null;
                }
                if (empty($cust_id)) {
                    continue;
                }
                $detail->header_id = $hdrId;
                $detail->customer_id = $cust_id;
                $detail->visit_circle = $item['visit_type'];
                $detail->visit_mon = $item['visit_mon'];
                $detail->visit_tue = $item['visit_tue'];
                $detail->visit_wed = $item['visit_wed'];
                $detail->visit_thu = $item['visit_thu'];
                $detail->visit_fri = $item['visit_fri'];
                $detail->visit_sat = $item['visit_sat'];
                $detail->visit_sun = $item['visit_sun'];
                $detail->note = $item['note'];
                $detail->company_id = $company_id;
                $detail->pjp_status = $item['type'];
                if ($item['type'] == 'EXTRA CALL') {
                    if ($item['id'] == '') {
                        $detail->date_extra_call = date('Y-m-d');
                    }
                }
                $detail->save();
            }

            DB::commit();
            $result['is_valid'] = true;
            $result['message'] = 'Sales Plan berhasil disimpan';
            $result['so_id'] = $hdrId;
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['is_valid'] = false;
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function confirmDelete(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;
        DB::beginTransaction();
        try {
            // code...
            $menu = SalesPlanHeader::find($data['id']);
            if ($menu->status != 'DRAFT') {
                DB::rollBack();
                $result['message'] = 'Tidak dapat dihapus karena status sudah tidak draft';

                return response()->json($result);
            }
            $menu->deleted = date('Y-m-d H:i:s');
            $menu->save();

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            // throw $th;
            $result['message'] = $th->getMessage();
            DB::rollBack();
        }

        return response()->json($result);
    }

    public function deleteItem(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;
        DB::beginTransaction();
        try {
            SalesPlanDetailRoute::where('id', $data['id'])->delete();
            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            // throw $th;
            $result['message'] = $th->getMessage();
            DB::rollBack();
        }

        return response()->json($result);
    }

    public function getCustomerOptions(Request $request)
    {
        $keyword = trim((string) $request->get('q', ''));
        $company = session('id_company');
        $isSuperAdmin = strtolower((string) session('akses')) === 'superadmin'
            || strtolower((string) session('username')) === 'administrator';

        $datadb = DB::table('customer as m')
            ->select(['m.id', 'm.code', 'm.nama_customer'])
            ->whereNull('m.deleted')
            ->when(!$isSuperAdmin && $company !== null && $company !== '', fn($q) => $q->where('m.company_id', $company));

        if ($keyword !== '') {
            $datadb->where(function ($query) use ($keyword) {
                $query->where('m.nama_customer', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('m.code', 'LIKE', '%' . $keyword . '%');
            });
        }

        $results = $datadb->orderBy('m.nama_customer', 'asc')
            ->limit(50)
            ->get()
            ->map(fn($row) => [
                'id' => $row->id,
                'text' => ($row->code ? $row->code . ' - ' : '') . $row->nama_customer,
                'code' => $row->code,
                'nama_customer' => $row->nama_customer,
            ])
            ->values();

        return response()->json(['results' => $results]);
    }

    public function saveCustomer(Request $request)
    {
        $data = $request->all();
        $result = ['is_valid' => false];

        DB::beginTransaction();
        try {
            $header = SalesPlanHeader::whereNull('deleted')->find($data['header_id'] ?? null);
            if (empty($header)) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Sales Plan tidak ditemukan',
                ]);
            }

            $customer = DB::table('customer')
                ->whereNull('deleted')
                ->where('id', $data['customer_id'] ?? null)
                ->first();
            if (empty($customer)) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Customer wajib dipilih',
                ]);
            }

            if (empty($data['visit_type'])) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Type kunjungan wajib diisi',
                ]);
            }

            $patternByCircleId = [
                12 => 'WEEKLY',
                13 => 'BIWEEKLY_ODD',
                14 => 'BIWEEKLY_EVEN',
                15 => 'THREE_WEEK_CYCLE',
                16 => 'MONTHLY',
            ];

            $detail = new SalesPlanDetailRoute();
            $detail->header_id = $header->id;
            $detail->customer_id = $customer->id;
            $detail->visit_circle = $data['visit_type'];
            $detail->visit_pattern = $patternByCircleId[(int) $data['visit_type']] ?? 'WEEKLY';
            $detail->visit_mon = !empty($data['visit_mon']) ? 1 : 0;
            $detail->visit_tue = !empty($data['visit_tue']) ? 1 : 0;
            $detail->visit_wed = !empty($data['visit_wed']) ? 1 : 0;
            $detail->visit_thu = !empty($data['visit_thu']) ? 1 : 0;
            $detail->visit_fri = !empty($data['visit_fri']) ? 1 : 0;
            $detail->visit_sat = !empty($data['visit_sat']) ? 1 : 0;
            $detail->visit_sun = !empty($data['visit_sun']) ? 1 : 0;
            $detail->note = $data['note'] ?? '';
            $detail->pjp_status = !empty($data['type']) ? $data['type'] : 'PERMANEN';
            if ($detail->pjp_status == 'EXTRA CALL') {
                $detail->date_extra_call = date('Y-m-d');
            }
            $detail->company_id = $header->company_id ?? session('id_company');
            $detail->save();

            $circle = DB::table('dictionary')->where('id', $data['visit_type'])->first();

            DB::commit();
            $result['is_valid'] = true;
            $result['message'] = 'Customer berhasil ditambahkan';
            $result['data'] = [
                'id' => $detail->id,
                'customer_id' => $customer->id,
                'customer_code' => $customer->code,
                'customer_name' => $customer->nama_customer,
                'visit_type' => $detail->visit_circle,
                'visit_type_label' => $circle ? $circle->term_id . ' - ' . $circle->keterangan : '',
                'visit_mon' => (int) $detail->visit_mon,
                'visit_tue' => (int) $detail->visit_tue,
                'visit_wed' => (int) $detail->visit_wed,
                'visit_thu' => (int) $detail->visit_thu,
                'visit_fri' => (int) $detail->visit_fri,
                'visit_sat' => (int) $detail->visit_sat,
                'visit_sun' => (int) $detail->visit_sun,
                'note' => $detail->note,
                'type' => $detail->pjp_status,
            ];
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['is_valid'] = false;
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function updateCustomer(Request $request)
    {
        $data = $request->all();
        $result = ['is_valid' => false];

        DB::beginTransaction();
        try {
            $detail = SalesPlanDetailRoute::find($data['id'] ?? null);
            if (empty($detail)) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Data customer tidak ditemukan',
                ]);
            }

            $customer = DB::table('customer')
                ->whereNull('deleted')
                ->where('id', $data['customer_id'] ?? null)
                ->first();
            if (empty($customer)) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Customer wajib dipilih',
                ]);
            }

            if (empty($data['visit_type'])) {
                DB::rollBack();

                return response()->json([
                    'is_valid' => false,
                    'message' => 'Type kunjungan wajib diisi',
                ]);
            }

            $patternByCircleId = [
                12 => 'WEEKLY',
                13 => 'BIWEEKLY_ODD',
                14 => 'BIWEEKLY_EVEN',
                15 => 'THREE_WEEK_CYCLE',
                16 => 'MONTHLY',
            ];

            $detail->customer_id = $customer->id;
            $detail->visit_circle = $data['visit_type'];
            $detail->visit_pattern = $patternByCircleId[(int) $data['visit_type']] ?? 'WEEKLY';
            $detail->visit_mon = !empty($data['visit_mon']) ? 1 : 0;
            $detail->visit_tue = !empty($data['visit_tue']) ? 1 : 0;
            $detail->visit_wed = !empty($data['visit_wed']) ? 1 : 0;
            $detail->visit_thu = !empty($data['visit_thu']) ? 1 : 0;
            $detail->visit_fri = !empty($data['visit_fri']) ? 1 : 0;
            $detail->visit_sat = !empty($data['visit_sat']) ? 1 : 0;
            $detail->visit_sun = !empty($data['visit_sun']) ? 1 : 0;
            $detail->note = $data['note'] ?? '';
            $detail->pjp_status = !empty($data['type']) ? $data['type'] : 'PERMANEN';
            if ($detail->pjp_status == 'EXTRA CALL' && empty($detail->date_extra_call)) {
                $detail->date_extra_call = date('Y-m-d');
            }
            $detail->save();

            $circle = DB::table('dictionary')->where('id', $data['visit_type'])->first();

            DB::commit();
            $result['is_valid'] = true;
            $result['message'] = 'Customer berhasil diupdate';
            $result['data'] = [
                'id' => $detail->id,
                'customer_id' => $customer->id,
                'customer_code' => $customer->code,
                'customer_name' => $customer->nama_customer,
                'visit_type' => $detail->visit_circle,
                'visit_type_label' => $circle ? $circle->term_id . ' - ' . $circle->keterangan : '',
                'visit_mon' => (int) $detail->visit_mon,
                'visit_tue' => (int) $detail->visit_tue,
                'visit_wed' => (int) $detail->visit_wed,
                'visit_thu' => (int) $detail->visit_thu,
                'visit_fri' => (int) $detail->visit_fri,
                'visit_sat' => (int) $detail->visit_sat,
                'visit_sun' => (int) $detail->visit_sun,
                'note' => $detail->note,
                'type' => $detail->pjp_status,
            ];
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['is_valid'] = false;
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function getDetailData($id)
    {
        DB::enableQueryLog();
        $datadb = DB::table($this->getTableName() . ' as m')
            ->select([
                'm.*',
            ])->where('m.id', $id);
        $data = $datadb->first();
        $query = DB::getQueryLog();

        return response()->json($data);
    }

    public function delete(Request $request)
    {
        $data = $request->all();

        return view('web.sales_plan.modal.confirmdelete', $data);
    }

    public function showDataProduct(Request $request)
    {
        $data = $request->all();

        return view('web.sales_plan.modal.dataproduct', $data);
    }

    public function showDataCustomer(Request $request)
    {
        $data = $request->all();

        return view('web.sales_plan.modal.datacustomer', $data);
    }

    public function getDataProduct(Request $request)
    {
        $data = $request->all();
        DB::enableQueryLog();

        $data = [
            'data' => [],
            'recordsTotal' => 0,
            'recordsFiltered' => 0,
            'draw' => $_POST['draw'] ?? 1,
        ];

        // --- Base Query ---
        $datadb = DB::table('product as m')
            ->select([
                'm.*',
                'pt.type',
            ])
            ->join('product_type as pt', 'pt.id', '=', 'm.product_type')
            ->whereNull('m.deleted');
        // --- Total tanpa filter ---
        $data['recordsTotal'] = $datadb->count();

        // --- Pencarian ---
        if (!empty($_POST['search']['value'])) {
            $keyword = $_POST['search']['value'];
            $datadb->where(function ($query) use ($keyword) {
                $query->where('m.name', 'like', "%{$keyword}%")
                    ->orWhere('m.remarks', 'like', "%{$keyword}%")
                    ->orWhere('m.model_number', 'like', "%{$keyword}%")
                    ->orWhere('pt.type', 'like', "%{$keyword}%");
            });
        }

        // --- Urutan (Sorting) ---
        if (!empty($_POST['order'][0]['dir'])) {
            $dir = $_POST['order'][0]['dir'];
            $datadb->orderBy('m.id', $dir);
        } else {
            $datadb->orderBy('m.id', 'desc');
        }

        // --- Filtered Count ---
        $data['recordsFiltered'] = $datadb->count();

        // --- Pagination ---
        if (isset($_POST['length']) && $_POST['length'] != -1) {
            $datadb->limit($_POST['length']);
        }
        if (isset($_POST['start'])) {
            $datadb->offset($_POST['start']);
        }

        // --- Eksekusi ---
        $data['data'] = $datadb->get();

        // --- Debug Query (opsional) ---
        $query = DB::getQueryLog();
        // dd($query);

        return response()->json($data);
    }

    public function getDataCustomer()
    {
        DB::enableQueryLog();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;
        $company = session('id_company');
        $akses = session('akses');
        $isSuperAdmin = strtolower((string) $akses) === 'superadmin'
            || strtolower((string) session('username')) === 'administrator';

        $datadb = DB::table('customer as m')
            ->select([
                'm.*',
                'cc.category as customer_category_name',
                'r.name as city_name',
                'k.name as kecamatan_name',
                'kl.name as kelurahan_name',
            ])
            ->join('customer_category as cc', 'cc.id', 'm.customer_category')
            ->leftJoin('region as r', 'r.id', '=', 'm.kota')
            ->leftJoin('region as k', 'k.id', '=', 'm.kecamatan')
            ->leftJoin('region as kl', 'kl.id', '=', 'm.kelurahan')
            ->whereNull('m.deleted')
            ->when(!$isSuperAdmin && $company !== null && $company !== '', fn($q) => $q->where('m.company_id', $company));

        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();
            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.nama_customer', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.pic', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.address', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.email', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.code', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.numbering_code', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.kota', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('cc.category', 'LIKE', '%' . $keyword . '%');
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

    public function getSalesRoutePlan(Request $request)
    {
        // $today = Carbon::today();
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $data = $request->all();


        $weekNow = $today->isoWeek();
        $dayNow = strtolower($today->format('D'));
        $weekOfMonth = $this->weekOfMonth($today);

        $salesman = isset($data['salesman']) ? $data['salesman'] : 1;
        $route = $this->getDailyVisits($salesman, $today);
        $datadb = $route;

        // echo '<pre>';
        // print_r($datadb);
        // die;

        $message = '';
        $company_id = session('id_company');
        DB::beginTransaction();
        try {
            $exist = DailyVisit::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('users', $salesman)->where('date_visit', $today->format('Y-m-d'))->first();
            $daily = empty($exist) ? new DailyVisit() : $exist;
            $daily->users = $salesman;
            $daily->date_visit = $today->format('Y-m-d');
            $daily->total_visit = count($datadb);
            $daily->cicle_type = count($datadb) > 0 ? $datadb[0]->visit_circle_code : '-';
            $daily->status = 'draft';
            setCompanyId($daily, $company_id);
            $daily->save();
            $dailyId = $daily->id;

            if (!empty($datadb)) {
                DailyVisitCustomer::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('daily_visit', $dailyId)->delete();
                foreach ($datadb as $key => $value) {
                    $dailyDtl = new DailyVisitCustomer();
                    $dailyDtl->daily_visit = $dailyId;
                    $dailyDtl->customer = $value->customer_id;
                    $dailyDtl->cicle_type = $value->visit_circle_code;
                    $dailyDtl->type_route = $value->pjp_status;
                    $dailyDtl->status = $value->category;
                    setCompanyId($dailyDtl, $company_id);
                    $dailyDtl->save();
                }
            }

            DB::commit();
            $message = 'Success Download';
        } catch (\Throwable $th) {
            //throw $th;
            DB::rollBack();
            $message = 'Error Download ' . $th->getMessage();
        }


        $result['is_valid'] = empty($datadb) ? false : true;
        $result['data'] = $datadb;
        $result['week'] = [
            'week_number' => $weekOfMonth,
            'day_of_week' => $dayNow,
            'iso_week' => $weekNow,
            'date' => $today->format('Y-m-d'),
            'message' => $message
        ];

        return response()->json($result);
    }

    public function getDailyVisits($salesmanId, $date = null)
    {
        $date = $date ?? Carbon::today();

        $weekNow = $date->isoWeek();           // ISO week number
        // echo $date->isoWeekYear(); die;
        $weekOfMonth = $this->weekOfMonth($date);
        $dayColumn = 'spd.visit_' . strtolower($date->format('D')); // mon,tue,...

        // ISO Week (ISO-8601)

        // Minggu selalu mulai Senin

        // Week number berjalan terus lintas bulan & tahun

        // Tidak pernah “reset” di awal bulan

        DB::enableQueryLog();
        $invoiceSubquery = DB::table('sales_invoice_header as sih')
            ->select(
                'sih.customer_id',
                DB::raw('SUM(sih.total_amount - sih.amount_paid) AS total_outstanding')
            )
            ->whereIn('sih.status', ['POSTED', 'PARTIAL PAID'])
            ->whereNull('sih.deleted')
            ->groupBy('sih.customer_id');

        $maxSoSubquery = DB::table('sales_order_headers as soh')
            ->select(
                'soh.salesman',
                'soh.customer_id',
                'soh.so_date',
                DB::raw('MAX(soh.id) AS max_id')
            )
            ->whereNull('soh.deleted')
            ->groupBy('soh.salesman', 'soh.customer_id', 'soh.so_date');

        $datadb = DB::table('sales_plan_detail_route as spd')
            ->join('sales_plan_header as sph', function ($q) {
                return $q->on('sph.id', '=', 'spd.header_id')
                    ->whereNull('sph.deleted');
            })
            ->join('customer as c', 'c.id', '=', 'spd.customer_id')
            ->leftJoin('term_of_payment as top', 'c.payment_terms', '=', 'top.id')
            ->join('customer_category as cc', 'cc.id', '=', 'c.customer_category')
            ->join('dictionary as vc', 'vc.id', '=', 'spd.visit_circle')
            ->leftJoin('region as pr', 'pr.id', '=', 'c.provinsi')
            ->leftJoin('region as kt', 'kt.id', '=', 'c.kota')
            ->leftJoin('region as kc', 'kc.id', '=', 'c.kecamatan')
            ->leftJoin('region as kl', 'kl.id', '=', 'c.kelurahan')
            ->leftJoinSub($invoiceSubquery, 'inv', function ($join) {
                $join->on('inv.customer_id', '=', 'c.id');
            })
            ->leftJoinSub($maxSoSubquery, 'max', function ($join) use ($date) {
                $join->on('max.salesman', '=', 'sph.salesman')
                    ->on('max.customer_id', '=', 'spd.customer_id')
                    ->where('max.so_date', '=', $date->format('Y-m-d'));
            })
            ->leftJoin('pasar as p', 'p.id', '=', 'c.pasar')
            ->where($dayColumn, 1)
            ->where(function ($q) use ($weekNow, $weekOfMonth, $date) {
                // =========================
                // EXTRA CALL
                // =========================
                $q->where(function ($extra) use ($date) {
                    $extra->where('spd.pjp_status', 'EXTRA CALL')
                        ->whereDate('spd.date_extra_call', $date);
                });


                // =========================
                // PERMANEN (pakai logic lama)
                // =========================
                $q->orWhere(function ($permanent) use ($weekNow, $weekOfMonth) {

                    $permanent->where('spd.pjp_status', 'PERMANEN')
                        ->where(function ($cycle) use ($weekNow, $weekOfMonth) {

                            // WEEKLY
                            $cycle->where('spd.visit_circle', 12);

                            // BIWEEKLY GANJIL
                            $cycle->orWhere(function ($qq) use ($weekNow) {
                                $qq->where('spd.visit_circle', 13)
                                    ->whereRaw('MOD(?,2)=1', [$weekNow]);
                            });

                            // BIWEEKLY GENAP
                            $cycle->orWhere(function ($qq) use ($weekNow) {
                                $qq->where('spd.visit_circle', 14)
                                    ->whereRaw('MOD(?,2)=0', [$weekNow]);
                            });

                            // 3 WEEK
                            $cycle->orWhere(function ($qq) use ($weekNow) {
                                $qq->where('spd.visit_circle', 15)
                                    ->whereRaw('MOD(?,3)=0', [$weekNow]);
                            });

                            // MONTHLY
                            $cycle->orWhere(function ($qq) use ($weekOfMonth) {
                                $qq->where('spd.visit_circle', 16)
                                    ->whereRaw('? = 1', [$weekOfMonth]);
                            });
                        });
                });
            })
            ->select(
                'sph.*',
                'spd.*',
                'c.code as customer_code',
                'c.nama_customer',
                'pr.name as nama_provinsi',
                'kt.name as nama_kota',
                'kc.name as nama_kecamatan',
                'kl.name as nama_kelurahan',
                'c.address',
                'cc.category',
                DB::raw('COALESCE(inv.total_outstanding, 0) as total_outstanding'),
                'vc.keterangan as visit_circle_name',
                'vc.term_id as visit_circle_code',
                'c.latitude',
                'c.longitude',
                'c.payment_terms',
                'top.code as top_code',
                'top.nilai as top_nilai',
                'p.nama_pasar',
                DB::raw('(max.max_id IS NOT NULL) AS is_visited')
            );
        if ($salesmanId != 'all') {
            $datadb->where('sph.salesman', $salesmanId);
        }

        // $datadb = $datadb->get();
        // // echo '<pre>';
        // // print_r(DB::getQueryLog());die;
        // return $datadb;

        $datadb = $datadb->get()->map(function ($row) {
            $row->is_visited = (bool) $row->is_visited;
            return $row;
        });

        return $datadb;
    }

    private function weekOfMonth(Carbon $date): int
    {
        $firstWeek = $date->copy()->startOfMonth()->isoWeek();
        return $date->isoWeek() - $firstWeek + 1;
    }

    public function submit_import(Request $request)
    {
        $userId = session('user_id');
        $company_id = session('id_company');

        $validator = Validator::make($request->all(), [
            'file' => [
                'required',
                'file',
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, ['csv', 'xlsx', 'xls'])) {
                        $fail('File harus berformat CSV, XLSX, atau XLS.');
                    }
                }
            ]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'File tidak valid',
                'errors' => $validator->errors(),
            ], 422);
        }

        $import = new SalesPlanImport();
        Excel::import($import, $request->file('file'));

        $rows = collect($import->rows)
            ->map(fn($row) => $row->toArray())
            ->filter(fn($row) => !empty($row['customer_code'] ?? null))
            ->values()
            ->toArray();

        $result = ['is_valid' => false, 'message' => 'Error'];

        if (empty($rows)) {
            $result['message'] = 'Data import kosong';
            return response()->json($result);
        }

        $periodYear = date('Y');
        $periodMonth = date('m');

        $idCircleKunjungan = collect($rows)->pluck('id_circle_kunjungan')->filter()->unique()->values()->toArray();
        $idCustomer = collect($rows)->pluck('customer_code')->filter()->unique()->values()->toArray();

        $masterCircle = DB::table('dictionary')
            ->whereIn('term_id', $idCircleKunjungan)
            ->get()
            ->keyBy('term_id')
            ->toArray();

        $masterCustomer = $this->getCustomerLookupForImport($idCustomer, $company_id);

        $patternByCircleId = [
            12 => 'WEEKLY',
            13 => 'BIWEEKLY_ODD',
            14 => 'BIWEEKLY_EVEN',
            15 => 'THREE_WEEK_CYCLE',
            16 => 'MONTHLY',
        ];

        DB::beginTransaction();
        try {
            $grouped = [];
            foreach ($rows as $item) {
                $salesmanCode = trim((string) ($item['kode_sales'] ?? $item['salesman'] ?? ''));
                if ($salesmanCode === '') {
                    continue;
                }
                $grouped[$salesmanCode][] = $item;
            }

            if (empty($grouped)) {
                throw new \Exception('Kode sales tidak ditemukan pada file');
            }

            $totalInserted = 0;
            $totalSkipped = 0;

            foreach ($grouped as $salesmanCode => $items) {
                $users = DB::table('users')
                    ->whereNull('deleted')
                    ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                    ->where(function ($q) use ($salesmanCode) {
                        $q->where('username', $salesmanCode)
                            ->orWhere('name', $salesmanCode);
                    })
                    ->first();

                if (empty($users)) {
                    DB::rollBack();

                    return response()->json([
                        'is_valid' => false,
                        'message' => 'User Tidak Ditemukan ' . $salesmanCode,
                    ]);
                }

                $header = SalesPlanHeader::whereNull('deleted')
                    ->where('company_id', $company_id)
                    ->where('salesman', $users->id)
                    ->where('period_year', $periodYear)
                    ->where('period_month', $periodMonth)
                    ->first();

                if (empty($header)) {
                    $header = new SalesPlanHeader();
                    $header->plan_code = generateNoRoutePlan($users->company_id);
                    $header->created_by = $userId;
                    $header->status = 'DRAFT';
                    $header->salesman = $users->id;
                    $header->period_year = $periodYear;
                    $header->period_month = $periodMonth;
                    $header->company_id = $company_id;
                    $header->save();
                }

                SalesPlanDetailRoute::where('header_id', $header->id)->delete();

                foreach ($items as $item) {
                    $customer = $this->findImportedCustomer($masterCustomer, (string) ($item['customer_code'] ?? ''));
                    $circle = $masterCircle[$item['id_circle_kunjungan']] ?? null;

                    if (empty($customer) || empty($circle)) {
                        $totalSkipped++;
                        continue;
                    }

                    $itemVisit = $circle->id;
                    if ($itemVisit == '13') {
                        $itemVisit = '14';
                    } elseif ($itemVisit == '14') {
                        $itemVisit = '13';
                    }

                    $outletStatus = strtoupper((string) ($item['status_outlet'] ?? $item['kategori_outlet'] ?? 'REGULER'));
                    if ($outletStatus !== 'KANDIDAT') {
                        $outletStatus = 'REGULER';
                    }

                    $detail = new SalesPlanDetailRoute();
                    $detail->header_id = $header->id;
                    $detail->customer_id = $customer->id;
                    $detail->visit_circle = $itemVisit;
                    $detail->visit_pattern = $patternByCircleId[(int) $itemVisit] ?? 'WEEKLY';
                    $detail->outlet_status = $outletStatus;
                    $detail->visit_mon = (isset($item['visit_mon']) && $item['visit_mon'] == '1') || (isset($item['senin']) && $item['senin'] == 'Y') ? 1 : 0;
                    $detail->visit_tue = (isset($item['visit_tue']) && $item['visit_tue'] == '1') || (isset($item['selasa']) && $item['selasa'] == 'Y') ? 1 : 0;
                    $detail->visit_wed = (isset($item['visit_wed']) && $item['visit_wed'] == '1') || (isset($item['rabu']) && $item['rabu'] == 'Y') ? 1 : 0;
                    $detail->visit_thu = (isset($item['visit_thu']) && $item['visit_thu'] == '1') || (isset($item['kamis']) && $item['kamis'] == 'Y') ? 1 : 0;
                    $detail->visit_fri = (isset($item['visit_fri']) && $item['visit_fri'] == '1') || (isset($item['jumat']) && $item['jumat'] == 'Y') ? 1 : 0;
                    $detail->visit_sat = (isset($item['visit_sat']) && $item['visit_sat'] == '1') || (isset($item['sabtu']) && $item['sabtu'] == 'Y') ? 1 : 0;
                    $detail->visit_sun = (isset($item['visit_sun']) && $item['visit_sun'] == '1') || (isset($item['minggu']) && $item['minggu'] == 'Y') ? 1 : 0;
                    $detail->note = 'IMPORT' . date('Ymd');
                    $detail->pjp_status = strtoupper((string) ($item['status_pjp'] ?? 'PERMANEN')) === 'EXTRA CALL' ? 'EXTRA CALL' : 'PERMANEN';
                    if ($detail->pjp_status == 'EXTRA CALL') {
                        $detail->date_extra_call = date('Y-m-d');
                    }
                    $detail->company_id = $company_id;

                    $detail->save();
                    $totalInserted++;
                }
            }

            DB::commit();
            $result['is_valid'] = true;
            $result['message'] = 'Success ' . $totalInserted . ' Imported (replace)'
                . ($totalSkipped > 0 ? ', ' . $totalSkipped . ' Skipped' : '');
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = 'Error ' . $th->getMessage();
        }

        return response()->json($result);
    }

    public function submit_import_existing(Request $request)
    {
        $headerId = $request->get('id');

        $validator = Validator::make($request->all(), [
            'id' => ['required'],
            'file' => [
                'required',
                'file',
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, ['csv', 'xlsx', 'xls'])) {
                        $fail('File harus berformat CSV, XLSX, atau XLS.');
                    }
                }
            ]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'File tidak valid',
                'errors' => $validator->errors(),
            ], 422);
        }

        $headerQuery = SalesPlanHeader::whereNull('deleted');
        // if (session('id_company') !== null && session('id_company') !== '') {
        //     $headerQuery->where('company_id', session('id_company'));
        // }
        $header = $headerQuery->find($headerId);

        $result = ['is_valid' => false, 'message' => 'Error'];

        if (empty($header)) {
            $result['message'] = 'Sales Plan tidak ditemukan';
            return response()->json($result);
        }

        $import = new SalesPlanImport();
        Excel::import($import, $request->file('file'));

        $rows = collect($import->rows)
            ->map(fn($row) => $row->toArray())
            ->filter(fn($row) => !empty($row['customer_code'] ?? null))
            ->values()
            ->toArray();

        if (empty($rows)) {
            $result['message'] = 'Data import kosong';
            return response()->json($result);
        }

        $headerUser = DB::table('users')->where('id', $header->salesman)->first();
        $company_id = $headerUser->company_id ?? $header->company_id;

        $idCircleKunjungan = collect($rows)->pluck('id_circle_kunjungan')->filter()->unique()->values()->toArray();
        $idCustomer = collect($rows)->pluck('customer_code')->filter()->unique()->values()->toArray();

        $masterCircle = DB::table('dictionary')
            ->whereIn('term_id', $idCircleKunjungan)
            ->get()
            ->keyBy('term_id')
            ->toArray();

        $masterCustomer = $this->getCustomerLookupForImport($idCustomer, $company_id);

        $patternByCircleId = [
            12 => 'WEEKLY',
            13 => 'BIWEEKLY_ODD',
            14 => 'BIWEEKLY_EVEN',
            15 => 'THREE_WEEK_CYCLE',
            16 => 'MONTHLY',
        ];

        DB::beginTransaction();
        try {
            SalesPlanDetailRoute::where('header_id', $header->id)->delete();

            $totalInserted = 0;
            $totalSkipped = 0;

            foreach ($rows as $item) {
                $salesmanCode = trim((string) ($item['kode_sales'] ?? $item['salesman'] ?? ''));
                if ($salesmanCode !== '' && !empty($headerUser)) {
                    $username = strtolower((string) ($headerUser->username ?? ''));
                    $name = strtolower((string) ($headerUser->name ?? ''));
                    $code = strtolower($salesmanCode);
                    if ($code !== $username && $code !== $name) {
                        $totalSkipped++;
                        continue;
                    }
                }

                $customer = $this->findImportedCustomer($masterCustomer, (string) ($item['customer_code'] ?? ''));
                $circle = $masterCircle[$item['id_circle_kunjungan']] ?? null;

                if (empty($customer) || empty($circle)) {
                    $totalSkipped++;
                    continue;
                }

                $itemVisit = $circle->id;
                // if ($itemVisit == '13') {
                //     $itemVisit = '14';
                // } elseif ($itemVisit == '14') {
                //     $itemVisit = '13';
                // }

                $outletStatus = strtoupper((string) ($item['status_outlet'] ?? $item['kategori_outlet'] ?? 'REGULER'));
                if ($outletStatus !== 'KANDIDAT') {
                    $outletStatus = 'REGULER';
                }

                $detail = new SalesPlanDetailRoute();
                $detail->header_id = $header->id;
                $detail->customer_id = $customer->id;
                $detail->visit_circle = $itemVisit;
                $detail->visit_pattern = $patternByCircleId[(int) $itemVisit] ?? 'WEEKLY';
                $detail->outlet_status = $outletStatus;
                $detail->visit_mon = (isset($item['visit_mon']) && $item['visit_mon'] == '1') || (isset($item['senin']) && $item['senin'] == 'Y') ? 1 : 0;
                $detail->visit_tue = (isset($item['visit_tue']) && $item['visit_tue'] == '1') || (isset($item['selasa']) && $item['selasa'] == 'Y') ? 1 : 0;
                $detail->visit_wed = (isset($item['visit_wed']) && $item['visit_wed'] == '1') || (isset($item['rabu']) && $item['rabu'] == 'Y') ? 1 : 0;
                $detail->visit_thu = (isset($item['visit_thu']) && $item['visit_thu'] == '1') || (isset($item['kamis']) && $item['kamis'] == 'Y') ? 1 : 0;
                $detail->visit_fri = (isset($item['visit_fri']) && $item['visit_fri'] == '1') || (isset($item['jumat']) && $item['jumat'] == 'Y') ? 1 : 0;
                $detail->visit_sat = (isset($item['visit_sat']) && $item['visit_sat'] == '1') || (isset($item['sabtu']) && $item['sabtu'] == 'Y') ? 1 : 0;
                $detail->visit_sun = (isset($item['visit_sun']) && $item['visit_sun'] == '1') || (isset($item['minggu']) && $item['minggu'] == 'Y') ? 1 : 0;
                $detail->note = 'IMPORT' . date('Ymd');
                $detail->pjp_status = strtoupper((string) ($item['status_pjp'] ?? 'PERMANEN')) === 'EXTRA CALL' ? 'EXTRA CALL' : 'PERMANEN';
                if ($detail->pjp_status == 'EXTRA CALL') {
                    $detail->date_extra_call = date('Y-m-d');
                }
                $detail->company_id = $company_id;

                $detail->save();
                $totalInserted++;
            }

            DB::commit();
            $result['is_valid'] = true;
            $result['message'] = 'Success ' . $totalInserted . ' Imported (replace)'
                . ($totalSkipped > 0 ? ', ' . $totalSkipped . ' Skipped' : '');
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = 'Error ' . $th->getMessage();
        }

        return response()->json($result);
    }

    private function getCustomerLookupForImport(array $codes, $companyId): array
    {
        $base = DB::table('customer')
            ->whereNull('deleted')
            ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId));

        $exact = [];
        foreach ((clone $base)->whereIn('code', $codes)->get() as $row) {
            $exact[$row->code] = $row;
        }

        $missingNormalized = [];
        foreach ($codes as $code) {
            if (isset($exact[$code])) {
                continue;
            }
            $key = ltrim((string) $code, '0');
            if ($key !== '') {
                $missingNormalized[$key] = true;
            }
        }

        $byNormalized = [];
        if (!empty($missingNormalized)) {
            foreach ((clone $base)
                ->whereIn(DB::raw("TRIM(LEADING '0' FROM code)"), array_keys($missingNormalized))
                ->get() as $row) {
                $key = ltrim((string) $row->code, '0');
                $byNormalized[$key][] = $row;
            }
        }

        return ['exact' => $exact, 'normalized' => $byNormalized];
    }

    private function findImportedCustomer(array $lookup, string $code)
    {
        if (isset($lookup['exact'][$code])) {
            return $lookup['exact'][$code];
        }

        $key = ltrim($code, '0');
        if ($key === '') {
            return null;
        }

        $candidates = $lookup['normalized'][$key] ?? [];
        if (empty($candidates)) {
            return null;
        }
        if (count($candidates) === 1) {
            return $candidates[0];
        }

        $preferPadded = str_starts_with($code, '0');
        foreach ($candidates as $candidate) {
            if (str_starts_with((string) $candidate->code, '0') === $preferPadded) {
                return $candidate;
            }
        }

        return $candidates[0];
    }
}
