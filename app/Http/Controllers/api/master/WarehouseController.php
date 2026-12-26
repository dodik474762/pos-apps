<?php

namespace App\Http\Controllers\api\master;

use App\Http\Controllers\Controller;
use App\Models\Master\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarehouseController extends Controller
{
    public function getTableName()
    {
        return "warehouse";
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
                'b.name as branch_name',
            ])
            ->leftJoin('branch as b', 'b.id', 'm.branch_id')
            ->whereNull('m.deleted')
            ->where('m.company_id', $company_id)
            ->orderBy('m.id', 'desc');
        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();
            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.name', 'LIKE', '%' . $keyword . '%');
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
        $result['is_valid'] = false;

        if (($data['id'] ?? '') === '' && config('billing.enforcement.quota', false)) {
            try {
                $companyId = session('id_company');
                app(\App\Services\Billing\QuotaService::class)->assertCanAdd('warehouses', $companyId ? (int) $companyId : null);
            } catch (\App\Services\Billing\QuotaExceededException $e) {
                $result['message'] = $e->getMessage();
                $result['upgrade_url'] = route('billing.subscription.plans');

                return response()->json($result);
            }
        }

        DB::beginTransaction();
        try {
            //code...
            if ($data['id'] == '') {
                $existName = Warehouse::where('name', $data['name'])
                    ->orWhere('code', $data['code'])
                    ->first();
                if (!empty($existName)) {
                    DB::rollBack();
                    $result['message'] = 'Warehouse name already exist';
                    return response()->json($result);
                }
            }
            $roles = $data['id'] == '' ? new Warehouse() : Warehouse::find($data['id']);
            $roles->code = $data['code'];
            $roles->name = $data['name'];
            $roles->location = $data['location'];
            if (isset($data['branch_id']) && $data['branch_id'] !== '') {
                $roles->branch_id = $data['branch_id'];
            }
            $roles->company_id = session('id_company');
            $roles->save();

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            //throw $th;
            $result['message'] = $th->getMessage();
            DB::rollBack();
        }
        return response()->json($result);
    }

    public function confirmDelete(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;
        DB::beginTransaction();
        try {
            //code...
            $menu = Warehouse::find($data['id']);
            $menu->deleted = date('Y-m-d H:i:s');
            $menu->save();

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            //throw $th;
            $result['message'] = $th->getMessage();
            DB::rollBack();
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
        return view('web.warehouse.modal.confirmdelete', $data);
    }
}
