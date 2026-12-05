let elmChoose;
let discProduct = [];
let discountHeaderAmount = 0;
let SalesInvoice = {
    module: () => {
        return "transaksi/sales_invoice";
    },

    csrf_token: () => {
        return $('meta[name="csrf-token"]').attr("content");
    },

    moduleApi: () => {
        return "api/" + SalesInvoice.module();
    },

    moduleApiProduct: () => {
        return "api/master/product";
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
        window.location.href = url.base_url(SalesInvoice.module()) + "/";
    },

    add: (elm, e) => {
        e.preventDefault();
        window.location.href = url.base_url(SalesInvoice.module()) + "add";
    },

    addFromDo: (elm, e) => {
        e.preventDefault();
        window.location.href = url.base_url(SalesInvoice.module()) + "addFromDo";
    },

    getPostItem: () => {
        const table = $("table#table-items tbody tr.input");
        let result = [];

        table.each((index, elm) => {
            const $row = $(elm);

            // Baca qty: jika ada input#qty, pakai .val(), jika tidak pakai .text()
            const $qtyInput = $row.find("td#qty input#qty");
            const qty = $qtyInput.length > 0
                ? parseFloat($qtyInput.val()) || 0
                : parseFloat($row.find("#qty").text()) || 0;

            // Deteksi perubahan qty: bandingkan dengan original qty dari data attribute
            const originalQty = $qtyInput.length > 0
                ? parseFloat($qtyInput.attr("data-original-qty")) || 0
                : qty;
            const qtyChanged = qty !== originalQty ? 1 : 0;

            result.push({
                id: $row.attr("data_id") || null,
                so_detail_id: $row.attr("so_detail_id") || null,
                product_id: $row.find("#product").attr("data_id") || null,

                qty: qty,
                qty_changed: qtyChanged,
                original_qty: originalQty,
                price: parseFloat($row.find("#price").text()) || 0,
                discount: parseFloat($row.find("#discount").text()) || 0,
                tax_amount: parseFloat($row.find("#tax").text()) || 0,
                tax: parseFloat($row.find("#tax").attr("data_id")) || 0,
                type_tax: $row.find("#tax").attr("type_tax") || "",
                tax_rate: parseFloat($row.find("#tax").attr("rate")) || 0,
                subtotal: parseFloat($row.find("#subtotal").text()) || 0,

                note: $row.find("#note").val() || "",
                remove: $row.hasClass("remove") ? 1 : 0,
            });
        });

        return result;
    },

    getPostInput: () => {
        let data = {
            id: $("#id").val() || null,
            invoice_number: $("#invoice_number").val() || null,
            invoice_date: $("#invoice_date").val() || null,
            do_id: $("#do_number").attr("data_id") || null,
            so_id: $("#so_number").attr("data_id") || null,
            customer_id: $("#customer_id").val() || null,
            subtotal: parseFloat($("#subtotal").val()) || 0,
            discount_amount: parseFloat($("#discount_amount").val()) || 0,
            tax: $("#tax").val() || 0,
            is_packing: $("#is_packing").is(':checked') ? 1 : 0,
            tax_base: parseFloat($("#tax option:selected").attr("rate")) || 0,
            total_amount: parseFloat($("#grand-total").text()) || 0,
            correction_reason: $("#correction_reason").length ? $("#correction_reason").val() : "",

            items: SalesInvoice.getPostItem(),
        };

        return data;
    },

    submit: (elm, e) => {
        e.preventDefault();
        let form = $(elm).closest("div.row");
        if (validation.runWithElement(form)) {
            let params = SalesInvoice.getPostInput();
            $.ajax({
                type: "POST",
                dataType: "json",
                data: params,
                url: url.base_url(SalesInvoice.moduleApi()) + "submit",
                headers: {
                    "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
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
                            SalesInvoice.back();
                        }, 1000);
                    } else {
                        if (resp.message == 'Invoice sudah ada pembayaran. tidak dapat mengedit invoice.') {
                            Swal.fire({
                                icon: "warning",
                                title: "Informasi",
                                text: resp.message,
                                showCancelButton: true,
                                confirmButtonText: "Lanjut Koreksi",
                                cancelButtonText: "Batal",
                                reverseButtons: true,
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    SalesInvoice.lanjutKoreksi(); // ganti sesuai fungsi/aksi yang mau dijalankan
                                }
                            });
                        } else {
                            message.sweetError("Informasi", resp.message);
                        }
                    }
                },
            });
        } else {
            message.sweetError("Informasi", "Data Belum Lengkap");
        }
    },

    lanjutKoreksi: () => {
        let params = SalesInvoice.getPostInput();
        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(SalesInvoice.moduleApi()) + "lanjutKoreksi",
            headers: {
                "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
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
                    }, 1000);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    posted: (elm, e) => {
        e.preventDefault();
        let form = $(elm).closest("div.row");
        if (validation.runWithElement(form)) {
            let params = SalesInvoice.getPostInput();
            $.ajax({
                type: "POST",
                dataType: "json",
                data: params,
                url: url.base_url(SalesInvoice.moduleApi()) + "posted",
                headers: {
                    "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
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
                            SalesInvoice.back();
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
        window.location.href = url.base_url(SalesInvoice.module()) + "/";
    },

    getData: async () => {
        let tableData = $("table#table-data");

        let updateAction = $("#update").val();
        let deleteAction = $("#delete").val();
        let printAction = $("#akses_print").val();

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
            dom: "Bftrip",
            buttons: [
                {
                    extend: "excel",
                    filename: "ReportInvoice",
                    action: newexportaction,
                },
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
                url: url.base_url(SalesInvoice.moduleApi()) + `getDataFromSO`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
                },
                data: function (d) {
                    d.start_date = $("#start_date").val();
                    d.end_date = $("#end_date").val();
                    d.belum_lunas = $("#belum_lunas").is(":checked") ? 1 : 0;
                    d.sudah_lunas = $("#sudah_lunas").is(":checked") ? 1 : 0;
                }
            },
            deferRender: true,
            createdRow: function (row, data, dataIndex) {
                // console.log('row', $(row));
            },
            // buttons: ["copy", "excel", "pdf", "colvis"],
            columns: [
                {
                    data: "id",
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    },
                },
                {
                    data: "invoice_number",
                },
                {
                    data: "invoice_date",
                },
                {
                    data: "do_number",
                },
                {
                    data: "do_date",
                },
                {
                    data: "packing_list_no",
                },
                {
                    data: "packing_date",
                },
                {
                    data: "so_number",
                },
                {
                    data: "so_date",
                },
                {
                    data: "customer_code",
                },
                {
                    data: "nama_customer",
                },
                {
                    data: "warehouse_name",
                },
                {
                    data: "created_by_name",
                },
                {
                    data: "total_amount",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "amount_paid",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "amount_remaining",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "payment_terms",
                },
                {
                    data: "due_date",
                },
                {
                    data: "print_date",
                },
                {
                    data: "print_date",
                    render: function (data, type, row) {
                        if (data) {
                            if (row.reprint == 1) {
                                return "Belum Cetak";
                            }
                            return "Sudah Cetak";
                        }
                        return "Belum Cetak";
                    },
                },
                {
                    data: "reprint",
                    render: function (data, type, row) {
                        if (data == 1) {
                            return "Ya";
                        }
                        return "Tidak";
                    },
                },
                {
                    data: "status",
                },
                {
                    data: "note",
                    render: function (data, type, row) {
                        return data ?? "";
                    },
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        const akses_session = $('#akses_session').val();
                        var html = "";
                        if (printAction == 1) {
                            html += `<a href='${url.base_url(
                                SalesInvoice.module()
                            )}cetak?id=${data}' data_id="${row.id
                                }" class="btn btn-info editable-submit btn-sm waves-effect waves-light"><i class="bx bx-printer"></i></a>&nbsp;`;
                        }
                        html += `<button type="button" data_id="${row.id}" data_number="${row.invoice_number || ''}" onclick="SalesInvoice.showCorrectionHistory(this, event)" class="btn btn-secondary btn-sm waves-effect waves-light" title="Riwayat Koreksi"><i class="bx bx-history"></i></button>&nbsp;`;
                        html += `<a href='${url.base_url(
                            SalesInvoice.module()
                        )}detail?id=${data}' data_id="${row.id
                            }" class="btn btn-warning editable-submit btn-sm waves-effect waves-light"><i class="bx bx-show"></i></a>&nbsp;`;
                        if (updateAction == 1) {
                            html += `<a href='${url.base_url(
                                SalesInvoice.module()
                            )}ubah?id=${data}' data_id="${row.id
                                }" class="btn btn-success editable-submit btn-sm waves-effect waves-light"><i class="bx bx-edit"></i></a>&nbsp;`;
                        }
                        if (deleteAction == 1) {
                            if (row.status == "DRAFT" || row.status == "PACKED" || akses_session == "superadmin" || akses_session == "bod") {
                                html += `<button type="button" data_id="${row.id}" onclick="SalesInvoice.delete(this, event)" class="btn btn-danger editable-cancel btn-sm waves-effect waves-light"><i class="bx bx-trash-alt"></i></button>`;
                            }
                        }

                        if (akses_session == 'superadmin' || akses_session == 'admin tax & klaim' || akses_session == 'bod') {
                            html += `&nbsp;<a href='' onclick="SalesInvoice.tagihkan(this, event)" data_id="${row.id
                                }" class="btn btn-secondary editable-submit btn-sm waves-effect waves-light">Tagihkan</a>&nbsp;`;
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

    getDataTagihan: async () => {
        let tableData = $("table#table-data-invoice");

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
            dom: "Bftrip",
            buttons: [
                {
                    extend: "excel",
                    filename: "ReportInvoiceTagihan",
                    action: newexportaction,
                },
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
                url: url.base_url(SalesInvoice.moduleApi()) + `getDataTagihan`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
                },
                data: function (d) {
                    d.start_date = $("#start_date").val();
                    d.end_date = $("#end_date").val();
                    d.belum_lunas = $("#belum_lunas").is(":checked") ? 1 : 0;
                    d.sudah_lunas = $("#sudah_lunas").is(":checked") ? 1 : 0;
                }
            },
            deferRender: true,
            createdRow: function (row, data, dataIndex) {
                // console.log('row', $(row));
            },
            // buttons: ["copy", "excel", "pdf", "colvis"],
            columns: [
                {
                    data: "id",
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    },
                },
                {
                    data: "invoice_number",
                },
                {
                    data: "invoice_date",
                },
                {
                    data: "so_number",
                },
                {
                    data: "so_date",
                },
                {
                    data: "customer_code",
                },
                {
                    data: "nama_customer",
                },
                {
                    data: "warehouse_name",
                },
                {
                    data: "created_by_name",
                },
                {
                    data: "total_amount",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "amount_paid",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "amount_remaining",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "payment_terms",
                },
                {
                    data: "due_date",
                },
                {
                    data: "print_date",
                },
                {
                    data: "print_date",
                    render: function (data, type, row) {
                        if (data) {
                            if (row.reprint == 1) {
                                return "Belum Cetak";
                            }
                            return "Sudah Cetak";
                        }
                        return "Belum Cetak";
                    },
                },
                {
                    data: "reprint",
                    render: function (data, type, row) {
                        if (data == 1) {
                            return "Ya";
                        }
                        return "Tidak";
                    },
                },
                {
                    data: "status",
                },
                {
                    data: "tgl_tagih",
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        let html = "";
                        const akses_session = $('#akses_session').val();
                        if (akses_session == 'superadmin' || akses_session == 'admin tax & klaim') {
                            html += `<a href='' onclick="SalesInvoice.cancelTagihan(this, event)" data_id="${row.tagihan_id
                                }" class="btn btn-danger editable-submit btn-sm waves-effect waves-light">Batalkan Tagihan</a>&nbsp;`;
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

    getDataFromSOCanceled: async () => {
        let tableData = $("table#table-data-canceled");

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
            dom: "Bftrip",
            buttons: [
                {
                    extend: "excel",
                    filename: "ReportInvoiceTagihan",
                    action: newexportaction,
                },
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
                url: url.base_url(SalesInvoice.moduleApi()) + `getDataFromSOCanceled`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
                },
                data: function (d) {
                    d.start_date = $("#start_date").val();
                    d.end_date = $("#end_date").val();
                }
            },
            deferRender: true,
            createdRow: function (row, data, dataIndex) {
                // console.log('row', $(row));
            },
            // buttons: ["copy", "excel", "pdf", "colvis"],
            columns: [
                {
                    data: "id",
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    },
                },
                {
                    data: "invoice_number",
                },
                {
                    data: "invoice_date",
                },
                {
                    data: "so_number",
                },
                {
                    data: "so_date",
                },
                {
                    data: "customer_code",
                },
                {
                    data: "nama_customer",
                },
                {
                    data: "warehouse_name",
                },
                {
                    data: "created_by_name",
                },
                {
                    data: "total_amount",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "amount_paid",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "amount_remaining",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "payment_terms",
                },
                {
                    data: "due_date",
                },
                {
                    data: "print_date",
                },
                {
                    data: "print_date",
                    render: function (data, type, row) {
                        if (data) {
                            if (row.reprint == 1) {
                                return "Belum Cetak";
                            }
                            return "Sudah Cetak";
                        }
                        return "Belum Cetak";
                    },
                },
                {
                    data: "reprint",
                    render: function (data, type, row) {
                        if (data == 1) {
                            return "Ya";
                        }
                        return "Tidak";
                    },
                },
                {
                    data: "status",
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        let html = "";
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

    getDataFromDO: async () => {
        let tableData = $("table#table-data-do");

        let updateAction = $("#update").val();
        let deleteAction = $("#delete").val();
        let printAction = $("#akses_print").val();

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
                url: url.base_url(SalesInvoice.moduleApi()) + `getData`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
                },
                data: function (d) {
                    d.start_date = $("#start_date").val();
                    d.end_date = $("#end_date").val();
                    d.belum_lunas = $("#belum_lunas").is(":checked") ? 1 : 0;
                    d.sudah_lunas = $("#sudah_lunas").is(":checked") ? 1 : 0;
                }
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
                    data: "invoice_number",
                },
                {
                    data: "invoice_date",
                },
                {
                    data: "do_number",
                },
                {
                    data: "do_date",
                },
                {
                    data: "packing_date",
                },
                {
                    data: "customer_code",
                },
                {
                    data: "nama_customer",
                },
                {
                    data: "warehouse_name",
                },
                {
                    data: "created_by_name",
                },
                {
                    data: "total_amount",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "amount_paid",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "amount_remaining",
                    render: function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            return new Intl.NumberFormat('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(data);
                        }
                        return data;
                    }
                },
                {
                    data: "payment_terms",
                },
                {
                    data: "due_date",
                },
                {
                    data: "print_date",
                },
                {
                    data: "print_date",
                    render: function (data, type, row) {
                        if (data) {
                            if (row.reprint == 1) {
                                return "Belum Cetak";
                            }
                            return "Sudah Cetak";
                        }
                        return "Belum Cetak";
                    },
                },
                {
                    data: "reprint",
                    render: function (data, type, row) {
                        if (data == 1) {
                            return "Ya";
                        }
                        return "Tidak";
                    },
                },
                {
                    data: "status",
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        var html = "";
                        if (printAction == 1) {
                            html += `<a href='${url.base_url(
                                SalesInvoice.module()
                            )}cetak?id=${data}' data_id="${row.id
                                }" class="btn btn-info editable-submit btn-sm waves-effect waves-light"><i class="bx bx-printer"></i></a>&nbsp;`;
                        }
                        if (updateAction == 1) {
                            html += `<a href='${url.base_url(
                                SalesInvoice.module()
                            )}ubah?id=${data}' data_id="${row.id
                                }" class="btn btn-success editable-submit btn-sm waves-effect waves-light"><i class="bx bx-edit"></i></a>&nbsp;`;
                        }
                        if (deleteAction == 1) {
                            if (row.status == "DRAFT") {
                                html += `<button type="button" data_id="${row.id}" onclick="SalesInvoice.delete(this, event)" class="btn btn-danger editable-cancel btn-sm waves-effect waves-light"><i class="bx bx-trash-alt"></i></button>`;
                            }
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
            url: url.base_url(SalesInvoice.moduleApi()) + "delete",
            headers: {
                "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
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
            url: url.base_url(SalesInvoice.moduleApi()) + "confirmDelete",
            headers: {
                "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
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

    tagihkan: (elm, e) => {
        e.preventDefault();
        let params = {};
        params.id = $(elm).attr("data_id");

        // ambil options salesman dari select yang sudah ada di halaman
        let salesmanOptions = $('#salesman').html();

        Swal.fire({
            title: 'Tagihkan Invoice',
            html: `
            <div class="text-start mb-2">
                <label for="swal_salesman" class="form-label mb-1">Salesman</label>
                <select id="swal_salesman" class="form-select form-select-sm">
                    <option value="">-- Pilih Salesman --</option>
                    ${salesmanOptions}
                </select>
            </div>
            <div class="text-start">
                <label for="tgl_tagihan" class="form-label mb-1">Tanggal Tagihan</label>
                <input 
                    type="date" 
                    id="tgl_tagihan" 
                    class="form-control form-control-sm" 
                    value="${new Date().toISOString().split('T')[0]}"
                >
            </div>
        `,
            showCancelButton: true,
            confirmButtonText: 'Tagihkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            preConfirm: () => {
                const tgl = document.getElementById('tgl_tagihan').value;
                const salesman = document.getElementById('swal_salesman').value;

                if (!salesman) {
                    Swal.showValidationMessage('Salesman wajib dipilih');
                    return false;
                }
                if (!tgl) {
                    Swal.showValidationMessage('Tanggal tagihan wajib diisi');
                    return false;
                }

                return { salesman: salesman, tgl_tagihan: tgl };
            }
        }).then((result) => {
            if (!result.isConfirmed) return;

            params.salesman = result.value.salesman;
            params.tgl_tagihan = result.value.tgl_tagihan;

            $.ajax({
                type: "POST",
                dataType: "json",
                data: params,
                url: url.base_url(SalesInvoice.moduleApi()) + "tagihkan",
                headers: {
                    "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
                },
                beforeSend: () => {
                    message.loadingProses("Proses Simpan Data");
                },
                error: function () {
                    message.closeLoading();
                    message.sweetError("Informasi", "Gagal");
                },
                success: function (resp) {
                    message.closeLoading();
                    if (resp.is_valid) {
                        message.sweetSuccess("Informasi", "Data Berhasil Ditagihkan");
                        setTimeout(function () {
                            window.location.reload();
                        }, 1000);
                    } else {
                        message.sweetError("Informasi", resp.message);
                    }
                },
            });
        });
    },

    cancelTagihan: (elm, e) => {
        if (e) e.preventDefault();
        let params = {};
        params.id = $(elm).attr("data_id");

        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(SalesInvoice.moduleApi()) + "cancelTagihan",
            headers: {
                "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Simpan Data");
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

    showModalDO: (elm) => {
        let params = {};
        // const tax = $("#tax").val();
        // if (tax == "") {
        //     message.sweetError("Informasi", "Pilih Tax Terlebih Dahulu");
        //     return;
        // }

        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(SalesInvoice.moduleApi()) + "showModalDO",
            headers: {
                "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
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
                SalesInvoice.getDataDo();
            },
        });
    },

    showModalSO: (elm) => {
        let params = {};
        // const tax = $("#tax").val();
        // if (tax == "") {
        //     message.sweetError("Informasi", "Pilih Tax Terlebih Dahulu");
        //     return;
        // }

        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(SalesInvoice.moduleApi()) + "showModalSO",
            headers: {
                "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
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
                SalesInvoice.getDataSo();
            },
        });
    },

    getDataSo: () => {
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
                    "pagination-rounded"
                );
            },
            ajax: {
                url: url.base_url(SalesInvoice.moduleApi()) + `getDataSo`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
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
                    data: "so_number",
                },
                {
                    data: "so_date",
                },
                {
                    data: "nama_customer",
                },
                {
                    data: "address",
                },
                {
                    data: "top_name",
                },
                {
                    data: "status",
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        var html = "";
                        html += `<a href='' so_number="${row.so_number}" nama_customer="${row.nama_customer}"
                        customer="${row.customer_id}"
                        onclick="SalesInvoice.pilihDataSo(this, event)"
                        data_id="${row.id}" class="btn btn-info editable-submit btn-sm waves-effect waves-light"><i class="bx bx-edit"></i></a>&nbsp;
                        <!-- <input type="checkbox" class="checkbox-do" id="check-do"/> -->
                        `;
                        return html;
                    },
                },
            ],
        });
    },

    getDataDo: () => {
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
                    "pagination-rounded"
                );
            },
            ajax: {
                url: url.base_url(SalesInvoice.moduleApi()) + `getDataDo`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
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
                    data: "do_number",
                },
                {
                    data: "do_date",
                },
                {
                    data: "so_number",
                },
                {
                    data: "so_date",
                },
                {
                    data: "nama_customer",
                },
                {
                    data: "status",
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        var html = "";
                        html += `<a href='' so_number="${row.so_number}" nama_customer="${row.nama_customer}"
                        customer="${row.customer_id}"
                        do_number="${row.do_number}"
                        onclick="SalesInvoice.pilihDataDo(this, event)"
                        data_id="${row.id}" class="btn btn-info editable-submit btn-sm waves-effect waves-light"><i class="bx bx-edit"></i></a>&nbsp;
                        <!-- <input type="checkbox" class="checkbox-do" id="check-do"/> -->
                        `;
                        return html;
                    },
                },
            ],
        });
    },

    pilihDataDo: (elm, e) => {
        e.preventDefault();
        let nama_customer = $(elm).attr("nama_customer");
        let customer = $(elm).attr("customer");
        let so_number = $(elm).attr("so_number");
        let do_number = $(elm).attr("do_number");
        let data_id = $(elm).attr("data_id");

        $("#customer_id").val(customer + "//" + nama_customer);
        $("#do_number").val(do_number);
        $("#do_number").attr("data_id", data_id);

        $("button.btn-close").trigger("click");

        SalesInvoice.getDoDetail(data_id);
    },

    pilihDataSo: (elm, e) => {
        e.preventDefault();
        let nama_customer = $(elm).attr("nama_customer");
        let customer = $(elm).attr("customer");
        let so_number = $(elm).attr("so_number");
        let do_number = $(elm).attr("do_number");
        let data_id = $(elm).attr("data_id");

        $("#customer_id").val(customer + "//" + nama_customer);
        $("#so_number").val(so_number);
        $("#so_number").attr("data_id", data_id);

        $("button.btn-close").trigger("click");

        SalesInvoice.getSoDetail(data_id);
    },

    getSoDetail: (so_id) => {
        let params = {
            so_id: so_id,
        };

        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(SalesInvoice.moduleApi()) + "getSoDetail",
            headers: {
                "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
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
                const table_items = $("#table-items");
                table_items.find("tbody").html(resp);
                SalesInvoice.hitungSummaryAll();
            },
        });
    },

    getDoDetail: (do_id) => {
        let params = {
            do_id: do_id,
        };

        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(SalesInvoice.moduleApi()) + "getDoDetail",
            headers: {
                "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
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
                const table_items = $("#table-items");
                table_items.find("tbody").html(resp);
                SalesInvoice.hitungSummaryAll();
            },
        });
    },

    calcRow: (elm) => {
        const tr = $(elm).closest("tr");

        // Ambil value input
        const qty = parseFloat(tr.find("input#qty").val()) || 0;
        const price = parseFloat(tr.find("input#price").val()) || 0;
        const disc_persen = parseFloat(tr.find("input#disc_persen").val()) || 0;
        const disc_nominal =
            parseFloat(tr.find("input#disc_nominal").val()) || 0;

        // Hitung subtotal sebelum pajak
        const subTotal = qty * price;
        const disc = subTotal * (disc_persen / 100) + disc_nominal;
        const dpp = subTotal - disc; // DPP = dasar pengenaan pajak

        // Ambil rate pajak dari option terpilih
        const taxRate =
            parseFloat(tr.find("select#tax option:selected").data("rate")) || 0;
        const taxAmount = dpp * (taxRate / 100);

        // Total per baris = DPP + pajak
        const subtotalResult = dpp + taxAmount;

        // Update input subtotal
        tr.find("input#subtotal").val(subtotalResult.toFixed(2));

        // Simpan data pajak di row untuk reference
        tr.data("dpp", dpp);
        tr.data("tax_amount", taxAmount);
        tr.data("tax_rate", taxRate);

        // Hitung summary total
        SalesInvoice.hitungSummaryAll();
    },

    hitungSummaryAll: () => {
        let total = 0;
        let totalTaxs = 0;
        let disc_amount_header = 0;
        let total_discount_detail = 0;
        document.querySelectorAll("#table-items tbody tr").forEach((tr) => {
            disc_amount_header = parseFloat(tr.getAttribute("disc_amount_header")) || 0;
            const subtotal =
                parseFloat(
                    $(tr).find("td#subtotal").text().replace(/,/g, "")
                ) || 0;
            const totalTax = isNaN(
                parseFloat($(tr).find("td#tax").text().replace(/,/g, ""))
            );
            const discount =
                parseFloat(
                    $(tr).find("td#discount").text().replace(/,/g, "")
                ) || 0;
            // total_discount_detail += discount;
            total += subtotal;
            // totalTaxs += totalTax;
        });

        // total += totalTaxs;
        total -= disc_amount_header;
        document.getElementById("grand-total").textContent = total.toFixed(2);
    },

    removeRow: (elm) => {
        const data_id = $(elm).closest("tr").attr("data_id");
        if (data_id == "") {
            $(elm).closest("tr").remove();
        } else {
            $(elm).closest("tr").addClass("remove");
            $(elm).closest("tr").addClass("d-none");
        }

        SalesInvoice.hitungSummaryAll();
    },

    recalcExistingRow: (elm) => {
        const tr = $(elm).closest("tr");
        const qty = parseFloat($(elm).val()) || 0;
        const price = parseFloat(tr.attr("data-price")) || 0;
        const disc = parseFloat(tr.attr("data-disc")) || 0;
        const taxRate = parseFloat(tr.find("td#tax").attr("rate")) || 0;

        const subTotal = qty * price;
        const dpp = subTotal - disc;
        const taxAmount = dpp * (taxRate / 100);
        const subtotalResult = dpp + taxAmount;

        // Update td subtotal
        tr.find("td#subtotal").text(subtotalResult.toFixed(2));
        // Update td tax amount
        tr.find("td#tax").text(taxAmount.toFixed(2));

        SalesInvoice.hitungSummaryAll();
    },

    addRow: () => {
        const row = $("table#table-items")
            .find("tbody")
            .find("tr.input:last")
            .clone();
        row.removeClass("remove");
        row.removeClass("d-none");
        row.removeClass("freegood");
        row.find("input").val("");
        row.find("input#product").closest("div").find("button").text("Pilih");
        row.find("input#product")
            .closest("div")
            .find("button")
            .removeAttr("disabled");
        row.find("input#product").removeAttr("disabled");
        row.find("input#qty").removeAttr("disabled");
        row.find("button.btn-danger").removeAttr("disabled");
        row.removeAttr("data-free-for");
        row.find("td#unit").text("");
        row.find("td#unit").attr("data_id", "");
        row.attr("data_id", "");
        $("table#table-items").find("tbody").append(row);
    },

    getDataUomConversion: () => {
        const table_uom = $("table#table-data-uom").find("tbody").find("tr");
        const UOM_CONVERSION = [];
        $.each(table_uom, (index, elm) => {
            const product_id = $(elm).attr("product_id");
            const unit_id = $(elm).attr("unit_id");
            const conversion = $(elm).attr("conversion");
            UOM_CONVERSION.push({
                product_id: product_id,
                unit_id: unit_id,
                conversion: conversion,
            });
        });

        return UOM_CONVERSION;
    },

    getDataDiskon: () => {
        const table_diskon = $("table#table-data-diskon")
            .find("tbody")
            .find("tr");
        const DATA_DISKON = [];
        if (table_diskon.length > 0) {
            $.each(table_diskon, (index, elm) => {
                const product_id = $(elm).attr("product_id");
                const unit_id = $(elm).attr("unit");
                const id = $(elm).attr("data_id");
                const discount_type = $(elm).attr("discount_type");
                const discount_value = isNaN(
                    parseFloat($(elm).attr("discount_value"))
                )
                    ? 0
                    : parseFloat($(elm).attr("discount_value"));
                const customer_category = $(elm).attr("customer_category");
                const min_qty = isNaN(parseFloat($(elm).attr("min_qty")))
                    ? 0
                    : parseFloat($(elm).attr("min_qty"));
                const max_qty = isNaN(parseFloat($(elm).attr("max_qty")))
                    ? 0
                    : parseFloat($(elm).attr("max_qty"));
                const customer = $(elm).attr("customer");
                const berlaku_from = $(elm).attr("berlaku_from");

                DATA_DISKON.push({
                    product_id: product_id,
                    unit_id: unit_id,
                    id: id,
                    discount_type: discount_type,
                    discount_value: discount_value,
                    customer_category: customer_category,
                    min_qty: min_qty,
                    max_qty: max_qty,
                    customer: customer,
                    berlaku_from: berlaku_from,
                });
            });
        }

        return DATA_DISKON;
    },

    getDataDiskonFreeGood: () => {
        const rows = $("table#table-data-diskon-free tbody tr");
        const DATA_DISKON_FREE = [];

        if (rows.length > 0) {
            $.each(rows, (index, elm) => {
                const $tr = $(elm);

                const product_id = $tr.attr("product_id") || null;
                const unit_id = $tr.attr("unit") || null;
                const free_product = $tr.attr("free_product") || null;
                const free_unit_name = $tr.attr("free_unit_name") || null;
                const free_product_name = $tr.attr("free_product_name") || null;
                const free_unit = $tr.attr("free_unit") || null;
                const free_qty = isNaN(parseFloat($tr.attr("free_qty")))
                    ? 0
                    : parseFloat($tr.attr("free_qty"));
                const id = $tr.attr("data_id") || null;
                const customer_category = $tr.attr("customer_category") || null;
                const min_qty = isNaN(parseFloat($tr.attr("min_qty")))
                    ? 0
                    : parseFloat($tr.attr("min_qty"));
                const max_qty = isNaN(parseFloat($tr.attr("max_qty")))
                    ? 0
                    : parseFloat($tr.attr("max_qty"));
                const customer_id = $tr.attr("customer") || null;
                const berlaku_from = $tr.attr("berlaku_from") || null;

                DATA_DISKON_FREE.push({
                    id,
                    product_id,
                    unit_id,
                    min_qty,
                    max_qty,
                    free_product,
                    free_product_name,
                    free_unit_name,
                    free_unit,
                    free_qty,
                    customer_id,
                    customer_category,
                    berlaku_from,
                });
            });
        }

        return DATA_DISKON_FREE;
    },

    calcDiscRow: (elm) => {
        const tr = $(elm).closest("tr");
        const qty = parseFloat(tr.find("#qty").val()) || 0;
        const productId = tr.find("#product").attr("data_id");
        const satuanId = tr.find("td#unit").attr("data_id");
        const price = parseFloat(tr.find("#unit_price").val()) || 0;
        const customerId = $("#customer_id").val();
        const today = new Date().toISOString().slice(0, 10);

        if (!productId) return;

        const UOM_CONVERSION = SalesInvoice.getDataUomConversion();
        const DATA_DISKON = SalesInvoice.getDataDiskon();
        const DATA_DISKON_FREE = SalesInvoice.getDataDiskonFreeGood();

        // Konversi qty input ke satuan terkecil
        const qtySmallest = SalesInvoice.convertToSmallest(
            UOM_CONVERSION,
            productId,
            satuanId,
            qty
        );

        // Cari data diskon yang cocok
        const applicable = DATA_DISKON.find((d) => {
            // konversi range min/max ke satuan terkecil
            const minSmall = SalesInvoice.convertToSmallest(
                UOM_CONVERSION,
                d.product_id,
                d.unit_id,
                d.min_qty
            );
            const maxSmall = SalesInvoice.convertToSmallest(
                UOM_CONVERSION,
                d.product_id,
                d.unit_id,
                d.max_qty
            );

            return (
                d.product_id == productId &&
                qtySmallest >= minSmall &&
                qtySmallest <= maxSmall &&
                (!d.customer_id || d.customer_id == customerId) &&
                today >= d.berlaku_from
            );
        });

        const discPercentInput = tr.find("#disc_percent");
        const discAmountInput = tr.find("#disc_amount");
        const subtotalInput = tr.find("#subtotal");

        if (applicable) {
            if (applicable.discount_type === "percent") {
                discPercentInput.val(applicable.discount_value);
                discAmountInput.val(
                    (price * qty * applicable.discount_value) / 100
                );
            } else {
                discPercentInput.val(0);
                discAmountInput.val(applicable.discount_value);
            }
        } else {
            discPercentInput.val(0);
            discAmountInput.val(0);
        }

        // Hitung subtotal
        const discAmount = parseFloat(discAmountInput.val()) || 0;
        const subtotal = price * qty - discAmount;
        subtotalInput.val(subtotal.toFixed(2));

        // ========================
        // CARI DISKON FREE GOOD
        // ========================
        const applicableFree = DATA_DISKON_FREE.find((d) => {
            const minSmall = SalesInvoice.convertToSmallest(
                UOM_CONVERSION,
                d.product_id,
                d.unit_id,
                d.min_qty
            );
            const maxSmall = SalesInvoice.convertToSmallest(
                UOM_CONVERSION,
                d.product_id,
                d.unit_id,
                d.max_qty
            );

            const isApplicable =
                d.product_id == productId &&
                qtySmallest >= minSmall &&
                qtySmallest <= maxSmall &&
                (!d.customer_id || d.customer_id == customerId) &&
                today >= d.berlaku_from;
            return isApplicable;
        });

        // Jika ada free good
        if (applicableFree) {
            const freeQty = applicableFree.free_qty || 0;

            // Cek apakah baris free good sudah pernah ditambahkan
            const exists =
                tr.next('tr[data-free-for="' + productId + '"]').length > 0;

            if (!exists) {
                const freeRow = `
                    <tr class="input freegood" data-free-for="${productId}">
                        <td>
                            <div class="input-group">
                                <button class="btn btn-outline-secondary" type="button" disabled onclick="SalesInvoice.showDataProduct(this)">Free</button>
                                <input disabled type="text" id="product" class="form-control"
                                    data_id="${applicableFree.free_product}"
                                    value="${applicableFree.free_product_name ||
                    "Free Product"
                    }">
                            </div>
                        </td>
                        <td id="unit" data_id="${applicableFree.free_unit}">
                            ${applicableFree.free_unit_name || ""}
                        </td>
                        <td><input type="number" class="form-control" id="qty" value="${freeQty}" disabled></td>
                        <td><input type="number" class="form-control" id="unit_price" value="0" disabled></td>
                        <td><input type="number" class="form-control" id="disc_percent" value="0" disabled></td>
                        <td><input type="number" class="form-control" id="disc_amount" value="0" disabled></td>
                        <td><input type="text" class="form-control" id="subtotal" value="0" disabled></td>
                        <td class="text-center"><button type="button" class="btn btn-sm btn-danger" disabled onclick="SalesInvoice.removeRow(this)"><i class="bx bx-gift"></i></button></td>
                    </tr>
                `;

                tr.after(freeRow);
            }
        } else {
            // Hapus baris freegood lama jika qty tidak lagi memenuhi
            tr.next('tr.freegood[data-free-for="' + productId + '"]').remove();
        }

        // Update total keseluruhans
        SalesInvoice.hitungSummaryAll();
    },

    convertToSmallest: (UOM_CONVERSIONS, productId, satuanId, qty) => {
        const uom = UOM_CONVERSIONS.find(
            (u) => u.product_id == productId && u.unit_id == satuanId
        );
        if (!uom) return qty; // fallback jika tidak ditemukan
        return qty * uom.conversion;
    },

    changeCustomer: (elm) => {
        const table = $("table#table-items tbody tr.input");
        let result = [];

        table.each((index, elm) => {
            if (index > 0) {
                $(elm).remove();
            }

            $(elm).find("input").val("");
            $(elm).find("td#unit").text("");
            $(elm).find("td#unit").attr("data_id", "");
            $(elm).find("#price").attr("data_id", "");
        });
    },

    getCustomer: (elm) => {
        const url = $("input#url").val();
        const id = $("input#id").val();
        const salesman = $(elm).val();
        if (id == "") {
            window.location.href = url + "?salesman=" + salesman;
        } else {
            window.location.href = url + "&salesman=" + salesman;
        }
    },

    editReload: () => {
        const id = $("#id").val();
        if (id != "") {
            const table = $("table#table-items tbody tr.input");
            let resultProduct = [];

            table.each((index, elm) => {
                const $row = $(elm);
                const isFreeGood = $row.hasClass("freegood");

                if (!isFreeGood) {
                    resultProduct.push({
                        product_id:
                            $row.find("#product").attr("data_id") || null,
                        product_name: $row.find("#product").val() || "",
                        unit_id: $row.find("td#unit").attr("data_id") || null,
                    });
                }
            });

            // 2️⃣ Hapus duplikat berdasarkan product_id
            resultProduct = resultProduct.filter(
                (value, index, self) =>
                    index ===
                    self.findIndex((t) => t.product_id === value.product_id)
            );

            // 3️⃣ Loop per product_id
            resultProduct.forEach((item) => {
                const { product_id, product_name, unit_id } = item;

                // Contoh: panggil fungsi per produk
                SalesInvoice.showDiscountProduct(
                    [product_id],
                    [product_name],
                    [unit_id]
                );
                SalesInvoice.showDiscountFreeProduct(
                    [product_id],
                    [product_name],
                    [unit_id]
                );
                SalesInvoice.showQtySmallestProduct(
                    [product_id],
                    [product_name],
                    [unit_id]
                );
            });
        }
    },

    filterData: () => {
        $("#table-data").DataTable().ajax.reload();
        $("#table-data-do").DataTable().ajax.reload();
    },

    showCorrectionHistory: (elm, e) => {
        e.preventDefault();
        const id = $(elm).attr("data_id");
        const invoiceNumber = $(elm).attr("data_number") || "";

        $.ajax({
            type: "POST",
            dataType: "json",
            data: { id: id, invoice_number: invoiceNumber },
            url: url.base_url(SalesInvoice.moduleApi()) + "getCorrectionHistory",
            headers: {
                "X-CSRF-TOKEN": SalesInvoice.csrf_token(),
            },
            success: function (resp) {
                const body = $("#correction-history-body");
                if (!resp.is_valid) {
                    body.html(`<div class="alert alert-danger mb-0">${resp.message}</div>`);
                } else if (!resp.data || resp.data.length === 0) {
                    body.html('<div class="alert alert-info mb-0">Belum ada riwayat koreksi untuk invoice ini.</div>');
                } else {
                    let html = '<div class="table-responsive"><table class="table table-sm table-bordered align-middle"><thead class="table-light"><tr><th>Waktu</th><th>Pelaksana</th><th>Alasan</th><th>Dampak</th><th>Sebelum</th><th>Sesudah</th></tr></thead><tbody>';
                    resp.data.forEach((row) => {
                        const before = row.before || {};
                        const after = row.after || {};
                        const beforeHeader = before.header || {};
                        const afterHeader = after.header || {};
                        const scope = after.change_scope === "quantity" ? "Kuantitas / Item" : "Nilai Invoice";
                        html += `<tr>
                            <td>${row.created_at ? new Date(row.created_at).toLocaleString("id-ID") : "-"}</td>
                            <td>${row.actor_name || "-"}</td>
                            <td>${row.reason || "-"}</td>
                            <td>${scope}</td>
                            <td><div>Total: ${beforeHeader.total_amount ?? "-"}</div><div>Item: ${(before.items || []).length}</div><div>DO: ${beforeHeader.do_number ?? "-"}</div><div>PL: ${beforeHeader.packing_list_no ?? "-"}</div></td>
                            <td><div>Total: ${afterHeader.total_amount ?? "-"}</div><div>Item: ${(after.items || []).length}</div><div>Invoice: ${afterHeader.invoice_number ?? "-"}</div><div>${after.stock_note || ""}</div></td>
                        </tr>`;
                    });
                    html += '</tbody></table></div>';
                    body.html(html);
                }
                new bootstrap.Modal(document.getElementById("modal-correction-history")).show();
            },
            error: function () {
                message.sweetError("Informasi", "Gagal memuat riwayat koreksi");
            },
        });
    },

    search: (elm, state = '') => {
        const url = $(elm).attr("url");
        const start_date = $("#start_date").val();
        const end_date = $("#end_date").val();
        const belum_lunas = $("#belum_lunas").is(":checked") ? 1 : 0;
        if (start_date == "" || end_date == "") {
            message.sweetError("Informasi", "Pilih tanggal start dan end terlebih dahulu");
            return;
        }
        window.location.href = url + "?start_date=" + start_date + "&end_date=" + end_date + "&belum_lunas=" + belum_lunas + "&state=" + state;
    },

    checkAll: (elm) => {
        let checked = $(elm).is(":checked");
        document.querySelectorAll(".check-item").forEach((el) => {
            el.checked = checked;
        });
    },

    cetakAll: (elm, e) => {
        e.preventDefault();

        let ids = [];
        document.querySelectorAll(".check-item:checked").forEach((el) => {
            ids.push(el.value);
        });

        if (ids.length === 0) {
            alert("Pilih minimal 1 invoice untuk dicetak.");
            return;
        }

        // 🔥 Kirim ke controller (sesuai backend Anda)
        const url = $(elm).attr("url");
        window.open(url + "?ids=" + ids.join(","), "_blank");
    },

    generate: (elm) => {
        const checkDo = $('input.checkbox-do');
        $("button.btn-close").trigger("click");

        $.each(checkDo, function (elm) {
            if ($(this).is(':checked')) {
                const data_id = $(this).closest('td').find('a').attr('data_id');
                SalesInvoice.getDoDetail(data_id);
            }
        });
    }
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
    SalesInvoice.setSelect2();
    SalesInvoice.getData();
    SalesInvoice.getDataFromDO();
    SalesInvoice.getDataTagihan();
    SalesInvoice.getDataFromSOCanceled();
    SalesInvoice.editReload();
});
