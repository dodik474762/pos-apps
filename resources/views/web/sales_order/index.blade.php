@if (isset($akses->sales_order))
    @if ($akses->sales_order->view == 1)
        <input type="hidden" id="update" value="{{ $akses->sales_order->update }}">
        <input type="hidden" id="delete" value="{{ $akses->sales_order->delete }}">
        <input type="hidden" id="akses_print" value="{{ $akses->sales_order->print }}">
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
                                @if ($akses->sales_order->insert == 1)
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a type="button" class="btn btn-success add-btn" data-bs-toggle="modal"
                                            id="create-btn" href="javascript:void(0);"
                                            onclick="SalesOrder.add(this, event)"><i
                                                class="ri-add-line align-bottom me-1"></i> Create New</a>
                                        &nbsp;
                                        <a type="button" class="btn btn-primary add-btn" data-bs-toggle="modal"
                                            id="create-btn" href="javascript:void(0);"
                                            onclick="SalesOrder.confirmAlHandheld(this, event)"><i
                                                class="ri-add-line align-bottom me-1"></i> Confirm All Handheld</a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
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
                                        <button type="button" class="btn btn-success w-100"
                                            onclick="SalesOrder.filterData();"> <i
                                                class="ri-filter-fill me-1 align-bottom"></i>
                                            Filter
                                        </button>
                                    </div>
                                </div>
                                <div class="col-xxl-3 col-sm-4">
                                    <div>
                                        <label for="">&nbsp;</label>
                                        <button type="button" class="btn btn-primary w-100"
                                            url="{{ route('sales-order-generate-all') }}"
                                            onclick="SalesOrder.search(this, '');"> <i
                                                class="ri-equalizer-fill me-1 align-bottom"></i>
                                            Generate SO to Invoice
                                        </button>
                                    </div>
                                </div>
                                <!--end col-->
                            </div>
                            <!--end row-->
                        </form>
                    </div>
                    <div class="card-body border border-dashed border-end-0 border-start-0">
                        <form class="d-none">
                            <div class="row g-3">
                                <!--end col-->
                                <div class="col-xxl-2 col-sm-4">
                                    <div>
                                        <input type="text" class="form-control" data-provider="flatpickr"
                                            data-date-format="d M, Y" data-range-date="true" id="search-datepicker"
                                            placeholder="Select date">
                                    </div>
                                </div>
                                <div class="col-xxl-1 col-sm-4">
                                    <div>
                                        <button type="button" class="btn btn-primary w-100" onclick="SearchData();"> <i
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
                                        href="#list-data" role="tab" aria-selected="true"
                                        onclick="SalesOrder.filterTab('all')">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-3" data-bs-toggle="tab" id="outstanding-so"
                                        href="#list-data" role="tab" aria-selected="false"
                                        onclick="SalesOrder.filterTab('outstanding')">
                                        <i class="ri-time-line me-1 align-bottom"></i> Outstanding SO
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-3" data-bs-toggle="tab" id="hanya-call" href="#list-data"
                                        role="tab" aria-selected="false" onclick="SalesOrder.filterTab('call')">
                                        <i class="ri-phone-line me-1 align-bottom"></i> Hanya Call
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-3" data-bs-toggle="tab" id="correction" href="#list-data"
                                        role="tab" aria-selected="false"
                                        onclick="SalesOrder.filterTab('correction')">
                                        <i class="ri-phone-line me-1 align-bottom"></i> Correction SO
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-3" data-bs-toggle="tab" id="sudah-invoice"
                                        href="#list-data" role="tab" aria-selected="false"
                                        onclick="SalesOrder.filterTab('invoiced')">
                                        <i class="ri-check-line me-1 align-bottom"></i> Sudah Invoice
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
                                                    <th>SO Number</th>
                                                    <th>Branch</th>
                                                    <th>Warehouse</th>
                                                    <th>Company</th>
                                                    <th>Tanggal SO</th>
                                                    <th>Kode Customer</th>
                                                    <th>Customer</th>
                                                    <th>Grand Total</th>
                                                    <th>Currency</th>
<th>Dibuat Oleh</th>
<th>Salesman</th>
<th>Note</th>
<th>Status</th>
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
    @else
        @include('web.alert.message')
    @endif
@else
    @include('web.alert.message')
@endif
