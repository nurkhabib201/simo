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
  var device = null, characteristic = null, listeners = [];

  function defaults() {
    return { enabled: false, paperWidth: "80", autoPrint: false, copies: 1,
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
    return { state: "disconnected", label: "Belum terhubung." };
  }
  function emit() { var st = status(); listeners.forEach(function (fn) { try { fn(st); } catch (e) {} }); }
  function onStatus(fn) { listeners.push(fn); fn(status()); }

  async function findCharacteristic(server) {
    var services = [];
    try { services = await server.getPrimaryServices(); } catch (e) {}
    for (var i = 0; i < services.length; i++) {
      var chars = [];
      try { chars = await services[i].getCharacteristics(); } catch (e) { continue; }
      for (var j = 0; j < chars.length; j++) {
        if (chars[j].properties.write || chars[j].properties.writeWithoutResponse) return chars[j];
      }
    }
    return null;
  }

  async function connect() {
    if (!supported()) throw new Error("Web Bluetooth tidak didukung browser ini. Gunakan Chrome di Android/desktop, atau cetak biasa (window.print).");
    // acceptAllDevices + optionalServices: paling kompatibel untuk printer
    // thermal generik yang service UUID-nya beragam.
    device = await navigator.bluetooth.requestDevice({
      acceptAllDevices: true, optionalServices: SERVICES
    });
    device.addEventListener("gattserverdisconnected", function () { characteristic = null; emit(); });
    var server = await device.gatt.connect();
    characteristic = await findCharacteristic(server);
    if (!characteristic) {
      try { device.gatt.disconnect(); } catch (e) {}
      throw new Error("Printer terhubung tapi karakteristik tulis ESC/POS tidak ditemukan. Coba printer thermal BLE lain.");
    }
    var s = getSettings();
    s.printerName = device.name || "Printer Bluetooth";
    s.printerId = device.id || "";
    saveLocal(s);
    emit();
    return { name: s.printerName, id: s.printerId };
  }
  function disconnect() {
    if (device && device.gatt && device.gatt.connected) device.gatt.disconnect();
    characteristic = null; emit();
  }

  /* ---------- ESC/POS ---------- */
  function cols(width) { return String(width) === "58" ? 32 : 48; }
  function clean(t) {
    return String(t == null ? "" : t)
      .replace(/[–—]/g, "-").replace(/[“”]/g, '"').replace(/[‘’]/g, "'")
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
  function row(left, right, width) {
    left = clean(left); right = clean(right);
    if (left.length + right.length + 1 > width) {
      var lines = wrap(left, width);
      lines.push(" ".repeat(Math.max(0, width - right.length)) + right);
      return lines;
    }
    return [left + " ".repeat(width - left.length - right.length) + right];
  }
  function center(text, width) {
    return wrap(text, width).map(function (l) {
      return " ".repeat(Math.max(0, Math.floor((width - l.length) / 2))) + l;
    });
  }
  var enc = new TextEncoder();
  function bytes() {
    var parts = [];
    return {
      raw: function (arr) { parts.push(new Uint8Array(arr)); return this; },
      text: function (t) { parts.push(enc.encode(clean(t))); return this; },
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
  /* data: {business,address,phone,header,code,date,customer,pickup,items:[{name,priceText,refunded}],
     subtotalText,discountText,refundText,totalText,payments:[{label,amountText,refLabel,ref,cardText,cashText,changeText}],
     paidText,remainingText,excessText,cancelled,rxText,footer} */
  function buildReceipt(data, s) {
    var w = cols(s.paperWidth), b = bytes();
    b.raw([0x1b, 0x40]); // init
    if (s.cashDrawer) b.raw([0x1b, 0x70, 0x00, 0x19, 0xfa]); // drawer kick pin 2
    b.raw([0x1b, 0x61, 0x01, 0x1b, 0x45, 0x01, 0x1d, 0x21, 0x11]); // center,bold,double
    b.lines(center(data.business || "SIMO Optikal", Math.floor(w / 2)));
    b.raw([0x1d, 0x21, 0x00, 0x1b, 0x45, 0x00]);
    if (data.address) b.lines(center(data.address, w));
    if (data.phone) b.lines(center(data.phone, w));
    if (data.header) b.lines(center(data.header, w));
    b.raw([0x1b, 0x61, 0x00]);
    b.line("-".repeat(w));
    b.lines(row("No. Nota", data.code || "-", w));
    b.lines(row("Tanggal", data.date || "-", w));
    b.lines(row("Pelanggan", data.customer || "-", w));
    if (data.pickup) b.lines(row("Ambil", data.pickup, w));
    b.line("-".repeat(w));
    (data.items || []).forEach(function (i) {
      b.lines(row(i.name + (i.refunded ? " [REFUND]" : ""), i.priceText || "", w));
    });
    b.line("-".repeat(w));
    if (data.subtotalText) b.lines(row("Subtotal", data.subtotalText, w));
    if (data.discountText) b.lines(row("Diskon", "-" + data.discountText, w));
    if (data.refundText) b.lines(row("Refund item", "-" + data.refundText, w));
    b.raw([0x1b, 0x45, 0x01]);
    b.lines(row("TOTAL", data.totalText || "", w));
    b.raw([0x1b, 0x45, 0x00]);
    (data.payments || []).forEach(function (p) {
      b.lines(row("Bayar " + p.label, p.amountText || "", w));
      if (p.ref) b.lines(row("  " + (p.refLabel || "No. Ref"), p.ref, w));
      if (p.cardText) b.lines(row("  Kartu", p.cardText, w));
      if (p.cashText) { b.lines(row("  Uang diterima", p.cashText, w)); b.lines(row("  Kembalian", p.changeText || "Rp0", w)); }
    });
    if (data.paidText) b.lines(row("Total Dibayar", data.paidText, w));
    if (data.remainingText) { b.raw([0x1b, 0x45, 0x01]); b.lines(row("Sisa tagihan", data.remainingText, w)); b.raw([0x1b, 0x45, 0x00]); }
    if (data.excessText) b.lines(row("Kelebihan/refund", data.excessText, w));
    if (data.cancelled) { b.raw([0x1b, 0x61, 0x01, 0x1b, 0x45, 0x01]); b.line("*** NOTA BATAL / REFUND ***"); b.raw([0x1b, 0x45, 0x00, 0x1b, 0x61, 0x00]); }
    b.line("-".repeat(w));
    if (data.rxText) b.lines(wrap("Resep: " + data.rxText, w));
    if (data.footer) { b.raw([0x1b, 0x61, 0x01]); b.lines(center(data.footer, w)); b.raw([0x1b, 0x61, 0x00]); }
    b.raw([0x1b, 0x61, 0x01]); b.line("Terima kasih"); b.raw([0x1b, 0x61, 0x00]);
    b.raw([0x1b, 0x64, 0x03]); // feed 3
    if (s.autoCut) b.raw([0x1d, 0x56, 0x42, 0x00]); // partial cut
    return b.build();
  }
  function buildTest(s, business) {
    return buildReceipt({
      business: business || "SIMO Optikal", code: "TES-CETAK", date: new Date().toLocaleString("id-ID"),
      customer: "Tes Printer Bluetooth", items: [{ name: "Tes cetak SIMO", priceText: "Rp0" }],
      totalText: "Rp0", paidText: "Rp0", footer: "Printer Bluetooth siap dipakai."
    }, s);
  }
  async function send(data) {
    if (!connected()) throw new Error("Printer belum terhubung. Klik Hubungkan Printer dulu.");
    var CHUNK = 100; // aman untuk MTU BLE kecil
    for (var i = 0; i < data.length; i += CHUNK) {
      var part = data.slice(i, i + CHUNK);
      if (characteristic.properties.writeWithoutResponse && characteristic.writeValueWithoutResponse)
        await characteristic.writeValueWithoutResponse(part);
      else await characteristic.writeValue(part);
      await new Promise(function (r) { setTimeout(r, 25); });
    }
  }
  async function printReceipt(data, settings) {
    var s = getSettings(settings);
    if (!s.enabled) throw new Error("Printer Bluetooth belum diaktifkan di Pengaturan.");
    var payload = buildReceipt(data, s);
    for (var i = 0; i < s.copies; i++) await send(payload);
    return { copies: s.copies, bytes: payload.length };
  }
  async function testPrint(settings, business) {
    var s = getSettings(settings);
    var payload = buildTest(s, business);
    await send(payload);
    return { bytes: payload.length };
  }

  window.SimoPrinter = {
    supported: supported, connected: connected, status: status, onStatus: onStatus,
    connect: connect, disconnect: disconnect, getSettings: getSettings, saveLocal: saveLocal,
    buildReceipt: buildReceipt, buildTest: buildTest,
    printReceipt: printReceipt, testPrint: testPrint
  };
})();
