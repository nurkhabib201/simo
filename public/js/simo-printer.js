/* SIMO — Printer Bluetooth thermal (ESC/POS via Web Bluetooth).
   Dipakai simulator (docs/) dan Laravel (public/js/).
   Catatan: Web Bluetooth hanya ada di Chrome/Edge (Android & desktop) dan
   butuh HTTPS/localhost. Safari iOS tidak mendukung -> fallback window.print(). */
(function () {
  "use strict";
  var LS_KEY = "simo-printer-settings";
  // Service BLE umum printer thermal ESC/POS (Goojprt, Xprinter, RPP, MTP, dll)
  var SERVICES = [0x18f0, 0xff00, 0xffe0, 0xfff0, 0xfee7,
    "49535343-fe7d-4ae5-8fa9-9fafd205e455", // Microchip/ISSC transparent UART
    "e7810a71-73ae-499d-8c15-faa9aef0c3f2"];
  /* SATU pengelola koneksi bersama (singleton) untuk Tes Cetak, Cetak Ulang,
     cetak detail, dan auto-print setelah Bayar. Objek device/characteristic
     hanya hidup selama halaman terbuka: pindah halaman (Laravel) / reload /
     printer tidur (GATT putus) membuatnya kosong, jadi setiap cetak WAJIB
     lewat ensureConnected() yang menyambung ulang diam-diam ke printer yang
     pernah diizinkan (getDevices) sebelum membuka pemilih. */
  var device = null, characteristic = null, listeners = [];
  var connecting = null;      // promise sambung yang sedang jalan (anti dobel)
  var statusOverride = null;  // label sementara: menyambung ulang / terputus
  var RETRY_DELAYS = [600, 1200]; // jeda antar percobaan GATT (3x total)
  var CONNECT_TIMEOUT = 9000;     // per percobaan, agar tidak menggantung
  var HELP_STEPS = [
    "Nyalakan ulang printer, dekatkan HP ke printer.",
    "Putuskan printer dari aplikasi/HP lain (RawBT, HP lain) yang sedang terhubung.",
    "Di Setelan Bluetooth Android, hapus/lupakan pairing printer lama, lalu hubungkan lagi dari SIMO.",
    "Pastikan kertas terpasang dan tutup printer rapat.",
    "Masih gagal? Printer 58mm lama sering hanya Bluetooth Classic/SPP (bukan BLE) \u2014 pakai tombol Cetak RawBT."
  ];
  function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
  /* Pesan ramah Bahasa Indonesia; error mentah Chrome ("Connection attempt
     failed.") tidak pernah ditampilkan ke user. */
  function friendlyError(e, context) {
    var name = (e && e.name) || "", msg = String((e && e.message) || e || "");
    var head;
    if (name === "NotFoundError") head = "Printer tidak ditemukan / pemilihan dibatalkan.";
    else if (name === "NotAllowedError" || name === "SecurityError")
      head = "Izin Bluetooth ditolak browser. Izinkan Bluetooth untuk situs ini di setelan Chrome, lalu coba lagi.";
    else if (name === "NotSupportedError" || /not supported|Web Bluetooth/i.test(msg))
      head = "Browser ini tidak mendukung Web Bluetooth. Pakai Chrome Android/desktop, Cetak RawBT, atau Cetak Browser.";
    else if (/karakteristik|ESC\/POS tidak ditemukan/i.test(msg))
      head = "Printer tersambung tapi bukan printer thermal BLE/ESC-POS yang dikenali (kemungkinan hanya Bluetooth Classic/SPP).";
    else if (/timeout|timed out|terlalu lama/i.test(msg))
      head = "Printer tidak merespons (sudah dicoba 3x).";
    else head = "Gagal menyambung ke printer (sudah dicoba 3x).";
    var err = new Error(head + "\n" + HELP_STEPS.map(function (t, i) { return (i + 1) + ". " + t; }).join("\n"));
    err.name = "SimoPrinterError"; err.cause = e; err.helpSteps = HELP_STEPS.slice();
    return err;
  }
  function withTimeout(promise, ms) {
    return Promise.race([promise, new Promise(function (_, reject) {
      setTimeout(function () {
        var e = new Error("timeout"); e.name = "TimeoutError"; reject(e);
      }, ms);
    })]);
  }

  function defaults() {
    return { enabled: false, paperWidth: "58", autoPrint: false, copies: 1,
             autoCut: true, cashDrawer: false, printerName: "", printerId: "" };
  }
  function getSettings(serverDefaults) {
    var s = Object.assign(defaults(), serverDefaults || {});
    try {
      var local = JSON.parse(localStorage.getItem(LS_KEY) || "null");
      if (local) s = Object.assign(s, local); // preferensi per-perangkat menang
    } catch (e) {}
    s.copies = Math.min(5, Math.max(1, parseInt(s.copies, 10) || 1));
    s.paperWidth = String(s.paperWidth) === "58" ? "58" : "80";
    return s;
  }
  function saveLocal(s) {
    try { localStorage.setItem(LS_KEY, JSON.stringify(s)); } catch (e) {}
  }
  function supported() { return !!(navigator.bluetooth && navigator.bluetooth.requestDevice); }
  function connected() { return !!(device && device.gatt && device.gatt.connected && characteristic); }
  function status() {
    if (!supported()) return { state: "unsupported", label: "Browser tidak mendukung Web Bluetooth (pakai Chrome Android/desktop; Safari iOS belum bisa)." };
    if (connected()) return { state: "connected", label: "Terhubung: " + (device.name || "Printer Bluetooth") };
    if (statusOverride) return statusOverride;
    var s = getSettings();
    if (s.printerName) return { state: "disconnected", label: "Printer " + s.printerName + " belum tersambung — klik Cetak, akan disambung ulang otomatis." };
    return { state: "disconnected", label: "Belum terhubung." };
  }
  function emit() { var st = status(); listeners.forEach(function (fn) { try { fn(st); } catch (e) {} }); }
  function onStatus(fn) {
    if (listeners.indexOf(fn) === -1) listeners.push(fn);
    fn(status());
  }
  function setStatus(state, label) { statusOverride = { state: state, label: label }; emit(); }

  var CHAR_UUIDS = [0x2af1, 0xffe1, 0xff01, 0xfff1, 0xfee1,
    "49535343-1e4d-4bd9-ba61-23c647249616", "e7810a71-73ae-499d-8c15-faa9aef0c3f2"];
  function writable(ch) { return ch && ch.properties && (ch.properties.write || ch.properties.writeWithoutResponse); }
  async function findCharacteristic(server) {
    var services = [];
    try { services = await withTimeout(server.getPrimaryServices(), CONNECT_TIMEOUT); } catch (e) {}
    if (!services.length) { // coba service umum satu per satu
      for (var k = 0; k < SERVICES.length; k++) {
        try { services.push(await withTimeout(server.getPrimaryService(SERVICES[k]), CONNECT_TIMEOUT)); }
        catch (e) { /* service tidak ada di printer ini */ }
      }
    }
    var fallback = null;
    for (var i = 0; i < services.length; i++) {
      var chars = [];
      try { chars = await withTimeout(services[i].getCharacteristics(), CONNECT_TIMEOUT); }
      catch (e) {
        for (var u = 0; u < CHAR_UUIDS.length; u++) {
          try { var c = await services[i].getCharacteristic(CHAR_UUIDS[u]); if (writable(c)) return c; }
          catch (e2) {}
        }
        continue;
      }
      for (var j = 0; j < chars.length; j++) {
        if (!writable(chars[j])) continue;
        var uuid = String(chars[j].uuid || "").toLowerCase();
        var known = CHAR_UUIDS.some(function (x) {
          return typeof x === "number"
            ? uuid.indexOf(x.toString(16).padStart(4, "0")) !== -1
            : uuid === x;
        });
        if (known) return chars[j];       // karakteristik printer yang dikenal
        if (!fallback) fallback = chars[j]; // simpan alternatif pertama
      }
    }
    return fallback;
  }

  function watchDisconnect(dev) {
    if (dev.__simoWatched) return;
    dev.__simoWatched = true;
    dev.addEventListener("gattserverdisconnected", function () {
      characteristic = null;
      // device dipertahankan agar bisa gatt.connect() ulang tanpa pemilih.
      setStatus("disconnected", "Terputus dari " + (dev.name || "printer") +
        " — akan disambung ulang otomatis saat cetak.");
    });
  }
  function cleanup(dev) {
    characteristic = null;
    try { if (dev && dev.gatt && dev.gatt.connected) dev.gatt.disconnect(); } catch (e) {}
  }
  async function attachOnce(dev) {
    watchDisconnect(dev);
    var server = await withTimeout(dev.gatt.connect(), CONNECT_TIMEOUT);
    var ch = await findCharacteristic(server);
    if (!ch) throw new Error("karakteristik tulis ESC/POS tidak ditemukan");
    device = dev; characteristic = ch; statusOverride = null;
    var s = getSettings();
    s.printerName = dev.name || "Printer Bluetooth";
    s.printerId = dev.id || "";
    s.enabled = true; // berhasil tersambung/tes = printer memang dipakai
    saveLocal(s);
    emit();
    return { name: s.printerName, id: s.printerId };
  }
  /* Retry GATT 3x dengan jeda naik; koneksi gagal dibersihkan dulu sebelum
     mencoba lagi. Printer thermal murah sering gagal di percobaan pertama
     (baru bangun tidur / masih terhubung ke aplikasi lain). */
  async function attach(dev, maxAttempts) {
    var lastErr = null, total = maxAttempts || 3;
    for (var attempt = 1; attempt <= total; attempt++) {
      try {
        if (attempt > 1) setStatus("connecting",
          "Menyambung ke " + (dev.name || "printer") + "\u2026 percobaan " + attempt + "/" + total);
        return await attachOnce(dev);
      } catch (e) {
        lastErr = e;
        cleanup(dev);
        if (attempt < total) await sleep(RETRY_DELAYS[Math.min(attempt - 1, RETRY_DELAYS.length - 1)]);
      }
    }
    throw friendlyError(lastErr);
  }
  /* Sambung ulang DIAM-DIAM ke printer yang pernah diizinkan di browser ini.
     getDevices() hanya mengembalikan perangkat yang sudah diberi izin user,
     jadi tidak butuh pemilih & tidak butuh klik khusus. */
  async function reconnectSilently() {
    if (device && device.gatt) { // objek lama masih ada (GATT putus/sleep)
      try { return await attach(device, 2); } catch (e) { /* lanjut ke getDevices */ }
    }
    if (!navigator.bluetooth.getDevices) return null;
    var known = [];
    try { known = await navigator.bluetooth.getDevices(); } catch (e) { return null; }
    if (!known.length) return null;
    var s = getSettings();
    var pick = known.filter(function (d) { return s.printerId && d.id === s.printerId; })[0]
      || known.filter(function (d) { return s.printerName && d.name === s.printerName; })[0]
      || (known.length === 1 ? known[0] : null);
    if (!pick || (device && pick.id && pick.id === device.id)) return null; // sudah dicoba di atas
    setStatus("connecting", "Menyambung ulang ke " + (pick.name || s.printerName || "printer") + "\u2026");
    return await attach(pick, 2);
  }
  /* Pintu tunggal semua jalur cetak. Urutan: sudah tersambung -> sambung
     ulang diam-diam -> pemilih printer (dari klik user) -> baru menyerah
     dengan pesan jelas. TIDAK berhenti di "belum terhubung". */
  async function ensureConnected(opts) {
    opts = opts || {};
    if (!supported()) throw friendlyError(new Error("Web Bluetooth not supported"));
    if (connected()) return { name: device.name || "Printer Bluetooth", id: device.id || "", reused: true };
    if (connecting) return connecting;
    connecting = (async function () {
      var s = getSettings();
      if (s.printerName) setStatus("connecting", "Menyambung ulang ke " + s.printerName + "\u2026");
      if (!opts.preferPicker) { // tombol Hubungkan langsung ke pemilih + retry 3x
        try {
          var r = await reconnectSilently();
          if (r) return r;
        } catch (e) { /* printer izin lama gagal -> pemilih di bawah */ }
      }
      if (opts.allowPicker === false) {
        statusOverride = null; emit();
        throw friendlyError(new Error("Connection attempt failed."));
      }
      setStatus("connecting", "Memilih printer Bluetooth\u2026");
      var dev;
      try {
        dev = await navigator.bluetooth.requestDevice({
          acceptAllDevices: true, optionalServices: SERVICES
        });
      } catch (e) {
        statusOverride = null; emit();
        throw friendlyError(e);
      }
      return await attach(dev);
    })();
    try { return await connecting; }
    catch (e) {
      if (!connected()) setStatus("disconnected",
        String((e && e.message) || e).split("\n")[0]);
      throw e;
    } finally { connecting = null; }
  }
  function connect() { return ensureConnected({ allowPicker: true, preferPicker: true }); }
  function disconnect() {
    if (device && device.gatt && device.gatt.connected) device.gatt.disconnect();
    characteristic = null; statusOverride = null; emit();
  }
  function forget() {
    disconnect(); device = null;
    var s = getSettings(); s.printerName = ""; s.printerId = ""; saveLocal(s); emit();
  }

  /* ---------- ESC/POS ---------- */
  var DEFAULT_FOOTER = "Barang yang sudah dibeli tidak bisa dikembalikan, kecuali ada perjanjian/garansi. Terima kasih.";
  function cols(width) { return String(width) === "58" ? 32 : 48; }
  function paperPx(width) { return String(width) === "58" ? 384 : 576; }
  function clean(t) {
    return String(t == null ? "" : t)
      .replace(/[–—]/g, "-").replace(/[“”]/g, '"').replace(/[‘’]/g, "'")
      .replace(/[×]/g, "x").replace(/[·•]/g, "-")
      .replace(/[^\x20-\x7E]/g, ""); // thermal ASCII aman
  }
  function wrap(text, width) {
    var words = clean(text).split(/\s+/).filter(Boolean), lines = [], cur = "";
    words.forEach(function (w) {
      while (w.length > width) { if (cur) { lines.push(cur); cur = ""; } lines.push(w.slice(0, width)); w = w.slice(width); }
      if (!cur) cur = w;
      else if ((cur + " " + w).length <= width) cur += " " + w;
      else { lines.push(cur); cur = w; }
    });
    if (cur || !lines.length) lines.push(cur);
    return lines;
  }
  /* Baris label-nilai: TIDAK pernah melebihi lebar kolom (58mm=32, 80mm=48).
     Label panjang dibungkus, nilai panjang (no referensi) dibungkus rata kanan. */
  function row(left, right, width) {
    left = clean(left); right = clean(right);
    if (left.length + right.length + 1 <= width) {
      return [left + " ".repeat(width - left.length - right.length) + right];
    }
    var lines = wrap(left, width);
    wrap(right, width).forEach(function (l) {
      lines.push(" ".repeat(Math.max(0, width - l.length)) + l);
    });
    return lines;
  }
  /* Teks tengah: printer yang menengahkan (ESC a 1), jadi TANPA padding
     spasi — padding + mode center bikin teks bergeser & bisa kepotong. */
  function center(text, width) { return wrap(text, width); }
  function pad(t, n) { t = clean(t); return t.length >= n ? t.slice(0, n) : t + " ".repeat(n - t.length); }
  function padL(t, n) { t = clean(t); return t.length >= n ? t.slice(0, n) : " ".repeat(n - t.length) + t; }
  var enc = new TextEncoder();
  function bytes() {
    var parts = [];
    return {
      raw: function (arr) { parts.push(arr instanceof Uint8Array ? arr : new Uint8Array(arr)); return this; },
      // clean() membuang karakter non-ASCII TAPI newline harus dipertahankan:
      // tanpa "\n" printer membungkus baris sendiri -> struk kepotong/naik-turun.
      text: function (t) { parts.push(enc.encode(String(t).split("\n").map(clean).join("\n"))); return this; },
      line: function (t) { return this.text(t + "\n"); },
      lines: function (arr) { var self = this; arr.forEach(function (l) { self.line(l); }); return this; },
      build: function () {
        var total = parts.reduce(function (n, p) { return n + p.length; }, 0);
        var out = new Uint8Array(total), off = 0;
        parts.forEach(function (p) { out.set(p, off); off += p.length; });
        return out;
      }
    };
  }

  /* Logo -> raster monochrome ESC/POS (GS v 0).
     Lebar maks ~75% lebar kertas (58mm=384px, 80mm=576px), tinggi maks 180px.
     Gagal konversi (CORS/format) -> null, nota tetap tercetak tanpa logo. */
  function rasterFromPixels(rgba, w, h) {
    var bytesPerRow = Math.ceil(w / 8), data = new Uint8Array(bytesPerRow * h);
    for (var y = 0; y < h; y++) for (var x = 0; x < w; x++) {
      var i = (y * w + x) * 4, a = rgba[i + 3];
      var lum = 0.299 * rgba[i] + 0.587 * rgba[i + 1] + 0.114 * rgba[i + 2];
      if (a > 128 && lum < 170) data[y * bytesPerRow + (x >> 3)] |= (0x80 >> (x & 7));
    }
    var head = new Uint8Array([0x1d, 0x76, 0x30, 0x00,
      bytesPerRow & 0xff, (bytesPerRow >> 8) & 0xff, h & 0xff, (h >> 8) & 0xff]);
    var out = new Uint8Array(head.length + data.length);
    out.set(head); out.set(data, head.length);
    return out;
  }
  async function logoToRaster(url, paperWidth) {
    if (!url || typeof Image === "undefined" || typeof document === "undefined") return null;
    try {
      var img = await new Promise(function (resolve, reject) {
        var im = new Image();
        if (!/^data:/.test(url)) im.crossOrigin = "anonymous";
        im.onload = function () { resolve(im); };
        im.onerror = reject;
        im.src = url;
      });
      var iw = img.naturalWidth || img.width, ih = img.naturalHeight || img.height;
      if (!iw || !ih) return null;
      var maxW = Math.floor(paperPx(paperWidth) * 0.75), maxH = String(paperWidth) === "58" ? 120 : 180;
      var scale = Math.min(maxW / iw, maxH / ih, 1);
      var w = Math.max(8, Math.floor(iw * scale / 8) * 8);
      var h = Math.max(1, Math.round(ih * (w / iw)));
      var canvas = document.createElement("canvas");
      canvas.width = w; canvas.height = h;
      var ctx = canvas.getContext("2d");
      ctx.fillStyle = "#ffffff"; ctx.fillRect(0, 0, w, h);
      ctx.drawImage(img, 0, 0, w, h);
      var px = ctx.getImageData(0, 0, w, h).data;
      return rasterFromPixels(px, w, h);
    } catch (e) { return null; }
  }

  function rxLines(rx, w) {
    if (!rx || (!rx.od && !rx.os)) return [];
    var f = function (v) {
      if (v === null || v === undefined || v === "") return "-";
      var n = Number(v); return isNaN(n) ? String(v) : (n > 0 ? "+" : "") + n.toFixed(2);
    };
    var ax = function (v) { return (v === null || v === undefined || v === "") ? "-" : String(Math.round(Number(v))); };
    var cw = w >= 48 ? 11 : 7; // 58mm: 4 + 4x7 = 32 kolom pas; 80mm: 4 + 4x11 = 48
    var line = function (label, e) {
      e = e || {};
      return pad(label, 4) + padL(f(e.sph), cw) + padL(f(e.cyl), cw) + padL(ax(e.axis), cw) + padL(f(e.add), cw);
    };
    var out = ["RESEP MATA",
      pad("", 4) + padL("SPH", cw) + padL("CYL", cw) + padL("AXIS", cw) + padL("ADD", cw),
      line("OD", rx.od), line("OS", rx.os)];
    if (rx.pd) out.push("PD: " + rx.pd + " mm");
    return out;
  }

  /* data: {business,address,phone,header,logoUrl,logoRaster,code,date,cashier,
     customer,customerPhone,pickup,statusText,paymentStatusText,stamp,
     items:[{name,qty,unitPriceText,subtotalText,priceText,refunded}],
     subtotalText,discountText,refundText,totalText,
     payments:[{label,amountText,refLabel,ref,cardText,cashText,changeText}],
     paidText,remainingText,excessText,cancelled,rx,rxText,footer} */
  function buildReceipt(data, s) {
    data = data || {};
    var w = cols(s.paperWidth), b = bytes();
    var sepEq = "=".repeat(w), sepDash = "-".repeat(w);
    b.raw([0x1b, 0x40]); // init
    b.raw([0x1b, 0x4d, 0x00]); // Font A (12x24): 58mm = 32 kolom, 80mm = 48 kolom
    b.raw([0x1d, 0x21, 0x00]); // ukuran normal
    b.raw([0x1b, 0x33, 30]); // line spacing tetap 30 dot: baris tidak naik-turun
    if (s.cashDrawer) b.raw([0x1b, 0x70, 0x00, 0x19, 0xfa]); // drawer kick pin 2
    b.raw([0x1b, 0x61, 0x01]); // center
    if (data.logoRaster) { b.raw(data.logoRaster); }
    b.raw([0x1b, 0x45, 0x01, 0x1d, 0x21, 0x11]); // bold + double size
    b.lines(center(data.business || "SIMO Optikal", Math.floor(w / 2)));
    b.raw([0x1d, 0x21, 0x00, 0x1b, 0x45, 0x00]);
    if (data.address) b.lines(center(data.address, w));
    if (data.phone) b.lines(center("Telp/WA: " + data.phone, w));
    if (data.header) b.lines(center(data.header, w));
    b.raw([0x1b, 0x61, 0x00]);
    b.line(sepEq);
    var narrow = w <= 32; // 58mm: label pendek agar muat 32 kolom
    b.lines(row(narrow ? "Nota" : "No. Nota", data.code || "-", w));
    b.lines(row("Tanggal", data.date || "-", w));
    if (data.cashier) b.lines(row("Kasir", data.cashier, w));
    b.lines(row("Pelanggan", data.customer || "-", w));
    if (data.customerPhone) b.lines(row("No. HP", data.customerPhone, w));
    if (data.pickup) b.lines(row(narrow ? "Ambil" : "Tanggal Ambil", data.pickup, w));
    if (data.statusText) b.lines(row("Status", data.statusText, w));
    b.line(sepDash);
    (data.items || []).forEach(function (i) {
      b.lines(wrap(i.name + (i.refunded ? " [REFUND]" : ""), w));
      var qty = i.qty || 1;
      var left = "  " + qty + " x " + (i.unitPriceText || i.priceText || "");
      b.lines(row(left, i.subtotalText || i.priceText || "", w));
    });
    b.line(sepDash);
    if (data.subtotalText) b.lines(row("Subtotal", data.subtotalText, w));
    if (data.discountText) b.lines(row("Diskon", "-" + data.discountText, w));
    if (data.refundText) b.lines(row("Refund item", "-" + data.refundText, w));
    b.raw([0x1b, 0x45, 0x01, 0x1d, 0x21, 0x01]); // bold + double height
    b.lines(row("TOTAL", data.totalText || "", w));
    b.raw([0x1d, 0x21, 0x00, 0x1b, 0x45, 0x00]);
    (data.payments || []).forEach(function (p) {
      b.lines(row("Bayar " + p.label, p.amountText || "", w));
      if (p.ref) b.lines(row("  " + (p.refLabel || "No. Ref"), p.ref, w));
      if (p.cardText) b.lines(row("  Kartu", p.cardText, w));
      if (p.cashText) { b.lines(row("  Uang diterima", p.cashText, w)); b.lines(row("  Kembalian", p.changeText || "Rp0", w)); }
    });
    if (data.paidText) b.lines(row("Total Dibayar", data.paidText, w));
    if (data.remainingText) { b.raw([0x1b, 0x45, 0x01]); b.lines(row("Sisa Tagihan", data.remainingText, w)); b.raw([0x1b, 0x45, 0x00]); }
    if (data.excessText) b.lines(row("Kelebihan/Refund", data.excessText, w));
    var stamp = data.stamp || (data.cancelled ? "*** NOTA BATAL / REFUND ***"
      : data.remainingText ? "** DP - BELUM LUNAS **" : "*** LUNAS ***");
    b.line(sepDash);
    b.raw([0x1b, 0x61, 0x01, 0x1b, 0x45, 0x01, 0x1d, 0x21, 0x01]);
    b.lines(center(stamp, w));
    b.raw([0x1d, 0x21, 0x00, 0x1b, 0x45, 0x00, 0x1b, 0x61, 0x00]);
    var rx = rxLines(data.rx, w);
    if (rx.length) { b.line(sepDash); b.lines(rx); }
    else if (data.rxText) { b.line(sepDash); b.lines(wrap("Resep: " + data.rxText, w)); }
    b.line(sepEq);
    b.raw([0x1b, 0x61, 0x01]);
    b.lines(center(data.footer || DEFAULT_FOOTER, w));
    b.raw([0x1b, 0x61, 0x00]);
    b.raw([0x1b, 0x32]); // line spacing kembali default
    b.raw([0x1b, 0x64, 0x02]); // feed 2 (cukup untuk auto-cut, tidak boros kertas)
    if (s.autoCut) b.raw([0x1d, 0x56, 0x42, 0x00]); // partial cut
    return b.build();
  }
  async function buildReceiptAsync(data, settings) {
    var s = getSettings(settings);
    var d = Object.assign({}, data);
    if (!d.logoRaster && d.logoUrl) d.logoRaster = await logoToRaster(d.logoUrl, s.paperWidth);
    return buildReceipt(d, s);
  }
  function buildTestData(business) {
    return {
      business: business || "SIMO Optikal", code: "TES-CETAK",
      date: new Date().toLocaleString("id-ID"),
      customer: "Tes Printer Bluetooth",
      items: [{ name: "Tes cetak SIMO", qty: 1, unitPriceText: "Rp0", subtotalText: "Rp0" }],
      totalText: "Rp0", paidText: "Rp0"
    };
  }
  function buildTest(s, business, logoUrl) {
    return buildReceipt(Object.assign(buildTestData(business), { logoUrl: logoUrl || "" }), s);
  }

  async function send(data, opts) {
    await ensureConnected(opts);
    var CHUNK = 100; // aman untuk MTU BLE kecil
    for (var i = 0; i < data.length; i += CHUNK) {
      var part = data.slice(i, i + CHUNK);
      try {
        if (characteristic.properties.writeWithoutResponse && characteristic.writeValueWithoutResponse)
          await characteristic.writeValueWithoutResponse(part);
        else await characteristic.writeValue(part);
      } catch (e) {
        if (i > 0) throw e; // sudah sebagian tercetak: jangan ulang (dobel)
        characteristic = null; // GATT putus tepat sebelum kirim: sambung ulang sekali
        await ensureConnected(opts);
        i -= CHUNK;
        continue;
      }
      await new Promise(function (r) { setTimeout(r, 25); });
    }
    // Koneksi TIDAK diputus setelah cetak/tes: cetak berikutnya memakai
    // koneksi yang sama; bila printer tidur, ensureConnected menyambung ulang.
  }
  async function printReceipt(data, settings, opts) {
    var s = getSettings(settings);
    // Sambung DULU selagi klik user masih segar (pemilih butuh user gesture),
    // baru bangun payload (logo raster bisa memakan waktu).
    await ensureConnected(opts);
    s = getSettings(settings);
    var payload = await buildReceiptAsync(data, s);
    for (var i = 0; i < s.copies; i++) await send(payload, opts);
    return { copies: s.copies, bytes: payload.length };
  }
  async function testPrint(settings, business, logoUrl) {
    await ensureConnected({ allowPicker: true });
    var s = getSettings(settings);
    var payload = await buildReceiptAsync(
      Object.assign(buildTestData(business), { logoUrl: logoUrl || "" }), s);
    await send(payload, { allowPicker: true });
    return { bytes: payload.length };
  }

  /* ---------- RawBT (Bluetooth Classic/SPP) ----------
     Banyak printer 58mm murah hanya SPP, tidak bisa BLE/Web Bluetooth.
     RawBT (Android) menerima ESC/POS base64 lewat skema rawbt: / intent. */
  function bytesToBase64(data) {
    var bin = "", CH = 0x8000;
    for (var i = 0; i < data.length; i += CH)
      bin += String.fromCharCode.apply(null, data.subarray(i, i + CH));
    return btoa(bin);
  }
  function rawbtUrl(data) { return "rawbt:base64," + bytesToBase64(data); }
  function rawbtIntentUrl(data) {
    // Intent Android: membuka RawBT; bila belum terpasang, fallback Play Store.
    return "intent:base64," + bytesToBase64(data) +
      "#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;" +
      "S.browser_fallback_url=" + encodeURIComponent(
        "https://play.google.com/store/apps/details?id=ru.a402d.rawbtprinter") + ";end;";
  }
  async function printRawbt(data, settings, opts) {
    opts = opts || {};
    var s = getSettings(settings);
    var payload = await buildReceiptAsync(data, s);
    var all = payload;
    if (s.copies > 1) {
      all = new Uint8Array(payload.length * s.copies);
      for (var i = 0; i < s.copies; i++) all.set(payload, i * payload.length);
    }
    var url = rawbtIntentUrl(all);
    if (opts.navigate) opts.navigate(url);
    else if (typeof window !== "undefined" && window.location) window.location.href = url;
    return { url: url, schemeUrl: rawbtUrl(all), bytes: all.length, copies: s.copies };
  }
  async function testPrintRawbt(settings, business, logoUrl, opts) {
    return printRawbt(Object.assign(buildTestData(business), { logoUrl: logoUrl || "" }),
      settings, opts);
  }

  window.SimoPrinter = {
    supported: supported, connected: connected, status: status, onStatus: onStatus,
    connect: connect, ensureConnected: ensureConnected, disconnect: disconnect, forget: forget, getSettings: getSettings, saveLocal: saveLocal,
    buildReceipt: buildReceipt, buildReceiptAsync: buildReceiptAsync, buildTest: buildTest,
    logoToRaster: logoToRaster, rasterFromPixels: rasterFromPixels, DEFAULT_FOOTER: DEFAULT_FOOTER,
    printReceipt: printReceipt, testPrint: testPrint,
    printRawbt: printRawbt, testPrintRawbt: testPrintRawbt,
    rawbtUrl: rawbtUrl, rawbtIntentUrl: rawbtIntentUrl, bytesToBase64: bytesToBase64,
    friendlyError: friendlyError, HELP_STEPS: HELP_STEPS,
    _test: { cols: cols, wrap: wrap, row: row, center: center, rxLines: rxLines, paperPx: paperPx,
      setRetryDelays: function (d) { RETRY_DELAYS = d; },
      setConnectTimeout: function (ms) { CONNECT_TIMEOUT = ms; } }
  };
})();
