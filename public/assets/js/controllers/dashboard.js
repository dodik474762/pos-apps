let map = null;
let markers = [];
var group = null;

// Teks bahasa Indonesia untuk DataTables (tampilan saja)
const dtLanguage = {
    paginate: {
        previous: "<i class='mdi mdi-chevron-left'>",
        next: "<i class='mdi mdi-chevron-right'>",
    },
    emptyTable: "Belum ada data untuk ditampilkan",
    zeroRecords: "Data tidak ditemukan",
    info: "Menampilkan _START_–_END_ dari _TOTAL_ data",
    infoEmpty: "Tidak ada data",
    infoFiltered: "(difilter dari _MAX_ data)",
    processing: "Memuat data...",
    search: "Cari:",
};

let Dashboard = {
    module: () => {
        return "dashboard";
    },

    csrf_token: () => {
        return $('meta[name="csrf-token"]').attr("content");
    },

    moduleApi: () => {
        return "api/" + Dashboard.module();
    },

    moduleSOApi: () => {
        return "api/transaksi/sales_order";
    },

    moduleAuthApi: () => {
        return "api/auth";
    },

    changeDefaultGroup: (elm, e) => {
        e.preventDefault();
        const params = {
            group: $(elm).attr("data_id"),
            group_name: $(elm).text().trim(),
        };

        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(Dashboard.moduleAuthApi()) + "changeSession",
            beforeSend: () => {
                message.loadingProses("Proses Pengambilan Data...");
            },
            error: function () {
                message.closeLoading();
            },

            success: function (resp) {
                message.closeLoading();
                if (resp.is_valid) {
                    window.location.reload();
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    getDataSo: async () => {
        let tableData = $("table#table-data-so");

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
            language: dtLanguage,
            drawCallback: function () {
                $(".dataTables_paginate > .pagination").addClass(
                    "pagination-rounded",
                );
            },
            ajax: {
                url: url.base_url(Dashboard.moduleSOApi()) + `getData`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": Dashboard.csrf_token(),
                },
                data: function (d) {
                    const now = new Date();
                    const fmt = (date) => {
                        const y = date.getFullYear();
                        const m = String(date.getMonth() + 1).padStart(2, "0");
                        const day = String(date.getDate()).padStart(2, "0");
                        return `${y}-${m}-${day}`;
                    };
                    d.start_date = fmt(
                        new Date(now.getFullYear(), now.getMonth(), 1),
                    );
                    d.end_date = fmt(
                        new Date(now.getFullYear(), now.getMonth() + 1, 0),
                    );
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
                    render: function (data) {
                        return `<span class="fw-semibold">${data ?? ""}</span>`;
                    },
                },
                {
                    data: "so_date",
                },
                {
                    data: "nama_customer",
                },
                {
                    data: "total_amount",
                    className: "text-end",
                },
                {
                    data: "currency_code",
                },
                {
                    data: "created_by_name",
                },
                {
                    data: "status",
                    render: function (data) {
                        const map = {
                            confirmed: "success",
                            completed: "success",
                            submited: "info",
                            draft: "warning",
                            cancelled: "danger",
                        };
                        const color = map[data] || "secondary";
                        return `<span class="badge bg-${color}-subtle text-${color} text-capitalize">${data}</span>`;
                    },
                },
                {
                    data: "platform",
                    className: "text-center",
                    render: function (data) {
                        const icon =
                            data === "mobile"
                                ? "ri-smartphone-line"
                                : "ri-computer-line";
                        const color =
                            data === "mobile" ? "text-info" : "text-muted";
                        return `<i class="${icon} ${color} fs-16" title="${data}"></i>`;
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

    getDataInvoiceOutstanding: async () => {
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
            lengthChange: !1,
            language: dtLanguage,
            drawCallback: function () {
                $(".dataTables_paginate > .pagination").addClass(
                    "pagination-rounded",
                );
            },
            ajax: {
                url:
                    url.base_url(Dashboard.moduleApi()) +
                    `getInvoiceOutstanding`,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": Dashboard.csrf_token(),
                },
                data: function (d) {
                    d.year = $("#year").val();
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
                    data: "customer_code",
                },
                {
                    data: "nama_customer",
                },
                {
                    data: "invoice_number",
                    render: function (data) {
                        return `<span class="fw-semibold">${data ?? ""}</span>`;
                    },
                },
                {
                    data: "invoice_date",
                },
                {
                    data: "due_date",
                    render: function (data, type, row) {
                        if (!data) return data;

                        let today = new Date();
                        today.setHours(0, 0, 0, 0);

                        let dueDate = new Date(data);

                        if (dueDate < today) {
                            return `<span class="text-danger fw-semibold"><i class="ri-error-warning-line align-bottom me-1"></i>${data}</span>`;
                        }

                        return data;
                    },
                },
                {
                    data: "outstanding",
                    className: "text-end fw-semibold",
                },
                {
                    data: "status",
                    render: function (data) {
                        if (!data) return data;
                        const key = String(data).toLowerCase();
                        let color = "warning";
                        if (key.includes("paid") || key.includes("lunas"))
                            color = "success";
                        else if (key.includes("partial") || key.includes("sebagian"))
                            color = "info";
                        else if (key.includes("overdue") || key.includes("jatuh"))
                            color = "danger";
                        return `<span class="badge bg-${color}-subtle text-${color} text-capitalize">${data}</span>`;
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

    getGrafikPenjualan: (elm) => {
        let params = {
            year: $("#year").val(),
        };
        $.ajax({
            type: "POST",
            dataType: "json",
            data: params,
            url: url.base_url(Dashboard.moduleApi()) + "getGrafikPenjualan",
            headers: {
                "X-CSRF-TOKEN": Dashboard.csrf_token(),
            },
            beforeSend: () => {
                $("div#penjualan_chart")
                    .html(`<div class="text-center py-5"><div class="spinner-border text-primary" role="status">
                                                            <span class="sr-only">Loading...</span>
                                                        </div></div>`);
            },
            error: function () {
                $("div#penjualan_chart").html(``);
            },

            success: function (resp) {
                $("div#penjualan_chart").html(``);
                if (resp.is_valid) {
                    Dashboard.setGrafikPenjualan(resp);
                }
            },
        });
    },

    getChartColorsArray: (e) => {
        if (null !== document.getElementById(e)) {
            var t = document.getElementById(e).getAttribute("data-colors");
            if (t)
                return (t = JSON.parse(t)).map(function (e) {
                    var t = e.replace(" ", "");
                    return -1 === t.indexOf(",")
                        ? getComputedStyle(
                            document.documentElement,
                        ).getPropertyValue(t) || t
                        : 2 == (e = e.split(",")).length
                            ? "rgba(" +
                            getComputedStyle(
                                document.documentElement,
                            ).getPropertyValue(e[0]) +
                            "," +
                            e[1] +
                            ")"
                            : t;
                });
        }
    },

    setGrafikPenjualan: (data) => {
        const linechartcustomerColors =
            Dashboard.getChartColorsArray("penjualan_chart");
        const options = {
            series: [
                {
                    name: "Penjualan Valid",
                    type: "bar",
                    data: data.so_ok,
                },
                {
                    name: "Penjualan Batal",
                    type: "bar",
                    data: data.so_cancel,
                },
            ],
            chart: {
                height: 370,
                type: "line",
                toolbar: { show: !1 },
                fontFamily: "inherit",
            },
            dataLabels: { enabled: false },
            // Perbaikan tampilan: sebelumnya series pertama hanya 10% opacity
            stroke: { width: [0, 0] },
            fill: { opacity: [0.95, 0.95] },
            markers: {
                size: [0, 0],
                strokeWidth: 2,
                hover: { size: 4 },
            },
            xaxis: {
                categories: [
                    "Jan",
                    "Feb",
                    "Mar",
                    "Apr",
                    "May",
                    "Jun",
                    "Jul",
                    "Aug",
                    "Sep",
                    "Oct",
                    "Nov",
                    "Dec",
                ],
                axisTicks: { show: !1 },
                axisBorder: { show: !1 },
            },
            yaxis: {
                labels: {
                    formatter: function (v) {
                        return Number(v).toLocaleString("id-ID");
                    },
                },
            },
            grid: {
                show: !0,
                borderColor: "rgba(135,138,153,.2)",
                strokeDashArray: 4,
                xaxis: { lines: { show: !1 } },
                yaxis: { lines: { show: !0 } },
                padding: { top: 0, right: 10, bottom: 15, left: 10 },
            },
            legend: {
                show: !0,
                position: "top",
                horizontalAlign: "right",
                offsetX: 0,
                offsetY: -5,
                markers: { width: 9, height: 9, radius: 6 },
                itemMargin: { horizontal: 10, vertical: 0 },
            },
            plotOptions: {
                bar: { columnWidth: "38%", barHeight: "70%", borderRadius: 4 },
            },
            colors: linechartcustomerColors,
            tooltip: {
                shared: !0,
                y: [
                    {
                        formatter: function (e) {
                            return void 0 !== e ? e.toFixed(0) : e;
                        },
                    },
                    {
                        formatter: function (e) {
                            return void 0 !== e ? "" + e.toFixed(2) + "" : e;
                        },
                    },
                    {
                        formatter: function (e) {
                            return void 0 !== e ? e.toFixed(0) + " " : e;
                        },
                    },
                ],
            },
        };

        const chart = new ApexCharts(
            document.querySelector("#penjualan_chart"),
            options,
        ).render();
    },

    setSelect2: () => {
        if ($(".select2").length > 0) {
            $.each($(".select2"), function () {
                $(this).select2();
            });
        }
    },

    getMapVisit: () => {
        const salesman = $("#salesman").val();
        const date_visit = $("#date-visit").val();
        $.ajax({
            type: "POST",
            dataType: "json",
            data: {
                salesman: salesman,
                date_visit: date_visit,
            },
            url: url.base_url(Dashboard.moduleApi()) + "getMapVisit",
            headers: {
                "X-CSRF-TOKEN": Dashboard.csrf_token(),
            },
            beforeSend: () => {
                // $("div#content-map-visit")
                //     .html(`<div class="text-center mb-3"><div class="spinner-border text-primary" role="status">
                //                                             <span class="sr-only">Loading...</span>
                //                                         </div></div>`);
            },
            error: function () {
                // $("div#content-map-visit").html(``);
            },

            success: function (resp) {
                // $("div#content-map-visit").html(``);
                if (resp.is_valid) {
                    if (resp.data.length > 0) {
                        Dashboard.setLocations(resp);
                    } else {
                        // message.sweetError(
                        //     "Informasi",
                        //     "Data Tidak Ditemukan untuk filter terkait"
                        // );
                    }
                } else {
                    message.sweetError("Informasi", resp.message);
                }
            },
        });
    },

    setLocations: (result) => {
        let index_ = 0;
        if (result.data.length > 0) {
            markers = [];
            // ✅ Cek null dulu sebelum clearLayers
            if (group !== null) {
                group.clearLayers();
            }
        }

        result.data.forEach((element) => {
            // ✅ Skip jika koordinat tidak valid
            if (
                element.latitude === null || element.longitude === null ||
                element.latitude === '' || element.longitude === '' ||
                isNaN(parseFloat(element.latitude)) || isNaN(parseFloat(element.longitude))
            ) {
                console.log("invalid gps location", element.latitude, element.longitude);
                return;
            }

            let content_ = element;
            let keterangan = ``;
            if (content_) {
                keterangan = `
                <div class="dash-popup" style="min-width:230px;">
                    <img src="${content_.checkin_path}" alt="Foto check-in" onerror="this.style.display='none'"/>
                    <dl>
                        <dt>No. SO</dt><dd>${content_.so_number}</dd>
                        <dt>Tanggal</dt><dd>${content_.so_date ?? ""}</dd>
                        <dt>Nilai (IDR)</dt><dd>${content_.total_amount}</dd>
                        <dt>Customer</dt><dd>${content_.customer_code} - ${content_.nama_customer}</dd>
                        <dt>Koordinat</dt><dd><a href="https://www.google.com/maps/search/?api=1&query=${content_.latitude},${content_.longitude}" target="_blank" rel="noopener">${content_.latitude}, ${content_.longitude}</a></dd>
                    </dl>
                </div>
            `;
            }

            const totalRp = parseFloat(element.total_amount) || 0;
            const myIconMarkerOutlet = L.icon({
                iconUrl:
                    url.base_url("assets/images/") +
                    (totalRp > 0 ? "marker_shop.png" : "marker_shop_orange_warning.png"),
                iconSize: [40, 40],
            });

            let markerOutlet = L.marker(
                [parseFloat(element.latitude), parseFloat(element.longitude)],
                { customId: element.id, icon: myIconMarkerOutlet }
            ).bindPopup(keterangan);
            markers.push(markerOutlet);

            index_++;
        });

        // ✅ setView dan fitBounds hanya setelah semua marker valid terkumpul
        if (markers.length > 0) {
            group = L.featureGroup(markers).addTo(map);
            map.fitBounds(group.getBounds());
        }
    },

    mapVisitInit: () => {
        map = L.map("map", { scrollWheelZoom: false }).setView(
            [-4.286684, 112.338392],
            6,
        );

        // Ambil token dari meta tag, bukan hardcode
        const mapboxToken = document.querySelector(
            'meta[name="mapbox-token"]',
        ).content;

        L.tileLayer(
            "https://api.mapbox.com/styles/v1/{id}/tiles/{z}/{x}/{y}?access_token=" +
            mapboxToken,
            {
                maxZoom: 18,
                attribution:
                    'Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, ' +
                    'Imagery © <a href="https://www.mapbox.com/">Mapbox</a>',
                id: "mapbox/streets-v11",
                tileSize: 512,
                zoomOffset: -1,
            },
        ).addTo(map);

        setTimeout(() => {
            Dashboard.getMapVisit();
        }, 200);
    },
};

$(function () {
    Dashboard.setSelect2();
    if ($("table#table-data-so").length) Dashboard.getDataSo();
    if ($("table#table-data-invoice").length) Dashboard.getDataInvoiceOutstanding();
    if ($("div#penjualan_chart").length) Dashboard.getGrafikPenjualan();
    if ($("div#map").length) Dashboard.mapVisitInit();
});