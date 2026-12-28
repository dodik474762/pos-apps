let Karyawan = {
    module: () => {
        return "master/karyawan";
    },

    csrf_token: () => {
        return $('meta[name="csrf-token"]').attr("content");
    },

    moduleApi: () => {
        return "api/" + Karyawan.module();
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
        window.location.href = url.base_url(Karyawan.module()) + "/";
    },

    add: (elm, e) => {
        e.preventDefault();
        window.location.href = url.base_url(Karyawan.module()) + "add";
    },

    getPostInput: () => {
        let data = {
            id: $("input#id").val(),
            company: $("#company").val(),
            nama: $("#nama").val(),
            nik: $("#nik").val(),
            jabatan: $("#jabatan").val(),
            contact: $("#contact").val(),
            email: $("#email").val(),
            branch: $("#branch").val(),
            bank_name: $("#bank_name").val(),
            bank_number: $("#bank_number").val(),
            bank_complete_name: $("#bank_name").find("option:selected").text(),
            group: $("#group").val(),
            max_retur: $("#max_retur").val(),
            latitude: $("#latitude").val(),
            longitude: $("#longitude").val(),
            items: Karyawan.getPostItem(),
        };

        return data;
    },

    getPostItem: () => {
        let data = $("table#table-group").find("tbody").find("tr.input");
        let result = [];
        data.each((index, elm) => {
            result.push({
                id: $(elm).attr("data_id"),
                group: $(elm).find("#group-item").val(),
                default: $(elm).find("#group-default").is(":checked") ? 1 : 0,
                remove: $(elm).hasClass("remove") ? 1 : 0,
            });
        });

        return result;
    },

    submit: (elm, e) => {
        e.preventDefault();
        let form = $(elm).closest("div.row");
        if (validation.runWithElement(form)) {
            let params = Karyawan.getPostInput();
            $.ajax({
                type: "POST",
                dataType: "json",
                data: params,
                url: url.base_url(Karyawan.moduleApi()) + "submit",
                headers: {
                    "X-CSRF-TOKEN": Karyawan.csrf_token(),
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
                        message.sweetSuccess();
                        setTimeout(function () {
                            // window.location.reload();
                            Karyawan.back();
                        }, 1000);
                    } else {
                        message.sweetError("Informasi", resp.message);
                    }
                },
            });
        } else {
            message.sweetError("Informasi", "Data Belum Lengkap");
        }
    },

    back: (elm) => {
        window.location.href = url.base_url(Karyawan.module()) + "/";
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
            order: [[0, "asc"]],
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
                    "pagination-rounded"
                );
            },
            ajax: {
                url: url.base_url(Karyawan.moduleApi()) + `getData`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": Karyawan.csrf_token(),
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
                    data: "nama_lengkap",
                },
                {
                    data: "nik",
                },
                {
                    data: "jabatan",
                },
                {
                    data: "group_name",
                },
                {
                    data: "bank_complete_name",
                },
                {
                    data: "bank_number",
                },
                {
                    data: "contact",
                },
                {
                    data: "email",
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        var html = "";
                        if (updateAction == 1) {
                            html += `<a href='${url.base_url(
                                Karyawan.module()
                            )}ubah?id=${data}' data_id="${
                                row.id
                            }" class="btn btn-success editable-submit btn-sm waves-effect waves-light"><i class="bx bx-edit"></i></a>&nbsp;`;
                        }
                        if (deleteAction == 1) {
                            html += `<button type="button" data_id="${row.id}" onclick="Karyawan.delete(this, event)" class="btn btn-danger editable-cancel btn-sm waves-effect waves-light"><i class="bx bx-trash-alt"></i></button>`;
                        }
                        return html;
                    },
                },
            ],
        });

        data
            .buttons()
            .container()
            .appendTo("#datatable-buttons_wrapper .col-md-6:eq(0)"),
            $(".dataTables_length select").addClass(
                "form-select form-select-sm"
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
                        "pagination-rounded"
                    );
                },
            });
    },

    delete: (elm, e) => {
        e.preventDefault();
        let params = {};
        params.id = $(elm).attr("data_id");
        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(Karyawan.moduleApi()) + "delete",
            headers: {
                "X-CSRF-TOKEN": Karyawan.csrf_token(),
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
            url: url.base_url(Karyawan.moduleApi()) + "confirmDelete",
            headers: {
                "X-CSRF-TOKEN": Karyawan.csrf_token(),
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

    deleteItem: (elm) => {
        let data_id = $(elm).closest("tr").attr("data_id");
        if (data_id == "") {
            $(elm).closest("tr").remove();
        } else {
            $(elm).closest("tr").addClass("remove");
            $(elm).closest("tr").addClass("hide");
        }
    },

    addItem: (elm, e) => {
        e.preventDefault();
        let table = $(elm)
            .closest("div")
            .find("table#table-group")
            .find("tbody")
            .find("tr.input:last");
        let newTr = table.clone();
        newTr.find("input").val("");
        newTr.attr("data_id", "");
        newTr
            .find("td#action")
            .html(
                `<button type="button" onclick="Karyawan.deleteItem(this, event)" class="btn btn-danger editable-cancel btn-sm waves-effect waves-light"><i class="bx bx-trash-alt"></i></button>`
            );
        table.after(newTr);
    },

    changeDefault: (elm) => {
        const isChecked = $(elm).is(":checked");
        if (isChecked) {
            const group = $(elm).closest("tr").find("#group-item").val();
            $("#group").val(group);
        }
    },

    openProductModal: function(el, event) {
        event.preventDefault();

        document.getElementById('modal-product-row-index').value = '';
        document.getElementById('modal-product-item').classList.remove('is-invalid');

        if (typeof $ !== 'undefined' && $.fn.select2) {
            $('#modal-product-item').val('').trigger('change');
        } else {
            document.getElementById('modal-product-item').value = '';
        }

        document.getElementById('modalProductLabel').innerHTML =
            '<i class="bx bx-package me-1"></i> Add Product';

        var modalEl = document.getElementById('modalProduct');
        var modal = new bootstrap.Modal(modalEl);
        modal.show();

        // ⬇️ Tambahan penting
        $(modalEl).on('shown.bs.modal', function () {
            $('#modal-product-item')
                .select2({
                    dropdownParent: $('#modalProduct')
                })
                .select2('open');
        });
    },

    saveProduct:(elm,e)=>{
        const params = {
            id: $('#id').val(),
            product: $('#modal-product-item').val(),
            harga_satuan_besar: $('#modal-product-harga-satuan-besar').val()
        };
        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(Karyawan.moduleApi()) + "saveProduct",
            headers: {
                "X-CSRF-TOKEN": Karyawan.csrf_token(),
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
                    message.sweetSuccess();
                    setTimeout(function () {
                        window.location.reload();
                    }, 500);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    escapeHtml: function(value) {
        return $('<div>').text(value === null || value === undefined ? '' : value).html();
    },

    resetBulkProducts: function(text) {
        $('#bulk-product-list').html(
            '<tr><td colspan="4" class="text-center text-muted py-3">' + text + '</td></tr>'
        );
        $('#bulk-check-all').prop('checked', false);
        $('#bulk-selected-count').text('0');
    },

    updateBulkSelectedCount: function() {
        $('#bulk-selected-count').text($('#bulk-product-list .bulk-product-check:checked').length);
    },

    openProductByVendorModal: function(el, event) {
        event.preventDefault();

        $('#bulk-product-type').val('vendor');
        $('#bulk-vendor-label').html('Pilih Vendor <span class="text-danger">*</span>');
        $('#bulk-vendor-id').val('');
        Karyawan.resetBulkProducts('Pilih vendor/principal terlebih dahulu');

        var modalEl = document.getElementById('modalProductByVendor');
        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        $(modalEl).off('shown.bs.modal.bulkProduct').on('shown.bs.modal.bulkProduct', function() {
            if (typeof $ !== 'undefined' && $.fn.select2) {
                var $vendor = $('#bulk-vendor-id');
                if ($vendor.hasClass('select2-hidden-accessible')) {
                    $vendor.select2('destroy');
                }
                $vendor.select2({
                    dropdownParent: $('#modalProductByVendor'),
                    width: '100%'
                });
            }

            $('#bulk-product-type').off('change.bulkProduct').on('change.bulkProduct', function() {
                var type = $(this).val();
                $('#bulk-vendor-label').html(
                    (type === 'principal' ? 'Pilih Principal' : 'Pilih Vendor') +
                    ' <span class="text-danger">*</span>'
                );
                $('#bulk-vendor-id').val('').trigger('change');
            });

            $('#bulk-vendor-id').off('change.bulkProduct').on('change.bulkProduct', function() {
                Karyawan.loadProductsByVendorPrincipal();
            });

            $('#bulk-check-all').off('change.bulkProduct').on('change.bulkProduct', function() {
                $('#bulk-product-list .bulk-product-check').prop('checked', $(this).is(':checked'));
                Karyawan.updateBulkSelectedCount();
            });

            $('#bulk-product-list').off('change.bulkProduct').on('change.bulkProduct', '.bulk-product-check', function() {
                var all = $('#bulk-product-list .bulk-product-check');
                $('#bulk-check-all').prop('checked', all.length > 0 && all.filter(':checked').length === all.length);
                Karyawan.updateBulkSelectedCount();
            });
        });
    },

    loadProductsByVendorPrincipal: function() {
        var type = $('#bulk-product-type').val() || 'vendor';
        var vendorId = $('#bulk-vendor-id').val();

        if (!vendorId) {
            Karyawan.resetBulkProducts('Pilih vendor/principal terlebih dahulu');
            return;
        }

        $.ajax({
            type: "POST",
            dataType: "json",
            data: {
                type: type,
                vendor_id: vendorId,
            },
            url: url.base_url(Karyawan.moduleApi()) + "getProductsByVendorPrincipal",
            headers: {
                "X-CSRF-TOKEN": Karyawan.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Mengambil Data Product...");
            },
            error: function() {
                message.closeLoading();
                Karyawan.resetBulkProducts('Gagal mengambil data product');
                message.sweetError("Informasi", "Gagal");
            },
            success: function(resp) {
                message.closeLoading();
                var products = resp.data || [];
                if (products.length === 0) {
                    Karyawan.resetBulkProducts('Tidak ada product');
                    return;
                }

                var rows = '';
                products.forEach(function(product) {
                    var harga = product.harga_satuan_besar;
                    var formatted = '';
                    if (harga !== null && harga !== undefined && harga !== '') {
                        formatted = new Intl.NumberFormat('id-ID', {
                            style: 'currency',
                            currency: 'IDR',
                            minimumFractionDigits: 0,
                            maximumFractionDigits: 0,
                        }).format(harga);
                    }
                    rows += '<tr>' +
                        '<td class="text-center"><input type="checkbox" class="form-check-input bulk-product-check" value="' +
                        Karyawan.escapeHtml(product.id) + '" data-harga="' +
                        Karyawan.escapeHtml(harga) + '"></td>' +
                        '<td>' + Karyawan.escapeHtml(product.code) + '</td>' +
                        '<td>' + Karyawan.escapeHtml(product.name) + '</td>' +
                        '<td class="text-end">' + Karyawan.escapeHtml(formatted) + '</td>' +
                        '</tr>';
                });

                $('#bulk-product-list').html(rows);
                $('#bulk-check-all').prop('checked', false);
                Karyawan.updateBulkSelectedCount();
            },
        });
    },

    saveProductsBulk: function(elm, event) {
        event.preventDefault();
        var products = $('#bulk-product-list .bulk-product-check:checked').map(function() {
            return $(this).val();
        }).get();

        if (products.length === 0) {
            message.sweetError("Informasi", "Pilih minimal satu product");
            return;
        }

        var params = {
            id: $('#id').val(),
            products: products,
        };

        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(Karyawan.moduleApi()) + "saveProductsBulk",
            headers: {
                "X-CSRF-TOKEN": Karyawan.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Simpan Data...");
            },
            error: function() {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },
            success: function(resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    message.sweetSuccess();
                    setTimeout(function() {
                        window.location.reload();
                    }, 500);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    deleteProduct: function(el, event) {
       event.preventDefault();
       const params = {
            id: $(el).closest('tr').attr('data_id'),
        };
        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(Karyawan.moduleApi()) + "deleteProduct",
            headers: {
                "X-CSRF-TOKEN": Karyawan.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Hapus Data...");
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
                        window.location.reload();
                    }, 500);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },
};

$(function () {
    Karyawan.setSelect2();
    Karyawan.getData();
});
