# Stock Card Closing

Laporan dan proses closing stok yang menghitung saldo awal, mutasi periode, dan saldo akhir per produk, lalu menyimpan snapshot ke `stock_cards` serta memperbarui `product_stock`.

## 1. Akses

| Item | Nilai |
| --- | --- |
| URL halaman | `report/stock-card-closing` |
| Route name | `stock-card-closing` |
| Menu | `Stock Card Closing` |
| Permission key | `stock_card_closing` |
| Parent menu | `Report` (id `36`) |
| Seeder | `database/seeders/StockCardClosingMenuSeeder.php` |

Setelah menjalankan seeder, user perlu logout/login ulang agar `akses_menu` pada session memuat permission `stock_card_closing`.

## 2. Aturan Tanggal

- `Tanggal Awal` adalah tanggal mulai periode berjalan.
- Nilai minimal `Tanggal Awal` adalah **H+1 dari closing sebelumnya**.
- `Tanggal Closing` minimal sama dengan `Tanggal Awal`.
- Tanggal sebelum closing sebelumnya tidak dapat dipilih.
- Transaksi baru (GR, DO, Invoice, Adjustment, Return) tidak boleh bertanggal kurang dari atau sama dengan tanggal closing terakhir.

Contoh:

- Closing terakhir: `2026-12-07`
- `Tanggal Awal` minimal: `2026-12-08`
- `Tanggal Closing` minimal: `2026-12-08`

## 3. Sumber Data

### 3.1 Periode belum closing

Data mutasi diambil langsung dari tabel transaksi:

| Mutasi | Tabel sumber | Tanggal acuan |
| --- | --- | --- |
| Good Receipt | `goods_receipt_detail` + `goods_receipt_header` | `received_date` |
| Invoice | `sales_invoice_detail` + `sales_invoice_header` | `invoice_date` |
| Delivery Order | `delivery_order_detail` + `delivery_order_header` | `do_date` |
| Return | `sales_return_detail` + `sales_return` | `return_date` |
| Adjustment | `product_adjustment_stock_dtl` + `product_adjustment_stock_header` | `created_at` |

### 3.2 Periode sudah closing

Data mutasi diambil dari `stock_cards` pada rentang tanggal laporan.

Invoice tetap ditampilkan sebagai informasi, tetapi **tidak memengaruhi saldo**.

## 4. Rumus Saldo

```text
Saldo Awal = saldo akhir stock card terakhir sebelum Tanggal Awal
Saldo Akhir = Saldo Awal + Good Receipt - Delivery Order + Return + Adjustment
```

Catatan:

- Invoice tidak masuk ke rumus saldo.
- Qty dikonversi ke unit terkecil menggunakan `product_uom.nilai_konversi_terkecil`.
- Adjustment menggunakan qty adjustment yang tersimpan pada detail adjustment.
- Saldo berjalan dihitung per produk dan per tanggal transaksi.

## 5. Filter Laporan

| Filter | Keterangan |
| --- | --- |
| Tanggal Awal | Awal periode, minimal H+1 closing sebelumnya |
| Tanggal Closing | Tanggal akhir/closing, minimal sama dengan Tanggal Awal |
| Principal | Filter principal/vendor utama produk |
| Search | Pencarian kode produk, nama produk, kode/nama principal |
| Item code | Filter produk dari API |

Filter status transaksi:

- GR: `status <> 'cancelled'`
- DO: `status <> 'CANCELED'`
- Invoice: `status <> 'CANCELED'` dan `flag_cancel IS NULL`
- Sales Return: `status <> 'CANCELLED'`
- Adjustment: hanya data yang tidak terhapus

## 6. Kolom Laporan

