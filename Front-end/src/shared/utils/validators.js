const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const PHONE_MA_REGEX = /^(?:\+212|0)(?:5|6|7)\d{8}$/;

export function isValidEmail(email) {
  if (!email || typeof email !== 'string') return false;
  return EMAIL_REGEX.test(email.trim());
}

/**
 * Mot de passe requis : minimum 8 caractères, au moins 1 majuscule et 1 chiffre.
 */
export function validatePassword(password) {
  if (!password || typeof password !== 'string') {
    return { valid: false, message: 'Le mot de passe est requis.' };
  }
  if (password.length < 8) {
    return { valid: false, message: 'Au moins 8 caractères requis.' };
  }
  if (!/[A-Z]/.test(password)) {
    return { valid: false, message: 'Au moins une lettre majuscule requise.' };
  }
  if (!/\d/.test(password)) {
    return { valid: false, message: 'Au moins un chiffre requis.' };
  }
  return { valid: true, message: '' };
}

/**
 * Valide un numéro marocain (+212 6/7/5 XX XX XX XX ou 06/07/05...).
 */
export function isValidPhoneMA(phone) {
  if (!phone || typeof phone !== 'string') return false;
  const normalized = phone.replace(/[\s.-]/g, '');
  return PHONE_MA_REGEX.test(normalized);
}

/**
 * Normalise un téléphone marocain vers le format E.164 (+212XXXXXXXXX).
 */
export function normalizePhoneMA(phone) {
  if (!phone) return '';
  const cleaned = String(phone).replace(/[\s.-]/g, '');
  if (cleaned.startsWith('+212')) return cleaned;
  if (cleaned.startsWith('212')) return `+${cleaned}`;
  if (cleaned.startsWith('0') && cleaned.length === 10) return `+212${cleaned.slice(1)}`;
  return cleaned;
}

/**
 * Vérifie qu'un lead interne dispose d'au moins un email OU un téléphone valide.
 */
export function validateLeadContact({ email, phone }) {
  const hasEmail = Boolean(email && email.trim());
  const hasPhone = Boolean(phone && phone.trim());
  if (!hasEmail && !hasPhone) {
    return { valid: false, message: 'Renseignez au moins un email ou un téléphone.' };
  }
  if (hasEmail && !isValidEmail(email)) {
    return { valid: false, message: "Format d'adresse email invalide." };
  }
  if (hasPhone && !isValidPhoneMA(phone)) {
    return { valid: false, message: 'Numéro marocain invalide (ex. +212 6 12 34 56 78).' };
  }
  return { valid: true, message: '' };
}
