@if (isset($akses->customer))
    @if ($akses->customer->view == 1)
        <input type="hidden" id="update" value="{{ $akses->customer->update }}">
        <input type="hidden" id="delete" value="{{ $akses->customer->delete }}">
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

        <div class="row">
            <div class="col-lg-12">
                <div class="card" id="orderList">
                    <div class="card-header border-0">
                        <div class="row align-items-center gy-3">
                            <div class="col-sm">
                                <h5 class="card-title mb-0">{{ $title }} History</h5>
                            </div>
                            <div class="col-sm-auto">
                                @if ($akses->customer->insert == 1)
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a type="button" class="btn btn-success add-btn" data-bs-toggle="modal"
                                            id="create-btn" href="javascript:void(0);"
                                            onclick="Customer.add(this, event)"><i
                                                class="ri-add-line align-bottom me-1"></i> Create New</a>
                                        <a type="button" class="btn btn-info" href="javascript:void(0);"
                                            onclick="Customer.import(this, event)"><i
                                                class="ri-upload-2-line align-bottom me-1"></i> Import</a>
                                        <a type="button" class="btn btn-outline-success"
                                            href="{{ url('master/customer/download_sample') }}"><i
                                                class="ri-download-2-line align-bottom me-1"></i> Sample CSV</a>
                                    </div>
                                @endif
                            </div>
                        </div>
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
                                        href="#list-data" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link All py-3" data-bs-toggle="tab" id="All-acc"
                                        href="#list-data-acc" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }} Acc
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link All py-3" data-bs-toggle="tab" id="All-noo"
                                        href="#list-data-noo" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }} Noo
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link All py-3" data-bs-toggle="tab" id="All-kandidat"
                                        href="#list-data-kandidat" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }}
                                        Kandidat
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link All py-3" data-bs-toggle="tab" id="All-reguler"
                                        href="#list-data-reguler" role="tab" aria-selected="true">
                                        <i class="ri-store-2-fill me-1 align-bottom"></i> All {{ $title }}
                                        Reguler
                                    </a>
                                </li>
                            </ul>

                            <div class="tab-content">
                                <div class="tab-pane active" id="list-data">
                                    <div class="table-responsive table-card mb-1">
                                        <table class="table table-nowrap align-middle" id="table-data-customer">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>No</th>
                                                    <th>Code Customer</th>
                                                    <th>Reference Code</th>
                                                    <th>Nama Customer</th>
                                                    <th>Category</th>
                                                    <th>PIC</th>
                                                    <th>Email</th>
                                                    <th>No. HP</th>
                                                    <th>Channel Outlet</th>
                                                    <th>Sub Channel Outlet</th>
                                                    <th>Nama Pasar</th>
                                                    <th>Id Kecamatan</th>
                                                    <th>Nama Kecamatan</th>
                                                    <th>Id Kelurahan</th>
                                                    <th>Nama Kelurahan</th>
                                                    <th>Id Kota</th>
                                                    <th>Nama Kota</th>
                                                    <th>Id Provinsi</th>
                                                    <th>Nama Provinsi</th>
                                                    <th>Payment Term</th>
                                                    <th>Credit Limit</th>
                                                    <th>Min Faktur</th>
                                                    <th>Max Faktur</th>
                                                    <th>Max Retur</th>
                                                    <th>Tanggal Dibuat</th>
                                                    <th>Dibuat Oleh</th>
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

                                <div class="tab-pane" id="list-data-acc">
                                    <div class="table-responsive table-card mb-1">
                                        <table class="table table-nowrap align-middle" id="table-data-customer-acc">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>No</th>
                                                    <th>Code Customer</th>
                                                    <th>Reference Code</th>
                                                    <th>Nama Customer</th>
                                                    <th>Category</th>
                                                    <th>PIC</th>
                                                    <th>Email</th>
                                                    <th>No. HP</th>
                                                    <th>Status</th>
                                                    <th>Keterangan</th>
                                                    <th>Spv Sales Acc</th>
                                                    <th>Admin Spv Acc</th>
                                                    <th>Operational Manager Acc</th>
                                                    <th>Ref Category</th>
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

                                <div class="tab-pane" id="list-data-noo">
                                    <div class="table-responsive table-card mb-1">
                                        <table class="table table-nowrap align-middle" id="table-data-noo">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>No</th>
                                                    <th>Code Customer</th>
                                                    <th>Reference Code</th>
                                                    <th>Nama Customer</th>
                                                    <th>Category</th>
                                                    <th>PIC</th>
                                                    <th>Email</th>
                                                    <th>No. HP</th>
                                                    <th>Channel Outlet</th>
                                                    <th>Sub Channel Outlet</th>
                                                    <th>Nama Pasar</th>
                                                    <th>Id Kecamatan</th>
                                                    <th>Nama Kecamatan</th>
                                                    <th>Id Kelurahan</th>
                                                    <th>Nama Kelurahan</th>
                                                    <th>Id Kota</th>
                                                    <th>Nama Kota</th>
                                                    <th>Id Provinsi</th>
                                                    <th>Nama Provinsi</th>
                                                    <th>Tanggal Dibuat</th>
                                                    <th>Dibuat Oleh</th>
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

                                <div class="tab-pane" id="list-data-kandidat">
                                    <div class="table-responsive table-card mb-1">
                                        <table class="table table-nowrap align-middle" id="table-data-kandidat">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>No</th>
                                                    <th>Code Customer</th>
                                                    <th>Reference Code</th>
                                                    <th>Nama Customer</th>
                                                    <th>Category</th>
                                                    <th>PIC</th>
                                                    <th>Email</th>
                                                    <th>No. HP</th>
                                                    <th>Channel Outlet</th>
                                                    <th>Sub Channel Outlet</th>
                                                    <th>Nama Pasar</th>
                                                    <th>Id Kecamatan</th>
                                                    <th>Nama Kecamatan</th>
                                                    <th>Id Kelurahan</th>
                                                    <th>Nama Kelurahan</th>
                                                    <th>Id Kota</th>
                                                    <th>Nama Kota</th>
                                                    <th>Id Provinsi</th>
                                                    <th>Nama Provinsi</th>
                                                    <th>Tanggal Dibuat</th>
                                                    <th>Dibuat Oleh</th>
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

                                <div class="tab-pane" id="list-data-reguler">
                                    <div class="table-responsive table-card mb-1">
                                        <table class="table table-nowrap align-middle" id="table-data-reguler">
                                            <thead class="text-muted table-light">
                                                <tr class="text-uppercase">
                                                    <th>No</th>
                                                    <th>Code Customer</th>
                                                    <th>Reference Code</th>
                                                    <th>Nama Customer</th>
                                                    <th>Category</th>
                                                    <th>PIC</th>
                                                    <th>Email</th>
                                                    <th>No. HP</th>
                                                    <th>Channel Outlet</th>
                                                    <th>Sub Channel Outlet</th>
                                                    <th>Nama Pasar</th>
                                                    <th>Id Kecamatan</th>
                                                    <th>Nama Kecamatan</th>
                                                    <th>Id Kelurahan</th>
                                                    <th>Nama Kelurahan</th>
                                                    <th>Id Kota</th>
                                                    <th>Nama Kota</th>
                                                    <th>Id Provinsi</th>
                                                    <th>Nama Provinsi</th>
                                                    <th>Tanggal Dibuat</th>
                                                    <th>Dibuat Oleh</th>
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
