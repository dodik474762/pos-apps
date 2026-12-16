@if (isset($akses->report_penerimaan))
    @if ($akses->report_penerimaan->view == 1)
        <input type="hidden" id="update" value="{{ $akses->report_penerimaan->update }}">
        <input type="hidden" id="delete" value="{{ $akses->report_penerimaan->delete }}">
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
                                    <div>
                                        <input type="date" class="form-control" id="filter-start-date"
                                            value="{{ date('Y-m-01') }}" placeholder="Start date">
                                    </div>
                                </div>
                                <div class="col-xxl-2 col-sm-4">
                                    <div>
                                        <input type="date" class="form-control" id="filter-end-date"
                                            value="{{ date('Y-m-d') }}" placeholder="End date">
                                    </div>
                                </div>
                                <div class="col-xxl-2 col-sm-4">
                                    <div>
                                        @php $principalLocked = !empty($session_vendor_id); @endphp
                                        <select class="form-control select2" id="filter-principal"
                                            {{ $principalLocked ? 'disabled' : '' }}
                                            title="{{ $principalLocked ? 'Principal terkunci sesuai akun Anda' : '' }}">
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
                                </div>
                                <div class="col-xxl-1 col-sm-4">
                                    <div>
                                        <button type="button" class="btn btn-primary w-100"
                                            onclick="ReportPenerimaan.filter();">
                                            <i class="ri-equalizer-fill me-1 align-bottom"></i> Filters
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="card-body pt-0">
                        <div>
                            <ul class="nav nav-tabs nav-tabs-custom nav-success mb-3" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active All py-3" data-bs-toggle="tab" id="All"
                                        href="#list-data" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link All py-3" data-bs-toggle="tab" id="nav-history-penerimaan-penjualan"
                                        href="#history-penerimaan-penjualan" role="tab" aria-selected="false">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> History Penerimaan vs Penjualan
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
                                    <div class="table-responsive table-card mb-1">
                                        <table class="table table-nowrap align-middle" id="table-data">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>No PO</th>
                                                    <th>Tanggal PO</th>
                                                    <th>Produk Code</th>
                                                    <th>Kode Produk Principal</th>
                                                    <th>Produk</th>
                                                    <th>Qty</th>
                                                    <th>Satuan</th>
                                                    <th>Good Receipt</th>
                                                    <th>Tanggal GR</th>
                                                    <th>Kode Produk</th>
                                                    <th>Kode Produk Principal</th>
                                                    <th>Produk</th>
                                                    <th>Qty</th>
                                                    <th>Unit</th>
                                                    <th>Vendor</th>
                                                    <th>Principal</th>
                                                    <th>Ref Number / DO Number</th>
                                                    <th>File</th>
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
                                <div class="tab-pane" id="history-penerimaan-penjualan">
                                    <div class="table-responsive table-card mb-1">
                                        <table class="table table-nowrap align-middle" id="table-history">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>Kode Produk</th>
                                                    <th>Kode Produk Principal</th>
                                                    <th>Produk</th>
                                                    <th>Vendor</th>
                                                    <th>Principal</th>
                                                    <th>Satuan</th>
                                                    <th>Qty Penerimaan</th>
                                                    <th>Qty Penjualan</th>
                                                    <th>Selisih</th>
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
