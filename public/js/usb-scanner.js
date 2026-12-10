/**
 * Global USB HID barcode scanner listener and connection status badge manager.
 * USB scanners act like fast keyboards (< 60ms between chars) ending with Enter or Tab.
 */
(() => {
  const CONNECTED_CLASSES = 'badge rounded-pill text-bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5';
  const DISCONNECTED_CLASSES = 'badge rounded-pill text-bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1.5';

  let scanDetected = false;
  let hardwareConnected = false;

  function renderBadges() {
    const isConnected = hardwareConnected || scanDetected;
    document.querySelectorAll('[data-usb-scanner-badge]').forEach((badge) => {
      badge.className = isConnected ? CONNECTED_CLASSES : DISCONNECTED_CLASSES;
      badge.dataset.connected = isConnected ? '1' : '0';
      badge.innerHTML = isConnected
        ? '<i class="bi bi-usb-symbol me-1"></i>USB Scanner Ready'
        : '<i class="bi bi-usb-symbol me-1"></i>USB Scanner Not Connected';
      badge.title = isConnected
        ? 'USB barcode scanner connected and ready'
        : 'No USB scanner detected. Click to pair a USB device or scan a barcode.';
    });
  }

  async function refreshHardwareConnection() {
    let connected = false;

    try {
      if (navigator.hid && typeof navigator.hid.getDevices === 'function') {
        const hidDevices = await navigator.hid.getDevices();
        if (hidDevices.length > 0) connected = true;
      }
    } catch (_) {}

    try {
      if (!connected && navigator.usb && typeof navigator.usb.getDevices === 'function') {
        const usbDevices = await navigator.usb.getDevices();
        if (usbDevices.length > 0) connected = true;
      }
    } catch (_) {}

    try {
      if (!connected && navigator.serial && typeof navigator.serial.getPorts === 'function') {
        const serialPorts = await navigator.serial.getPorts();
        if (serialPorts.length > 0) connected = true;
      }
    } catch (_) {}

    hardwareConnected = connected;
    if (!connected) {
      // If hardware was explicitly disconnected, clear scan-burst state too
    }
    renderBadges();
  }

  async function promptPairScanner() {
    try {
      if (navigator.hid && typeof navigator.hid.requestDevice === 'function') {
        const devices = await navigator.hid.requestDevice({ filters: [] });
        if (devices && devices.length > 0) {
          hardwareConnected = true;
          renderBadges();
          return;
        }
      }
    } catch (_) {}

    try {
      if (navigator.usb && typeof navigator.usb.requestDevice === 'function') {
        const device = await navigator.usb.requestDevice({ filters: [] });
        if (device) {
          hardwareConnected = true;
          renderBadges();
          return;
        }
      }
    } catch (_) {}

    try {
      if (navigator.serial && typeof navigator.serial.requestPort === 'function') {
        const port = await navigator.serial.requestPort();
        if (port) {
          hardwareConnected = true;
          renderBadges();
        }
      }
    } catch (_) {}
  }

  function bindBadgeEvents() {
    renderBadges();
    refreshHardwareConnection();

    if (navigator.hid && typeof navigator.hid.addEventListener === 'function') {
      navigator.hid.addEventListener('connect', refreshHardwareConnection);
      navigator.hid.addEventListener('disconnect', () => {
        scanDetected = false;
        refreshHardwareConnection();
      });
    }

    if (navigator.usb && typeof navigator.usb.addEventListener === 'function') {
      navigator.usb.addEventListener('connect', refreshHardwareConnection);
      navigator.usb.addEventListener('disconnect', () => {
        scanDetected = false;
        refreshHardwareConnection();
      });
    }

    if (navigator.serial && typeof navigator.serial.addEventListener === 'function') {
      navigator.serial.addEventListener('connect', refreshHardwareConnection);
      navigator.serial.addEventListener('disconnect', () => {
        scanDetected = false;
        refreshHardwareConnection();
      });
    }

    document.querySelectorAll('[data-usb-scanner-badge]').forEach((badge) => {
      if (badge.dataset.bound === '1') return;
      badge.dataset.bound = '1';
      badge.addEventListener('click', () => {
        if (badge.dataset.connected !== '1') {
          promptPairScanner();
        }
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindBadgeEvents);
  } else {
    bindBadgeEvents();
  }

  window.initUsbBarcodeScanner = function (onScan, options = {}) {
    const maxDelayMs = options.maxDelayMs ?? 60;
    const minLength = options.minLength ?? 4;
    const allowInInputs = options.allowInInputs ?? false;

    let buffer = '';
    let lastTime = 0;

    document.addEventListener('keydown', (e) => {
      const target = e.target;
      const isInput = target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName);

      if (isInput && !allowInInputs && !target.dataset.usbScanner) {
        return;
      }

      const now = performance.now();
      if (now - lastTime > maxDelayMs) {
        buffer = '';
      }
      lastTime = now;

      if (e.key === 'Enter' || e.key === 'Tab') {
        if (buffer.length >= minLength) {
          e.preventDefault();
          const code = buffer.trim();
          buffer = '';
          scanDetected = true;
          renderBadges();
          onScan(code, target);
        } else {
          buffer = '';
        }
        return;
      }

      if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
        buffer += e.key;
      }
    });
  };
})();
