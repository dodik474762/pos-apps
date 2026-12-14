<!-- start page title -->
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
<!-- end page title -->

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-body">
                <form onsubmit="Product.submitImportMaster(this, event)" id="form-import-master-product">
                    @csrf
                    <div class="row">
                        <div class="col-lg-7">
                            <div class="mb-3">
                                <label for="">Download Sample CSV</label>
                                <div class="d-flex gap-2 flex-wrap">
                                    <a href="{{ url('master/product/download_sample') }}"
                                        class="btn btn-outline-success btn-sm">
                                        <i class="ri-download-2-line align-bottom me-1"></i> Sample Import Master Product
                                    </a>
                                </div>
                                <small class="text-muted d-block mt-2">
                                    Sample berisi contoh produk satuan, produk konversi 2 satuan, dan produk konversi
                                    3 satuan beserta harga retail default per satuan. Hapus baris contoh sebelum
                                    import jika tidak ingin ikut tersimpan.
                                </small>
                            </div>

                            <div class="mb-3">
                                <label for="">File Import</label>
                                <input id="file" name="file" type="file" class="form-control"
                                    accept=".csv,.xlsx,.xls">
                                <small class="text-muted d-block mt-2">
                                    Format yang didukung: CSV, XLSX, XLS. name, product_type, dan unit_1 wajib
                                    diisi. Unit, product type, tax, principal, vendor, dan price list boleh berupa
                                    ID atau nama yang ada di master. Isi unit_2/unit_3 untuk produk konversi.
                                    purchase_price akan disimpan ke product_uom_cost pada satuan terbesar
                                    (warehouse 1).
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="text-end">
                        <div>
                            <button type="submit" class="btn btn-success waves-effect waves-light me-1">
                                Submit
                            </button>
                            <button type="button" onclick="Product.back(this, event)" class="btn waves-effect">
                                Cancel
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- end row -->
