@if (isset($akses->sales_invoice))
    @if ($akses->sales_invoice->view == 1)
        <input type="hidden" id="update" value="{{ $akses->sales_invoice->update }}">
        <input type="hidden" id="delete" value="{{ $akses->sales_invoice->delete }}">
        <input type="hidden" id="akses_print" value="{{ $akses->sales_invoice->print }}">
        <input type="hidden" id="akses_session" value="{{ strtolower($akses_session) }}">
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

        <div class="row d-none">
            <div class="col-xxl-3 col-sm-6">
                <div>
                    <label for="" class="form-label">Salesman</label>
                    <select name="salesman" id="salesman" class="form-control">
                        @foreach ($salesmans as $salesman)
                            <option value="{{ $salesman->id }}">{{ $salesman->nik }} - {{ $salesman->name }}</option>
                        @endforeach
                    </select>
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
                                @if ($akses->sales_invoice->insert == 1)
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a type="button" class="btn btn-success add-btn" data-bs-toggle="modal"
                                            id="create-btn" href="javascript:void(0);"
                                            onclick="SalesInvoice.add(this, event)"><i
                                                class="ri-add-line align-bottom me-1"></i> Create From SO</a>

                                        <a type="button" class="btn btn-primary add-btn" data-bs-toggle="modal"
                                            id="create-btn" href="javascript:void(0);"
                                            onclick="SalesInvoice.addFromDo(this, event)"><i
                                                class="ri-add-line align-bottom me-1"></i> Create From DO</a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    @if (session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif
                    <div class="card-body border border-dashed border-end-0 border-start-0">
                        <form class="">
                            <div class="row g-3">
                                <!--end col-->
                                <div class="col-xxl-2 col-sm-4">
                                    <div>
                                        <label for="">Start Date</label>
                                        <input type="date" class="form-control" data-provider="flatpickr"
                                            data-date-format="Y-m-d" id="start_date" placeholder="Select start date">
                                    </div>
                                </div>
                                <div class="col-xxl-2 col-sm-4">
                                    <div>
                                        <label for="">End Date</label>
                                        <input type="date" class="form-control" data-provider="flatpickr"
                                            data-date-format="Y-m-d" id="end_date" placeholder="Select end date">
                                    </div>
                                </div>
                                <div class="col-xxl-2 col-sm-4">
                                    <div>
                                        <label for="">&nbsp;</label>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="belum_lunas"
                                                value="1">
                                            <label class="form-check-label" for="belum_lunas">
                                                Belum Lunas
                                            </label>
                                        </div>
                                        <div class="form-check mt-1">
                                            <input class="form-check-input" type="checkbox" id="sudah_lunas"
                                                value="1">
                                            <label class="form-check-label" for="sudah_lunas">
                                                Sudah Lunas
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-xxl-2 col-sm-4">
                                    <div>
                                        <label for="">&nbsp;</label>
                                        <button type="button" class="btn btn-success w-100"
                                            onclick="SalesInvoice.filterData();"> <i
                                                class="ri-filter-fill me-1 align-bottom"></i>
                                            Filter
                                        </button>
                                    </div>
                                </div>
                                @if ($akses->sales_invoice->print == 1)
                                    <div class="col-xxl-2 col-sm-4">
                                        <div>
                                            <label for="">&nbsp;</label>
                                            <button type="button" class="btn btn-primary w-100"
                                                url="{{ route('sales-invoice-print-all') }}"
                                                onclick="SalesInvoice.search(this, '');"> <i
                                                    class="ri-equalizer-fill me-1 align-bottom"></i>
                                                Print All Invoice
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-xxl-2 col-sm-4">
                                        <div>
                                            <label for="">&nbsp;</label>
                                            <button type="button" class="btn btn-primary w-100"
                                                url="{{ route('sales-invoice-print-all') }}"
                                                onclick="SalesInvoice.search(this, 'reprint');"> <i
                                                    class="ri-equalizer-fill me-1 align-bottom"></i>
                                                Invoice Reprint
                                            </button>
                                        </div>
                                    </div>
                                @endif
                                <!--end col-->
                            </div>
                            <!--end row-->
                        </form>
                    </div>

                    <div class="card-body pt-0">
                        <div>
                            <ul class="nav nav-tabs nav-tabs-custom nav-success mb-3" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active All py-3" data-bs-toggle="tab" id="AllSO"
                                        href="#list-data" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }} from
                                        SO
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link All py-3" data-bs-toggle="tab" id="AllDO"
                                        href="#list-data-do" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }} from
                                        DO
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link All py-3" data-bs-toggle="tab" id="AllInvoice"
                                        href="#list-data-invoice" role="tab" aria-selected="false">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }} from
                                        Tagihan
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link All py-3" data-bs-toggle="tab" id="AllCanceled"
                                        href="#list-data-canceled" role="tab" aria-selected="false">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }}
                                        Dibatalkan
                                    </a>
                                </li>
                            </ul>

                            <div class="tab-content">
                                <div class="tab-pane active" id="list-data">
                                    <div class="table-responsive table-card mb-1">
                                        <table class="table table-nowrap align-middle" id="table-data">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>No</th>
                                                    <th>Invoice Number</th>
                                                    <th>Tanggal Invoice</th>
                                                    <th>DO Number</th>
                                                    <th>Tanggal DO</th>
                                                    <th>PL Delivery No.</th>
                                                    <th>Tanggal PL</th>
                                                    <th>SO Number</th>
                                                    <th>Tanggal SO</th>
                                                    <th>Customer Code</th>
                                                    <th>Customer</th>
                                                    <th>Warehouse</th>
                                                    <th>Dibuat Oleh</th>
                                                    <th>Total Tagihan</th>
                                                    <th>Total Pembayaran</th>
                                                    <th>Total Outstanding</th>
                                                    <th>Payment Terms</th>
                                                    <th>Tanggal Jatuh Tempo</th>
                                                    <th>Waktu Print</th>
                                                    <th>Status Cetak</th>
                                                    <th>Re Print</th>
                                                    <th>Status Invoice</th>
                                                    <th>Note</th>
                                                    <th>Action</th>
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

                                <div class="tab-pane" id="list-data-do">
                                    <div class="table-responsive table-card mb-1">
                                        <table class="table table-nowrap align-middle" id="table-data-do">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>No</th>
                                                    <th>Invoice Number</th>
                                                    <th>Tanggal Invoice</th>
                                                    <th>DO Number</th>
                                                    <th>Tanggal DO</th>
                                                    <th>Tanggal PL</th>
                                                    <th>Customer Code</th>
                                                    <th>Customer</th>
                                                    <th>Warehouse</th>
                                                    <th>Dibuat Oleh</th>
                                                    <th>Total Tagihan</th>
                                                    <th>Total Pembayaran</th>
                                                    <th>Total Outstanding</th>
                                                    <th>Payment Terms</th>
                                                    <th>Tanggal Jatuh Tempo</th>
                                                    <th>Waktu Print</th>
                                                    <th>Status Cetak</th>
                                                    <th>Re Print</th>
                                                    <th>Status Invoice</th>
                                                    <th>Action</th>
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

                                <div class="tab-pane" id="list-data-invoice">
                                    <div class="table-responsive table-card mb-1">
                                        <table class="table table-nowrap align-middle" id="table-data-invoice">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>No</th>
                                                    <th>Invoice Number</th>
                                                    <th>Tanggal Invoice</th>
                                                    <th>SO Number</th>
                                                    <th>Tanggal SO</th>
                                                    <th>Customer Code</th>
                                                    <th>Customer</th>
                                                    <th>Warehouse</th>
                                                    <th>Dibuat Oleh</th>
                                                    <th>Total Tagihan</th>
                                                    <th>Total Pembayaran</th>
                                                    <th>Total Outstanding</th>
                                                    <th>Payment Terms</th>
                                                    <th>Tanggal Jatuh Tempo</th>
                                                    <th>Waktu Print</th>
                                                    <th>Status Cetak</th>
                                                    <th>Re Print</th>
                                                    <th>Status Invoice</th>
                                                    <th>Tanggal Tagihan</th>
                                                    <th>Action</th>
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

                                <div class="tab-pane" id="list-data-canceled">
                                    <div class="table-responsive table-card mb-1">
                                        <table class="table table-nowrap align-middle" id="table-data-canceled">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>No</th>
                                                    <th>Invoice Number</th>
                                                    <th>Tanggal Invoice</th>
                                                    <th>SO Number</th>
                                                    <th>Tanggal SO</th>
                                                    <th>Customer Code</th>
                                                    <th>Customer</th>
                                                    <th>Warehouse</th>
                                                    <th>Dibuat Oleh</th>
                                                    <th>Total Tagihan</th>
                                                    <th>Total Pembayaran</th>
                                                    <th>Total Outstanding</th>
                                                    <th>Payment Terms</th>
                                                    <th>Tanggal Jatuh Tempo</th>
                                                    <th>Waktu Print</th>
                                                    <th>Status Cetak</th>
                                                    <th>Re Print</th>
                                                    <th>Status Invoice</th>
                                                    <th>Action</th>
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
            <!--end col-->
        </div>

        <div class="modal fade" id="modal-correction-history" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Riwayat Koreksi Invoice</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="correction-history-body"></div>
                </div>
            </div>
        </div>
    @else
        @include('web.alert.message')
    @endif
@else
    @include('web.alert.message')
@endif
