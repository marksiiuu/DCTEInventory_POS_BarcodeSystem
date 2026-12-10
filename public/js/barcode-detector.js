/**
 * Client-side EAN / UPC auto-detection helper (mirrors App\Services\BarcodeService).
 */
window.detectBarcodeInfo = function (raw) {
  const code = (raw || '').trim();
  if (!code) {
    return { type: 'custom', label: 'Auto', badgeClass: 'secondary', hint: '' };
  }
  if (!/^\d+$/.test(code)) {
    return { type: 'custom', label: 'Custom', badgeClass: 'light text-dark border', hint: '' };
  }

  const passesGs1Mod10 = (digits) => {
    if (!/^\d+$/.test(digits) || digits.length < 2) return false;
    let sum = 0;
    for (let i = digits.length - 2, pos = 0; i >= 0; i--, pos++) {
      sum += Number(digits[i]) * (pos % 2 === 0 ? 3 : 1);
    }
    return ((10 - (sum % 10)) % 10) === Number(digits[digits.length - 1]);
  };

  const expandUpcE = (c) => {
    if (!/^[01]\d{7}$/.test(c)) return null;
    const [ns, d1, d2, d3, d4, d5, d6, check] = c.split('');
    if ('012'.includes(d6)) return `${ns}${d1}${d2}${d6}0000${d3}${d4}${d5}${check}`;
    if (d6 === '3') return `${ns}${d1}${d2}${d3}00000${d4}${d5}${check}`;
    if (d6 === '4') return `${ns}${d1}${d2}${d3}${d4}00000${d5}${check}`;
    return `${ns}${d1}${d2}${d3}${d4}${d5}0000${d6}${check}`;
  };

  if (code.length === 13) {
    return {
      type: 'ean_13',
      label: 'EAN-13',
      badgeClass: 'primary',
      hint: passesGs1Mod10(code) ? 'Valid EAN-13 check digit.' : 'Detected EAN-13 (13 digits; non-standard check digit).',
    };
  }
  if (code.length === 12) {
    return {
      type: 'upc_a',
      label: 'UPC-A',
      badgeClass: 'info',
      hint: passesGs1Mod10(code) ? 'Valid UPC-A check digit.' : 'Detected UPC-A (12 digits; non-standard check digit).',
    };
  }
  if (code.length === 8) {
    const ean8Ok = passesGs1Mod10(code);
    const upceExpanded = expandUpcE(code);
    if (!ean8Ok && upceExpanded && passesGs1Mod10(upceExpanded)) {
      return {
        type: 'upc_e',
        label: 'UPC-E',
        badgeClass: 'info',
        hint: 'Valid UPC-E check digit.',
      };
    }
    return {
      type: 'ean_8',
      label: 'EAN-8',
      badgeClass: 'secondary',
      hint: ean8Ok ? 'Valid EAN-8 check digit.' : 'Detected EAN-8 (8 digits; non-standard check digit).',
    };
  }

  return { type: 'custom', label: 'Custom', badgeClass: 'light text-dark border', hint: '' };
};
