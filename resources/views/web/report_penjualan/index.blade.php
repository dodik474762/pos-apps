<style>
    tr.dtrg-group td.group-salesman-header {
        background-color: #405189 !important;
        color: #ffffff !important;
        font-size: 13px;
        padding: 8px 12px;
    }
</style>

@if (isset($akses->report_penjualan))
    @if ($akses->report_penjualan->view == 1)
        <input type="hidden" id="update" value="{{ $akses->report_penjualan->update }}">
        <input type="hidden" id="delete" value="{{ $akses->report_penjualan->delete }}">
        <input type="hidden" id="akses_session" value="{{ strtolower(session('akses')) }}">
        <button type="button" id="confirm-delete-btn" class="" style="display: none;" data-bs-toggle="modal"
            data-bs-target="#konfirmasi-delete"></button>
        <div id="content-confirm-delete"></div>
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
                            <div class="col-sm-auto">
                                @if ($akses->report_penjualan->insert == 1)
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="card-body border border-dashed border-end-0 border-start-0">
                        <form class="">
                            <div class="row g-3 align-items-end">
                                <!--end col-->
                                <div class="col-xxl-2 col-sm-6 col-md-3">
                                    <label class="form-label mb-1">Tanggal Mulai</label>
                                    <div>
                                        <input type="date" class="form-control" id="filter-start-date"
                                            value="{{ date('Y-m-d') }}" placeholder="Start date">
                                    </div>
                                </div>
                                <div class="col-xxl-2 col-sm-6 col-md-3">
                                    <label class="form-label mb-1">Tanggal Akhir</label>
                                    <div>
                                        <input type="date" class="form-control" id="filter-end-date"
                                            value="{{ date('Y-m-d') }}" placeholder="End date">
                                    </div>
                                </div>
                                <div class="col-xxl-2 col-sm-6 col-md-3">
                                    <label class="form-label mb-1">Principal</label>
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
                                <div class="col-xxl-2 col-sm-6 col-md-3">
                                    <label class="form-label mb-1">Tipe Report</label>
                                    <div>
                                        <select name="select-option-report" id="select-option-report"
                                            class="form-control">
                                            <option value="PENJUALAN">PENJUALAN</option>
                                            <option value="PENJUALAN PER PENJUAL">PENJUALAN PER PENJUAL</option>
                                            <option value="PENJUALAN PER BARANG">PENJUALAN PER BARANG</option>
                                            <option value="PENJUALAN DETAIL DISKON">PENJUALAN DETAIL DISKON</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-xxl-2 col-sm-6 col-md-3" id="filter-satuan-wrapper"
                                    style="display:none">
                                    <label class="form-label mb-1">Satuan</label>
                                    <div>
                                        <select name="filter-satuan" id="filter-satuan" class="form-control">
                                            <option value="default">Default (Unit Jual)</option>
                                            <option value="terkecil">Terkecil</option>
                                            <option value="terbesar">Terbesar</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-xxl-1 col-sm-6 col-md-3">
                                    <div>
                                        <button type="button" class="btn btn-primary w-100"
                                            onclick="ReportPenjualan.filter();"> <i
                                                class="ri-equalizer-fill me-1 align-bottom"></i>
                                            Filters
                                        </button>
                                    </div>
                                </div>
                                <!--end col-->
                            </div>
                            <!--end row-->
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
                                    <a class="nav-link All py-3" data-bs-toggle="tab" id="nav-report-per-penjual"
                                        href="#report-per-penjual" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> Report Penjualan Per Penjual
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link All py-3" data-bs-toggle="tab" id="nav-report-per-barang"
                                        href="#report-per-barang" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> Report Penjualan Per Barang
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link All py-3" data-bs-toggle="tab" id="nav-report-detail-diskon"
                                        href="#report-detail-diskon" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> Report Penjualan Detail Diskon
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
                                                    <th>No</th>
                                                    <th>PRINCIPAL</th>
                                                    <th>VENDOR</th>
                                                    <th>NOMOR INVOICE</th>
                                                    <th>NOMOR PL</th>
                                                    <th>NOMOR DO</th>
                                                    <th>TANGGAL INVOICE</th>
                                                    <th>KATEGORI</th>
                                                    <th>BRAND</th>
                                                    <th>SUB BRAND</th>
                                                    <th>KODE PRODUK</th>
                                                    <th>KODE PRODUK PRINCIPAL</th>
                                                    <th>NAMA PRODUK</th>
                                                    <th>PACKAGING</th>
                                                    <th>KODE CUSTOMER</th>
                                                    <th>NAMA CUSTOMER</th>
                                                    <th>KECAMATAN</th>
                                                    <th>KABUPATEN/KOTA</th>
                                                    <th>KELURAHAN</th>
                                                    <th>ALAMAT</th>
                                                    <th>PASAR</th>
                                                    <th>CHANNEL</th>
                                                    <th>KODE SALESMAN</th>
                                                    <th>NAMA SALESMAN</th>
                                                    <th>CYCLE KUNJUNGAN</th>
                                                    <th>DAY KUNJUNGAN</th>
                                                    <th>TANGGAL</th>
                                                    <th>BULAN</th>
                                                    <th>TAHUN</th>
                                                    <th>QTYSOLD</th>
                                                    <th>KARTON</th>
                                                    <th>RENTENG</th>
                                                    <th>PACK</th>
                                                    <th>PCS</th>
                                                    <th>QTY (IN PCS)</th>
                                                    <th>QTY (IN KARTON)</th>
                                                    <th>TIPE TRANS</th>
                                                    <th>GROSSAMOUNT</th>
                                                    <th>LINE DISCOUNT 1</th>
                                                    <th>LINE DISCOUNT 2</th>
                                                    <th>LINE DISCOUNT 3</th>
                                                    <th>TOTAL DISCOUNT</th>
                                                    <th>NET AMOUNT</th>
                                                    <th>NO FAKTUR PAJAK</th>
                                                    <th>TGL FAKTUR PAJAK</th>
                                                    <th>HARGA BELI</th>
                                                    <th>COGS</th>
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

                                <div class="tab-pane" id="report-per-penjual">
                                    @include('web.report_penjualan.report_per_penjual')
                                </div>

                                <div class="tab-pane" id="report-per-barang">
                                    @include('web.report_penjualan.report_per_barang')
                                </div>

                                <div class="tab-pane" id="report-detail-diskon">
                                    @include('web.report_penjualan.report_detail_diskon')
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <!--end col-->
        </div>
    @else
        @include('web.alert.message')
    @endif
@else
    @include('web.alert.message')
@endif
