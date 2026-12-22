let elmChoose;
let discProduct = [];
let SalesPlan = {
    module: () => {
        return "transaksi/sales_plan";
    },

    csrf_token: () => {
        return $('meta[name="csrf-token"]').attr("content");
    },

    moduleApi: () => {
        return "api/" + SalesPlan.module();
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
        window.location.href = url.base_url(SalesPlan.module()) + "/";
    },

    add: (elm, e) => {
        e.preventDefault();
        window.location.href = url.base_url(SalesPlan.module()) + "add";
    },

    // Ambil data dari tabel detail (Plan Details)
    // getPostItem: () => {
    //     const table = $("table#table-items tbody tr.input");
    //     let result = [];

    //     table.each((index, elm) => {
    //         const $row = $(elm);
    //         // hanya push jika data_id kosong
    //         if ($row.attr("data_id") !== "" && $row.hasClass("remove") == false) return;

    //         result.push({
    //             id: $row.attr("data_id") || null,

    //             customer_id: $row.find("#customer_id").attr("data_id") || null,
    //             customer_name: $row.find("#customer_id").val() || "",

    //             visit_type: $row.find("#visit_type").val() || "",

    //             visit_mon: $row.find("#visit_mon").is(":checked") ? 1 : 0,
    //             visit_tue: $row.find("#visit_tue").is(":checked") ? 1 : 0,
    //             visit_wed: $row.find("#visit_wed").is(":checked") ? 1 : 0,
    //             visit_thu: $row.find("#visit_thu").is(":checked") ? 1 : 0,
    //             visit_fri: $row.find("#visit_fri").is(":checked") ? 1 : 0,
    //             visit_sat: $row.find("#visit_sat").is(":checked") ? 1 : 0,
    //             visit_sun: $row.find("#visit_sun").is(":checked") ? 1 : 0,

    //             note: $row.find("#note").val() || "",
    //             type: $row.find("#type").val() || "PERMANEN",

    //             remove: $row.hasClass("remove") ? 1 : 0,
    //         });
    //     });

    //     return result;
    // },

    getPostItem: () => {
        let result = [];

        // Ambil semua tr via DataTable nodes() agar rows di halaman lain ikut terbaca
        let dt = $("#table-items").DataTable();
        let allRows = dt.rows({ search: 'none' }).nodes().toArray(); // semua row, bukan cuma yang visible

        allRows.forEach((elm) => {
            const $row = $(elm);
            if (!$row.hasClass("input")) return;
            if ($row.hasClass("remove")) return;

            result.push({
                id: $row.attr("data_id") || null,
                customer_id: $row.find("#customer_id").attr("data_id") || null,
                customer_name: $row.find("#customer_id").val() || "",
                visit_type: $row.find("#visit_type").val() || "",
                visit_mon: $row.find("#visit_mon").is(":checked") ? 1 : 0,
                visit_tue: $row.find("#visit_tue").is(":checked") ? 1 : 0,
                visit_wed: $row.find("#visit_wed").is(":checked") ? 1 : 0,
                visit_thu: $row.find("#visit_thu").is(":checked") ? 1 : 0,
                visit_fri: $row.find("#visit_fri").is(":checked") ? 1 : 0,
                visit_sat: $row.find("#visit_sat").is(":checked") ? 1 : 0,
                visit_sun: $row.find("#visit_sun").is(":checked") ? 1 : 0,
                note: $row.find("#note").val() || "",
                type: $row.find("#type").val() || "PERMANEN",
                remove: 0,
            });
        });

        return result;
    },

    // Ambil data utama dari header form
    getPostInput: () => {
        let data = {
            id: $("#id").val() || null,
            plan_code: $("#plan_code").val() || "",
            period_year: $("#period_year").val() || "",
            period_month: $("#period_month").val() || "",
            salesman: $("#salesman").val() || "",
            description: $("#description").val() || "",
            items: SalesPlan.getPostItem(),
        };

        return data;
    },

    submitImport: (elm, e) => {
        e.preventDefault();
        let form = $(elm).closest("div.row");
        if (validation.runWithElement(form)) {
            $("form#form-product").submit();
        } else {
            message.sweetError("Informasi", "Data Belum Lengkap");
        }
    },

    importDetail: () => {
        const id = $("#id").val();
        if (!id) {
            message.sweetError("Informasi", "Simpan data terlebih dahulu sebelum import");
            return;
        }
        $("#import-file").trigger("click");
    },

    submit: (elm, e) => {
        e.preventDefault();
        let form = $(elm).closest("div.row");
        if (validation.runWithElement(form)) {
            let params = SalesPlan.getPostInput();
            $.ajax({
                type: "POST",
                dataType: "json",
                data: params,
                url: url.base_url(SalesPlan.moduleApi()) + "submit",
                headers: {
                    "X-CSRF-TOKEN": SalesPlan.csrf_token(),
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
                            SalesPlan.back();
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
        window.location.href = url.base_url(SalesPlan.module()) + "/";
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
                    "pagination-rounded",
                );
            },
            ajax: {
                url: url.base_url(SalesPlan.moduleApi()) + `getData`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": SalesPlan.csrf_token(),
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
                    data: "plan_code",
                },
                {
                    data: "period_year",
                },
                {
                    data: "period_month",
                },
                {
                    data: "description",
                },
                {
                    data: "created_by_name",
                },
                {
                    data: "salesname_nik",
                },
                {
                    data: "salesname",
                },
                {
                    data: "status",
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        // var html = `<a href='${url.base_url(
                        //     SalesPlan.module()
                        // )}cetak?id=${data}' data_id="${
                        //     row.id
                        // }" class="btn btn-info editable-submit btn-sm waves-effect waves-light"><i class="bx bx-printer"></i></a>&nbsp;`;
                        let html = "";
                        if (updateAction == 1) {
                            html += `<a href='${url.base_url(
                                SalesPlan.module(),
                            )}ubah?id=${data}' data_id="${row.id
                                }" class="btn btn-success editable-submit btn-sm waves-effect waves-light"><i class="bx bx-edit"></i></a>&nbsp;`;
                        }
                        if (deleteAction == 1) {
                            if (row.status == "DRAFT") {
                                html += `<button type="button" data_id="${row.id}" onclick="SalesPlan.delete(this, event)" class="btn btn-danger editable-cancel btn-sm waves-effect waves-light"><i class="bx bx-trash-alt"></i></button>`;
                            }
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
            url: url.base_url(SalesPlan.moduleApi()) + "delete",
            headers: {
                "X-CSRF-TOKEN": SalesPlan.csrf_token(),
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
            url: url.base_url(SalesPlan.moduleApi()) + "confirmDelete",
            headers: {
                "X-CSRF-TOKEN": SalesPlan.csrf_token(),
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

    showDataProduct: (elm) => {
        let params = {};
        const customer = $(elm).closest("tr").find("#customer_id").val();
        if (customer == "") {
            message.sweetError("Informasi", "Pilih Customer");
            return false;
        }

        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(SalesPlan.moduleApi()) + "showDataProduct",
            headers: {
                "X-CSRF-TOKEN": SalesPlan.csrf_token(),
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
                SalesPlan.getDataProduct();
            },
        });
    },

    showDataCustomer: (elm) => {
        let params = {};
        const customer = $("#customer_id").val();

        $.ajax({
            type: "POST",
            dataType: "html",
            data: params,
            url: url.base_url(SalesPlan.moduleApi()) + "showDataCustomer",
            headers: {
                "X-CSRF-TOKEN": SalesPlan.csrf_token(),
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
                SalesPlan.getDataCustomer();
            },
        });
    },

    getDataProduct: () => {
        let tableData = $("table#table-data-modal");
        const params = {
            customer: $("#customer_id").val(),
        };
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
                url: url.base_url(SalesPlan.moduleApi()) + `getDataProduct`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": SalesPlan.csrf_token(),
                },
                data: params,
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
                    data: "type",
                },
                {
                    data: "model_number",
                },
                {
                    data: "id",
                    render: function (data, type, row) {
                        var html = "";
                        html += `<a href='' produk_id="${row.id}"
                        code="${row.code}" produk_name="${row.name}"
                        model_number="${row.model_number}"
                        onclick="SalesPlan.pilihDataProduct(this, event)"
                        data_id="${row.id}" class="btn btn-info editable-submit btn-sm waves-effect waves-light"><i class="bx bx-edit"></i></a>&nbsp;`;
                        return html;
                    },
                },
            ],
        });
    },

    getDataCustomer: () => {
        let tableData = $("table#table-data-modal");
        const params = {
            customer: $("#customer_id").val(),
        };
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
                url: url.base_url(SalesPlan.moduleApi()) + `getDataCustomer`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": SalesPlan.csrf_token(),
                },
                data: params,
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
                        html += `<a href='' data_id="${row.id}" category="${row.customer_category}" customer_name="${row.nama_customer}"
                        code="${row.code}"
                        onclick="SalesPlan.pilihDataCustomer(this, event)"
                        class="btn btn-info editable-submit btn-sm waves-effect waves-light"><i class="bx bx-edit"></i></a>&nbsp;`;
                        return html;
                    },
                },
            ],
        });
    },

    pilihDataProduct: (elm, e) => {
        e.preventDefault();
        let produk_name = $(elm).attr("produk_name");
        let produk_id = $(elm).attr("produk_id");
        let model_number = $(elm).attr("model_number");
        let code = $(elm).attr("code");
        $(elmChoose)
            .closest("div")
            .find("input")
            .val(produk_id + "//" + produk_name);
        $(elmChoose).closest("div").find("input").attr("data_id", produk_id);
        $("button.btn-close").trigger("click");
    },

    pilihDataCustomer: (elm, e) => {
        e.preventDefault();
        let customer_name = $(elm).attr("customer_name");
        let data_id = $(elm).attr("data_id");
        $(elmChoose)
            .closest("div")
            .find("input")
            .val(data_id + "//" + customer_name);
        $(elmChoose).closest("div").find("input").attr("data_id", data_id);
        $("button.btn-close").trigger("click");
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
        SalesPlan.hitungSummaryAll();
    },

    hitungSummaryAll: () => {
        let total = 0;
        document.querySelectorAll("#table-items tbody tr").forEach((tr) => {
            const subtotal =
                parseFloat(tr.querySelector("#subtotal").value) || 0;
            total += subtotal;
        });
        document.getElementById("total-harga").textContent = total.toFixed(2);
    },

    // removeRow: (elm) => {
    //     const data_id = $(elm).closest("tr").attr("data_id");
    //     if (data_id == "") {
    //         $(elm).closest("tr").remove();
    //     } else {
    //         $(elm).closest("tr").addClass("remove");
    //         $(elm).closest("tr").addClass("d-none");
    //     }

    //     const product_id = $(elm).closest("tr").find("input#product").val();
    //     const splitProductId = product_id.split("//");
    //     const programDiskon = $(`.diskon-` + splitProductId[1]);
    //     programDiskon.remove();
    // },

    removeRow: (elm) => {
        const dt = $("#table-items").DataTable();
        const $tr = $(elm).closest("tr");
        const data_id = $tr.attr("data_id");

        if (!data_id || data_id === "") {
            dt.row($tr).remove().draw(false);
        } else {
            $.ajax({
                url: url.base_url(SalesPlan.moduleApi()) + "delete-item",
                type: "POST",
                data: {
                    id: data_id,
                },
                headers: {
                    "X-CSRF-TOKEN": SalesPlan.csrf_token(),
                },
                beforeSend: function () {
                    message.loadingProses('Proses Hapus Data');
                },
                error: function (XMLHttpRequest, textStatus, errorThrown) {
                    message.closeLoading();
                    message.sweetError('Informasi', 'Gagal Menghapus Data ' + XMLHttpRequest.responseText);
                },

                success: function (resp) {
                    message.closeLoading();
                    if (resp.is_valid) {
                        message.sweetSuccess('Informasi', 'Berhasil Menghapus Data');
                        setTimeout(function () {
                            $tr.addClass("remove d-none");
                            dt.row($tr).invalidate().draw(false);
                        }, 1000);
                    } else {
                        message.sweetError("Informasi", resp.message);
                    }
                },
            });
        }
    },

    // addRow: () => {
    //     const row = $("table#table-items")
    //         .find("tbody")
    //         .find("tr.input:last")
    //         .clone();
    //     row.removeClass("remove");
    //     row.removeClass("d-none");
    //     row.removeClass("freegood");
    //     row.find("input").val("");
    //     row.find("input#product").closest("div").find("button").text("Pilih");
    //     row.find("input#product")
    //         .closest("div")
    //         .find("button")
    //         .removeAttr("disabled");
    //     row.find("input#product").removeAttr("disabled");
    //     row.find("input#qty").removeAttr("disabled");
    //     row.find("button.btn-danger").removeAttr("disabled");
    //     row.removeAttr("data-free-for");
    //     row.find("td#unit").text("");
    //     row.find("td#unit").attr("data_id", "");
    //     row.attr("data_id", "");
    //     $("table#table-items").find("tbody").append(row);
    // },

    setPlanType: (type, elm) => {
        window._activePlanType = type;

        $("#itemTab .nav-link").removeClass("active");
        $(elm).addClass("active");

        if ($.fn.DataTable.isDataTable("#table-items")) {
            $("#table-items").DataTable().draw(false);
        }
    },

    setVisitDay: (day) => {
        window._activeVisitDay = day || "";

        if ($.fn.DataTable.isDataTable("#table-items")) {
            $("#table-items").DataTable().draw(false);
        }
    },

    updateVisitSummary: () => {
        const $summary = $("#visit-summary");
        if (!$summary.length) return;
        if (!$.fn.DataTable.isDataTable("#table-items")) return;

        const dt = $("#table-items").DataTable();
        const rows = dt.rows({ search: "applied" }).nodes().toArray();

        const counts = {};
        let total = 0;
        rows.forEach((tr) => {
            const $row = $(tr);
            if (!$row.hasClass("input") || $row.hasClass("remove")) return;

            const $select = $row.find("select#visit_type");
            const label = ($select.find("option:selected").text() || "")
                .split(" - ")[0]
                .trim();
            if (!label) return;

            counts[label] = (counts[label] || 0) + 1;
            total++;
        });

        const order = [];
        $("#table-items tbody tr.input select#visit_type")
            .first()
            .find("option")
            .each(function () {
                const label = ($(this).text() || "").split(" - ")[0].trim();
                if (label && !order.includes(label)) order.push(label);
            });
        Object.keys(counts).forEach((label) => {
            if (!order.includes(label)) order.push(label);
        });

        const colors = [
            "bg-primary",
            "bg-success",
            "bg-info",
            "bg-warning",
            "bg-secondary",
        ];
        let html = `<span class="badge bg-dark fs-6">Total: ${total}</span>`;
        order.forEach((label, index) => {
            if (!counts[label]) return;
            html += `<span class="badge ${colors[index % colors.length]} fs-6">${label}: ${counts[label]}</span>`;
        });

        $summary.html(html);
    },

    addRow: () => {
        const dt = $("#table-items").DataTable();

        // Clone dari row terakhir sebagai template
        const $lastRow = $("table#table-items tbody tr.input:last");
        const $newRow = $lastRow.clone();

        $newRow.removeClass("remove d-none freegood");
        $newRow.find("input").val("");
        $newRow.find("input[type='checkbox']").prop("checked", false);
        $newRow.find("input#customer_id").attr("data_id", "");
        $newRow.find("#type").val(window._activePlanType || "PERMANEN");
        $newRow.removeAttr("data_id");
        $newRow.attr("data_id", "");

        // Tambah via DataTable row.add() agar terdaftar di DT
        dt.row.add($newRow[0]).draw(false);
    },

    swapF2: () => {
        let rows;

        if ($.fn.DataTable.isDataTable("#table-items")) {
            // Ambil semua row termasuk yang ada di halaman lain
            rows = $("#table-items").DataTable().rows({ search: 'none' }).nodes().toArray();
        } else {
            rows = $("table#table-items tbody tr.input").toArray();
        }

        // Jika ada baris yang dichecklist, hanya baris itu yang ditukar
        const onlyChecked = rows.some((elm) => {
            const $row = $(elm);
            return (
                $row.hasClass("input") &&
                !$row.hasClass("remove") &&
                $row.find("input.check-customer").is(":checked")
            );
        });

        let swapped = 0;

        rows.forEach((elm) => {
            const $row = $(elm);
            if (!$row.hasClass("input")) return;
            if ($row.hasClass("remove")) return;
            if (onlyChecked && !$row.find("input.check-customer").is(":checked")) return;

            const $visitType = $row.find("select#visit_type");
            const value = $visitType.val();

            if (value == "13") {
                $visitType.val("14");
                swapped++;
            } else if (value == "14") {
                $visitType.val("13");
                swapped++;
            }
        });

        if ($.fn.DataTable.isDataTable("#table-items")) {
            $("#table-items").DataTable().draw(false);
        }

        if (swapped > 0) {
            message.sweetSuccess("Informasi", swapped + " baris berhasil ditukar");
        } else {
            message.sweetError("Informasi", "Tidak ada baris F2-1 / F2-2");
        }
    },

    _editingDetailId: null,

    showAddCustomer: () => {
        const headerId = $("#id").val();
        if (!headerId) {
            message.sweetError("Informasi", "Simpan Sales Plan terlebih dahulu");
            return;
        }

        SalesPlan._editingDetailId = null;
        $("#modal-add-customer-title").text("Tambah Customer");

        SalesPlan.initAddCustomerSelect();

        if ($("#add_customer_id").hasClass("select2-hidden-accessible")) {
            $("#add_customer_id").val(null).trigger("change");
        }
        $("#add_note").val("");
        $("#add_type").val("PERMANEN");
        $("#add_visit_type").prop("selectedIndex", 0);
        $("#add_visit_mon, #add_visit_tue, #add_visit_wed, #add_visit_thu, #add_visit_fri, #add_visit_sat, #add_visit_sun")
            .prop("checked", false);

        $("#btn-show-add-customer").trigger("click");
    },

    showEditCustomer: (elm) => {
        const $row = $(elm).closest("tr");
        const detailId = $row.attr("data_id");
        const headerId = $("#id").val();

        if (!headerId) {
            message.sweetError("Informasi", "Simpan Sales Plan terlebih dahulu");
            return;
        }
        if (!detailId) {
            message.sweetError("Informasi", "Simpan Sales Plan terlebih dahulu");
            return;
        }

        SalesPlan._editingDetailId = detailId;
        $("#modal-add-customer-title").text("Edit Customer");

        SalesPlan.initAddCustomerSelect();

        const $customer = $row.find("#customer_id");
        const customerVal = $customer.val() || "";
        const customerId = $customer.attr("data_id") || "";
        const customerName =
            customerVal.indexOf("//") !== -1
                ? customerVal.split("//").slice(1).join("//")
                : customerVal;

        const $select = $("#add_customer_id");
        $select.empty();
        if (customerId) {
            $select.append(new Option(customerName, customerId, true, true));
        }
        $select.trigger("change");

        $("#add_visit_type").val($row.find("#visit_type").val() || "");
        ["mon", "tue", "wed", "thu", "fri", "sat", "sun"].forEach((day) => {
            $("#add_visit_" + day).prop(
                "checked",
                $row.find("#visit_" + day).is(":checked"),
            );
        });
        $("#add_note").val($row.find("#note").val() || "");
        $("#add_type").val($row.find("#type").val() || "PERMANEN");

        $("#btn-show-add-customer").trigger("click");
    },

    initAddCustomerSelect: () => {
        const $select = $("#add_customer_id");
        if (!$select.length) return;
        if ($select.hasClass("select2-hidden-accessible")) return;

        $select.select2({
            dropdownParent: $("#modal-add-customer"),
            placeholder: "Cari kode / nama customer...",
            allowClear: true,
            minimumInputLength: 1,
            ajax: {
                url: url.base_url(SalesPlan.moduleApi()) + "getCustomerOptions",
                type: "POST",
                dataType: "json",
                delay: 250,
                cache: true,
                headers: {
                    "X-CSRF-TOKEN": SalesPlan.csrf_token(),
                },
                data: (params) => {
                    return { q: params.term || "" };
                },
                processResults: (data) => {
                    return data;
                },
            },
        });
    },

    saveCustomer: (elm, e) => {
        e.preventDefault();

        const headerId = $("#id").val();
        const customerId = $("#add_customer_id").val();

        if (!headerId) {
            message.sweetError("Informasi", "Simpan Sales Plan terlebih dahulu");
            return;
        }
        if (!customerId) {
            message.sweetError("Informasi", "Pilih Customer");
            return;
        }

        const params = {
            header_id: headerId,
            customer_id: customerId,
            visit_type: $("#add_visit_type").val(),
            visit_mon: $("#add_visit_mon").is(":checked") ? 1 : 0,
            visit_tue: $("#add_visit_tue").is(":checked") ? 1 : 0,
            visit_wed: $("#add_visit_wed").is(":checked") ? 1 : 0,
            visit_thu: $("#add_visit_thu").is(":checked") ? 1 : 0,
            visit_fri: $("#add_visit_fri").is(":checked") ? 1 : 0,
            visit_sat: $("#add_visit_sat").is(":checked") ? 1 : 0,
            visit_sun: $("#add_visit_sun").is(":checked") ? 1 : 0,
            note: $("#add_note").val() || "",
            type: $("#add_type").val(),
        };

        const editingId = SalesPlan._editingDetailId || null;
        if (editingId) {
            params.id = editingId;
        }

        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url:
                url.base_url(SalesPlan.moduleApi()) +
                (editingId ? "update-customer" : "save-customer"),
            headers: {
                "X-CSRF-TOKEN": SalesPlan.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Simpan Customer...");
            },
            error: function () {
                message.closeLoading();
                message.sweetError("Informasi", "Gagal");
            },
            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    message.sweetSuccess("Informasi", resp.message || "Customer berhasil ditambahkan");
                    if (editingId) {
                        SalesPlan.updateCustomerRow(editingId, resp.data || {});
                    } else {
                        SalesPlan.appendCustomerRow(resp.data || {});
                    }

                    SalesPlan._editingDetailId = null;

                    const modalEl = document.getElementById("modal-add-customer");
                    if (modalEl && window.bootstrap) {
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) modal.hide();
                    }
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    updateCustomerRow: (detailId, row) => {
        let $row = null;
        if ($.fn.DataTable.isDataTable("#table-items")) {
            const dt = $("#table-items").DataTable();
            dt.rows({ search: "none" })
                .nodes()
                .toArray()
                .forEach((node) => {
                    if ($(node).attr("data_id") == detailId) {
                        $row = $(node);
                    }
                });
        } else {
            $row = $("table#table-items tbody tr.input")
                .filter(function () {
                    return $(this).attr("data_id") == detailId;
                })
                .first();
        }
        if (!$row || !$row.length) return;

        $row.find("td:first").text(row.customer_code || "");

        const $customer = $row.find("#customer_id");
        $customer.val((row.customer_id || "") + "//" + (row.customer_name || ""));
        $customer.attr("data_id", row.customer_id || "");

        $row.find("#visit_type").val(row.visit_type);
        ["mon", "tue", "wed", "thu", "fri", "sat", "sun"].forEach((day) => {
            $row.find("#visit_" + day).prop(
                "checked",
                String(row["visit_" + day]) === "1",
            );
        });
        $row.find("#note").val(row.note || "");
        $row.find("#type").val(row.type || "PERMANEN");

        if ($.fn.DataTable.isDataTable("#table-items")) {
            $("#table-items").DataTable().row($row[0]).invalidate().draw(false);
        }
        SalesPlan.updateVisitSummary();
    },

    appendCustomerRow: (row) => {
        const $lastRow = $("table#table-items tbody tr.input:last");
        if (!$lastRow.length) return;

        const $newRow = $lastRow.clone();
        $newRow.removeClass("remove d-none freegood");
        $newRow.attr("data_id", row.id || "");
        $newRow.find("input.check-customer").prop("checked", false);
        $newRow.find("td:first").text(row.customer_code || "");

        const $customer = $newRow.find("#customer_id");
        $customer.val((row.customer_id || "") + "//" + (row.customer_name || ""));
        $customer.attr("data_id", row.customer_id || "");

        $newRow.find("#visit_type").val(row.visit_type);
        ["mon", "tue", "wed", "thu", "fri", "sat", "sun"].forEach((day) => {
            $newRow
                .find("#visit_" + day)
                .prop("checked", String(row["visit_" + day]) === "1");
        });
        $newRow.find("#note").val(row.note || "");
        $newRow.find("#type").val(row.type || "PERMANEN");

        if ($.fn.DataTable.isDataTable("#table-items")) {
            $("#table-items").DataTable().row.add($newRow[0]).draw(false);
        } else {
            $("table#table-items tbody").append($newRow);
        }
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
                    parseFloat($(elm).attr("discount_value")),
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

        const UOM_CONVERSION = SalesPlan.getDataUomConversion();
        const DATA_DISKON = SalesPlan.getDataDiskon();
        const DATA_DISKON_FREE = SalesPlan.getDataDiskonFreeGood();

        // Konversi qty input ke satuan terkecil
        const qtySmallest = SalesPlan.convertToSmallest(
            UOM_CONVERSION,
            productId,
            satuanId,
            qty,
        );

        // Cari data diskon yang cocok
        const applicable = DATA_DISKON.find((d) => {
            // konversi range min/max ke satuan terkecil
            const minSmall = SalesPlan.convertToSmallest(
                UOM_CONVERSION,
                d.product_id,
                d.unit_id,
                d.min_qty,
            );
            const maxSmall = SalesPlan.convertToSmallest(
                UOM_CONVERSION,
                d.product_id,
                d.unit_id,
                d.max_qty,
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
                    (price * qty * applicable.discount_value) / 100,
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
            const minSmall = SalesPlan.convertToSmallest(
                UOM_CONVERSION,
                d.product_id,
                d.unit_id,
                d.min_qty,
            );
            const maxSmall = SalesPlan.convertToSmallest(
                UOM_CONVERSION,
                d.product_id,
                d.unit_id,
                d.max_qty,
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
                                <button class="btn btn-outline-secondary" type="button" disabled onclick="SalesPlan.showDataProduct(this)">Free</button>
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
                        <td class="text-center"><button type="button" class="btn btn-sm btn-danger" disabled onclick="SalesPlan.removeRow(this)"><i class="bx bx-gift"></i></button></td>
                    </tr>
                `;

                tr.after(freeRow);
            }
        } else {
            // Hapus baris freegood lama jika qty tidak lagi memenuhi
            tr.next('tr.freegood[data-free-for="' + productId + '"]').remove();
        }

        // Update total keseluruhan
        SalesPlan.hitungSummaryAll();
    },

    convertToSmallest: (UOM_CONVERSIONS, productId, satuanId, qty) => {
        const uom = UOM_CONVERSIONS.find(
            (u) => u.product_id == productId && u.unit_id == satuanId,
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

    setTableItems: () => {
        if ($.fn.DataTable.isDataTable("#table-items")) return;

        window._activePlanType = window._activePlanType || "PERMANEN";

        if (!window._tableItemsSearchSet) {
            window._tableItemsSearchSet = true;
            $.fn.dataTable.ext.search.push(function (settings) {
                if (settings.nTable.id !== "table-items") return true;

                const searchVal = $("div#table-items_filter input").val().toLowerCase();
                if (!searchVal) return true;

                const $row = $(settings.nTable).find("tbody tr.input:not(.d-none)");
                // handled via data-search attribute on td
                return true;
            });
        }

        if (!window._tableItemsPlanTypeFilterSet) {
            window._tableItemsPlanTypeFilterSet = true;
            $.fn.dataTable.ext.search.push(function (settings, searchData, index) {
                if (settings.nTable.id !== "table-items") return true;
                if (!window._activePlanType) return true;

                const rowData = settings.aoData[index];
                if (!rowData || !rowData.nTr) return true;

                const type = $(rowData.nTr).find("select#type").val();
                if (!type) return true;

                return type === window._activePlanType;
            });
        }

        if (!window._tableItemsVisitDayFilterSet) {
            window._tableItemsVisitDayFilterSet = true;
            $.fn.dataTable.ext.search.push(function (settings, searchData, index) {
                if (settings.nTable.id !== "table-items") return true;
                if (!window._activeVisitDay) return true;

                const rowData = settings.aoData[index];
                if (!rowData || !rowData.nTr) return true;

                return $(rowData.nTr)
                    .find("input[id='visit_" + window._activeVisitDay + "']")
                    .is(":checked");
            });
        }

        window._activeVisitDay = window._activeVisitDay || "";

        const dt = $("#table-items").DataTable({
            paging: true,
            pageLength: 25,
            ordering: true,
            searching: true,
            autoWidth: false,
            dom: '<"row mb-2"<"col-sm-6"B><"col-sm-6"f>>rtip',
            buttons: [
                {
                    text: '<i class="bx bx-file me-1"></i> Export',
                    className: "btn btn-success btn-sm",
                    action: function () {
                        const id = $("#id").val();
                        if (!id) {
                            message.sweetError("Informasi", "Simpan data terlebih dahulu sebelum export");
                            return;
                        }

                        window.location.href =
                            url.base_url(SalesPlan.module()) + "export?id=" + id;
                    },
                },
                {
                    extend: "print",
                    text: '<i class="bx bx-printer me-1"></i> Print',
                    className: "btn btn-secondary btn-sm",
                    title: "Sales Plan Details",
                    exportOptions: {
                        columns: ':not(:last-child)',
                        format: {
                            body: function (data, row, column, node) {
                                const $td = $(node);
                                return $td.attr("data-search") || $td.find("input").val() || $td.find("select option:selected").text() || data;
                            }
                        }
                    }
                },
            ],
            columnDefs: [
                {
                    targets: 0,
                    render: {
                        filter: function (data, type, row, meta) {
                            const td = $($("#table-items tbody tr").get(meta.row)).find("td").eq(0);
                            return td.attr("data-search") || data;
                        }
                    }
                }
            ],
            language: {
                paginate: {
                    previous: "<i class='mdi mdi-chevron-left'>",
                    next: "<i class='mdi mdi-chevron-right'>",
                },
            },
            drawCallback: function () {
                $(".dataTables_paginate > .pagination").addClass("pagination-rounded");
                SalesPlan.updateVisitSummary();
            },
        });

        $("#table-items").on("change", "select#type", function () {
            if ($.fn.DataTable.isDataTable("#table-items")) {
                $("#table-items").DataTable().draw(false);
            }
        });

        $("#table-items").on("change", "select#visit_type", function () {
            SalesPlan.updateVisitSummary();
        });

        $("#table-items").on("change", "input[id^='visit_']", function () {
            if (
                window._activeVisitDay &&
                $.fn.DataTable.isDataTable("#table-items")
            ) {
                $("#table-items").DataTable().draw(false);
            } else {
                SalesPlan.updateVisitSummary();
            }
        });
    },
};

$(function () {
    SalesPlan.setSelect2();
    SalesPlan.getData();
    SalesPlan.setTableItems();

    $("#import-file").on("change", function () {
        const file = this.files[0];
        if (!file) return;

        const id = $("#id").val();
        if (!id) {
            message.sweetError("Informasi", "Simpan data terlebih dahulu sebelum import");
            $(this).val("");
            return;
        }

        const formData = new FormData();
        formData.append("id", id);
        formData.append("file", file);
        formData.append("_token", SalesPlan.csrf_token());

        $.ajax({
            type: "POST",
            dataType: "json",
            data: formData,
            processData: false,
            contentType: false,
            url: url.base_url(SalesPlan.moduleApi()) + "submit_import_existing",
            headers: {
                "X-CSRF-TOKEN": SalesPlan.csrf_token(),
            },
            beforeSend: () => {
                message.loadingProses("Proses Import Data...");
            },
            error: function (xhr) {
                message.closeLoading();
                const resp = xhr.responseJSON || {};
                message.sweetError("Informasi", resp.message || "Gagal");
            },
            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    message.sweetSuccess();
                    setTimeout(function () {
                        window.location.href =
                            url.base_url(SalesPlan.module()) + "ubah?id=" + id;
                    }, 1000);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
            complete: function () {
                $("#import-file").val("");
            },
        });
    });
});
