import { useTranslation } from 'react-i18next';
import { getCurrentLanguage, SUPPORTED_LANGUAGES } from './index.js';

export function LanguageSwitcher({ className = '' }) {
  const { t, i18n } = useTranslation();
  const currentLang = getCurrentLanguage();

  const handleLanguageChange = (code) => {
    if (code !== currentLang) {
      i18n.changeLanguage(code);
    }
  };

  return (
    <div
      role="group"
      aria-label={t('common.languages.switcherLabel')}
      className={`inline-flex items-center p-0.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)] shrink-0 ${className}`}
    >
      {SUPPORTED_LANGUAGES.map((code) => {
        const active = currentLang === code;
        return (
          <button
            key={code}
            type="button"
            onClick={() => handleLanguageChange(code)}
            aria-pressed={active}
            className={`px-2 sm:px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-colors cursor-pointer whitespace-nowrap shrink-0 ${
              active
                ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-xs'
                : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
            }`}
          >
            {t(`common.languages.${code}`)}
          </button>
        );
      })}
    </div>
  );
}
