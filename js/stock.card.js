Ext.onReady(function () {
    Ext.QuickTips.init();
    if (document.getElementById("mainHeaderText")) document.getElementById("mainHeaderText").innerHTML = "Kartu <em>Stok</em>";
    try { editDataDisable(); mainBtnDisable("#addData"); mainBtnDisable("#editData"); mainBtnDisable("#deleteData"); } catch (e) {}
var URL = "../php-crud/stock.cardCRD.php";
    function showErr(m) { Ext.Msg.show({ title: "Peringatan", msg: m, buttons: Ext.Msg.OK, icon: Ext.Msg.WARNING }); }
    function fmtQty(v) { return (v === null || v === undefined || v === "") ? "" : Ext.util.Format.number(v, "0,000.00"); }
    function fmtAmt(v) { return (v === null || v === undefined || v === "") ? "" : Ext.util.Format.number(v, "0,000"); }
    function enc(v) { return Ext.util.Format.htmlEncode(v == null ? "" : v); }
    function whBadge(v) {
        var name = String(v || "").trim();
        if (!name || name === "-") return "<span style=\"opacity:0.6\">-</span>";
        var palette = [
            { bg: "rgba(14,165,233,0.22)", bd: "#38bdf8", fg: "#7dd3fc" },
            { bg: "rgba(168,85,247,0.22)", bd: "#c084fc", fg: "#e9d5ff" },
            { bg: "rgba(16,185,129,0.22)", bd: "#34d399", fg: "#6ee7b7" },
            { bg: "rgba(245,158,11,0.22)", bd: "#fbbf24", fg: "#fde68a" },
            { bg: "rgba(244,63,94,0.22)",  bd: "#fb7185", fg: "#fecdd3" },
            { bg: "rgba(99,102,241,0.22)", bd: "#818cf8", fg: "#c7d2fe" }
        ];
        var low = name.toLowerCase();
        var idx = 0;
        if (low.indexOf("utama") >= 0) idx = 0;
        else if (low.indexOf("pusat") >= 0) idx = 1;
        else if (low.indexOf("proyek") >= 0 || low.indexOf("site") >= 0) idx = 2;
        else {
            var h = 0;
            for (var i = 0; i < name.length; i++) h = ((h << 5) - h) + name.charCodeAt(i);
            idx = Math.abs(h) % palette.length;
        }
        var p = palette[idx];
        return "<span style=\"display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:0.2px;background:" +
               p.bg + ";border:1px solid " + p.bd + ";color:" + p.fg + ";\">" + enc(name) + "</span>";
    }

    function ymd(d) { var m = d.getMonth() + 1, day = d.getDate(); return d.getFullYear() + "-" + (m < 10 ? "0" : "") + m + "-" + (day < 10 ? "0" : "") + day; }
    var whDs = new Ext.data.JsonStore({ url: URL, baseParams: { action: "lookup_warehouses" }, root: "data", fields: ["id", "name"] });
    var itemDs = new Ext.data.JsonStore({ url: URL, baseParams: { action: "lookup_items" }, root: "data", fields: ["item_id", "material_code", "material_name", "unit", "qty_on_hand", "qty_allocated", "free_stock"] });
    mainDs = new Ext.data.JsonStore({
        url: URL, baseParams: { action: "card" }, root: "data", totalProperty: "totalCount",
        fields: ["row_type", "material_label", "project_name", "warehouse_name", "bin_label", "movement_date", "reference_type", "reference_no", "remark", "opening", "qty_in", "qty_out", "balance", "qty_allocated", "free_stock", "unit_cost"],
        listeners: {
            load: function (store) {
                var jd = store.reader.jsonData || {}, s = jd.summary;
                if (s) {
                    var parts = [];
                    Ext.each(jd.allocations || [], function (a) { parts.push(enc(a.project_name) + " (" + fmtQty(a.qty_locked) + ")"); });
                    var pInfo = parts.length ? (" &nbsp;|&nbsp; Proyek: <span style=\"color:#fbbf24;\">" + parts.join(", ") + "</span>") : "";
                    sumBar.setText("Awal: <b>" + fmtQty(s.opening) + "</b> &nbsp;|&nbsp; Masuk: <b>" + fmtQty(s.total_in) + "</b> &nbsp;|&nbsp; Keluar: <b>" + fmtQty(s.total_out) + "</b> &nbsp;|&nbsp; Fisik: <b>" + fmtQty(s.ending) + "</b> &nbsp;|&nbsp; Alokasi Proyek: <b style=\"color:#fbbf24;\">" + fmtQty(s.total_allocated || 0) + "</b> &nbsp;|&nbsp; Free Stock: <b style=\"color:#34d399;\">" + fmtQty(s.free_stock != null ? s.free_stock : s.ending) + "</b>" + pInfo);
                }
            }
        }
    });
    var fWh = new Ext.form.ComboBox({
        store: whDs, displayField: "name", valueField: "id", mode: "local", triggerAction: "all", forceSelection: true, editable: false, width: 175, value: 0, emptyText: "-- Semua Gudang --",
        listeners: { select: function (c, r) { var wid = r.get("id") || 0; itemDs.baseParams.warehouse_id = wid; itemDs.load({ params: { query: "", warehouse_id: wid }, callback: function () { fItem.setValue(0); } }); } }
    });
    var fItem = new Ext.form.ComboBox({
        store: itemDs, displayField: "material_name", valueField: "item_id", mode: "remote", queryParam: "query", minChars: 0, triggerAction: "all", forceSelection: true, width: 250, listWidth: 460, emptyText: "-- Semua Barang --",
        tpl: "<tpl for=\".\"><div class=\"x-combo-list-item\"><tpl if=\"item_id == 0\"><b>{material_name}</b></tpl><tpl if=\"item_id &gt; 0\">{material_code} - {material_name} ({unit}) <span style=\"color:#38bdf8;\">[Fisik: {qty_on_hand} | Alokasi: {qty_allocated} | Free: {free_stock}]</span></tpl></div></tpl>",
        listeners: {
            beforequery: function (q) { itemDs.baseParams.warehouse_id = fWh.getValue() || 0; itemDs.baseParams.query = q.query || ""; },
            expand: function () { var wid = fWh.getValue() || 0; itemDs.baseParams.warehouse_id = wid; if (itemDs.getCount() === 0) itemDs.load({ params: { query: "", warehouse_id: wid } }); }
        }
    });
    var today = new Date();
    var fFrom = new Ext.form.DateField({ format: "d/m/Y", value: new Date(today.getFullYear(), today.getMonth(), 1), width: 118 });
    var fTo = new Ext.form.DateField({ format: "d/m/Y", value: today, width: 118 });
    var sumBar = new Ext.Toolbar.TextItem("Memuat stok semua gudang & semua barang...");
    function loadCard() {
        if (!fFrom.getValue() || !fTo.getValue()) { showErr("Periode wajib diisi."); return; }
        mainDs.load({ params: { item_id: fItem.getValue() || 0, warehouse_id: fWh.getValue() || 0, date_from: ymd(fFrom.getValue()), date_to: ymd(fTo.getValue()) } });
    }
    var targetEl = document.getElementById("divMainGrid");
    if (targetEl) { targetEl.style.width = "100%"; }
    var h = 420; try { h = maxGridHeight(targetEl); } catch (e) {}
    var w = (targetEl && targetEl.clientWidth > 100) ? targetEl.clientWidth : (window.innerWidth - 20);
    var grid = new Ext.grid.GridPanel({
        store: mainDs, renderTo: "divMainGrid", width: w, height: h, loadMask: true, stripeRows: true,
        viewConfig: { forceFit: true, getRowClass: function (rec) { return rec.get("row_type") === "OPEN" ? "x-grid3-row-open" : ""; } },
        columns: [
            { header: "Material", dataIndex: "material_label", width: 200, renderer: function (v) { return "<b>" + enc(v) + "</b>"; } },
            { header: "Proyek", dataIndex: "project_name", width: 155, renderer: function (v) { return "<span style=\"color:#fbbf24;font-weight:bold;\">" + enc(v || "Umum") + "</span>"; } },
            { header: "Gudang", dataIndex: "warehouse_name", width: 145, align: "center", renderer: whBadge },
            { header: "Bin / Rak", dataIndex: "bin_label", width: 115, renderer: function (v) { return enc(v || "-"); } },
            { header: "Tanggal", dataIndex: "movement_date", width: 85, align: "center" },
            { header: "Dokumen / Ket.", dataIndex: "reference_no", width: 175, renderer: function (v, m, r) { var rt = r.get("reference_type"); var rm = r.get("remark"); var txt = (rt ? rt + " " : "") + (v || ""); if (rm && rm !== "Saldo Awal") txt += (txt ? " - " : "") + rm; return enc(txt || "-"); } },
            { header: "Awal", dataIndex: "opening", width: 75, align: "right", renderer: fmtQty },
            { header: "Masuk", dataIndex: "qty_in", width: 75, align: "right", renderer: fmtQty },
            { header: "Keluar", dataIndex: "qty_out", width: 75, align: "right", renderer: fmtQty },
            { header: "Fisik", dataIndex: "balance", width: 80, align: "right", renderer: function (v) { return "<b>" + fmtQty(v) + "</b>"; } },
            { header: "Alokasi", dataIndex: "qty_allocated", width: 80, align: "right", renderer: function (v) { return parseFloat(v || 0) > 0 ? "<span style=\"color:#fbbf24;font-weight:bold;\">" + fmtQty(v) + "</span>" : "0.00"; } },
            { header: "Free Stock", dataIndex: "free_stock", width: 100, align: "right", renderer: function (v) { return "<span style=\"color:#34d399;font-weight:bold;\">" + fmtQty(v) + "</span>"; } }
        ],
        tbar: { cls: "kartu-tbar", items: ["Gudang: ", fWh, "&nbsp;&nbsp;Item: ", fItem, "&nbsp;&nbsp;Dari: ", fFrom, "&nbsp;&nbsp;s/d: ", fTo, "&nbsp;&nbsp;", { text: "Tampilkan", handler: loadCard }] },
        bbar: { cls: "kartu-bbar", items: [sumBar] }
    });
    window.addEventListener("resize", function () {
        if (targetEl && targetEl.clientWidth > 100) { grid.setWidth(targetEl.clientWidth); }
    });
    whDs.load({ callback: function () { fWh.setValue(0); itemDs.baseParams.warehouse_id = 0; itemDs.load({ params: { query: "", warehouse_id: 0 }, callback: function () { fItem.setValue(0); loadCard(); } }); } });
});
