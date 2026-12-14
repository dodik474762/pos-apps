<?php

namespace App\Http\Controllers\api\master;

use App\Http\Controllers\Controller;
use App\Imports\CustomerImport;
use App\Models\Master\Customer;
use App\Models\Master\Region;
use App\Models\Master\ProductUom;
use App\Models\Master\ProductUomPrice;
use App\Models\Master\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class CustomerController extends Controller
{
    public function getTableName()
    {
        return "customer";
    }

    public function getData(Request $request)
    {
        DB::enableQueryLog();
        $data = $request->all();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;
        $company = session('id_company');
        $akses = session('akses');
        $isSuperAdmin = strtolower((string) $akses) === 'superadmin'
            || strtolower((string) session('username')) === 'administrator';

        $datadb = DB::table($this->getTableName() . ' as m')
            ->select([
                'm.*',
                'cc.category as customer_category_name',
                'r.name as city_name',
                'k.name as kecamatan_name',
                'kl.name as kelurahan_name',
                'rp.name as provinsi_name',
                'p.nama_pasar as pasar_name',
                'u.name as created_by_name',
                'top.code as payment_term_code',
            ])
            ->join('customer_category as cc', 'cc.id', 'm.customer_category')
            ->leftJoin('term_of_payment as top', function ($q) {
                $q->on('top.id', '=', 'm.payment_terms')->whereNull('top.deleted');
            })
            ->leftJoin('region as r', 'r.id', '=', 'm.kota')
            ->leftJoin('region as k', 'k.id', '=', 'm.kecamatan')
            ->leftJoin('region as kl', 'kl.id', '=', 'm.kelurahan')
            ->leftJoin('region as rp', 'rp.id', '=', 'm.provinsi')
            ->leftJoin('pasar as p', function ($q) {
                $q->on('p.id', '=', 'm.pasar')->whereNull('p.deleted');
            })
            ->leftJoin('users as u', 'u.id', '=', 'm.users')
            ->whereNull('m.deleted')
            ->when(!$isSuperAdmin && $company !== null && $company !== '', fn($q) => $q->where('m.company_id', $company));

        if (isset($data['customer_category'])) {
            $datadb->where('m.customer_category', $data['customer_category']);
        }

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
                    $query->orWhere('m.channel_outlet', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.sub_channel_outlet', 'LIKE', '%' . $keyword . '%');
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

    public function getDataReport(Request $request)
    {
        DB::enableQueryLog();
        $data = $request->all();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;
        $company = session('id_company');
        $akses = session('akses');

        $datadb = DB::table($this->getTableName() . ' as m')
            ->select([
                'm.*',
                'cc.category as customer_category_name',
                'r.name as city_name',
                'k.name as kecamatan_name',
                'kl.name as kelurahan_name',
                'spdr.visit_pattern',
                'spdr.visit_mon',
                'spdr.visit_tue',
                'spdr.visit_wed',
                'spdr.visit_thu',
                'spdr.visit_fri',
                'spdr.visit_sat',
                'spdr.visit_sun',
                'dc.keterangan as visit_pattern_name',
                'sph.salesman',
                'sls.name as salesman_name',
                'kry.nama_lengkap',
                'p.nama_pasar as pasar_name',
                'top.code as payment_term_code',
            ])
            ->join('customer_category as cc', 'cc.id', 'm.customer_category')
            ->leftJoin('term_of_payment as top', function ($q) {
                $q->on('top.id', '=', 'm.payment_terms')->whereNull('top.deleted');
            })
            ->leftJoin('region as r', 'r.id', '=', 'm.kota')
            ->leftJoin('region as k', 'k.id', '=', 'm.kecamatan')
            ->leftJoin('region as kl', 'kl.id', '=', 'm.kelurahan')
            ->leftJoin('pasar as p', function ($q) {
                $q->on('p.id', '=', 'm.pasar')->whereNull('p.deleted');
            })
            ->leftJoin('sales_plan_detail_route as spdr', function ($q) {
                return $q->on('spdr.customer_id', '=', 'm.id')->where('spdr.pjp_status', '!=', 'EXTRA CALL');
            })
            ->leftJoin('dictionary as dc', 'dc.id', '=', 'spdr.visit_circle')
            ->leftJoin('sales_plan_header as sph', function ($q) {
                return $q->on('sph.id', '=', 'spdr.header_id');
            })
            ->leftJoin('users as sls', 'sls.id', 'sph.salesman')
            ->leftJoin('karyawan as kry', 'kry.nik', 'sls.nik')
            ->whereNull('sph.deleted')
            ->whereNull('m.deleted');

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
                    $query->orWhere('m.channel_outlet', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.sub_channel_outlet', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('cc.category', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('r.name', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('k.name', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('kl.name', 'LIKE', '%' . $keyword . '%');
                });
            }
            if (isset($_POST['order'][0]['column'])) {
                $datadb->orderBy('sls.name', 'desc');
                $datadb->orderBy('m.code', $_POST['order'][0]['dir']);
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

    public function getDataAcc()
    {
        DB::enableQueryLog();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;
        $company = session('id_company');
        $akses = session('akses');

        $datadb = DB::table($this->getTableName() . ' as m')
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
            ->where(function ($q) {
                return $q->whereNull('m.spv_sales_date')
                    ->orWhereNull('m.admin_sales_date')
                    ->orWhereNull('m.om_date');
            })
            ->whereNull('m.deleted')
            ->where('m.platform', 'mobile');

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

    public function getDataAccHistory()
    {
        DB::enableQueryLog();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;
        $company = session('id_company');
        $akses = session('akses');
        $isSuperAdmin = strtolower((string) $akses) === 'superadmin'
            || strtolower((string) session('username')) === 'administrator';

        $datadb = DB::table($this->getTableName() . ' as m')
            ->select([
                'm.*',
                'cc.category as customer_category_name',
                'ccr.category as ref_category_name',
                'r.name as city_name',
                'k.name as kecamatan_name',
                'kl.name as kelurahan_name',
            ])
            ->join('customer_category as cc', 'cc.id', 'm.customer_category')
            ->leftJoin('region as r', 'r.id', '=', 'm.kota')
            ->leftJoin('region as k', 'k.id', '=', 'm.kecamatan')
            ->leftJoin('region as kl', 'kl.id', '=', 'm.kelurahan')
            ->leftJoin('customer_category as ccr', 'ccr.id', 'm.ref_category')
            ->whereNull('m.deleted')
            ->where('m.platform', 'mobile')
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
                    $query->orWhere('ccr.category', 'LIKE', '%' . $keyword . '%');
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
        $items_price = isset($data['items_price']) ? json_decode($data['items_price']) : [];
        $data['akses'] = isset($data['akses']) ? strtolower($data['akses']) : '';

        // echo '<pre>';
        // print_r($data);
        // die;
        $files_outlet = $request->file('photo_path');
        $files_ktp = $request->file('foto_ktp_path');
        $files_npwp = $request->file('foto_npwp_path');
        $result['is_valid'] = false;
        $data['state'] = isset($data['state']) ? $data['state'] : 'create';
        DB::beginTransaction();
        try {
            //code...
            $roles = $data['id'] == '' ? new Customer() : Customer::find($data['id']);
            $isSuperAdmin = strtolower((string) session('akses')) === 'superadmin'
                || strtolower((string) session('username')) === 'administrator';
            if ($data['id'] == '') {
                $roles->code = generateCodeCustomer();
                $roles->users = session('user_id');
                $companyId = $isSuperAdmin && !empty($data['company_id'])
                    ? $data['company_id']
                    : session('id_company');
                if ($companyId !== null && $companyId !== '') {
                    $roles->company_id = $companyId;
                }
            }

            $dir = 'berkas/document/outlet/';
            $dir .= date('Y') . '/' . date('m');
            $pathlamp = public_path() . '/' . $dir . '/';
            // Create the directory if it doesn't exist
            if (! File::isDirectory($pathlamp)) {
                File::makeDirectory($pathlamp, 0777, true, true);
            }

            if (isset($files_outlet)) {
                $fileOutletName = 'outlet_noo' . time() . '.jpg';

                $path = $files_outlet->move(public_path($dir), $fileOutletName);
                $dbpathlampOutlet = '/' . $dir . '/';
                $roles->photo_path = $dbpathlampOutlet . $fileOutletName;
            }

            if (isset($files_ktp)) {
                $fileOutletName = 'files_ktp' . time() . '.jpg';

                $path = $files_ktp->move(public_path($dir), $fileOutletName);
                $dbpathlampOutlet = '/' . $dir . '/';
                $roles->foto_ktp_path = $dbpathlampOutlet . $fileOutletName;
            }

            if (isset($files_npwp)) {
                $fileOutletName = 'files_npwp' . time() . '.jpg';

                $path = $files_npwp->move(public_path($dir), $fileOutletName);
                $dbpathlampOutlet = '/' . $dir . '/';
                $roles->foto_npwp_path = $dbpathlampOutlet . $fileOutletName;
            }
            // $roles->branch = $data['branch'];

            if ($data['state'] == 'update-sales') {
                if ($data['akses'] == 'superadmin' || ($data['akses'] == 'supervisor sales')) {
                    $roles->pic = $data['pic'];
                    $roles->no_ktp = $data['no_ktp'];
                    $roles->nama_customer = $data['nama_customer'];
                    $roles->pic = $data['pic'];
                    $roles->phone = $data['phone'];
                    $roles->office_contact = $data['office_contact'];
                    $roles->email = $data['email'];
                    $roles->address = $data['address'];
                    $roles->kota = $data['kota'];
                    $roles->provinsi = $data['provinsi'];
                    $roles->npwp = $data['npwp'];
                    $roles->kecamatan = $data['kecamatan'];
                    $roles->kelurahan = $data['kelurahan'];
                    $roles->reference_number = $data['reference_number'];
                    $roles->max_retur = $data['max_retur'];
                    $roles->latitude = $data['latitude'];
                    $roles->longitude = $data['longitude'];
                    $roles->channel_outlet = $data['channel_outlet'];
                    $roles->sub_channel_outlet = $data['sub_channel_outlet'];
                    if (isset($data['max_print_invoice'])) {
                        $roles->max_print_invoice = $data['max_print_invoice'] == 'undefined' ? 1 : $data['max_print_invoice'];
                    } else {
                        $roles->max_print_invoice = 1;
                    }
                    $roles->pasar = $data['pasar'];
                    $roles->branch = 'YOGYAKARTA';
                }

                if (isset($data['remarks'])) {
                    $roles->status = $data['remarks'] == '' ? 'APPROVED' : 'REJECTED';
                }

                if ($data['akses'] == 'supervisor sales') {
                    $roles->spv_sales_by = session('user_id');
                    $roles->spv_sales_date = date('Y-m-d H:i:s');
                }
                if ($data['akses'] == 'admin supervisor') {
                    $roles->admin_sales_by = session('user_id');
                    $roles->admin_sales_date = date('Y-m-d H:i:s');
                }
                if ($data['akses'] == 'operational manager') {
                    $roles->om_by = session('user_id');
                    $roles->om_date = date('Y-m-d H:i:s');
                }
                if ($data['akses'] == 'bod') {
                    $roles->bod_by = session('user_id');
                    $roles->bod_date = date('Y-m-d H:i:s');
                }
                if ($data['akses'] == 'superadmin') {
                    $roles->bod_by = session('user_id');
                    $roles->bod_date = date('Y-m-d H:i:s');
                    $roles->ref_category = $roles->customer_category;
                }
                $roles->save();
                $id_cust = $roles->id;
                $name_cust = $data['nama_customer'];
            } else {
                $roles->pic = $data['pic'];
                $roles->no_ktp = $data['no_ktp'];
                $roles->price_list = $data['price_list'];
                $roles->nama_customer = $data['nama_customer'];
                $roles->pic = $data['pic'];
                $roles->phone = $data['phone'];
                $roles->office_contact = $data['office_contact'];
                $roles->email = $data['email'];
                $roles->address = $data['address'];
                $roles->kota = $data['kota'];
                $roles->provinsi = $data['provinsi'];
                $roles->npwp = $data['npwp'];
                $roles->currency = $data['currency'];
                $roles->customer_category = $data['customer_category'];
                $roles->payment_terms = $data['payment_terms'];
                $roles->credit_limit = $data['credit_limit'];
                $roles->kecamatan = $data['kecamatan'];
                $roles->kelurahan = $data['kelurahan'];
                $roles->reference_number = $data['reference_number'];
                $roles->max_retur = $data['max_retur'];
                $roles->latitude = $data['latitude'];
                $roles->longitude = $data['longitude'];
                $roles->pasar = $data['pasar'];
                $roles->channel_outlet = $data['channel_outlet'];
                $roles->sub_channel_outlet = $data['sub_channel_outlet'];
                $roles->min_invoice = $data['min_invoice'];
                if (isset($data['max_print_invoice'])) {
                    $roles->max_print_invoice = $data['max_print_invoice'] == 'undefined' ? 1 : $data['max_print_invoice'];
                }
                $roles->branch = 'YOGYAKARTA';
                $roles->save();
                $id_cust = $roles->id;
                $name_cust = $data['nama_customer'];
            }


            if ($data['state'] != 'update-sales') {
                foreach ($items_price as $key => $value) {
                    list($product, $product_name) = explode('//', $value->product);
                    list($unit, $unit_name) = explode('-', $value->uom);
                    $product_uom_price = $value->id != '' ? ProductUomPrice::find($value->id) : new ProductUomPrice();
                    $product_uom_price->product = $product;
                    $product_uom_price->unit = $unit;
                    $product_uom_price->price_list = $value->type_price;
                    $product_uom_price->price = $value->price;
                    $product_uom_price->date_start = $value->date_start;
                    $product_uom_price->min_qty = $value->min_qty;
                    $product_uom_price->max_qty = $value->max_qty;
                    $product_uom_price->customer = $id_cust;
                    $product_uom_price->customer_name = $name_cust;
                    $product_uom_price->save();
                }
            }

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            //throw $th;
            $result['message'] = $th->getMessage();
            DB::rollBack();
        }
        return response()->json($result);
    }

    public function approve(Request $request)
    {
        date_default_timezone_set('Asia/Jakarta');
        $data = $request->all();
        // echo '<pre>';
        // print_r($data);die;
        $result['is_valid'] = false;
        DB::beginTransaction();
        try {
            //code...
            $roles = Customer::find($data['id']);
            // $roles->branch = $data['branch'];
            $roles->status = $data['status'] == 'acc' ? 'APPROVED' : 'REJECTED';
            $roles->approved_date = date('Y-m-d H:i:s');
            $roles->approved_by = session('user_id');
            $roles->remarks = isset($data['remarks']) ? $data['remarks'] : '';
            $roles->office_contact = $data['office_contact'];
            $roles->reference_number = $data['reference_number'];
            $roles->no_ktp = $data['no_ktp'];
            $roles->nama_customer = $data['nama_customer'];
            $roles->pic = $data['pic'];
            $roles->phone = $data['phone'];
            $roles->office_contact = $data['office_contact'];
            $roles->email = $data['email'];
            $roles->address = $data['address'];
            $roles->kota = $data['kota'];
            $roles->provinsi = $data['provinsi'];
            $roles->npwp = $data['npwp'];
            $roles->currency = $data['currency'];
            $roles->customer_category = $data['customer_category'];
            $roles->payment_terms = 3;
            $roles->kecamatan = $data['kecamatan'];
            $roles->kelurahan = $data['kelurahan'];
            $roles->reference_number = $data['reference_number'];
            $roles->latitude = $data['latitude'];
            $roles->longitude = $data['longitude'];
            $roles->pasar = $data['pasar'];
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

    public function submitNoo(Request $request)
    {
        $data = json_decode($request->input('data'), true);
        $files_outlet = $request->file('files_outlet');
        $files_npwp = $request->file('files_npwp');
        $files_ktp = $request->file('files_ktp');
        $users_id = $data['user_id'];
        // echo '<pre>';
        // print_r($data);die;
        $result['is_valid'] = false;
        DB::beginTransaction();
        try {

            $dir = 'berkas/document/outlet/';
            $dir .= date('Y') . '/' . date('m');
            $pathlamp = public_path() . '/' . $dir . '/';
            // Create the directory if it doesn't exist
            if (! File::isDirectory($pathlamp)) {
                File::makeDirectory($pathlamp, 0777, true, true);
            }

            $users_db = Users::where('id', $users_id)->first();

            $fileOutletName = 'outlet_noo' . time() . '.jpg';

            // $path = $files_outlet->move(public_path($dir), $fileOutletName);
            // $dbpathlampOutlet = '/'.$dir.'/';          

            $roles = new Customer();
            $roles->code = generateCodeCustomer();

            if (isset($files_outlet)) {
                $fileOutletName = 'outlet_noo' . time() . '.jpg';

                $path = $files_outlet->move(public_path($dir), $fileOutletName);
                $dbpathlampOutlet = '/' . $dir . '/';
                $roles->photo_path = $dbpathlampOutlet . $fileOutletName;
            }

            if ($request->hasFile('files_ktp')) {
                $files_ktp = $request->file('files_ktp');
                $fileOutletName = 'files_ktp' . time() . '.jpg';

                $path = $files_ktp->move(public_path($dir), $fileOutletName);
                $dbpathlampOutlet = '/' . $dir . '/';
                $roles->foto_ktp_path = $dbpathlampOutlet . $fileOutletName;
            }

            if ($request->hasFile('files_npwp')) {
                $files_npwp = $request->file('files_npwp');
                $fileOutletName = 'files_npwp' . time() . '.jpg';

                $path = $files_npwp->move(public_path($dir), $fileOutletName);
                $dbpathlampOutlet = '/' . $dir . '/';
                $roles->foto_npwp_path = $dbpathlampOutlet . $fileOutletName;
            }

            $roles->pic = $data['pic'];
            $roles->no_ktp = $data['no_ktp'];
            $roles->nama_customer = $data['nama_customer'];
            $roles->phone = $data['phone'];
            $roles->email = $data['email'];
            $roles->address = $data['address'];
            $roles->kota = $data['kota'];
            $roles->provinsi = $data['provinsi'];
            if (isset($data['kecamatan'])) {
                $roles->kecamatan = $data['kecamatan'];
                $roles->kelurahan = $data['kelurahan'];
            }
            $roles->npwp = $data['npwp'];
            $roles->customer_category = 3; //noo
            $roles->latitude = $data['latitude'];
            $roles->longitude = $data['longitude'];
            $roles->platform = 'mobile';
            $roles->payment_terms = 3;
            $roles->users = $users_id;
            $roles->channel_outlet = 'RETAIL UMUM';
            $roles->sub_channel_outlet = 'RT-RETAIL UMUM';
            $roles->company_id = $users_db->company_id;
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
            $menu = Customer::find($data['id']);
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
                'r.name as city_name',
                'k.name as kecamatan_name',
                'kl.name as kelurahan_name',
                'rp.name as provinsi_name',
                'p.nama_pasar as pasar_name',
                'u.name as created_by_name',
            ])
            ->leftJoin('region as r', 'r.id', '=', 'm.kota')
            ->leftJoin('region as k', 'k.id', '=', 'm.kecamatan')
            ->leftJoin('region as kl', 'kl.id', '=', 'm.kelurahan')
            ->leftJoin('region as rp', 'rp.id', '=', 'm.provinsi')
            ->leftJoin('pasar as p', function ($q) {
                $q->on('p.id', '=', 'm.pasar')->whereNull('p.deleted');
            })
            ->leftJoin('users as u', 'u.id', '=', 'm.users')
            ->where('m.id', $id);
        $data = $datadb->first();
        $query = DB::getQueryLog();
        return response()->json($data);
    }

    public function delete(Request $request)
    {
        $data = $request->all();
        return view('web.customer.modal.confirmdelete', $data);
    }

    public function getCity(Request $request)
    {
        $data = $request->all();
        $datadb = Region::where('type', 'KOTA')
            ->where('parent', $data['province'])
            ->whereNull('deleted')->get()->toArray();

        $result['is_valid'] = true;
        $result['data'] = $datadb;
        return response()->json($result);
    }

    public function getKecamatan(Request $request)
    {
        $data = $request->all();
        $datadb = Region::where('type', 'KECAMATAN')
            ->where('parent', $data['kota'])
            ->whereNull('deleted')->get()->toArray();

        $result['is_valid'] = true;
        $result['data'] = $datadb;
        return response()->json($result);
    }

    public function getKelurahan(Request $request)
    {
        $data = $request->all();
        $datadb = Region::where('type', 'KELURAHAN')
            ->where('parent', $data['kecamatan'])
            ->whereNull('deleted')->get()->toArray();

        $result['is_valid'] = true;
        $result['data'] = $datadb;
        return response()->json($result);
    }

    public function getProvinsi(Request $request)
    {
        $data = $request->all();
        $datadb = Region::where('type', 'PROVINSI')
            ->whereNull('deleted')->get()->toArray();

        $result['is_valid'] = true;
        $result['data'] = $datadb;
        return response()->json($result);
    }

    public function getListPriceList()
    {
        $datadb = DB::table('price_list as pl')->whereNull('deleted')->get();
        return $datadb;
    }

    public function addItemPrice(Request $request)
    {
        $data = $request->all();
        $product_uoms = ProductUom::where('product', $data['id'])
            ->select(['u.name as unit_dasar_name', 'ut.name as unit_tujuan_name', 'product_uom.*'])
            ->join('unit as u', 'u.id', 'product_uom.unit_dasar')
            ->join('unit as ut', 'ut.id', 'product_uom.unit_tujuan')
            ->get();

        $data_satuan = [];
        foreach ($product_uoms as $key => $value) {
            $data_satuan[] = $value->unit_dasar . ' // ' . $value->unit_dasar_name;
            $data_satuan[] = $value->unit_tujuan . ' // ' . $value->unit_tujuan_name;
        }
        $data_satuan = collect($data_satuan)->unique()->values()->all();
        $result_satuan = [];
        foreach ($data_satuan as $key => $value) {
            list($id, $name) = explode('//', $value);
            $result_satuan[] = [
                'id' => trim($id),
                'name' => trim($name)
            ];
        }
        $data['data_satuan'] = $result_satuan;
        $data['tipe_price'] = $this->getListPriceList();
        return view('web.customer.product-item-price', $data);
    }

    public function showDataProduct(Request $request)
    {
        $data = $request->all();
        return view('web.product.modal.dataproductchooce', $data);
    }

    public function getDataProduct()
    {
        DB::enableQueryLog();
        $data['data'] = [];
        $data['recordsTotal'] = 0;
        $data['recordsFiltered'] = 0;
        $datadb = DB::table('product as m')
            ->select([
                'm.*',
                'pt.type',
                'u.name as unit_name',
                'uo.name as unit_tujuan_name',
                'uo.id as unit_tujuan_id',
                'pu.id as id_uom',
                'puc.cost as product_cost',
                'puc.date_start as product_cost_date_start',
            ])
            ->join('product_type as pt', 'pt.id', 'm.product_type')
            ->join('product_uom as pu', 'pu.product', 'm.id')
            ->join('unit as uo', 'uo.id', 'pu.unit_tujuan')
            ->join('unit as u', 'u.id', 'm.unit')
            ->leftJoin('product_uom_cost  as puc', function ($q) {
                return $q->on('puc.product_uom', 'pu.id')
                    ->where('puc.is_active', '1');
            })
            ->whereNull('m.deleted')
            ->orderBy('m.id', 'desc');
        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();
            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('m.name', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.remarks', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.model_number', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('pt.type', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('uo.name', 'LIKE', '%' . $keyword . '%');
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

    public function validateCustomer(Request $request)
    {
        $data = json_decode($request->input('data'), true);
        $users_id = $data['user_id'];

        $result['is_valid'] = false;
        $result['message'] = '';
        DB::beginTransaction();
        try {

            $dir = 'berkas/document/customer_validation/';
            $dir .= date('Y') . '/' . date('m');
            $pathlamp = public_path() . '/' . $dir . '/';
            // Create the directory if it doesn't exist
            if (!File::isDirectory($pathlamp)) {
                File::makeDirectory($pathlamp, 0777, true, true);
            }

            $dbpathlampNpwp = null;
            $fileNpWpName = null;

            if ($request->hasFile('files_npwp')) {
                $files_npwp = $request->file('files_npwp');

                $fileNpWpName = 'files_npwp_' . time() . '.' . $files_npwp->getClientOriginalExtension();
                $files_npwp->move(public_path($dir), $fileNpWpName);

                $dbpathlampNpwp = '/' . $dir . '/';
            }

            $dbpathlampKtp = null;
            $fileKtpName = null;

            if ($request->hasFile('files_ktp')) {
                $files_ktp = $request->file('files_ktp');

                $fileKtpName = 'files_ktp_' . time() . '.' . $files_ktp->getClientOriginalExtension();
                $files_ktp->move(public_path($dir), $fileKtpName);

                $dbpathlampKtp = '/' . $dir . '/';
            }

            $detail = Customer::find($data['id']);

            if ($detail->payment_terms != '3') {
                if (empty($fileKtpName) && $data['no_ktp']) {
                    $result['is_valid'] = false;
                    $result['message'] = 'Silahkan Upload Foto KTP';
                    return $result;
                }

                if (empty($fileNpWpName) && $data['npwp']) {
                    $result['is_valid'] = false;
                    $result['message'] = 'Silahkan Upload Foto NPWP';
                    return $result;
                }
            }

            $detail->npwp = $data['npwp'] ?? $detail->npwp;
            $detail->no_ktp = $data['no_ktp'] ?? $detail->no_ktp;
            $detail->validate_time = date('Y-m-d H:i:s');
            $detail->validate_by = $users_id;
            // $detail->foto_path = $dbpathlampOutlet . $fileOutletName;
            $detail->foto_ktp_path = $fileKtpName ? $dbpathlampKtp . $fileKtpName : $detail->foto_ktp_path;
            $detail->foto_npwp_path = $fileNpWpName ? $dbpathlampNpwp . $fileNpWpName : $detail->foto_npwp_path;
            $detail->save();
            DB::commit();
            $result['message'] = 'Success';
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            //throw $th;
            DB::rollBack();
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function validateOutletStatus(Request $request)
    {
        $customerId = $request->input('customer_id');
        $statusOutlet = $request->input('status_outlet'); // 'SUDAH_RO' | 'TOKO_DOBEL'
        $usersId = $request->input('user_id'); // sesuaikan kalau cara ambil user id-nya beda, misal dari $request->input('user_id')

        $result['is_valid'] = false;
        $result['message'] = '';

        $categoryMap = [
            'SUDAH_RO'   => 4,
            'TOKO_DOBEL' => 5,
        ];

        if (!array_key_exists($statusOutlet, $categoryMap)) {
            $result['message'] = 'Status outlet tidak valid.';
            return response()->json($result);
        }

        DB::beginTransaction();
        try {
            $detail = Customer::find($customerId);

            if (!$detail) {
                $result['message'] = 'Customer tidak ditemukan.';
                DB::rollBack();
                return response()->json($result);
            }

            $detail->customer_category = $categoryMap[$statusOutlet];
            $detail->validate_time = date('Y-m-d H:i:s');
            $detail->validate_by = $usersId;
            $detail->save();

            DB::commit();
            $result['message'] = 'Success';
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = $th->getMessage();
        }

        return response()->json($result);
    }

    public function downloadSample()
    {
        $companyId = session('id_company');

        $category = DB::table('customer_category')->whereNull('deleted')
            ->when($companyId !== null && $companyId !== '', fn ($q) => $q->where('company_id', $companyId))
            ->orderBy('id')->first();

        $term = DB::table('term_of_payment')->whereNull('deleted')
            ->when($companyId !== null && $companyId !== '', fn ($q) => $q->where('company_id', $companyId))
            ->orderBy('id')->first();

        $priceList = DB::table('price_list')->whereNull('deleted')
            ->when($companyId !== null && $companyId !== '', fn ($q) => $q->where('company_id', $companyId))
            ->orderBy('id')->first();

        $pasar = DB::table('pasar')->whereNull('deleted')->orderBy('id')->first();

        $provinsi = Region::where('type', 'PROVINSI')->whereNull('deleted')->orderBy('id')->first();
        $kota = $provinsi
            ? Region::where('type', 'KOTA')->where('parent', $provinsi->id)->whereNull('deleted')->orderBy('id')->first()
            : null;
        $kecamatan = $kota
            ? Region::where('type', 'KECAMATAN')->where('parent', $kota->id)->whereNull('deleted')->orderBy('id')->first()
            : null;
        $kelurahan = $kecamatan
            ? Region::where('type', 'KELURAHAN')->where('parent', $kecamatan->id)->whereNull('deleted')->orderBy('id')->first()
            : null;

        $headers = [
            'code',
            'nama_customer',
            'pic',
            'phone',
            'office_contact',
            'email',
            'address',
            'provinsi',
            'kota',
            'kecamatan',
            'kelurahan',
            'pasar',
            'customer_category',
            'payment_terms',
            'price_list',
            'credit_limit',
            'min_invoice',
            'max_print_invoice',
            'max_retur',
            'currency',
            'no_ktp',
            'npwp',
            'latitude',
            'longitude',
            'reference_number',
            'channel_outlet',
            'sub_channel_outlet',
        ];

        $example = [
            '',
            'CONTOH CUSTOMER',
            'BUDI',
            '081234567890',
            '0274123456',
            'contoh@email.com',
            'JL. CONTOH NO. 1',
            $provinsi->name ?? '',
            $kota->name ?? '',
            $kecamatan->name ?? '',
            $kelurahan->name ?? '',
            $pasar->nama_pasar ?? '',
            $category->category ?? '',
            $term->code ?? '',
            $priceList->name ?? '',
            '0',
            '1',
            '1',
            '0',
            'IDR',
            '',
            '',
            '',
            '',
            '',
            'RETAIL UMUM',
            'RT-RETAIL UMUM',
        ];

        return response()->streamDownload(function () use ($headers, $example) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            fputcsv($out, $example);
            fclose($out);
        }, 'Sample_Import_Customer.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function submitImport(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => [
                'required',
                'file',
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, ['csv', 'xlsx', 'xls'])) {
                        $fail('File harus berformat CSV, XLSX, atau XLS.');
                    }
                },
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'is_valid' => false,
                'message' => 'File tidak valid',
                'errors' => $validator->errors(),
            ], 422);
        }

        $import = new CustomerImport;
        Excel::import($import, $request->file('file'));

        $rows = collect($import->rows ?? [])
            ->map(fn ($row) => $row->toArray())
            ->filter(fn ($row) => collect($row)->filter(fn ($value) => trim((string) $value) !== '')->isNotEmpty())
            ->values()
            ->all();

        $result = ['is_valid' => false, 'message' => 'Error', 'total' => count($rows)];

        if (empty($rows)) {
            $result['message'] = 'Data import kosong';

            return response()->json($result);
        }

        $companyId = session('id_company');
        $userId = session('user_id');
        $imported = 0;
        $failed = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $index => $row) {
                $line = $index + 2;
                try {
                    $namaCustomer = trim((string) ($row['nama_customer'] ?? ''));
                    if ($namaCustomer === '') {
                        throw new \Exception('nama_customer wajib diisi');
                    }

                    $kategoriValue = trim((string) ($row['customer_category'] ?? ''));
                    $customerCategory = $this->resolveCategoryId($kategoriValue, $companyId);
                    if ($customerCategory === null) {
                        throw new \Exception('Kategori customer tidak ditemukan: '.$kategoriValue);
                    }

                    $termValue = trim((string) ($row['payment_terms'] ?? ''));
                    $paymentTerms = null;
                    if ($termValue !== '') {
                        $paymentTerms = $this->resolveTermId($termValue, $companyId);
                        if ($paymentTerms === null) {
                            throw new \Exception('Payment term tidak ditemukan: '.$termValue);
                        }
                    }

                    $priceListValue = trim((string) ($row['price_list'] ?? ''));
                    $priceList = null;
                    if ($priceListValue !== '') {
                        $priceList = $this->resolvePriceListId($priceListValue, $companyId);
                        if ($priceList === null) {
                            throw new \Exception('Price list tidak ditemukan: '.$priceListValue);
                        }
                    }

                    $provinsiId = $this->resolveRegionId($row['provinsi'] ?? '', 'PROVINSI');
                    $kotaId = $this->resolveRegionId($row['kota'] ?? '', 'KOTA', $provinsiId);
                    $kecamatanId = $this->resolveRegionId($row['kecamatan'] ?? '', 'KECAMATAN', $kotaId);
                    $kelurahanId = $this->resolveRegionId($row['kelurahan'] ?? '', 'KELURAHAN', $kecamatanId);

                    $this->assertResolved($row['provinsi'] ?? '', $provinsiId, 'Provinsi');
                    $this->assertResolved($row['kota'] ?? '', $kotaId, 'Kota');
                    $this->assertResolved($row['kecamatan'] ?? '', $kecamatanId, 'Kecamatan');
                    $this->assertResolved($row['kelurahan'] ?? '', $kelurahanId, 'Kelurahan');

                    $pasarValue = trim((string) ($row['pasar'] ?? ''));
                    $pasarId = null;
                    if ($pasarValue !== '') {
                        $pasarId = $this->resolvePasarId($pasarValue, $companyId);
                        if ($pasarId === null) {
                            throw new \Exception('Pasar tidak ditemukan: '.$pasarValue);
                        }
                    }

                    $code = trim((string) ($row['code'] ?? ''));
                    if ($code === '') {
                        $code = generateCodeCustomer();
                    } else {
                        $exists = Customer::when($companyId !== null && $companyId !== '', fn ($q) => $q->where('company_id', $companyId))
                            ->where('code', $code)
                            ->whereNull('deleted')
                            ->exists();
                        if ($exists) {
                            throw new \Exception('Code customer sudah digunakan: '.$code);
                        }
                    }

                    $customer = new Customer;
                    $customer->code = $code;
                    $customer->nama_customer = $namaCustomer;
                    $customer->pic = trim((string) ($row['pic'] ?? '')) ?: '-';
                    $customer->phone = trim((string) ($row['phone'] ?? ''));
                    $customer->office_contact = trim((string) ($row['office_contact'] ?? ''));
                    $customer->email = trim((string) ($row['email'] ?? ''));
                    $customer->address = trim((string) ($row['address'] ?? ''));
                    $customer->provinsi = $provinsiId;
                    $customer->kota = $kotaId;
                    $customer->kecamatan = $kecamatanId;
                    $customer->kelurahan = $kelurahanId;
                    $customer->pasar = $pasarId;
                    $customer->customer_category = $customerCategory;
                    $customer->payment_terms = $paymentTerms;
                    $customer->price_list = $priceList;
                    $customer->credit_limit = $this->toNumber($row['credit_limit'] ?? null);
                    $customer->min_invoice = $this->toNumber($row['min_invoice'] ?? null) ?? 1;
                    $customer->max_print_invoice = $this->toNumber($row['max_print_invoice'] ?? null) ?? 1;
                    $customer->max_retur = $this->toNumber($row['max_retur'] ?? null) ?? 0;
                    $customer->currency = trim((string) ($row['currency'] ?? '')) ?: 'IDR';
                    $customer->no_ktp = trim((string) ($row['no_ktp'] ?? ''));
                    $customer->npwp = trim((string) ($row['npwp'] ?? ''));
                    $customer->latitude = trim((string) ($row['latitude'] ?? ''));
                    $customer->longitude = trim((string) ($row['longitude'] ?? ''));
                    $customer->reference_number = trim((string) ($row['reference_number'] ?? '')) ?: 'IMPORT'.date('Ymd');
                    $customer->channel_outlet = $this->resolveDictionaryValue($row['channel_outlet'] ?? '', 'CHANNEL_OUTLET');
                    $customer->sub_channel_outlet = $this->resolveDictionaryValue($row['sub_channel_outlet'] ?? '', 'SUB_CHANNEL_OUTLET');
                    $customer->branch = 'YOGYAKARTA';
                    $customer->users = $userId;
                    setCompanyId($customer, $companyId);
                    $customer->save();

                    $imported++;
                } catch (\Throwable $th) {
                    $failed++;
                    $errors[] = 'Baris '.$line.': '.$th->getMessage();
                }
            }

            if ($failed > 0) {
                DB::rollBack();
                $result['message'] = 'Import gagal. '.$errors[0];
                $result['errors'] = $errors;
                $result['imported'] = 0;
                $result['failed'] = $failed;

                return response()->json($result);
            }

            DB::commit();
            $result['is_valid'] = true;
            $result['message'] = 'Success '.$imported.' Imported dan Failed Imported 0';
            $result['imported'] = $imported;
            $result['failed'] = 0;
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = 'Error '.$th->getMessage();
        }

        return response()->json($result);
    }

    private function resolveCategoryId($value, $companyId)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $query = DB::table('customer_category')->whereNull('deleted')
            ->when($companyId !== null && $companyId !== '', fn ($q) => $q->where('company_id', $companyId));

        $data = (clone $query)->where(function ($q) use ($value) {
            if (is_numeric($value)) {
                $q->where('id', $value);
            } else {
                $q->whereRaw('LOWER(category) = ?', [strtolower($value)]);
            }
        })->first();

        if (! $data) {
            $data = $query->where('category', 'LIKE', '%'.$value.'%')->first();
        }

        return $data->id ?? null;
    }

    private function resolveTermId($value, $companyId)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $query = DB::table('term_of_payment')->whereNull('deleted')
            ->when($companyId !== null && $companyId !== '', fn ($q) => $q->where('company_id', $companyId));

        $data = (clone $query)->where(function ($q) use ($value) {
            if (is_numeric($value)) {
                $q->where('id', $value);
            } else {
                $q->whereRaw('LOWER(code) = ?', [strtolower($value)]);
            }
        })->first();

        if (! $data) {
            $data = $query->where('code', 'LIKE', '%'.$value.'%')->first();
        }

        return $data->id ?? null;
    }

    private function resolvePriceListId($value, $companyId)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $query = DB::table('price_list')->whereNull('deleted')
            ->when($companyId !== null && $companyId !== '', fn ($q) => $q->where('company_id', $companyId));

        $data = (clone $query)->where(function ($q) use ($value) {
            if (is_numeric($value)) {
                $q->where('id', $value);
            } else {
                $q->whereRaw('LOWER(name) = ?', [strtolower($value)]);
            }
        })->first();

        if (! $data) {
            $data = $query->where('name', 'LIKE', '%'.$value.'%')->first();
        }

        return $data->id ?? null;
    }

    private function resolvePasarId($value, $companyId)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $query = DB::table('pasar')->whereNull('deleted');

        $data = (clone $query)->where(function ($q) use ($value) {
            if (is_numeric($value)) {
                $q->where('id', $value);
            } else {
                $q->whereRaw('LOWER(nama_pasar) = ?', [strtolower($value)]);
            }
        })->first();

        if (! $data) {
            $data = $query->where('nama_pasar', 'LIKE', '%'.$value.'%')->first();
        }

        return $data->id ?? null;
    }

    private function resolveRegionId($value, $type, $parent = null)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $query = DB::table('region')->whereNull('deleted')->where('type', $type);
        if ($parent !== null && $parent !== '') {
            $query->where('parent', $parent);
        }

        $data = (clone $query)->where(function ($q) use ($value) {
            if (is_numeric($value)) {
                $q->where('id', $value)->orWhere('code', $value);
            } else {
                $q->whereRaw('LOWER(name) = ?', [strtolower($value)]);
            }
        })->first();

        if (! $data) {
            $data = $query->where('name', 'LIKE', '%'.$value.'%')->first();
        }

        return $data->id ?? null;
    }

    private function resolveDictionaryValue($value, $context)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $data = DB::table('dictionary')->whereNull('deleted')
            ->where('context', $context)
            ->where(function ($q) use ($value) {
                $q->where('term_id', $value)
                    ->orWhereRaw('LOWER(keterangan) = ?', [strtolower($value)]);
            })
            ->first();

        return $data->term_id ?? $value;
    }

    private function assertResolved($raw, $resolved, $label)
    {
        $raw = trim((string) $raw);
        if ($raw !== '' && $resolved === null) {
            throw new \Exception($label.' tidak ditemukan: '.$raw);
        }
    }

    private function toNumber($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        return (float) str_replace(['.', ','], '', $value);
    }
}
