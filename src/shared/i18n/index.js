import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import { getStoredItem, setStoredItem } from '../utils/storage.js';
import ar from './locales/ar.json';
import en from './locales/en.json';
import fr from './locales/fr.json';

export const LANGUAGE_STORAGE_KEY = 'atlascrm_lang';
export const SUPPORTED_LANGUAGES = ['fr', 'ar', 'en'];
export const DEFAULT_LANGUAGE = 'fr';

export function resolveInitialLanguage() {
  const saved = getStoredItem(LANGUAGE_STORAGE_KEY, DEFAULT_LANGUAGE);
  return SUPPORTED_LANGUAGES.includes(saved) ? saved : DEFAULT_LANGUAGE;
}

if (!i18n.isInitialized) {
  i18n.use(initReactI18next).init({
    resources: {
      fr: { translation: fr },
      ar: { translation: ar },
      en: { translation: en },
    },
    lng: resolveInitialLanguage(),
    fallbackLng: DEFAULT_LANGUAGE,
    supportedLngs: SUPPORTED_LANGUAGES,
    interpolation: {
      escapeValue: false,
    },
    react: {
      useSuspense: false,
    },
  });

  i18n.on('languageChanged', (lng) => {
    if (SUPPORTED_LANGUAGES.includes(lng)) {
      setStoredItem(LANGUAGE_STORAGE_KEY, lng);
    }
  });
}

export default i18n;
