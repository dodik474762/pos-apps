<?php

namespace App\Http\Controllers\api\report;

use App\Http\Controllers\Controller;
use App\Models\Transaction\StockClosing;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockCardClosingController extends Controller
{
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
    }

    public function getData()
    {
        $data = [
            'data' => [],
            'recordsTotal' => 0,
            'recordsFiltered' => 0,
        ];

        $dateEnd = $_POST['tanggal'] ?? date('Y-m-d');
        $companyId = session('id_company');
        $principal = $_POST['principal'] ?? '';
        $itemCode = $_POST['item_code'] ?? '';
        $keyword = $_POST['search']['value'] ?? '';
        $whCode = (string) ($_POST['wh_code'] ?? '1');

        $previousClosing = $this->previousClosingDate($companyId, $dateEnd);
        $minDateStart = $previousClosing ? Carbon::parse($previousClosing)->addDay()->format('Y-m-d') : Carbon::parse($dateEnd)->startOfMonth()->format('Y-m-d');
        $dateStart = $_POST['date_start'] ?? '';
        $source = $_POST['source'] ?? '';

        // History Transaksi tidak terikat tanggal closing, jadi tanggal awal tidak di-clamp
        // berdasarkan closing sebelumnya.
        if ($source === 'transaction') {
            if ($dateStart === '' || $dateStart > $dateEnd) {
                $dateStart = Carbon::parse($dateEnd)->startOfMonth()->format('Y-m-d');
            }
        } elseif ($dateStart === '' || $dateStart < $minDateStart || $dateStart > $dateEnd) {
            $dateStart = $minDateStart;
        }

        $isClosed = StockClosing::when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId))
            ->where('closing_date', $dateEnd)
            ->exists();

        // Sumber qty: stock_cards (sudah closing) atau transaksi (belum closing).
        // Saldo selalu dihitung dengan rumus yang sama di buildRunningRows().
        // History Transaksi (source=transaction) selalu memakai transaksi, tidak melihat closedRows.
        if ($source === 'transaction') {
            $rows = $this->transactionRows($dateStart, $dateEnd, $companyId, $principal, $whCode);
        } elseif ($isClosed) {
            $rows = $this->closedRows($dateStart, $dateEnd, $companyId, $principal, $whCode);
        } else {
            $rows = $this->transactionRows($dateStart, $dateEnd, $companyId, $principal, $whCode);
        }

        $openingBalances = $this->openingBalances($dateStart, $companyId, $whCode);

        // Produk yang punya saldo tapi tidak bergerak tetap tampil (saldo akhir = saldo awal)
        $movingCodes = collect($rows)->pluck('item_code')->unique()->all();
        $rows = collect($rows)
            ->merge($this->idleRows($openingBalances, $movingCodes, $dateEnd, $companyId, $principal))
            ->all();

        $rows = $this->buildRunningRows($rows, $openingBalances);

        $data['recordsTotal'] = count($rows);

        if ($keyword !== '') {
            $rows = array_values(array_filter($rows, function ($row) use ($keyword) {
                $haystack = strtolower(
                    $row['item_code'] . ' ' . $row['product_name'] . ' ' . $row['principal_code'] . ' ' . $row['principal_name']
                );

                return str_contains($haystack, strtolower($keyword));
            }));
        }

        if ($itemCode !== '') {
            $rows = array_values(array_filter($rows, fn($row) => $row['item_code'] === $itemCode));
        }

        $rows = $this->sortRows($rows);
        $data['recordsFiltered'] = count($rows);

        if (isset($_POST['start'], $_POST['length']) && (int) $_POST['length'] !== -1) {
            $rows = array_slice($rows, (int) $_POST['start'], (int) $_POST['length']);
        }

        $data['data'] = $rows;
        $data['draw'] = (int) ($_POST['draw'] ?? 1);
        $data['is_closed'] = $isClosed;
        $data['date_start'] = $dateStart;
        $data['date_end'] = $dateEnd;

        return response()->json($data);
    }

    public function closing(Request $request)
    {
        $result = [
            'is_valid' => false,
            'message' => 'Gagal Melakukan Stock Card Closing.',
        ];

        $params = $request->all();
        $companyId = session('id_company') ?? 1;
        $closingDate = !empty($params['tanggal']) ? Carbon::parse($params['tanggal'])->format('Y-m-d') : date('Y-m-d');

        DB::beginTransaction();
        try {
            $existing = StockClosing::when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId))
                ->where('closing_date', $closingDate)
                ->first();

            if (!empty($existing)) {
                DB::rollBack();
                $result['message'] = 'Tanggal ' . date('d F Y', strtotime($closingDate)) . ' sudah di-closing.';
                return response()->json($result);
            }

            $dateStart = $params['date_start'] ?? null;
            if (!empty($dateStart) && $closingDate < $dateStart) {
                DB::rollBack();
                $result['message'] = 'Tanggal closing tidak boleh sebelum tanggal awal (' . date('d F Y', strtotime($dateStart)) . ').';
                return response()->json($result);
            }

            $latestClosing = StockClosing::when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId))
                ->orderBy('closing_date', 'desc')
                ->first();

            if (!empty($latestClosing) && $closingDate <= Carbon::parse($latestClosing->closing_date)->format('Y-m-d')) {
                DB::rollBack();
                $result['message'] = 'Tanggal closing harus setelah tanggal closing terakhir (' . date('d F Y', strtotime($latestClosing->closing_date)) . ').';
                return response()->json($result);
            }

            $lastClosing = $this->previousClosingDate($companyId, $closingDate);
            if (!empty($lastClosing)) {
                $expected = Carbon::parse($lastClosing)->addDay()->format('Y-m-d');
                if ($expected !== $closingDate) {
                    DB::rollBack();
                    $result['is_warning'] = true;
                    $result['message'] = 'Tanggal closing ' . date('d F Y', strtotime($expected)) . ' belum di-closing. Silakan lakukan closing tanggal tersebut terlebih dahulu.';
                    return response()->json($result);
                }
            }

            // Snapshot ke stock_cards (FIFO) untuk periode: closing sebelumnya + 1 s/d tanggal closing.
            // Closing pertama (belum ada closing sebelumnya) menulis ulang seluruh riwayat.
            $snapshotFrom = !empty($lastClosing) ? Carbon::parse($lastClosing)->addDay()->format('Y-m-d') : null;
            $whCodes = !empty($params['wh_code']) ? [(string) $params['wh_code']] : $this->warehouseCodes($companyId);
            $snapshot = $this->snapshotStockCards($snapshotFrom, $closingDate, $companyId, $whCodes);

            $stockClosing = new StockClosing();
            $stockClosing->closing_date = $closingDate;
            $stockClosing->created_by = session('user_id');
            setCompanyId($stockClosing, $companyId);
            $stockClosing->save();

            $result['is_valid'] = true;
            $result['message'] = 'Berhasil Melakukan Stock Card Closing. Snapshot: ' . $snapshot['products'] . ' produk, ' . $snapshot['warehouses'] . ' gudang.';
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = 'Gagal Melakukan Stock Card Closing - ' . $th->getMessage() . ' LINE - ' . $th->getLine();
        }

        return response()->json($result);
    }

    public function recalculate(Request $request)
    {
        $result = [
            'is_valid' => false,
            'message' => 'Gagal Melakukan Recalculate Stock.',
        ];

        $params = $request->all();
        $companyId = session('id_company');
        $dateEnd = !empty($params['tanggal']) ? Carbon::parse($params['tanggal'])->format('Y-m-d') : date('Y-m-d');
        $dateStart = !empty($params['date_start']) ? Carbon::parse($params['date_start'])->format('Y-m-d') : Carbon::parse($dateEnd)->startOfMonth()->format('Y-m-d');
        $principal = $params['principal'] ?? '';
        $whCode = (string) ($params['wh_code'] ?? '1');

        if ($dateStart > $dateEnd) {
            $result['message'] = 'Tanggal awal tidak boleh setelah tanggal akhir.';

            return response()->json($result);
        }

        DB::beginTransaction();
        try {
            $rows = $this->transactionRows($dateStart, $dateEnd, $companyId, $principal, $whCode);
            $openingBalances = $this->openingBalances($dateStart, $companyId, $whCode);
            $movingCodes = collect($rows)->pluck('item_code')->unique()->all();
            $rows = collect($rows)
                ->merge($this->idleRows($openingBalances, $movingCodes, $dateEnd, $companyId, $principal))
                ->all();

            if (empty($rows)) {
                DB::rollBack();
                $result['message'] = 'Tidak ada transaksi pada periode ini.';

                return response()->json($result);
            }

            $rows = $this->buildRunningRows($rows, $openingBalances);
            $updated = $this->updateProductStockBalances($rows, $companyId, $whCode);

            $result['is_valid'] = true;
            $result['message'] = 'Berhasil Melakukan Recalculate Stock. ' . $updated . ' produk diperbarui.';
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            $result['message'] = 'Gagal Melakukan Recalculate Stock - ' . $th->getMessage() . ' LINE - ' . $th->getLine();
        }

        return response()->json($result);
    }

    private function updateProductStockBalances(array $rows, $companyId, string $whCode): int
    {
        $lastBalances = [];
        foreach ($rows as $row) {
            $lastBalances[(int) $row['product_id']] = $row['closing_balance'];
        }

        $updated = 0;
        foreach ($lastBalances as $productId => $qty) {
            $baseUnit = DB::table('product_uom')
                ->where('product', $productId)
                ->where('state', 'small')
                ->whereNull('deleted')
                ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId))
                ->value('unit_tujuan');

            if ($baseUnit === null) {
                $baseUnit = DB::table('product')->where('id', $productId)->value('unit');
            }

            if ($baseUnit === null) {
                continue;
            }

            $affected = DB::table('product_stock')
                ->where('product', $productId)
                ->where('warehouse', (int) $whCode)
                ->where('unit', $baseUnit)
                ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId))
                ->update(['qty' => $qty]);

            if ($affected > 0) {
                $updated++;
            }
        }

        return $updated;
    }

    private function previousClosingDate($companyId, string $dateEnd): ?string
    {
        $closing = StockClosing::when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId))
            ->where('closing_date', '<', $dateEnd)
            ->orderBy('closing_date', 'desc')
            ->first();

        return !empty($closing) ? Carbon::parse($closing->closing_date)->format('Y-m-d') : null;
    }

    private function whScope(string $column, string $whCode): \Closure
    {
        return function ($q) use ($column, $whCode) {
            $q->where($column, $whCode);
            if ($whCode === '1') {
                $q->orWhereNull($column);
            }
        };
    }

    private function transactionRows(string $dateStart, string $dateEnd, $companyId, $principal, string $whCode = '1')
    {
        $gr = $this->dailyQuery(
            DB::table('goods_receipt_detail as grd')
                ->join('goods_receipt_header as gr', function ($join) {
                    $join->on('gr.id', '=', 'grd.goods_receipt_header')->whereNull('gr.deleted');
                })
                ->join('product as p', 'p.id', '=', 'grd.product')
                ->leftJoin('vendor as v', 'v.id', '=', 'p.principal')
                ->leftJoin('vendor as vd', 'vd.id', '=', 'p.vendor')
                ->join('product_uom as pu', function ($join) {
                    $join->on('pu.product', '=', 'grd.product')
                        ->on('pu.unit_tujuan', '=', 'grd.unit')
                        ->whereNull('pu.deleted');
                })
                ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('grd.company_id', $companyId))
                ->when($principal !== '', fn($q) => $q->where('p.principal', $principal))
                ->where($this->whScope('gr.warehouse', $whCode))
                ->whereNull('grd.deleted')
                ->where('gr.status', '<>', 'cancelled')
                ->whereDate('gr.received_date', '>=', $dateStart)
                ->whereDate('gr.received_date', '<=', $dateEnd),
            'gr.received_date',
            ['gr_qty' => 'SUM(grd.qty_received * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1))']
        );

        $invoice = $this->invoiceRows($dateStart, $dateEnd, $companyId, $principal, $whCode);

        $deliveryOrder = $this->dailyQuery(
            DB::table('delivery_order_detail as dod')
                ->join('delivery_order_header as doh', function ($join) {
                    $join->on('doh.id', '=', 'dod.do_id')->whereNull('doh.deleted');
                })
                ->join('product as p', 'p.id', '=', 'dod.product_id')
                ->leftJoin('vendor as v', 'v.id', '=', 'p.principal')
                ->leftJoin('vendor as vd', 'vd.id', '=', 'p.vendor')
                ->join('product_uom as pu', function ($join) {
                    $join->on('pu.product', '=', 'dod.product_id')
                        ->on('pu.unit_tujuan', '=', 'dod.uom')
                        ->whereNull('pu.deleted');
                })
                ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('dod.company_id', $companyId))
                ->when($principal !== '', fn($q) => $q->where('p.principal', $principal))
                ->where($this->whScope('doh.warehouse_id', $whCode))
                ->whereNull('dod.deleted')
                ->where('doh.status', '<>', 'CANCELED')
                ->whereDate('doh.do_date', '>=', $dateStart)
                ->whereDate('doh.do_date', '<=', $dateEnd),
            'doh.do_date',
            ['do_qty' => 'SUM(dod.qty * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1))']
        );

        $doCancel = $this->canceledDoRows($dateStart, $dateEnd, $companyId, $principal, $whCode);

        $salesReturn = $this->dailyQuery(
            DB::table('sales_return_detail as srd')
                ->join('sales_return as sr', function ($join) {
                    $join->on('sr.id', '=', 'srd.return_id')->whereNull('sr.deleted');
                })
                ->join('product as p', 'p.id', '=', 'srd.product_id')
                ->leftJoin('vendor as v', 'v.id', '=', 'p.principal')
                ->leftJoin('vendor as vd', 'vd.id', '=', 'p.vendor')
                ->leftJoin('sales_invoice_detail as sid', function ($join) {
                    $join->on('sid.id', '=', 'srd.invoice_detail_id')->whereNull('sid.deleted');
                })
                ->leftJoin('sales_invoice_header as sih', function ($join) {
                    $join->on('sih.id', '=', 'sid.invoice_id')->whereNull('sih.deleted');
                })
                ->leftJoin('sales_order_details as sod', function ($join) {
                    $join->on('sod.id', '=', 'sid.so_detail_id')->whereNull('sod.deleted');
                })
                ->leftJoin('product_uom as pu', function ($join) {
                    $join->on('pu.product', '=', 'srd.product_id')
                        ->on('pu.unit_tujuan', '=', 'sod.unit')
                        ->whereNull('pu.deleted');
                })
                ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('srd.company_id', $companyId))
                ->when($principal !== '', fn($q) => $q->where('p.principal', $principal))
                ->where($this->whScope('sih.warehouse_id', $whCode))
                ->whereNull('srd.deleted')
                ->where('sr.status', '<>', 'CANCELLED')
                ->whereDate('sr.return_date', '>=', $dateStart)
                ->whereDate('sr.return_date', '<=', $dateEnd),
            'sr.return_date',
            ['return_qty' => 'SUM(srd.qty_return * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1))']
        );

        $adjustment = $this->dailyQuery(
            DB::table('product_adjustment_stock_dtl as pad')
                ->join('product_adjustment_stock_header as pah', function ($join) {
                    $join->on('pah.id', '=', 'pad.header_id')->whereNull('pah.deleted');
                })
                ->join('product as p', 'p.id', '=', 'pad.product')
                ->leftJoin('vendor as v', 'v.id', '=', 'p.principal')
                ->leftJoin('vendor as vd', 'vd.id', '=', 'p.vendor')
                ->join('product_uom as pu', function ($join) {
                    $join->on('pu.product', '=', 'pad.product')
                        ->on('pu.unit_tujuan', '=', 'pad.unit')
                        ->whereNull('pu.deleted');
                })
                ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('pad.company_id', $companyId))
                ->when($principal !== '', fn($q) => $q->where('p.principal', $principal))
                ->where($this->whScope('pah.warehouse', $whCode))
                ->whereNull('pad.deleted')
                ->whereDate('pah.created_at', '>=', $dateStart)
                ->whereDate('pah.created_at', '<=', $dateEnd),
            'pah.created_at',
            // pakai pad.qty, sama dengan mapAdjustments()
            ['adjust_qty' => 'SUM(COALESCE(pad.qty, 0) * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1))', 'has_adjustment' => '1']
        );

        $union = $gr->unionAll($invoice)
            ->unionAll($deliveryOrder)
            ->unionAll($doCancel)
            ->unionAll($salesReturn)
            ->unionAll($adjustment);

        return DB::query()
            ->fromSub($union, 'm')
            ->select(
                'm.product_id',
                'm.item_code',
                'm.product_name',
                'm.vendor_code',
                'm.vendor_name',
                'm.principal_code',
                'm.principal_name',
                'm.trans_date',
                DB::raw('SUM(m.gr_qty) as gr_qty'),
                DB::raw('SUM(m.invoice_qty) as invoice_qty'),
                DB::raw('SUM(m.do_qty) as do_qty'),
                DB::raw('SUM(m.do_cancel_qty) as do_cancel_qty'),
                DB::raw('SUM(m.return_qty) as return_qty'),
                DB::raw('SUM(m.adjust_qty) as adjust_qty'),
                DB::raw('SUM(m.has_adjustment) as has_adjustment')
            )
            ->groupBy('m.product_id', 'm.item_code', 'm.product_name', 'm.vendor_code', 'm.vendor_name', 'm.principal_code', 'm.principal_name', 'm.trans_date')
            ->orderBy('m.item_code')
            ->orderBy('m.trans_date')
            ->get();
    }

    private function canceledDoRows(string $dateStart, string $dateEnd, $companyId, $principal, string $whCode = '1')
    {
        return $this->dailyQuery(
            DB::table('delivery_order_detail as dod')
                ->join('delivery_order_header as doh', function ($join) {
                    $join->on('doh.id', '=', 'dod.do_id')->whereNotNull('doh.deleted');
                })
                ->join('product as p', 'p.id', '=', 'dod.product_id')
                ->leftJoin('vendor as v', 'v.id', '=', 'p.principal')
                ->leftJoin('vendor as vd', 'vd.id', '=', 'p.vendor')
                ->join('product_uom as pu', function ($join) {
                    $join->on('pu.product', '=', 'dod.product_id')
                        ->on('pu.unit_tujuan', '=', 'dod.uom')
                        ->whereNull('pu.deleted');
                })
                ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('dod.company_id', $companyId))
                ->when($principal !== '', fn($q) => $q->where('p.principal', $principal))
                ->where($this->whScope('doh.warehouse_id', $whCode))
                ->whereDate('doh.deleted', '>=', $dateStart)
                ->whereDate('doh.deleted', '<=', $dateEnd),
            'doh.deleted',
            ['do_cancel_qty' => 'SUM(dod.qty * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1))']
        );
    }

    private function invoiceRows(string $dateStart, string $dateEnd, $companyId, $principal, string $whCode = '1')
    {
        return $this->dailyQuery(
            DB::table('sales_invoice_detail as sid')
                ->join('sales_invoice_header as sih', function ($join) {
                    $join->on('sih.id', '=', 'sid.invoice_id')->whereNull('sih.deleted');
                })
                ->join('product as p', 'p.id', '=', 'sid.product_id')
                ->leftJoin('vendor as v', 'v.id', '=', 'p.principal')
                ->leftJoin('vendor as vd', 'vd.id', '=', 'p.vendor')
                ->leftJoin('sales_order_details as sod', function ($join) {
                    $join->on('sod.id', '=', 'sid.so_detail_id')->whereNull('sod.deleted');
                })
                ->leftJoin('product_uom as pu', function ($join) {
                    $join->on('pu.product', '=', 'sid.product_id')
                        ->on('pu.unit_tujuan', '=', 'sod.unit')
                        ->whereNull('pu.deleted');
                })
                ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('sid.company_id', $companyId))
                ->when($principal !== '', fn($q) => $q->where('p.principal', $principal))
                ->where($this->whScope('sih.warehouse_id', $whCode))
                ->whereNull('sid.deleted')
                ->whereNull('sid.flag_cancel')
                ->where('sid.qty', '>', 0)
                ->where('sih.status', '<>', 'CANCELED')
                ->whereDate('sih.invoice_date', '>=', $dateStart)
                ->whereDate('sih.invoice_date', '<=', $dateEnd),
            'sih.invoice_date',
            ['invoice_qty' => 'SUM(sid.qty * COALESCE(NULLIF(pu.nilai_konversi_terkecil, 0), 1))']
        );
    }

    private function openingBalances(string $dateStart, $companyId, string $whCode = '1'): array
    {
        $lastDates = DB::table('stock_cards')
            ->select('item_code', DB::raw('MAX(trans_date) as max_date'))
            ->whereDate('trans_date', '<', $dateStart)
            ->where('wh_code', $whCode)
            ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId))
            ->groupBy('item_code');

        return DB::table('stock_cards as sc')
            ->joinSub($lastDates, 'ld', function ($join) {
                $join->on('ld.item_code', '=', 'sc.item_code')
                    ->on('ld.max_date', '=', 'sc.trans_date');
            })
            ->where('sc.wh_code', $whCode)
            ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('sc.company_id', $companyId))
            ->orderBy('sc.id')
            ->get(['sc.item_code', 'sc.id', 'sc.closing_balance'])
            ->groupBy('item_code')
            ->map(fn($rows) => (float) $rows->last()->closing_balance)
            ->toArray();
    }

    /**
     * Baris untuk produk yang punya saldo tapi tidak bergerak di periode.
     * Semua qty 0, jadi saldo akhir = saldo awal.
     */
    private function idleRows(array $openingBalances, array $movingCodes, string $dateEnd, $companyId, $principal): array
    {
        $codes = array_keys(array_filter($openingBalances, fn($qty) => abs((float) $qty) > 0.0001));
        $codes = array_values(array_diff($codes, $movingCodes));

        $result = [];
        foreach (array_chunk($codes, 1000) as $chunk) {
            $rows = DB::table('product as p')
                ->leftJoin('vendor as v', 'v.id', '=', 'p.principal')
                ->leftJoin('vendor as vd', 'vd.id', '=', 'p.vendor')
                ->whereIn('p.code', $chunk)
                ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('p.company_id', $companyId))
                ->when($principal !== '', fn($q) => $q->where('p.principal', $principal))
                ->selectRaw("p.id as product_id, p.code as item_code, p.name as product_name,
                    COALESCE(vd.code, p.code) as vendor_code, COALESCE(vd.nama_vendor, p.name) as vendor_name,
                    COALESCE(v.code, p.code) as principal_code, COALESCE(v.nama_vendor, p.name) as principal_name,
                    ? as trans_date,
                    0 as gr_qty, 0 as invoice_qty, 0 as do_qty, 0 as do_cancel_qty, 0 as return_qty, 0 as adjust_qty, 0 as has_adjustment", [$dateEnd])
                ->get();

            foreach ($rows as $row) {
                $result[] = $row;
            }
        }

        return $result;
    }


    /**
     * Daftar kode gudang untuk snapshot: semua gudang yang punya stok di company, plus '1'
     * (gudang default, mencakup data lama dengan warehouse NULL).
     */
    private function warehouseCodes($companyId): array
    {
        $codes = DB::table('product_stock')
            ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId))
            ->whereNotNull('warehouse')
            ->distinct()
            ->pluck('warehouse')
            ->map(fn($w) => (string) $w)
            ->all();

        $codes[] = '1';

        return array_values(array_unique($codes));
    }

    /**
     * Kode produk yang perlu di-snapshot: yang punya mutasi di periode
     * (stok move, GR, retur penjualan, adjustment) atau sudah punya kartu di periode.
     */
    private function closingCandidateCodes(string $from, string $to, $companyId): array
    {
        $hasCompany = $companyId !== null && $companyId !== '';
        $ids = [];

        $collect = function ($query) use (&$ids) {
            foreach ($query->distinct()->pluck('pid') as $id) {
                $ids[$id] = true;
            }
        };

        $collect(DB::table('product_stock_move as psm')
            ->when($hasCompany, fn($q) => $q->where('psm.company_id', $companyId))
            ->whereDate('psm.created_at', '>=', $from)->whereDate('psm.created_at', '<=', $to)
            ->selectRaw('psm.product as pid'));

        $collect(DB::table('goods_receipt_detail as grd')
            ->join('goods_receipt_header as gr', 'gr.id', '=', 'grd.goods_receipt_header')
            ->when($hasCompany, fn($q) => $q->where('grd.company_id', $companyId))
            ->whereNull('grd.deleted')->whereNull('gr.deleted')
            ->whereDate('gr.received_date', '>=', $from)->whereDate('gr.received_date', '<=', $to)
            ->selectRaw('grd.product as pid'));

        $collect(DB::table('sales_return_detail as srd')
            ->join('sales_return as sr', 'sr.id', '=', 'srd.return_id')
            ->when($hasCompany, fn($q) => $q->where('srd.company_id', $companyId))
            ->whereNull('srd.deleted')->whereNull('sr.deleted')
            ->whereDate('sr.return_date', '>=', $from)->whereDate('sr.return_date', '<=', $to)
            ->selectRaw('srd.product_id as pid'));

        $collect(DB::table('product_adjustment_stock_dtl as pad')
            ->join('product_adjustment_stock_header as pah', 'pah.id', '=', 'pad.header_id')
            ->when($hasCompany, fn($q) => $q->where('pad.company_id', $companyId))
            ->whereNull('pad.deleted')->whereNull('pah.deleted')
            ->whereDate('pah.created_at', '>=', $from)->whereDate('pah.created_at', '<=', $to)
            ->selectRaw('pad.product as pid'));

        $codes = [];
        foreach (array_chunk(array_keys($ids), 1000) as $chunk) {
            foreach (DB::table('product')->whereIn('id', $chunk)->pluck('code') as $code) {
                $codes[$code] = true;
            }
        }

        $cardCodes = DB::table('stock_cards')
            ->when($hasCompany, fn($q) => $q->where('company_id', $companyId))
            ->whereDate('trans_date', '>=', $from)->whereDate('trans_date', '<=', $to)
            ->distinct()->pluck('item_code');
        foreach ($cardCodes as $code) {
            $codes[$code] = true;
        }

        return array_map('strval', array_keys($codes));
    }

    private function snapshotStockCards(?string $fromDate, string $toDate, $companyId, array $whCodes): array
    {
        @set_time_limit(0);

        $from = $fromDate ?: Carbon::parse($toDate)->startOfMonth()->format('Y-m-d');
        $totalProducts = 0;
        $totalRows = 0;

        foreach ($whCodes as $whCode) {
            $whCode = (string) $whCode;
            $rows = $this->transactionRows($from, $toDate, $companyId, '', $whCode);
            $openingBalances = $this->openingBalances($from, $companyId, $whCode);

            $movingCodes = collect($rows)->pluck('item_code')->unique()->all();
            $rows = collect($rows)
                ->merge($this->idleRows($openingBalances, $movingCodes, $toDate, $companyId, ''))
                ->all();

            if (empty($rows)) {
                continue;
            }

            $rows = $this->buildRunningRows($rows, $openingBalances);
            $codes = array_values(array_unique(array_column($rows, 'item_code')));

            foreach (array_chunk($codes, 1000) as $chunk) {
                DB::table('stock_cards')
                    ->whereIn('item_code', $chunk)
                    ->where('wh_code', $whCode)
                    ->whereDate('trans_date', '>=', $from)
                    ->whereDate('trans_date', '<=', $toDate)
                    ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId))
                    ->delete();
            }

            $now = now();
            $inserts = [];
            foreach ($rows as $row) {
                $inserts[] = [
                    'item_code' => $row['item_code'],
                    'wh_code' => $whCode,
                    'type_stock' => 'rm',
                    'trans_date' => $row['trans_date'],
                    'opening_balance' => $row['opening_balance'],
                    'qty_in' => $row['gr_qty'],
                    'qty_out' => $row['do_qty'],
                    'qty_adjust' => $row['adjust_qty'],
                    'qty_transfer_out' => 0,
                    'qty_transfer_in' => 0,
                    'qty_return_in' => $row['return_qty'],
                    'closing_balance' => $row['closing_balance'],
                    'reference_type' => 'stock_card_closing',
                    'reference_id' => null,
                    'note' => 'Stock Card Closing ' . $toDate,
                    'company_id' => $companyId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($inserts, 500) as $chunk) {
                DB::table('stock_cards')->insert($chunk);
            }

            $lastBalances = [];
            foreach ($rows as $row) {
                $lastBalances[(int) $row['product_id']] = $row['closing_balance'];
            }

            foreach ($lastBalances as $productId => $qty) {
                $baseUnit = DB::table('product_uom')
                    ->where('product', $productId)
                    ->where('state', 'small')
                    ->whereNull('deleted')
                    ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId))
                    ->value('unit_tujuan');

                if ($baseUnit === null) {
                    $baseUnit = DB::table('product')->where('id', $productId)->value('unit');
                }

                if ($baseUnit === null) {
                    continue;
                }

                DB::table('product_stock')
                    ->where('product', $productId)
                    ->where('warehouse', (int) $whCode)
                    ->where('unit', $baseUnit)
                    ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('company_id', $companyId))
                    ->update(['qty' => $qty]);
            }

            $totalProducts += count($codes);
            $totalRows += count($inserts);
        }

        return ['products' => $totalProducts, 'warehouses' => count($whCodes), 'rows' => $totalRows];
    }

    /**
     * Qty harian dari stock_cards (periode sudah di-closing).
     * Saldo TIDAK diambil dari kolom tersimpan, dihitung di buildRunningRows().
     */
    private function closedRows(string $dateStart, string $dateEnd, $companyId, $principal, string $whCode = '1')
    {
        $rows = DB::table('stock_cards as sc')
            ->join('product as p', 'p.code', '=', 'sc.item_code')
            ->leftJoin('vendor as v', 'v.id', '=', 'p.principal')
            ->leftJoin('vendor as vd', 'vd.id', '=', 'p.vendor')
            ->where('sc.wh_code', $whCode)
            ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('sc.company_id', $companyId))
            ->when($principal !== '', fn($q) => $q->where('p.principal', $principal))
            ->whereDate('sc.trans_date', '>=', $dateStart)
            ->whereDate('sc.trans_date', '<=', $dateEnd)
            ->groupBy('p.id', 'v.id', 'vd.id')
            ->groupByRaw('COALESCE(v.code, p.code)')
            ->groupByRaw('COALESCE(v.nama_vendor, p.name)')
            ->groupByRaw('COALESCE(vd.code, p.code)')
            ->groupByRaw('COALESCE(vd.nama_vendor, p.name)')
            ->groupByRaw('DATE(sc.trans_date)')
            ->selectRaw("p.id as product_id, p.code as item_code, p.name as product_name,
                COALESCE(vd.code, p.code) as vendor_code, COALESCE(vd.nama_vendor, p.name) as vendor_name,
                COALESCE(v.code, p.code) as principal_code, COALESCE(v.nama_vendor, p.name) as principal_name,
                DATE(sc.trans_date) as trans_date,
                SUM(sc.qty_in) as gr_qty, 0 as invoice_qty, SUM(sc.qty_out) as do_qty,
                0 as do_cancel_qty, SUM(sc.qty_return_in) as return_qty, SUM(sc.qty_adjust) as adjust_qty,
                0 as has_adjustment")
            ->orderBy('p.code')
            ->orderByRaw('DATE(sc.trans_date)')
            ->get();

        $cancelRows = $this->canceledDoRows($dateStart, $dateEnd, $companyId, $principal, $whCode)->get();
        $rowKeys = $rows->keyBy(fn($row) => $row->item_code . '|' . $row->trans_date);
        foreach ($cancelRows as $cancelRow) {
            $key = $cancelRow->item_code . '|' . $cancelRow->trans_date;
            if ($rowKeys->has($key)) {
                $row = $rowKeys->get($key);
                $row->do_cancel_qty = (float) $row->do_cancel_qty + (float) $cancelRow->do_cancel_qty;
            } else {
                $rows->push($cancelRow);
            }
        }

        $adjustMarkers = $this->adjustmentMarkers($dateStart, $dateEnd, $companyId, $principal, $whCode);
        $closedRowsByKey = $rows->keyBy(fn($row) => $row->item_code . '|' . $row->trans_date);
        foreach ($adjustMarkers as $marker) {
            $key = $marker->item_code . '|' . $marker->trans_date;
            if ($closedRowsByKey->has($key)) {
                $closedRowsByKey->get($key)->has_adjustment = 1;
            }
        }

        $invoices = $this->invoiceRows($dateStart, $dateEnd, $companyId, $principal, $whCode)
            ->get()
            ->keyBy(fn($row) => $row->item_code . '|' . $row->trans_date);

        foreach ($rows as $row) {
            $key = $row->item_code . '|' . $row->trans_date;
            $row->invoice_qty = $invoices[$key]->invoice_qty ?? 0;
        }

        return $rows;
    }

    private function adjustmentMarkers(string $dateStart, string $dateEnd, $companyId, $principal, string $whCode = '1')
    {
        return DB::table('product_adjustment_stock_dtl as pad')
            ->join('product_adjustment_stock_header as pah', function ($join) {
                $join->on('pah.id', '=', 'pad.header_id')->whereNull('pah.deleted');
            })
            ->join('product as p', 'p.id', '=', 'pad.product')
            ->when($companyId !== null && $companyId !== '', fn($q) => $q->where('pad.company_id', $companyId))
            ->when($principal !== '', fn($q) => $q->where('p.principal', $principal))
            ->where($this->whScope('pah.warehouse', $whCode))
            ->whereNull('pad.deleted')
            ->whereDate('pah.created_at', '>=', $dateStart)
            ->whereDate('pah.created_at', '<=', $dateEnd)
            ->groupBy('p.code')
            ->groupByRaw('DATE(pah.created_at)')
            ->selectRaw('p.code as item_code, DATE(pah.created_at) as trans_date, 1 as has_adjustment')
            ->get();
    }

    private function dailyQuery($query, string $dateColumn, array $quantities)
    {
        $query->groupBy('p.id', 'v.id', 'vd.id')
            ->groupByRaw('COALESCE(v.code, p.code)')
            ->groupByRaw('COALESCE(v.nama_vendor, p.name)')
            ->groupByRaw('COALESCE(vd.code, p.code)')
            ->groupByRaw('COALESCE(vd.nama_vendor, p.name)')
            ->groupByRaw('DATE(' . $dateColumn . ')');

        $fields = array_merge([
            'gr_qty' => '0',
            'invoice_qty' => '0',
            'do_qty' => '0',
            'do_cancel_qty' => '0',
            'return_qty' => '0',
            'adjust_qty' => '0',
            'has_adjustment' => '0',
        ], $quantities);

        $select = 'p.id as product_id, p.code as item_code, p.name as product_name, '
            . 'COALESCE(vd.code, p.code) as vendor_code, COALESCE(vd.nama_vendor, p.name) as vendor_name, '
            . 'COALESCE(v.code, p.code) as principal_code, COALESCE(v.nama_vendor, p.name) as principal_name, '
            . 'DATE(' . $dateColumn . ') as trans_date, ';

        $parts = [];
        foreach ($fields as $alias => $expression) {
            $parts[] = $expression . ' as ' . $alias;
        }

        return $query->selectRaw($select . implode(', ', $parts));
    }

    /**
     * Saldo akhir = Saldo awal + Good Receipt - Delivery Order + Return + Adjustment.
     * DO Cancel hanya penanda, tidak mempengaruhi saldo.
     * Invoice hanya informasi, tidak mengubah saldo (stok keluar tercatat di Delivery Order).
     * Rumus sama untuk tanggal yang sudah maupun belum di-closing.
     * Saldo awal baris pertama = saldo akhir terakhir sebelum date_start;
     * baris berikutnya = saldo akhir baris sebelumnya.
     */
    private function buildRunningRows($rows, array $openingBalances): array
    {
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row->item_code][] = (array) $row;
        }

        ksort($grouped);

        $result = [];
        foreach ($grouped as $itemCode => $itemRows) {
            usort($itemRows, fn($a, $b) => strcmp($a['trans_date'], $b['trans_date']));

            $running = (float) ($openingBalances[$itemCode] ?? 0);
            foreach ($itemRows as $row) {
                $row['opening_balance'] = round($running, 4);

                $adjustQty = (float) $row['adjust_qty'];
                if (!empty($row['has_adjustment']) || abs($adjustQty) > 0.0001) {
                    $running = $adjustQty;
                } else {
                    $running = $running
                        + (float) $row['gr_qty']
                        - (float) $row['do_qty']
                        + (float) $row['return_qty'];
                }

                $row['closing_balance'] = round($running, 4);
                $row['trans_date_display'] = Carbon::parse($row['trans_date'])->format('d-m-y');
                $result[] = $row;
            }
        }

        return $result;
    }

    private function sortRows(array $rows): array
    {
        $column = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
        $dir = ($_POST['order'][0]['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        $keys = [
            0 => 'item_code',
            1 => 'principal_code',
            2 => 'product_name',
            3 => 'vendor_name',
            4 => 'principal_name',
            5 => 'opening_balance',
            6 => 'gr_qty',
            7 => 'trans_date',
            8 => 'invoice_qty',
            9 => 'trans_date',
            10 => 'do_qty',
            11 => 'trans_date',
            12 => 'return_qty',
            13 => 'trans_date',
            14 => 'adjust_qty',
            15 => 'trans_date',
            16 => 'closing_balance',
            17 => 'do_cancel_qty',
            18 => 'trans_date',
        ];

        $key = $keys[$column] ?? 'item_code';
        $stringKeys = ['item_code', 'principal_code', 'product_name', 'vendor_name', 'principal_name', 'trans_date'];

        usort($rows, function ($a, $b) use ($key, $dir, $stringKeys) {
            if (in_array($key, $stringKeys, true)) {
                $cmp = strcmp((string) ($a[$key] ?? ''), (string) ($b[$key] ?? ''));
                if ($cmp === 0 && $key === 'item_code') {
                    $cmp = strcmp((string) $a['trans_date'], (string) $b['trans_date']);
                }
            } else {
                $cmp = (float) $a[$key] <=> (float) $b[$key];
            }

            return $dir === 'desc' ? -$cmp : $cmp;
        });

        return $rows;
    }
}
