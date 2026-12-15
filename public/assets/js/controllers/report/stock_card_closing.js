let StockCardClosing = {
    module: () => {
        return "report/stock-card-closing";
    },

    moduleApi: () => {
        return "api/report/stock_card_closing";
    },

    csrf_token: () => {
        return $('meta[name="csrf-token"]').attr("content");
    },

    setSelect2: () => {
        if ($(".select2").length > 0) {
            $.each($(".select2"), function () {
                $(this).select2();
            });
        }
    },

    syncClosingDate: () => {
        let dateStart = $("#filter-tanggal-awal").val();
        let closing = $("#filter-tanggal");
        if (!dateStart) {
            return;
        }

        closing.attr("min", dateStart);
        if (closing.val() && closing.val() < dateStart) {
            closing.val(dateStart);
        }
    },

    isValidClosingDate: () => {
        let dateStart = $("#filter-tanggal-awal").val();
        let tanggal = $("#filter-tanggal").val();
        if (dateStart && tanggal && tanggal < dateStart) {
            message.sweetError(
                "Informasi",
                "Tanggal closing tidak boleh sebelum tanggal awal.",
            );
            return false;
        }

        return true;
    },

    filter: () => {
        if (!StockCardClosing.isValidClosingDate()) {
            return;
        }

        let tanggal = $("#filter-tanggal").val();
        let dateStart = $("#filter-tanggal-awal").val();
        window.location.href =
            url.base_url(StockCardClosing.module()) +
            "?tanggal=" +
            tanggal +
            "&date_start=" +
            dateStart;
    },

    filterHistory: () => {
        let dateStart = $("#filter-history-start").val();
        let dateEnd = $("#filter-history-end").val();
        if (dateStart && dateEnd && dateStart > dateEnd) {
            message.sweetError(
                "Informasi",
                "Tanggal awal tidak boleh setelah tanggal akhir.",
            );
            return;
        }

        if (StockCardClosing.historyDataTable) {
            StockCardClosing.historyDataTable.ajax.reload();
        }
    },

    recalculateHistory: (elm, e) => {
        e.preventDefault();
        $.ajax({
            type: "POST",
            dataType: "json",
            data: {
                tanggal: $("#filter-history-end").val(),
                date_start: $("#filter-history-start").val(),
                principal: $("#filter-principal").val(),
            },
            headers: {
                "X-CSRF-TOKEN": StockCardClosing.csrf_token(),
            },
            url: url.base_url(StockCardClosing.moduleApi()) + "recalculate",
            beforeSend: () => {
                message.loadingProses("Proses Recalculate Stock...");
            },
            error: function (err) {
                message.closeLoading();
                message.sweetError(
                    "Informasi",
                    "Gagal Melakukan Recalculate Stock - " + err.statusText,
                );
            },
            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    message.sweetSuccess("Berhasil", resp.message);
                    if (StockCardClosing.historyDataTable) {
                        StockCardClosing.historyDataTable.ajax.reload(null, false);
                    }
                    let mainTable = $("table#table-data").DataTable();
                    if (mainTable) {
                        mainTable.ajax.reload(null, false);
                    }
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    closing: (elm, e) => {
        e.preventDefault();
        if (!StockCardClosing.isValidClosingDate()) {
            return;
        }
        $.ajax({
            type: "POST",
            dataType: "json",
            data: {
                tanggal: $("#filter-tanggal").val(),
                date_start: $("#filter-tanggal-awal").val(),
            },
            headers: {
                "X-CSRF-TOKEN": StockCardClosing.csrf_token(),
            },
            url: url.base_url(StockCardClosing.moduleApi()) + "closing",
            beforeSend: () => {
                message.loadingProses("Proses Stock Card Closing...");
            },
            error: function (err) {
                message.closeLoading();
                message.sweetError(
                    "Informasi",
                    "Gagal Melakukan Stock Card Closing - " + err.statusText,
                );
            },
            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    message.sweetSuccess();
                    setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                } else if (resp.is_warning) {
                    message.sweetWarning("Peringatan", resp.message);
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    number: (value) => {
        let number = parseFloat(value ?? 0);
        if (isNaN(number)) {
            return "0";
        }

        return number.toLocaleString("id-ID", {
            minimumFractionDigits: 0,
            maximumFractionDigits: 4,
        });
    },

    dateCell: (row, qty, forceShow = false) => {
        let value = parseFloat(qty ?? 0);
        if (!forceShow && (isNaN(value) || value === 0)) {
            return "-";
        }

        return row.trans_date_display ?? "-";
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
            fixedColumns: {
                leftColumns: 3,
            },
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
                emptyTable: "Tidak ada transaksi pada periode ini",
                zeroRecords: "Data tidak ditemukan",
            },
            drawCallback: function () {
                $(".dataTables_paginate > .pagination").addClass(
                    "pagination-rounded",
                );
            },
            ajax: {
                url: url.base_url(StockCardClosing.moduleApi()) + "getData",
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": StockCardClosing.csrf_token(),
                },
                data: function (d) {
                    d.date_start = $("#filter-tanggal-awal").val();
                    d.tanggal = $("#filter-tanggal").val();
                    d.principal = $("#filter-principal").val();
                },
            },
            deferRender: true,
            dom: "Bftrip",
            buttons: [
                {
                    extend: "excel",
                    className: "btn btn-sm btn-soft-success",
                    text: '<i class="ri-file-excel-2-line align-bottom me-1"></i> Export Excel',
                    filename: "StockCardClosing",
                    action: newexportaction,
                },
            ],
            columns: [
                { data: "item_code", render: (data) => data ?? "-" },
                { data: "principal_code", render: (data) => data ?? "-" },
                { data: "product_name", render: (data) => data ?? "-" },
                { data: "vendor_name", render: (data) => data ?? "-" },
                { data: "principal_name", render: (data) => data ?? "-" },
                {
                    data: "opening_balance",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "gr_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "gr_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(row, row.gr_qty),
                },
                {
                    data: "invoice_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "invoice_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(row, row.invoice_qty),
                },
                {
                    data: "do_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "do_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(row, row.do_qty),
                },
                {
                    data: "return_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "return_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(row, row.return_qty),
                },
                {
                    data: "adjust_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "adjust_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(
                            row,
                            row.adjust_qty,
                            Number(row.has_adjustment) > 0,
                        ),
                },
                {
                    data: "closing_balance",
                    className: "text-end",
                    render: (data) => `<strong>${StockCardClosing.number(data)}</strong>`,
                },
                {
                    data: "do_cancel_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "do_cancel_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(row, row.do_cancel_qty),
                },
            ],
        });

        $(".dataTables_length select").addClass("form-select form-select-sm");
    },

    getDataHistory: async () => {
        let tableData = $("table#table-data-history");

        StockCardClosing.historyDataTable = tableData.DataTable({
            processing: true,
            serverSide: true,
            ordering: true,
            autoWidth: false,
            destroy: true,
            fixedHeader: true,
            fixedColumns: {
                leftColumns: 3,
            },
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
                emptyTable: "Tidak ada transaksi pada periode ini",
                zeroRecords: "Data tidak ditemukan",
            },
            drawCallback: function () {
                $(".dataTables_paginate > .pagination").addClass(
                    "pagination-rounded",
                );
            },
            ajax: {
                url: url.base_url(StockCardClosing.moduleApi()) + "getData",
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": StockCardClosing.csrf_token(),
                },
                data: function (d) {
                    d.date_start = $("#filter-history-start").val();
                    d.tanggal = $("#filter-history-end").val();
                    d.principal = $("#filter-principal").val();
                    d.source = "transaction";
                },
            },
            deferRender: true,
            dom: "Bftrip",
            buttons: [
                {
                    extend: "excel",
                    className: "btn btn-sm btn-soft-success",
                    text: '<i class="ri-file-excel-2-line align-bottom me-1"></i> Export Excel',
                    filename: "StockCardClosingHistory",
                    action: newexportaction,
                },
            ],
            columns: [
                { data: "item_code", render: (data) => data ?? "-" },
                { data: "principal_code", render: (data) => data ?? "-" },
                { data: "product_name", render: (data) => data ?? "-" },
                { data: "vendor_name", render: (data) => data ?? "-" },
                { data: "principal_name", render: (data) => data ?? "-" },
                {
                    data: "opening_balance",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "gr_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "gr_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(row, row.gr_qty),
                },
                {
                    data: "invoice_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "invoice_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(row, row.invoice_qty),
                },
                {
                    data: "do_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "do_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(row, row.do_qty),
                },
                {
                    data: "return_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "return_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(row, row.return_qty),
                },
                {
                    data: "adjust_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "adjust_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(
                            row,
                            row.adjust_qty,
                            Number(row.has_adjustment) > 0,
                        ),
                },
                {
                    data: "closing_balance",
                    className: "text-end",
                    render: (data) => `<strong>${StockCardClosing.number(data)}</strong>`,
                },
                {
                    data: "do_cancel_qty",
                    className: "text-end",
                    render: (data) => StockCardClosing.number(data),
                },
                {
                    data: "do_cancel_qty",
                    render: (data, type, row) =>
                        StockCardClosing.dateCell(row, row.do_cancel_qty),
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
    StockCardClosing.setSelect2();
    StockCardClosing.syncClosingDate();
    $("#filter-tanggal-awal").on("change", function () {
        StockCardClosing.syncClosingDate();
    });
    StockCardClosing.getData();
    StockCardClosing.getDataHistory();
});
