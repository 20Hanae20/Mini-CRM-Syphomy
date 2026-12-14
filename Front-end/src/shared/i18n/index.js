import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import { getStoredItem, setStoredItem } from '../utils/storage.js';
import ar from './locales/ar.json';
import en from './locales/en.json';
import fr from './locales/fr.json';

export const LANGUAGE_STORAGE_KEY = 'atlascrm_lang';
export const SUPPORTED_LANGUAGES = ['fr', 'ar', 'en'];
export const DEFAULT_LANGUAGE = 'fr';

export function normalizeLanguage(lng) {
  return SUPPORTED_LANGUAGES.includes(lng) ? lng : DEFAULT_LANGUAGE;
}

export function resolveInitialLanguage() {
  const saved = getStoredItem(LANGUAGE_STORAGE_KEY, DEFAULT_LANGUAGE);
  return normalizeLanguage(saved);
}

export function getCurrentLanguage() {
  return normalizeLanguage(i18n.resolvedLanguage || i18n.language);
}

export function isRtlLanguage(lng) {
  return normalizeLanguage(lng) === 'ar';
}

export function applyDocumentLanguage(lng) {
  if (typeof document === 'undefined') return;
  const resolved = normalizeLanguage(lng);
  document.documentElement.setAttribute('dir', resolved === 'ar' ? 'rtl' : 'ltr');
  document.documentElement.setAttribute('lang', resolved);
}

if (!i18n.isInitialized) {
  const initialLanguage = resolveInitialLanguage();

  i18n.use(initReactI18next).init({
    resources: {
      fr: { translation: fr },
      ar: { translation: ar },
      en: { translation: en },
    },
    lng: initialLanguage,
    fallbackLng: DEFAULT_LANGUAGE,
    supportedLngs: SUPPORTED_LANGUAGES,
    interpolation: {
      escapeValue: false,
    },
    react: {
      useSuspense: false,
    },
  });

  applyDocumentLanguage(initialLanguage);

  i18n.on('languageChanged', (lng) => {
    const resolved = normalizeLanguage(lng);
    setStoredItem(LANGUAGE_STORAGE_KEY, resolved);
    applyDocumentLanguage(resolved);
  });
}

export default i18n;
