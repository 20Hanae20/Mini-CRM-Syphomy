import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { ArrowRight, Menu, Moon, Sun, X } from 'lucide-react';
import { useTheme } from '../../../app/providers/ThemeProvider.jsx';
import { LanguageSwitcher } from '../../../shared/i18n/LanguageSwitcher.jsx';

const ANCHOR_ITEMS = [
  { href: '#problemes', key: 'landing.nav.problems' },
  { href: '#fonctionnalites', key: 'landing.nav.features' },
  { href: '#etapes', key: 'landing.nav.stages' },
  { href: '#equipe', key: 'landing.nav.team' },
  { href: '#faq', key: 'landing.nav.faq' },
];

export function LandingNavbar() {
  const { t } = useTranslation();
  const { isDark, toggleTheme } = useTheme();
  const [mobileOpen, setMobileOpen] = useState(false);

  return (
    <header className="sticky top-0 z-40 border-b border-[var(--border-subtle)] bg-[var(--bg-surface)]/92 backdrop-blur-md">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2 sm:gap-4">
        <Link
          to="/accueil"
          className="inline-flex items-center gap-2 sm:gap-2.5 shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 rounded-xl"
        >
          <span className="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-display font-bold text-sm sm:text-base shadow-xs">
            Y
          </span>
          <span className="font-display font-semibold text-base sm:text-lg tracking-tight text-[var(--text-primary)] whitespace-nowrap">
            {t('common.brand')}
          </span>
        </Link>

        <nav
          aria-label={t('landing.nav.ariaLabel')}
          className="hidden lg:flex items-center gap-6"
        >
          {ANCHOR_ITEMS.map((item) => (
            <a
              key={item.href}
              href={item.href}
              className="text-sm font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition-colors whitespace-nowrap shrink-0"
            >
              {t(item.key)}
            </a>
          ))}
        </nav>

        <div className="flex items-center gap-1.5 sm:gap-2 shrink-0">
          <div className="hidden sm:block">
            <LanguageSwitcher />
          </div>

          <button
            type="button"
            onClick={toggleTheme}
            aria-label={isDark ? t('common.theme.enableLight') : t('common.theme.enableDark')}
            className="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-[var(--bg-surface-muted)] border border-[var(--border-subtle)] text-[var(--text-primary)] flex items-center justify-center hover:border-[var(--border-strong)] transition-colors cursor-pointer shrink-0"
          >
            {isDark ? <Sun className="w-4 h-4" /> : <Moon className="w-4 h-4" />}
          </button>

          <Link
            to="/login"
            className="hidden md:inline-flex items-center px-3 py-2 rounded-xl text-xs sm:text-sm font-medium text-[var(--text-primary)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-indigo-500/40 transition-colors whitespace-nowrap shrink-0"
          >
            {t('landing.nav.teamLogin')}
          </Link>

          <Link
            to="/contact"
            className="inline-flex items-center gap-1 sm:gap-1.5 px-2.5 sm:px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-indigo-600 hover:bg-indigo-500 text-white transition-colors whitespace-nowrap shrink-0"
          >
            <span>{t('landing.nav.contactCta')}</span>
            <ArrowRight className="w-3.5 h-3.5 shrink-0 rtl:rotate-180" aria-hidden="true" />
          </Link>

          <button
            type="button"
            onClick={() => setMobileOpen((prev) => !prev)}
            aria-expanded={mobileOpen}
            aria-label={mobileOpen ? t('landing.nav.closeMenu') : t('landing.nav.openMenu')}
            className="lg:hidden w-8 h-8 sm:w-9 sm:h-9 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-primary)] flex items-center justify-center hover:border-[var(--border-strong)] cursor-pointer shrink-0"
          >
            {mobileOpen ? <X className="w-4 h-4" /> : <Menu className="w-4 h-4" />}
          </button>
        </div>
      </div>

      {mobileOpen ? (
        <div className="lg:hidden border-t border-[var(--border-subtle)] bg-[var(--bg-surface)] px-4 py-4 space-y-4">
          <div className="flex items-center justify-between gap-2 sm:hidden">
            <LanguageSwitcher />
          </div>
          <nav aria-label={t('landing.nav.ariaLabel')} className="grid grid-cols-2 gap-2">
            {ANCHOR_ITEMS.map((item) => (
              <a
                key={item.href}
                href={item.href}
                onClick={() => setMobileOpen(false)}
                className="px-3 py-2 rounded-lg text-sm font-medium text-[var(--text-primary)] bg-[var(--bg-surface-muted)] hover:bg-indigo-500/10 text-start"
              >
                {t(item.key)}
              </a>
            ))}
          </nav>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-2 border-t border-[var(--border-subtle)]">
            <Link
              to="/login"
              onClick={() => setMobileOpen(false)}
              className="px-3.5 py-2.5 rounded-xl text-sm font-medium text-center text-[var(--text-primary)] border border-[var(--border-subtle)] bg-[var(--bg-surface)]"
            >
              {t('landing.nav.teamLogin')}
            </Link>
            <Link
              to="/contact"
              onClick={() => setMobileOpen(false)}
              className="px-3.5 py-2.5 rounded-xl text-sm font-semibold text-center bg-indigo-600 text-white"
            >
              {t('landing.nav.contactCta')}
            </Link>
          </div>
        </div>
      ) : null}
    </header>
  );
}
