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

    public function getData()
    {
        $master = new MasterProductController();
        $json = $master->getData();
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
