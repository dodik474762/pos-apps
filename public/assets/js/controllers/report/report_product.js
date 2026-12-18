let filesUpload = null;
let elmChoose;
let ReportProduct = {
    module: () => {
        return "master/product";
    },

    moduleApiCustomer: () => {
        return "api/master/customer";
    },

    csrf_token: () => {
        return $('meta[name="csrf-token"]').attr("content");
    },

    moduleApi: () => {
        return "api/report/report_product";
    },

    setSelect2: () => {
        if ($(".select2").length > 0) {
            $.each($(".select2"), function () {
                $(this).select2();
            });
        }
    },

    cancel: (elm, e) => {
        e.preventDefault();
        window.location.href = url.base_url(ReportProduct.module()) + "/";
    },

    add: (elm, e) => {
        e.preventDefault();
        window.location.href = url.base_url(ReportProduct.module()) + "add";
    },

    importMaster: (elm, e) => {
        e.preventDefault();
        window.location.href = url.base_url(ReportProduct.module()) + "import_master";
    },

    submitImportMaster: (elm, e) => {
        e.preventDefault();
        const file = $(elm).find("input[name='file']")[0].files[0];
        if (!file) {
            message.sweetError("Informasi", "Pilih file terlebih dahulu");
            return;
        }

        let params = new FormData();
        params.append("file", file);

        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "submit_import_master",
            processData: false,
            contentType: false,
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Import Data...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },
            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    message.sweetSuccess();
                    setTimeout(function () {
                        ReportProduct.back();
                    }, 1000);
                } else {
                    let detail = resp.errors && resp.errors.length ? resp.errors[0] : resp.message;
                    message.sweetError("Informasi", detail);
                }
            },
        });
    },

    getPostInput: () => {
        let data = {
            id: $("input#id").val(),
            name: $("#name").val(),
            model_number: $("#model_number").val(),
            product_type: $("#product_type").val(),
            unit: $("#unit").val(),
            remarks: $("#remarks").val(),
            purchase_price: $("#purchase_price").val(),
            selling_price: $("#selling_price").val(),
            file: $("input#file").attr("src"),
            tipe: $("input#file").attr("tipe"),
            file_name: $("input#file").val(),
        };

        return data;
    },

    submit: (elm, e, state = "") => {
        e.preventDefault();
        let form = $(elm).closest("div.row");
        if (validation.runWithElement(form)) {
            $("form#form-product").append(`<input type="hidden" name="state" value="${state}">`);
            $("form#form-product").submit();
            $("form#form-product").remove("input#state");
        } else {
            message.sweetError("Informasi", "Data Belum Lengkap");
        }
    },

    back: (elm) => {
        window.location.href = url.base_url(ReportProduct.module()) + "/";
    },

    getData: async () => {
        let tableData = $("table#table-data");

        let updateAction = $("#update").val();
        let deleteAction = $("#delete").val();

        var data = tableData.DataTable({
            processing: true,
            serverSide: true,
            ordering: true,
            autoWidth: false,
            order: [[0, "desc"]],
            aLengthMenu: [
                [25, 50, 100],
                [25, 50, 100],
            ],
            lengthChange: !1,
            language: {
                paginate: {
                    previous: "<i class='mdi mdi-chevron-left'>",
                    next: "<i class='mdi mdi-chevron-right'>",
                },
            },
            drawCallback: function () {
                $(".dataTables_paginate > .pagination").addClass(
                    "pagination-rounded",
                );
            },
            ajax: {
                url: url.base_url(ReportProduct.moduleApi()) + `getData`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": ReportProduct.csrf_token(),
                },
            },
            deferRender: true,
            createdRow: function (row, data, dataIndex) {
                // console.log('row', $(row));
            },
            dom: "Bftrip",
            buttons: [
                {
                    extend: "excel",
                    filename: "Product",
                    action: newexportaction,
                },
            ],
            columns: [
                {
                    data: "id",
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    },
                },
                {
                    data: "id",
                },
                {
                    data: "nama_company",
                },
                {
                    data: "nama_vendor",
                },
                {
                    data: "nama_principal",
                },
                {
                    data: "category",
                },
                {
                    data: "sku_name",
                },
                {
                    data: "sub_brand",
                },
                {
                    data: "model_number",
                },
                {
                    data: "code",
                },
                {
                    data: "name",
                },
                {
                    data: "type",
                },
                {
                    data: "stock",
                },
                {
                    data: "unit_name",
                },
                {
                    data: "harga_jual",
                    render: function (data, type, row) {
                        return data ? Number(data).toLocaleString('id-ID') : '';
                    },
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        var html = `<a href='${url.base_url(
                            ReportProduct.module(),
                        )}detail?id=${data}' data_id="${row.id
                            }" class="btn btn-info editable-submit btn-sm waves-effect waves-light"><i class="bx bx-show"></i></a>&nbsp;`;
                        if (updateAction == 1) {
                            html += `<a href='${url.base_url(
                                ReportProduct.module(),
                            )}ubah?id=${data}' data_id="${row.id
                                }" class="btn btn-success editable-submit btn-sm waves-effect waves-light"><i class="bx bx-edit"></i></a>&nbsp;`;
                        }
                        if (deleteAction == 1) {
                            html += `<button type="button" data_id="${row.id}" onclick="ReportProduct.delete(this, event)" class="btn btn-danger editable-cancel btn-sm waves-effect waves-light"><i class="bx bx-trash-alt"></i></button>`;
                        }
                        return html;
                    },
                },
            ],
        });

        (data
            .buttons()
            .container()
            .appendTo("#datatable-buttons_wrapper .col-md-6:eq(0)"),
            $(".dataTables_length select").addClass(
                "form-select form-select-sm",
            ),
            $("#selection-datatable").DataTable({
                select: {
                    style: "multi",
                },
                language: {
                    paginate: {
                        previous: "<i class='mdi mdi-chevron-left'>",
                        next: "<i class='mdi mdi-chevron-right'>",
                    },
                },
                drawCallback: function () {
                    $(".dataTables_paginate > .pagination").addClass(
                        "pagination-rounded",
                    );
                },
            }));
    },

    delete: (elm, e) => {
        e.preventDefault();
        let params = {};
        params.id = $(elm).attr("data_id");
        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "delete",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                $("#content-confirm-delete").html(resp);
                $("#confirm-delete-btn").trigger("click");
            },
        });
    },

    confirmDelete: (elm) => {
        let params = {};
        params.id = $(elm).attr("data_id");
        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "confirmDelete",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Simpan Data...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    message.sweetSuccess("Informasi", "Data Berhasil Dihapus");
                    setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    addFile: (elm) => {
        // Buat uploader secara dinamis
        var uploader = $(
            `<input type="file" id="file" accept="image/*;capture=camera" />`,
        );
        var src_foto = $(`input#file`);

        // Tambahkan uploader ke body
        $("body").append(uploader);
        uploader.click();

        // Ketika ada perubahan (file terpilih)
        uploader.on("change", function () {
            var files = uploader.get(0).files[0];
            filesUpload = files;

            if (files) {
                var reader = new FileReader();
                var filename = files.name;
                var data_from_file = filename.split(".");
                var type_file = $.trim(
                    data_from_file[data_from_file.length - 1],
                ).toLowerCase();
                const sizeFiles = files.size / 1024 / 1024; // in MB

                // if(sizeFiles > 1){
                //     message.sweetError(
                //         "Gagal",
                //         "Ukuran file terlalu besar, maksimal 1 MB"
                //     );
                //     return false;
                // }

                // Cek jika format file sesuai
                if (["jpg", "jpeg", "png", "pdf"].includes(type_file)) {
                    reader.onload = function (event) {
                        var data = event.target.result;
                        src_foto.val(filename);
                        src_foto.attr("tipe", type_file);
                        src_foto.attr("src", data);
                    };
                    reader.readAsDataURL(files);
                } else {
                    // Jika format tidak sesuai
                    message.sweetError(
                        "Gagal",
                        "Format file salah, hanya bisa jpg, jpeg, png, dan pdf",
                    );
                }
            }
            // Hapus uploader setelah file dipilih atau proses selesai
            uploader.remove();
        });
    },

    formatRupiah: (num) => {
        return num.toString().replace(/(\d)(?=(\d{3})+(?!\d))/g, "$1.");
    },

    setNumeric: (elm, e) => {
        $(elm).divide({
            delimiter: ".",
            divideThousand: true,
            delimiterRegExp: /[^0-9\,]/g,
        });
    },

    addItemLevel: (elm, e) => {
        e.preventDefault();
        let params = {};
        params.id = $(elm).attr("data_id");
        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "addItemLevel",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                const tableatuan = $("table#table-satuan").find("tbody");
                tableatuan.append(resp);
            },
        });
    },

    removeItemLevel: (elm, e) => {
        e.preventDefault();
        const data_id = $(elm).closest("tr").attr("data_id");
        if (data_id == "") {
            $(elm).closest("tr").remove();
        } else {
            ReportProduct.removeUom(data_id);
        }
    },

    removeUom: (id) => {
        let params = {
            id: id,
            product: $("input#id").val(),
        };
        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "removeUom",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    message.sweetSuccess("Informasi", "Data Berhasil Dihapus");
                    setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    removeUomPrice: (id) => {
        let params = {
            id: id,
            product: $("input#id").val(),
        };
        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "removeUomPrice",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    message.sweetSuccess("Informasi", "Data Berhasil Dihapus");
                    setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    addItemPrice: (elm, e) => {
        e.preventDefault();
        let params = {};
        params.id = $("input#id").val();
        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "addItemPrice",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                const tablePrice = $("table#table-price").find("tbody");
                tablePrice.append(resp);
            },
        });
    },

    showDataCustomer: (elm) => {
        let params = {};

        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "showDataCustomer",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },

            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data");
            },

            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                $("#content-modal-form").html(resp);
                $("#btn-show-modal").trigger("click");
                elmChoose = elm;
                ReportProduct.getDataCustomer();
            },
        });
    },

    showDataProduct: (elm) => {
        let params = {};

        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "showDataProduct",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },

            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data");
            },

            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                $("#content-modal-form").html(resp);
                $("#btn-show-modal").trigger("click");
                elmChoose = elm;
                ReportProduct.getDataProduct();
            },
        });
    },

    getDataCustomer: () => {
        let tableData = $("table#table-data-modal");
        var data = tableData.DataTable({
            processing: true,
            serverSide: true,
            ordering: true,
            autoWidth: false,
            order: [[0, "asc"]],
            aLengthMenu: [
                [25, 50, 100],
                [25, 50, 100],
            ],
            // lengthChange: !1,
            language: {
                paginate: {
                    previous: "<i class='mdi mdi-chevron-left'>",
                    next: "<i class='mdi mdi-chevron-right'>",
                },
            },
            drawCallback: function () {
                $(".dataTables_paginate > .pagination").addClass(
                    "pagination-rounded",
                );
            },
            ajax: {
                url: url.base_url(ReportProduct.moduleApiCustomer()) + `getData`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": ReportProduct.csrf_token(),
                },
            },
            deferRender: true,
            createdRow: function (row, data, dataIndex) {
                // console.log('row', $(row));
            },
            buttons: ["copy", "excel", "pdf", "colvis"],
            columns: [
                {
                    data: "id",
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    },
                },
                {
                    data: "code",
                },
                {
                    data: "nama_customer",
                },
                {
                    data: "customer_category_name",
                },
                {
                    data: "city_name",
                },
                {
                    data: "kecamatan_name",
                },
                {
                    data: "kelurahan_name",
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        var html = "";
                        html += `<a href='' code="${row.code}" nama_customer="${row.nama_customer}" onclick="ReportProduct.pilihData(this, event)" data_id="${row.id}" class="btn btn-info editable-submit btn-sm waves-effect waves-light"><i class="bx bx-edit"></i></a>&nbsp;`;
                        return html;
                    },
                },
            ],
        });
    },

    getDataProduct: () => {
        let tableData = $("table#table-data-modal");
        var data = tableData.DataTable({
            processing: true,
            serverSide: true,
            ordering: true,
            autoWidth: false,
            order: [[0, "asc"]],
            aLengthMenu: [
                [25, 50, 100],
                [25, 50, 100],
            ],
            // lengthChange: !1,
            language: {
                paginate: {
                    previous: "<i class='mdi mdi-chevron-left'>",
                    next: "<i class='mdi mdi-chevron-right'>",
                },
            },
            drawCallback: function () {
                $(".dataTables_paginate > .pagination").addClass(
                    "pagination-rounded",
                );
            },
            ajax: {
                url: url.base_url(ReportProduct.moduleApi()) + `getDataProduct`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": ReportProduct.csrf_token(),
                },
            },
            deferRender: true,
            createdRow: function (row, data, dataIndex) {
                // console.log('row', $(row));
            },
            buttons: ["copy", "excel", "pdf", "colvis"],
            columns: [
                {
                    data: "id",
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    },
                },
                {
                    data: "code",
                },
                {
                    data: "name",
                },
                {
                    data: "unit_tujuan_name",
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        var html = "";
                        html += `<a href='' produk_id="${row.id}" unit="${row.unit_tujuan_id}" unit_name="${row.unit_tujuan_name}" code="${row.code}" produk_name="${row.name}"
                        onclick="ReportProduct.pilihDataProduct(this, event)"
                        data_id="${row.id_uom}" class="btn btn-info editable-submit btn-sm waves-effect waves-light"><i class="bx bx-edit"></i></a>&nbsp;`;
                        return html;
                    },
                },
            ],
        });
    },

    pilihData: (elm, e) => {
        e.preventDefault();
        let nama_customer = $(elm).attr("nama_customer");
        let data_id = $(elm).attr("data_id");
        $(elmChoose)
            .closest("div")
            .find("input")
            .val(data_id + "//" + nama_customer);
        $("button.btn-close").trigger("click");
    },

    pilihDataProduct: (elm, e) => {
        e.preventDefault();
        let produk_name = $(elm).attr("produk_name");
        let produk_id = $(elm).attr("produk_id");
        let unit = $(elm).attr("unit");
        let unit_name = $(elm).attr("unit_name");
        let product_uom_id = $(elm).attr("data_id");
        $(elmChoose)
            .closest("div")
            .find("input")
            .val(product_uom_id + "//" + produk_id + "//" + produk_name);
        $(elmChoose)
            .closest("tr")
            .find("input#product_free_unit")
            .val(unit + "//" + unit_name);
        $("button.btn-close").trigger("click");
    },

    removeItemPrice: (elm, e) => {
        e.preventDefault();
        const data_id = $(elm).closest("tr").attr("data_id");
        if (data_id == "") {
            $(elm).closest("tr").remove();
        } else {
            ReportProduct.removeUomPrice(data_id);
        }
    },

    addItemDiscStrata: (elm, e) => {
        e.preventDefault();
        let params = {};
        params.id = $("input#id").val();
        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "addItemDiscStrata",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                const tablePrice = $("table#table-disc-strata").find("tbody");
                tablePrice.append(resp);
            },
        });
    },

    removeItemDiscStrata: (elm, e) => {
        e.preventDefault();
        const data_id = $(elm).closest("tr").attr("data_id");
        if (data_id == "") {
            $(elm).closest("tr").remove();
        } else {
            ReportProduct.removeDiscStrata(data_id);
        }
    },

    removeItemDiscFree: (elm, e) => {
        e.preventDefault();
        const data_id = $(elm).closest("tr").attr("data_id");
        if (data_id == "") {
            $(elm).closest("tr").remove();
        } else {
            ReportProduct.removeDiscFree(data_id);
        }
    },

    removeDiscStrata: (id) => {
        let params = {
            id: id,
            product: $("input#id").val(),
        };
        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "removeDiscStrata",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    message.sweetSuccess("Informasi", "Data Berhasil Dihapus");
                    setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    removeDiscFree: (id) => {
        let params = {
            id: id,
            product: $("input#id").val(),
        };
        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "removeItemDiscFree",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    message.sweetSuccess("Informasi", "Data Berhasil Dihapus");
                    setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    addItemDiscFreeGood: (elm, e) => {
        e.preventDefault();
        let params = {};
        params.id = $("input#id").val();
        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "addItemDiscFreeGood",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },

            success: function (resp) {
                message.closeLoading();
                const tablePrice = $("table#table-disc-free").find("tbody");
                tablePrice.append(resp);
            },
        });
    },

    editPrice: (elm, e) => {
        e.preventDefault();
        const data_id = $(elm).closest("tr").attr("data_id");
        const currentPrice = $(elm)
            .closest(".input-group")
            .find("input[name='price[]']")
            .val();

        Swal.fire({
            title: "Edit Harga",
            html: `
            <div class="mb-3 text-start">
                <label class="form-label fw-semibold">Harga Baru</label>
                <input type="number" id="swal-input-price" class="form-control"
                    placeholder="Masukkan harga baru" value="${currentPrice}" min="0">
            </div>
        `,
            icon: "info",
            showCancelButton: true,
            confirmButtonText: '<i class="bx bx-save"></i> Simpan',
            cancelButtonText: "Batal",
            confirmButtonColor: "#3b7ddd",
            cancelButtonColor: "#6c757d",
            focusConfirm: false,
            preConfirm: () => {
                const price = document.getElementById("swal-input-price").value;
                if (!price || isNaN(price) || Number(price) < 0) {
                    Swal.showValidationMessage(
                        "Harga tidak valid, masukkan angka yang benar",
                    );
                    return false;
                }
                return price;
            },
        }).then((result) => {
            if (result.isConfirmed) {
                ReportProduct.updatePrice(elm, data_id, result.value);
            }
        });
    },

    updatePrice: (elm, id, price) => {
        let params = {
            id: id,
            price: price,
            product: $("input#id").val(),
        };

        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "updatePrice",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Menyimpan harga...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal menyimpan harga");
            },
            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    // Update nilai input di baris yang sama tanpa reload
                    $(elm)
                        .closest(".input-group")
                        .find("input[name='price[]']")
                        .val(price);
                    message.sweetSuccess(
                        "Informasi",
                        "Harga berhasil diperbarui",
                    );
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    updateHargaRetail: (elm, e) => {
        e.preventDefault();
        let params = {
            id: $("#id").val(),
            price: $("#harga_satuan_besar").val(),
        };

        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(ReportProduct.moduleApi()) + "updateHargaRetail",
            headers: {
                "X-CSRF-TOKEN": ReportProduct.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Menyimpan harga...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal menyimpan harga");
            },
            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    // Update nilai input di baris yang sama tanpa reload
                    message.sweetSuccess(
                        "Informasi",
                        "Harga berhasil diperbarui",
                    );

                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },
};


