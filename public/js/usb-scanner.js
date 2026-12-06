/**
 * Global USB HID barcode scanner listener.
 * USB scanners act like fast keyboards (< 60ms between chars) ending with Enter or Tab.
 */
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
