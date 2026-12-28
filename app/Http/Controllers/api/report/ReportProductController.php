<?php

namespace App\Http\Controllers\api\report;

use App\Http\Controllers\Controller;
use App\Http\Controllers\api\master\ProductController as MasterProductController;
use Illuminate\Support\Facades\DB;

class ReportProductController extends Controller
{
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
    }

    private function getPartnershipProductIds()
    {
        if (strtolower((string) session('akses')) !== 'partnership') {
            return null;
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
        $master = new MasterProductController();
        $json = $master->getData($this->getPartnershipProductIds());
        $data = json_decode($json, true);

        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as &$row) {
                $productId = $row['id'] ?? null;
                $price = null;
                if ($productId) {
                    $price = DB::table('product_uom_price')
                        ->where('product', $productId)
                        ->whereNull('deleted')
                        ->orderBy('id')
                        ->value('price');
                }
                $row['harga_jual'] = $price;
            }
            unset($row);
        }

        return json_encode($data);
    }
}
