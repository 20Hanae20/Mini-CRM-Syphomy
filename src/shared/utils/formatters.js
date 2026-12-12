export const MOROCCO_TIMEZONE = 'Africa/Casablanca';

/**
 * Formate un montant en Dirham marocain (MAD) avec séparateurs français.
 * @param {number|string|null|undefined} amount
 * @returns {string}
 */
export function formatMAD(amount) {
  const num = Number(amount);
  if (!Number.isFinite(num)) return '0 MAD';
  return `${new Intl.NumberFormat('fr-MA', {
    maximumFractionDigits: 0,
  }).format(Math.round(num))} MAD`;
}

/**
 * Formate un nombre entier ou décimal avec séparateurs français.
 */
export function formatNumber(value, decimals = 0) {
  const num = Number(value);
  if (!Number.isFinite(num)) return '0';
  return new Intl.NumberFormat('fr-MA', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  }).format(num);
}

/**
 * Formate un pourcentage proprement.
 */
export function formatPercent(value, decimals = 1) {
  const num = Number(value);
  if (!Number.isFinite(num)) return '0 %';
  return `${num.toFixed(decimals).replace('.', ',')} %`;
}

/**
 * Formate une date ISO UTC à l'heure du Maroc (Africa/Casablanca).
 */
export function formatDateCasablanca(isoString, options = {}) {
  if (!isoString) return '—';
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return '—';
  return new Intl.DateTimeFormat('fr-MA', {
    timeZone: MOROCCO_TIMEZONE,
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    ...options,
  }).format(date);
}

/**
 * Formate une date et heure à l'heure du Maroc (Africa/Casablanca).
 */
export function formatDateTimeCasablanca(isoString) {
  if (!isoString) return '—';
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return '—';
  return new Intl.DateTimeFormat('fr-MA', {
    timeZone: MOROCCO_TIMEZONE,
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(date);
}

/**
 * Normalise et formate un numéro de téléphone marocain (+212 6 12 34 56 78).
 */
export function formatPhoneMA(raw) {
  if (!raw) return '—';
  const cleaned = String(raw).replace(/[^\d+]/g, '');
  let digits = cleaned;
  if (digits.startsWith('+212')) {
    digits = digits.slice(4);
  } else if (digits.startsWith('212')) {
    digits = digits.slice(3);
  } else if (digits.startsWith('0')) {
    digits = digits.slice(1);
  }
  if (digits.length !== 9) return raw;
  return `+212 ${digits[0]} ${digits.slice(1, 3)} ${digits.slice(3, 5)} ${digits.slice(5, 7)} ${digits.slice(7, 9)}`;
}

/**
 * Retourne les initiales d'un nom complet ou prénom + nom.
 */
export function getInitials(firstName, lastName) {
  const f = (firstName || '').trim().charAt(0).toUpperCase();
  const l = (lastName || '').trim().charAt(0).toUpperCase();
  return `${f}${l}` || 'AC';
}

export function downloadBlob(filename, blob) {
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.setAttribute('download', filename);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  URL.revokeObjectURL(url);
}

/**
 * Exporte un tableau d'objets vers un fichier CSV UTF-8 avec BOM (Excel FR compatible).
 */
export function downloadCsv(filename, headers, rows) {
  const escapeCell = (val) => {
    const str = val === null || val === undefined ? '' : String(val);
    if (/[;"\n\r,]/.test(str)) {
      return `"${str.replace(/"/g, '""')}"`;
    }
    return str;
  };
  const lines = [
    headers.map((h) => escapeCell(h.label)).join(';'),
    ...rows.map((row) => headers.map((h) => escapeCell(row[h.key])).join(';')),
  ];
  const blob = new Blob(['\uFEFF' + lines.join('\r\n')], {
    type: 'text/csv;charset=utf-8;',
  });
  downloadBlob(filename, blob);
}
