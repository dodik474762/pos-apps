<?php

namespace App\Services;

use App\Models\Transaction\StockClosing;
use Carbon\Carbon;

class ClosingDateValidationService
{
    public static function lastClosingDate($companyId = null): ?string
    {
        $companyId = $companyId ?? session('id_company');

        $closing = StockClosing::when($companyId !== null && $companyId !== '', fn ($q) => $q->where('company_id', $companyId))
            ->orderBy('closing_date', 'desc')
            ->first();

        return !empty($closing) ? Carbon::parse($closing->closing_date)->format('Y-m-d') : null;
    }

    public static function validate($date, $companyId = null): ?string
    {
        if (empty($date)) {
            return null;
        }

        $lastClosing = self::lastClosingDate($companyId);
        if (empty($lastClosing)) {
            return null;
        }

        $selectedDate = Carbon::parse($date)->format('Y-m-d');
        if ($selectedDate <= $lastClosing) {
            return 'Tanggal transaksi tidak boleh kurang dari atau sama dengan tanggal closing terakhir (' . Carbon::parse($lastClosing)->format('d F Y') . ').';
        }

        return null;
    }
}