| No | Kolom | Field API |
| --- | --- | --- |
| 1 | Kode Product | `item_code` |
| 2 | Kode Principal | `principal_code` |
| 3 | Product | `product_name` |
| 4 | Vendor | `vendor_name` |
| 5 | Principal | `principal_name` |
| 6 | Stok Awal | `opening_balance` |
| 7 | Good Receipt | `gr_qty` |
| 8 | Tanggal GR | `trans_date_display` bila `gr_qty > 0` |
| 9 | Invoice | `invoice_qty` |
| 10 | Tanggal Invoice | `trans_date_display` bila `invoice_qty > 0` |
| 11 | Delivery Order | `do_qty` |
| 12 | Tanggal DO | `trans_date_display` bila `do_qty > 0` |
| 13 | Return | `return_qty` |
| 14 | Tanggal Return | `trans_date_display` bila `return_qty > 0` |
| 15 | Adjustment | `adjust_qty` |
| 16 | Tanggal Adjustment | `trans_date_display` bila `adjust_qty > 0` |
| 17 | Saldo Akhir | `closing_balance` |

Data default diurutkan berdasarkan kode produk, lalu tanggal transaksi.

## 7. API

### 7.1 Get Data

```http
POST api/report/stock_card_closing/getData
```

Parameter:

| Parameter | Wajib | Keterangan |
| --- | --- | --- |
| `tanggal` | Ya | Tanggal closing/akhir periode |
| `date_start` | Tidak | Tanggal awal periode; bila kosong memakai H+1 closing sebelumnya |
| `principal` | Tidak | ID principal |
| `item_code` | Tidak | Kode produk |
| `wh_code` | Tidak | Kode gudang; default `1` |
| `search.value` | Tidak | Keyword pencarian |
| `start` | Tidak | Offset DataTable |
| `length` | Tidak | Jumlah baris; `-1` untuk semua |
| `draw` | Tidak | Draw counter DataTable |

Response utama:

| Field | Keterangan |
| --- | --- |
| `data` | Baris laporan |
| `recordsTotal` | Total baris sebelum filter keyword |
| `recordsFiltered` | Total baris setelah filter |
| `is_closed` | `true` bila tanggal sudah closing |
| `date_start` | Tanggal awal yang dipakai |
| `date_end` | Tanggal akhir yang dipakai |

### 7.2 Closing

```http
POST api/report/stock_card_closing/closing
```

Parameter:

| Parameter | Wajib | Keterangan |
| --- | --- | --- |
| `tanggal` | Ya | Tanggal yang akan di-closing |
| `date_start` | Ya | Tanggal awal periode |
| `wh_code` | Tidak | Kode gudang; bila kosong diproses untuk semua gudang |

Urutan validasi:

1. Tanggal belum pernah di-closing.
2. `tanggal >= date_start`.
3. Tanggal harus setelah closing terakhir.
4. Tidak boleh ada tanggal closing yang terlewat.

Response:

```json
{
  "is_valid": true,
  "message": "Berhasil Melakukan Stock Card Closing. Snapshot: 261 produk, 1 gudang."
}
```

Bila gagal:

```json
{
  "is_valid": false,
  "message": "Tanggal closing harus setelah tanggal closing terakhir (07 December 2026)."
}
```

Ada juga response `is_warning: true` bila tanggal closing sebelumnya belum dilakukan.

## 8. Proses Snapshot Saat Closing

Method: `snapshotStockCards()` pada `StockCardClosingController`.

Rentang snapshot:

- Jika sudah ada closing sebelumnya: `closing_terakhir + 1` sampai `tanggal closing`.
- Jika closing pertama: awal bulan dari tanggal closing.

Langkah per gudang:

1. Ambil mutasi GR, DO, Return, dan Adjustment dari tabel transaksi.
2. Ambil saldo awal dari stock card terakhir sebelum periode.
3. Tambahkan produk yang punya saldo tetapi tidak bergerak pada periode.
4. Hitung saldo berjalan per produk dan tanggal.
5. Hapus stock card lama pada rentang snapshot untuk produk dan gudang yang sama.
6. Insert ulang ke `stock_cards`.

Mapping field snapshot:

| Field `stock_cards` | Sumber |
| --- | --- |
| `item_code` | Kode produk |
| `wh_code` | Kode gudang |
| `type_stock` | `rm` |
| `trans_date` | Tanggal transaksi |
| `opening_balance` | Saldo awal baris |
| `qty_in` | Qty Good Receipt |
| `qty_out` | Qty Delivery Order |
| `qty_adjust` | Qty Adjustment |
| `qty_return_in` | Qty Return |
| `qty_transfer_out` | `0` |
| `qty_transfer_in` | `0` |
| `closing_balance` | Saldo akhir baris |
| `reference_type` | `stock_card_closing` |
| `note` | `Stock Card Closing <tanggal>` |
| `company_id` | Company aktif |

