<?php

namespace App\Http\Controllers\api\master;

use App\Http\Controllers\Controller;
use App\Models\Master\Karyawan;
use App\Models\Master\Product;
use App\Models\Master\KaryawanGroup;
use App\Models\Master\KaryawanHasProduct;
use App\Models\Master\ProductUom;
use App\Models\Master\ProductUomPrice;
use App\Models\Master\ProductUomPriceLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KaryawanController extends Controller
{
    public function getTableName()
    {
        return "karyawan";
    }

    public function getData()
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
                'u.nama_company',
                'd.keterangan as group_name'
            ])
            ->join('company as u', 'u.id', 'm.company')
            ->leftJoin('dictionary as d', 'd.term_id', 'm.group')
            ->whereNull('m.deleted');

        if (strtolower($akses) != 'superadmin') {
            $datadb->where('m.company_id', $company);
            $datadb->where('u.id', $company);
        }

        if (isset($_POST)) {
            $data['recordsTotal'] = $datadb->get()->count();
            if (isset($_POST['search']['value'])) {
                $keyword = $_POST['search']['value'];
                $datadb->where(function ($query) use ($keyword) {
                    $query->where('u.nama_company', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.nama_lengkap', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.nik', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.jabatan', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.contact', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.email', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.bank_complete_name', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('m.bank_number', 'LIKE', '%' . $keyword . '%');
                    $query->orWhere('d.keterangan', 'LIKE', '%' . $keyword . '%');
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
        // print_r($data);die;
        $result['is_valid'] = false;
        $company_id = session('id_company');
        DB::beginTransaction();
        try {
            //code...
            $roles = $data['id'] == '' ? new Karyawan() : Karyawan::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->find($data['id']);
            $roles->company = $data['company'];
            $roles->company_id = $data['id'] == '' ? $data['company'] : $roles->company_id;
            $roles->nik = $data['nik'];
            $roles->nama_lengkap = $data['nama'];
            $roles->jabatan = $data['jabatan'];
            $roles->contact = $data['contact'];
            $roles->email = $data['email'];
            $roles->bank_name = $data['bank_name'];
            $roles->bank_number = $data['bank_number'];
            $roles->bank_complete_name = $data['bank_complete_name'];
            $roles->max_retur = $data['max_retur'];
            $roles->latitude = $data['latitude'];
            $roles->longitude = $data['longitude'];
            // $roles->group = $data['group'];
            setCompanyId($roles, $company_id);
            $roles->save();
            $kryId = $roles->id;

            KaryawanGroup::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('karyawan', $roles->id)->delete();
            foreach ($data['items'] as $key => $value) {
                if ($value['remove'] == '0') {
                    $karyawanGroup = new KaryawanGroup();
                    $karyawanGroup->karyawan = $kryId;
                    $karyawanGroup->group = $value['group'];
                    $karyawanGroup->default = $value['default'];
                    setCompanyId($karyawanGroup, $company_id);
                    $karyawanGroup->save();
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

    public function confirmDelete(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;
        DB::beginTransaction();
        try {
            //code...
            $company_id = session('id_company');
            $menu = Karyawan::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->find($data['id']);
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

    public function saveProduct(Request $request)
    {
        $data = $request->all();
        $price = sanitizeDecimal(str_replace(',', '.', str_replace('.', '', trim(str_replace('Rp', '', $data['harga_satuan_besar'])))));

        $result['is_valid'] = false;
        $company_id = session('id_company');
        DB::beginTransaction();
        try {
            //code...
            $kry = KaryawanHasProduct::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('karyawan', $data['id'])->where('product', $data['product'])->first();
            $kryUpdate = empty($kry) ? new KaryawanHasProduct() : $kry;
            $kryUpdate->karyawan = $data['id'];
            $kryUpdate->product = $data['product'];
            $kryUpdate->price = $price;
            setCompanyId($kryUpdate, $company_id);
            $kryUpdate->save();
            $kryUpdateId = $kryUpdate->id;

            $product_uom = ProductUom::whereNull('deleted')
                ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                ->where('product', $data['product'])
                ->orderBy('level')
                ->get();
            $konversi_terbesar = $product_uom->max('nilai_konversi_terkecil'); // = 12

            foreach ($product_uom as $uom) {
                // Harga per satuan = price / konversi_terbesar * konversi_satuan_ini
                $harga_satuan = ($price / $konversi_terbesar) * $uom->nilai_konversi_terkecil;
                // Carton : (300.000 / 12) * 12 = 300.000 ✅
                // Pcs    : (300.000 / 12) * 1  = 25.000  ✅

                $uomPrice = ProductUomPrice::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))
                    ->where('product', $data['product'])
                    ->whereNull('deleted')
                    ->where('unit', $uom->unit_tujuan)
                    ->where('date_start', '<=', date('Y-m-d'))
                    ->where('channel', 'MOTORIS')
                    ->where('sub_channel', 'MOTORIS')
                    ->orderBy('date_start', 'desc')
                    ->first();

                if ($uomPrice) {
                    $uomPrice->price = $harga_satuan;
                    $uomPrice->save();
                } else {
                    $uomPrice = new ProductUomPrice();
                    $uomPrice->product = $data['product'];
                    $uomPrice->unit = $uom->unit_tujuan;
                    $uomPrice->channel = 'MOTORIS';
                    $uomPrice->sub_channel = 'MOTORIS';
                    $uomPrice->price_list = 2;
                    $uomPrice->price = $harga_satuan;
                    $uomPrice->date_start = date('Y-m-d');
                    $uomPrice->min_qty = 1;
                    $uomPrice->max_qty = 99999;
                    $uomPrice->type_transaction = 'qty';
                    $uomPrice->salesman = $data['id'];
                    $uomPrice->karyawan_has_product = $kryUpdateId;
                    setCompanyId($uomPrice, $company_id);
                    $uomPrice->save();
                }

                $uomPrice = new ProductUomPriceLog();
                $uomPrice->product = $data['product'];
                $uomPrice->unit = $uom->unit_tujuan;
                $uomPrice->channel = 'MOTORIS';
                $uomPrice->sub_channel = 'MOTORIS';
                $uomPrice->price_list = 2;
                $uomPrice->price = $harga_satuan;
                $uomPrice->date_start = date('Y-m-d');
                $uomPrice->min_qty = 1;
                $uomPrice->max_qty = 99999;
                $uomPrice->type_transaction = 'qty';
                $uomPrice->created_by = session('user_id');
                setCompanyId($uomPrice, $company_id);
                $uomPrice->save();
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

    private function getProductPriceQuery()
    {
        return DB::table('product as p')->whereNull('p.deleted')
            ->select([
                'p.id',
                'p.code',
                'p.name',
                'p.sku_name',
                'p.vendor',
                'p.principal',
                'v.nama_vendor',
                'prin.nama_vendor as nama_principal',
                'pup.price as harga_satuan_besar',
            ])
            ->leftJoin('vendor as v', 'v.id', 'p.vendor')
            ->leftJoin('vendor as prin', 'prin.id', 'p.principal')
            ->leftJoin('product_uom as pu', function ($join) {
                $join->on('pu.product', '=', 'p.id')
                    ->where('pu.state', '=', 'large')
                    ->whereNull('pu.deleted');
            })
            ->leftJoin('product_uom_price as pup', function ($join) {
                $join->on('pup.product', '=', 'p.id')
                    ->on('pup.unit', '=', 'pu.unit_tujuan')
                    ->where('pup.price_list', '=', 2)
                    ->whereNull('pup.deleted');
            });
    }

    public function getProductsByVendorPrincipal(Request $request)
    {
        $data = $request->all();
        $type = ($data['type'] ?? 'vendor') === 'principal' ? 'principal' : 'vendor';
        $vendorId = $data['vendor_id'] ?? '';
        $company_id = session('id_company');

        if ($vendorId === '' || $vendorId === null) {
            return response()->json(['data' => []]);
        }

        $products = $this->getProductPriceQuery()
            ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('p.company_id', $company_id))
            ->when(
                $type === 'principal',
                fn($q) => $q->where('p.principal', $vendorId),
                fn($q) => $q->where('p.vendor', $vendorId)
            )
            ->orderBy('p.name')
            ->get();

        $unique = [];
        foreach ($products as $product) {
            if (!isset($unique[$product->id])) {
                $unique[$product->id] = $product;
            }
        }

        return response()->json(['data' => array_values($unique)]);
    }

    public function saveProductsBulk(Request $request)
    {
        $data = $request->all();
        $productIds = $data['products'] ?? [];
        if (!is_array($productIds)) {
            $productIds = [$productIds];
        }
        $productIds = array_values(array_unique(array_filter($productIds, fn($id) => $id !== '' && $id !== null)));

        $result['is_valid'] = false;
        $company_id = session('id_company');

        if (empty($productIds)) {
            $result['message'] = 'Pilih minimal satu product.';
            return response()->json($result);
        }

        DB::beginTransaction();
        try {
            $products = $this->getProductPriceQuery()
                ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('p.company_id', $company_id))
                ->whereIn('p.id', $productIds)
                ->get();

            $prices = [];
            foreach ($products as $product) {
                if (!array_key_exists($product->id, $prices)) {
                    $prices[$product->id] = $product->harga_satuan_besar;
                }
            }

            foreach ($productIds as $productId) {
                if (!array_key_exists($productId, $prices)) {
                    throw new \Exception('Product tidak ditemukan: ' . $productId);
                }

                $harga = 'Rp ' . number_format((float) ($prices[$productId] ?? 0), 0, ',', '.');
                $subRequest = Request::create('/api/master/karyawan/saveProduct', 'POST', [
                    'id' => $data['id'] ?? '',
                    'product' => $productId,
                    'harga_satuan_besar' => $harga,
                ]);
                $resp = $this->saveProduct($subRequest);
                $respData = $resp->getData(true);
                if (empty($respData['is_valid'])) {
                    throw new \Exception($respData['message'] ?? 'Gagal menyimpan product');
                }
            }

            DB::commit();
            $result['is_valid'] = true;
        } catch (\Throwable $th) {
            $result['message'] = $th->getMessage();
            DB::rollBack();
        }
        return response()->json($result);
    }

    public function deleteProduct(Request $request)
    {
        $data = $request->all();
        $result['is_valid'] = false;
        DB::beginTransaction();
        try {
            //code...
            $company_id = session('id_company');
            KaryawanHasProduct::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('id', $data['id'])->delete();

            ProductUomPrice::when($company_id !== null && $company_id !== '', fn($q) => $q->where('company_id', $company_id))->where('karyawan_has_product', $data['id'])->delete();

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
        $company_id = session('id_company');
        $datadb = DB::table($this->getTableName() . ' as m')
            ->select([
                'm.*',
            ])
            ->when($company_id !== null && $company_id !== '', fn($q) => $q->where('m.company_id', $company_id))
            ->where('m.id', $id);
        $data = $datadb->first();
        $query = DB::getQueryLog();
        return response()->json($data);
    }

    public function delete(Request $request)
    {
        $data = $request->all();
        return view('web.karyawan.modal.confirmdelete', $data);
    }
}