// untuk export all data
function newexportaction(e, dt, button, config) {
    var self = this;
    var oldStart = dt.settings()[0]._iDisplayStart;
    dt.one("preXhr", function (e, s, data) {
        // Just this once, load all data from the server...
        data.start = 0;
        data.length = 2147483647;
        dt.one("preDraw", function (e, settings) {
            // Call the original action function
            if (button[0].className.indexOf("buttons-copy") >= 0) {
                $.fn.dataTable.ext.buttons.copyHtml5.action.call(
                    self,
                    e,
                    dt,
                    button,
                    config,
                );
            } else if (button[0].className.indexOf("buttons-excel") >= 0) {
                $.fn.dataTable.ext.buttons.excelHtml5.available(dt, config)
                    ? $.fn.dataTable.ext.buttons.excelHtml5.action.call(
                        self,
                        e,
                        dt,
                        button,
                        config,
                    )
                    : $.fn.dataTable.ext.buttons.excelFlash.action.call(
                        self,
                        e,
                        dt,
                        button,
                        config,
                    );
            } else if (button[0].className.indexOf("buttons-csv") >= 0) {
                $.fn.dataTable.ext.buttons.csvHtml5.available(dt, config)
                    ? $.fn.dataTable.ext.buttons.csvHtml5.action.call(
                        self,
                        e,
                        dt,
                        button,
                        config,
                    )
                    : $.fn.dataTable.ext.buttons.csvFlash.action.call(
                        self,
                        e,
                        dt,
                        button,
                        config,
                    );
            } else if (button[0].className.indexOf("buttons-pdf") >= 0) {
                $.fn.dataTable.ext.buttons.pdfHtml5.available(dt, config)
                    ? $.fn.dataTable.ext.buttons.pdfHtml5.action.call(
                        self,
                        e,
                        dt,
                        button,
                        config,
                    )
                    : $.fn.dataTable.ext.buttons.pdfFlash.action.call(
                        self,
                        e,
                        dt,
                        button,
                        config,
                    );
            } else if (button[0].className.indexOf("buttons-print") >= 0) {
                $.fn.dataTable.ext.buttons.print.action(e, dt, button, config);
            }
            dt.one("preXhr", function (e, s, data) {
                // DataTables thinks the first item displayed is index 0, but we're not drawing that.
                // Set the property to what it was before exporting.
                settings._iDisplayStart = oldStart;
                data.start = oldStart;
            });
            // Reload the grid with the original page. Otherwise, API functions like table.cell(this) don't work properly.
            setTimeout(dt.ajax.reload, 0);
            // Prevent rendering of the full data to the DOM
            return false;
        });
    });
    // Requery the server with the new one-time export settings
    dt.ajax.reload();
}

$(function () {
    ReportProduct.setSelect2();
    ReportProduct.getData();
});