Snapshot **tidak memakai `recalculateFromFifo()`**.

## 9. Update Product Stock

Setelah snapshot `stock_cards`, saldo akhir juga diperbarui ke `product_stock.qty`.

Aturan:

- Update per `product` dan `warehouse`.
- Qty yang dipakai adalah `closing_balance` terakhir produk pada gudang tersebut.
- Baris `product_stock` yang di-update adalah unit terkecil:
  - `product_uom.state = 'small'`, atau
  - fallback ke `product.unit`.
- Filter `company_id` mengikuti company aktif.

Contoh:

```sql
SELECT *
FROM pos3.product_stock ps
WHERE ps.product = 175
  AND ps.warehouse = 1;
```

Setelah closing tanggal `2026-12-08`, qty product `175` gudang `1` menjadi saldo akhir hasil perhitungan.

## 10. Transaction Date Lock Service

File:

```text
app/Services/ClosingDateValidationService.php
```

Method:

```php
ClosingDateValidationService::lastClosingDate($companyId = null);
ClosingDateValidationService::validate($date, $companyId = null);
```

Aturan validasi:

```text
tanggal_transaksi <= tanggal_closing_terakhir  -> ditolak
tanggal_transaksi > tanggal_closing_terakhir   -> lolos
```

Service diterapkan pada:

| Modul | Method | Tanggal yang divalidasi |
| --- | --- | --- |
| Good Receipt | `GoodReceiptController::submit` | `received_date` |
| Delivery Order | `DeliveryOrderController::submit` | `do_date` |
| Delivery Order | `DeliveryOrderController::generate` | `do_date` |
| Sales Invoice | `SalesInvoiceController::submit` | `invoice_date` |
| Adjustment Stock | `ProductAdjustmentStockController::submit` | tanggal hari ini |
| Sales Return | `SalesReturnController::submit` | `return_date` |
| Sales Return | `SalesReturnController::sync` | `return_date` |

Contoh penggunaan:

```php
if ($message = ClosingDateValidationService::validate($data['received_date'] ?? null, $company_id)) {
    $result['message'] = $message;

    return response()->json($result);
}
```

## 11. Struktur File

| File | Fungsi |
| --- | --- |
| `app/Http/Controllers/web/report/StockCardClosingController.php` | Controller halaman |
| `app/Http/Controllers/api/report/StockCardClosingController.php` | API laporan dan closing |
| `resources/views/web/stock_card_closing/index.blade.php` | Blade halaman |
| `public/assets/js/controllers/report/stock_card_closing.js` | DataTable, filter, export, closing |
| `app/Services/ClosingDateValidationService.php` | Validasi tanggal transaksi terhadap closing |
| `database/seeders/StockCardClosingMenuSeeder.php` | Menu dan permission |
| `routes/web.php` | Registrasi route halaman dan API |

## 12. Verifikasi

Contoh pengujian manual melalui tinker:

```php
App\Services\ClosingDateValidationService::validate('2026-12-07', 1);
// ditolak

App\Services\ClosingDateValidationService::validate('2026-12-08', 1);
// lolos
```

Pengecekan sintaks:

```bash
php -l app/Http/Controllers/api/report/StockCardClosingController.php
php -l app/Http/Controllers/web/report/StockCardClosingController.php
php -l app/Services/ClosingDateValidationService.php
node --check public/assets/js/controllers/report/stock_card_closing.js
```

## 13. Catatan

- Invoice hanya informasi dan tidak mengubah saldo.
- Adjustment stock memakai tanggal hari ini karena form adjustment belum memiliki field tanggal transaksi.
- Closing memproses semua gudang bila `wh_code` tidak dikirim.
- Logic laporan, filter, dan validasi closing yang sudah berjalan tidak diubah oleh penambahan snapshot dan update `product_stock`.
