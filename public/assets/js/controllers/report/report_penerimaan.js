let ReportPenerimaan = {
    module: () => {
        return "report/report_penerimaan";
    },

    moduleApi: () => {
        return "api/" + ReportPenerimaan.module();
    },

    csrf_token: () => {
        return $('meta[name="csrf-token"]').attr("content");
    },

    formatNumber: (value) => {
        let number = parseFloat(value ?? 0);
        if (isNaN(number)) {
            number = 0;
        }
        return new Intl.NumberFormat("id-ID", {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2,
        }).format(number);
    },

    filter: () => {
        ReportPenerimaan.getData();
        ReportPenerimaan.getHistory();
    },

    getData: async () => {
        let tableData = $("table#table-data");

        tableData.DataTable({
            processing: true,
            serverSide: true,
            ordering: true,
            autoWidth: false,
            destroy: true,
            fixedHeader: true,
            order: [[8, "desc"]],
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
                url: url.base_url(ReportPenerimaan.moduleApi()) + `getData`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": ReportPenerimaan.csrf_token(),
                },
                data: function (d) {
                    d.start_date = $("#filter-start-date").val();
                    d.end_date = $("#filter-end-date").val();
                    d.principal = $("#filter-principal").val();
                },
            },
            deferRender: true,
            dom: "Bftrip",
            buttons: [
                {
                    extend: "excel",
                    filename: "ReportPenerimaan",
                    action: newexportaction,
                },
            ],
            columns: [
                {
                    data: "po_number",
                    title: "No PO",
                    render: (data) => data ?? "-",
                },
                {
                    data: "po_date",
                    title: "Tanggal PO",
                    render: (data) => data ?? "-",
                },
                {
                    data: "po_product_code",
                    title: "Produk Code",
                    render: (data) => data ?? "-",
                },
                {
                    data: "po_product_principal_code",
                    title: "Kode Produk Principal",
                    render: (data) => data ?? "-",
                },
                {
                    data: "po_product_name",
                    title: "Produk",
                    render: (data) => data ?? "-",
                },
                {
                    data: "po_qty",
                    title: "Qty",
                    className: "text-end",
                    render: (data) => ReportPenerimaan.formatNumber(data),
                },
                {
                    data: "po_unit",
                    title: "Satuan",
                    render: (data) => data ?? "-",
                },
                {
                    data: "gr_number",
                    title: "Good Receipt",
                    render: (data) => data ?? "-",
                },
                {
                    data: "gr_date",
                    title: "Tanggal GR",
                    render: (data) => data ?? "-",
                },
                {
                    data: "gr_product_code",
                    title: "Kode Produk",
                    render: (data) => data ?? "-",
                },
                {
                    data: "gr_product_principal_code",
                    title: "Kode Produk Principal",
                    render: (data) => data ?? "-",
                },
                {
                    data: "gr_product_name",
                    title: "Produk",
                    render: (data) => data ?? "-",
                },
                {
                    data: "gr_qty",
                    title: "Qty",
                    className: "text-end",
                    render: (data) => ReportPenerimaan.formatNumber(data),
                },
                {
                    data: "gr_unit",
                    title: "Unit",
                    render: (data) => data ?? "-",
                },
                {
                    data: "vendor",
                    title: "Vendor",
                    render: (data) => data ?? "-",
                },
                {
                    data: "principal",
                    title: "Principal",
                    render: (data) => data ?? "-",
                },
                {
                    data: "reference_number",
                    title: "Ref Number / DO Number",
                    render: (data) => data ?? "-",
                },
                {
                    data: "files_name",
                    title: "File",
                    render: (data, type, row) => {
                        if (!row.files_path && !row.files_name) {
                            return "-";
                        }
                        const name = row.files_name ?? row.files_path;
                        return row.files_path
                            ? `<a href="${row.files_path}" target="_blank">${name}</a>`
                            : name;
                    },
                },
            ],
        });

        $(".dataTables_length select").addClass("form-select form-select-sm");
    },

    getHistory: async () => {
        let tableData = $("table#table-history");

        tableData.DataTable({
            processing: true,
            serverSide: true,
            ordering: true,
            autoWidth: false,
            destroy: true,
            fixedHeader: true,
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
                url: url.base_url(ReportPenerimaan.moduleApi()) + `getHistory`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": ReportPenerimaan.csrf_token(),
                },
                data: function (d) {
                    d.start_date = $("#filter-start-date").val();
                    d.end_date = $("#filter-end-date").val();
                    d.principal = $("#filter-principal").val();
                },
            },
            deferRender: true,
            dom: "Bftrip",
            buttons: [
                {
                    extend: "excel",
                    filename: "HistoryPenerimaanVsPenjualan",
                    action: newexportaction,
                },
            ],
            columns: [
                {
                    data: "product_code",
                    title: "Kode Produk",
                    render: (data) => data ?? "-",
                },
                {
                    data: "product_principal_code",
                    title: "Kode Produk Principal",
                    render: (data) => data ?? "-",
                },
                {
                    data: "product_name",
                    title: "Produk",
                    render: (data) => data ?? "-",
                },
                {
                    data: "vendor",
                    title: "Vendor",
                    render: (data) => data ?? "-",
                },
                {
                    data: "principal",
                    title: "Principal",
                    render: (data) => data ?? "-",
                },
                {
                    data: "unit_name",
                    title: "Satuan",
                    render: (data) => data ?? "-",
                },
                {
                    data: "qty_received",
                    title: "Qty Penerimaan",
                    className: "text-end",
                    render: (data) => ReportPenerimaan.formatNumber(data),
                },
                {
                    data: "qty_sold",
                    title: "Qty Penjualan",
                    className: "text-end",
                    render: (data) => ReportPenerimaan.formatNumber(data),
                },
                {
                    data: "qty_difference",
                    title: "Selisih",
                    className: "text-end",
                    render: (data) => ReportPenerimaan.formatNumber(data),
                },
            ],
        });

        $(".dataTables_length select").addClass("form-select form-select-sm");
    },
};

function newexportaction(e, dt, button, config) {
    var self = this;
    var oldStart = dt.settings()[0]._iDisplayStart;
    dt.one("preXhr", function (e, s, data) {
        data.start = 0;
        data.length = 2147483647;
        dt.one("preDraw", function (e, settings) {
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
                settings._iDisplayStart = oldStart;
                data.start = oldStart;
            });
            setTimeout(dt.ajax.reload, 0);
            return false;
        });
    });
    dt.ajax.reload();
}

$(function () {
    ReportPenerimaan.getData();
    ReportPenerimaan.getHistory();
});
