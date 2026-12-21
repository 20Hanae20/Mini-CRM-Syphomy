import i18n, { getCurrentLanguage } from '../i18n/index.js';

export const MOROCCO_TIMEZONE = 'Africa/Casablanca';

const INTL_LOCALE_MAP = {
  fr: 'fr-MA',
  ar: 'ar-MA',
  en: 'en-GB',
};

export function getActiveIntlLocale(langOverride) {
  const lang = langOverride || getCurrentLanguage() || i18n.language || 'fr';
  return INTL_LOCALE_MAP[lang] || 'fr-MA';
}

/**
 * Formate un montant en Dirham marocain (MAD) selon la langue active.
 * @param {number|string|null|undefined} amount
 * @returns {string}
 */
export function formatMAD(amount, langOverride) {
  const num = Number(amount);
  if (!Number.isFinite(num)) return '0 MAD';
  return `${new Intl.NumberFormat(getActiveIntlLocale(langOverride), {
    maximumFractionDigits: 0,
  }).format(Math.round(num))} MAD`;
}

/**
 * Formate un nombre entier ou décimal selon la langue active.
 */
export function formatNumber(value, decimals = 0, langOverride) {
  const num = Number(value);
  if (!Number.isFinite(num)) return '0';
  return new Intl.NumberFormat(getActiveIntlLocale(langOverride), {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  }).format(num);
}

/**
 * Formate un pourcentage proprement selon la langue active.
 */
export function formatPercent(value, decimals = 1, langOverride) {
  const num = Number(value);
  const lang = langOverride || getCurrentLanguage();
  if (!Number.isFinite(num)) return lang === 'en' ? '0%' : '0 %';
  const formatted = new Intl.NumberFormat(getActiveIntlLocale(lang), {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  }).format(num);
  return lang === 'en' ? `${formatted}%` : `${formatted} %`;
}

/**
 * Formate une date ISO UTC à l'heure du Maroc (Africa/Casablanca) selon la langue active.
 */
export function formatDateCasablanca(isoString, options = {}, langOverride) {
  if (!isoString) return '—';
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return '—';
  return new Intl.DateTimeFormat(getActiveIntlLocale(langOverride), {
    timeZone: MOROCCO_TIMEZONE,
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    ...options,
  }).format(date);
}

/**
 * Formate une date et heure à l'heure du Maroc (Africa/Casablanca) selon la langue active.
 */
export function formatDateTimeCasablanca(isoString, langOverride) {
  if (!isoString) return '—';
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return '—';
  return new Intl.DateTimeFormat(getActiveIntlLocale(langOverride), {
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
 * Nom d'affichage d'un lead : l'entreprise si renseignée, sinon le contact.
 * `company` est nullable dans l'API.
 */
export function getLeadDisplayName(lead) {
  const company = String(lead?.company ?? '').trim();
  if (company) return company;
  const contact = `${lead?.firstName ?? ''} ${lead?.lastName ?? ''}`.trim();
  return contact || 'Lead sans nom';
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
