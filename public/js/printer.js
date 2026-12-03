/* 3D Café POS — Bluetooth sticker printing (Web Bluetooth + bridge fallback)
 *
 * Hardware compatibility is NOT claimed for the OFFICOM ZJ9200. This
 * implements a common ESC/POS subset over the Bluetooth SPP characteristic.
 * If the device uses TSPL/CPCL, replace `EscPosEncoder` or route through an
 * Android bridge (PRINTER_BRIDGE_URL).
 */
(function (global) {
  'use strict';

  const SPP_SERVICE = '00001101-0000-1000-8000-00805f9b34fb';
  const STORAGE_KEY = 'pos_printer';
  const BRIDGE_URL = (window.PRINTER_BRIDGE_URL || '').trim();

  /* ---------- ESC/POS encoder (mirrors PHP EscPosDriver) ---------- */
  function escInit() { return new Uint8Array([0x1b, 0x40]); }
  function escAlign(a) { return new Uint8Array([0x1b, 0x61, a]); }      // 0 left,1 center,2 right
  function escBold(on) { return new Uint8Array([0x1b, 0x45, on ? 1 : 0]); }
  function escSize(n) { n = Math.max(1, Math.min(8, n | 0)); return new Uint8Array([0x1d, 0x21, (n - 1) * 17]); }
  function escLf() { return new Uint8Array([0x0a]); }
  function escCut() { return new Uint8Array([0x1d, 0x56, 0x00]); }
  function enc(str) { return new TextEncoder().encode(String(str)); }

  function concat(arrays) {
    let len = 0; for (const a of arrays) len += a.length;
    const out = new Uint8Array(len); let off = 0;
    for (const a of arrays) { out.set(a, off); off += a.length; }
    return out;
  }

  /** Build ESC/POS bytes for a sticker data object. */
  function encodeSticker(s) {
    const parts = [escInit()];
    const lines = s.lines || [];
    for (const l of lines) {
      parts.push(escAlign(l.align === 'center' ? 1 : (l.align === 'right' ? 2 : 0)));
      parts.push(escBold(!!l.bold));
      parts.push(escSize(l.size || 1));
      parts.push(enc(l.text || ''));
      parts.push(escLf());
    }
    parts.push(escCut());
    return concat(parts);
  }

  /** Convert an order line + order into sticker line data. */
  function stickerData(item, order) {
    const c = item.customization || {};
    const addons = (c.addons || []).map(a => a.name).filter(Boolean).join(', ');
    const bits = [c.sugar, c.ice, c.notes].filter(Boolean).join(' \u00b7 ');
    const when = new Date(order.ordered_at || order.created_at || Date.now());
    const time = when.toLocaleString('en-PH', { month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit' });
    const lines = [
      { text: '3D CAFE', bold: true, align: 'center', size: 2 },
      { text: '#' + (order.order_number || order.id), align: 'right' },
      { text: String(item.product_name || '').toUpperCase(), bold: true, size: 2 },
    ];
    const sizeLine = [c.size, addons].filter(Boolean).join('  ');
    if (sizeLine) lines.push({ text: sizeLine });
    if (bits) lines.push({ text: bits });
    lines.push({ text: 'GOOD VIBES EVERY CUP', bold: true, align: 'center' });
    return { lines, time };
  }

  /* ---------- Printer manager ---------- */
  class PrinterManager {
    constructor() {
      this.device = null;
      this.char = null;
      this.saved = this._load();
      this.listeners = { status: [] };
    }
    on(ev, fn) { (this.listeners[ev] || (this.listeners[ev] = [])).push(fn); }
    _emit(ev, data) { (this.listeners[ev] || []).forEach(fn => fn(data)); }

    _load() { try { return JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}'); } catch { return {}; } }
    _save(cfg) { this.saved = cfg; localStorage.setItem(STORAGE_KEY, JSON.stringify(cfg)); }

    async select() {
      if (!navigator.bluetooth) throw new Error('Web Bluetooth not supported on this browser. Use a Bluetooth bridge or browser print.');
      const device = await navigator.bluetooth.requestDevice({
        acceptAllDevices: true,
        optionalServices: [SPP_SERVICE],
      });
      this._save({ id: device.id, name: device.name || device.id, driver: 'escpos' });
      this.device = device;
      return this.saved;
    }

    async connect() {
      if (!this.device) throw new Error('No printer selected.');
      const server = await this.device.gatt.connect();
      const service = await server.getPrimaryService(SPP_SERVICE);
      const chars = await service.getCharacteristics();
      this.char = chars.find(c => c.properties.write || c.properties.writeWithoutResponse) || chars[0];
      this.device.addEventListener('gattserverdisconnected', () => {
        this.char = null;
        this._emit('disconnected', { device: this.device });
      });
      return true;
    }

    async send(bytes) {
      if (BRIDGE_URL) {
        await fetch(BRIDGE_URL, { method: 'POST', headers: { 'Content-Type': 'application/octet-stream' }, body: bytes });
        return;
      }
      if (!this.char) {
        try { await this.connect(); } catch (e) { throw new Error('Printer not connected: ' + e.message); }
      }
      // chunk writes (many printers reject large GATT writes)
      const mtu = 20 * 8;
      for (let off = 0; off < bytes.length; off += mtu) {
        const chunk = bytes.slice(off, off + mtu);
        if (this.char.properties.writeWithoutResponse) await this.char.writeValueWithoutResponse(chunk);
        else await this.char.writeValue(chunk);
      }
    }

    async printSticker(item, order) {
      const bytes = encodeSticker(stickerData(item, order));
      await this.send(bytes);
    }

    async printOrder(order) {
      let count = 0;
      for (const item of (order.items || [])) {
        const qty = Math.max(1, Math.round(Number(item.quantity) || 1));
        for (let i = 0; i < qty; i++) { await this.printSticker(item, order); count++; }
      }
      return count;
    }

    async testPrint() {
      const bytes = encodeSticker({ lines: [
        { text: '3D CAFE', bold: true, align: 'center', size: 2 },
        { text: 'TEST STICKER', bold: true, align: 'center' },
        { text: new Date().toLocaleString(), align: 'center' },
        { text: 'GOOD VIBES EVERY CUP', bold: true, align: 'center' },
      ]});
      await this.send(bytes);
    }

    isAvailable() { return !!navigator.bluetooth || !!BRIDGE_URL; }
  }

  global.PosPrinter = { PrinterManager, encodeSticker, stickerData };
})(window);
