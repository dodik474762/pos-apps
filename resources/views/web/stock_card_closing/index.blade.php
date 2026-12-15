@if (isset($akses->stock_card_closing))
    @if ($akses->stock_card_closing->view == 1)
        <input type="hidden" id="update" value="{{ $akses->stock_card_closing->update }}">
        <input type="hidden" id="delete" value="{{ $akses->stock_card_closing->delete }}">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0">{{ $title }}</h4>

                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="javascript: void(0);">{{ $title_parent }}</a></li>
                            <li class="breadcrumb-item active">{{ $title }}</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-12">
                <div class="card" id="orderList">
                    <div class="card-header border-0">
                        <div class="row align-items-center gy-3">
                            <div class="col-sm">
                                <h5 class="card-title mb-0">{{ $title }} History</h5>
                            </div>
                        </div>
                    </div>
                    <div class="card-body border border-dashed border-end-0 border-start-0">
                        <form class="">
                            <div class="row g-3">
                                <div class="col-xxl-2 col-sm-4">
                                    <label class="form-label">Tanggal Awal</label>
                                    <input type="date" class="form-control" id="filter-tanggal-awal"
                                        value="{{ $date_start }}" min="{{ $min_date_start }}" placeholder="Select date">
                                </div>
                                <div class="col-xxl-2 col-sm-4">
                                    <label class="form-label">Tanggal Closing</label>
                                    <input type="date" class="form-control" id="filter-tanggal"
                                        value="{{ $tanggal }}" min="{{ $min_tanggal }}" placeholder="Select date">
                                </div>
                                <div class="col-xxl-2 col-sm-4">
                                    <label class="form-label">Principal</label>
                                    @php $principalLocked = !empty($session_vendor_id); @endphp
                                    <select class="form-control select2" id="filter-principal"
                                        {{ $principalLocked ? 'disabled' : '' }}>
                                        @if (!$principalLocked)
                                            <option value="">Semua Principal</option>
                                        @endif
                                        @foreach ($vendors as $vendor)
                                            <option value="{{ $vendor->id }}"
                                                {{ $principalLocked && $vendor->id == $session_vendor_id ? 'selected' : '' }}>
                                                {{ $vendor->nama_vendor }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-xxl-1 col-sm-4">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="button" class="btn btn-primary w-100"
                                        onclick="StockCardClosing.filter();">
                                        <i class="ri-equalizer-fill me-1 align-bottom"></i> Filters
                                    </button>
                                </div>
                                <div class="col-xxl-2 col-sm-4">
                                    <label class="form-label">&nbsp;</label>
                                    @if ($akses->stock_card_closing->insert == 1)
                                        <button type="button" class="btn btn-success w-100"
                                            onclick="StockCardClosing.closing(this, event);">
                                            <i class="ri-check-double-line me-1 align-bottom"></i> Stock Closing
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="card-body pt-0">
                        <br />
                        @if (isset($closing))
                            <div class="alert alert-success" role="alert">
                                <strong>Success!</strong> Closing {{ $closing->closing_date }} already exist
                            </div>
                        @endif
                        <div>
                            <ul class="nav nav-tabs nav-tabs-custom nav-success mb-3" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active All py-3" data-bs-toggle="tab" id="All"
                                        href="#list-data" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link History py-3" data-bs-toggle="tab" id="History"
                                        href="#list-history" role="tab" aria-selected="false">
                                        <i class="ri-history-line me-1 align-bottom"></i> History Transaksi
                                    </a>
                                </li>
                            </ul>

                            <div class="tab-content">
                                <div class="tab-pane active" id="list-data">
                                    @if (isset($error))
                                        <div class="alert alert-danger" role="alert">
                                            {{ $error }}
                                        </div>
                                    @endif

                                    @if (isset($success))
                                        <div class="alert alert-success" role="alert">
                                            {{ $success }}
                                        </div>
                                    @endif
                                    <div class="table-responsive table-card mb-1" style="height: 350px">
                                        <table class="table table-nowrap align-middle" id="table-data">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>Kode Product</th>
                                                    <th>Kode Principal</th>
                                                    <th>Product</th>
                                                    <th>Vendor</th>
                                                    <th>Principal</th>
                                                    <th>Stok Awal</th>
                                                    <th>Good Receipt</th>
                                                    <th>Tanggal GR</th>
                                                    <th>Invoice</th>
                                                    <th>Tanggal Invoice</th>
                                                    <th>Delivery Order</th>
                                                    <th>Tanggal DO</th>
                                                    <th>Return</th>
                                                    <th>Tanggal Return</th>
                                                    <th>Adjustment</th>
                                                    <th>Tanggal Adjustment</th>
                                                    <th>Saldo Akhir</th>
                                                    <th>DO Cancel</th>
                                                    <th>Tanggal DO Cancel</th>
                                                </tr>
                                            </thead>
                                            <tbody class="list">
                                            </tbody>
                                        </table>
                                        <div class="noresult" style="display: none">
                                            <div class="text-center">
                                                <lord-icon src="https://cdn.lordicon.com/msoeawqm.json" trigger="loop"
                                                    colors="primary:#405189,secondary:#0ab39c"
                                                    style="width:75px;height:75px"></lord-icon>
                                                <h5 class="mt-2">Sorry! No Result Found</h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane" id="list-history">
                                    <div class="row g-3 mb-3">
                                        <div class="col-xxl-2 col-sm-4">
                                            <label class="form-label">Tanggal Awal</label>
                                            <input type="date" class="form-control" id="filter-history-start"
                                                value="{{ $history_date_start }}" placeholder="Select date">
                                        </div>
                                        <div class="col-xxl-2 col-sm-4">
                                            <label class="form-label">Tanggal Akhir</label>
                                            <input type="date" class="form-control" id="filter-history-end"
                                                value="{{ $history_date_end }}" placeholder="Select date">
                                        </div>
                                        <div class="col-xxl-1 col-sm-4">
                                            <label class="form-label">&nbsp;</label>
                                            <button type="button" class="btn btn-primary w-100"
                                                onclick="StockCardClosing.filterHistory();">
                                                <i class="ri-equalizer-fill me-1 align-bottom"></i> Filters
                                            </button>
                                        </div>
                                        @if ($akses->stock_card_closing->update == 1)
                                            <div class="col-xxl-2 col-sm-4">
                                                <label class="form-label">&nbsp;</label>
                                                <button type="button" class="btn btn-warning w-100"
                                                    onclick="StockCardClosing.recalculateHistory(this, event);">
                                                    <i class="ri-arrow-left-right-fill me-1 align-bottom"></i>
                                                    Recalculate
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="table-responsive table-card mb-1" style="height: 350px">
                                        <table class="table table-nowrap align-middle" id="table-data-history">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>Kode Product</th>
                                                    <th>Kode Principal</th>
                                                    <th>Product</th>
                                                    <th>Vendor</th>
                                                    <th>Principal</th>
                                                    <th>Stok Awal</th>
                                                    <th>Good Receipt</th>
                                                    <th>Tanggal GR</th>
                                                    <th>Invoice</th>
                                                    <th>Tanggal Invoice</th>
                                                    <th>Delivery Order</th>
                                                    <th>Tanggal DO</th>
                                                    <th>Return</th>
                                                    <th>Tanggal Return</th>
                                                    <th>Adjustment</th>
                                                    <th>Tanggal Adjustment</th>
                                                    <th>Saldo Akhir</th>
                                                    <th>DO Cancel</th>
                                                    <th>Tanggal DO Cancel</th>
                                                </tr>
                                            </thead>
                                            <tbody class="list">
                                            </tbody>
                                        </table>
                                        <div class="noresult" style="display: none">
                                            <div class="text-center">
                                                <lord-icon src="https://cdn.lordicon.com/msoeawqm.json" trigger="loop"
                                                    colors="primary:#405189,secondary:#0ab39c"
                                                    style="width:75px;height:75px"></lord-icon>
                                                <h5 class="mt-2">Sorry! No Result Found</h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    @else
        @include('web.alert.message')
    @endif
@else
    @include('web.alert.message')
@endif
