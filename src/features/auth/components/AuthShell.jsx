import { lazy } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { ArrowRight, Moon, Sun } from 'lucide-react';
import { useTheme } from '../../../app/providers/ThemeProvider.jsx';
import { LanguageSwitcher } from '../../../shared/i18n/LanguageSwitcher.jsx';
import { ThreeCanvasShell } from '../../../shared/three/ThreeCanvasShell.jsx';
import { PIPELINE_STAGES } from '../../../shared/theme/tokens.js';
import { LoginFunnelFallback } from './LoginFunnelFallback.jsx';

const LazyLoginFunnel3D = lazy(() => import('./LoginFunnel3D.jsx'));

export function AuthShell({ title, subtitle, children }) {
  const { isDark, toggleTheme } = useTheme();
  const { t } = useTranslation();

  return (
    <div className="min-h-screen w-full grid grid-cols-1 lg:grid-cols-12 bg-[var(--bg-canvas)]">
      {/* Panneau de présentation : Bleu nuit profond + Titre + Entonnoir 3D 6 étapes */}
      <section className="hidden lg:flex lg:col-span-7 flex-col justify-between bg-[#070d24] text-white px-10 xl:px-14 py-8 relative overflow-hidden">
        <header className="relative z-10 flex items-center gap-3">
          <div className="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-display font-bold text-base shadow-md">
            Y
          </div>
          <span className="font-display font-semibold text-lg tracking-tight text-white">
            {t('common.brand')}
          </span>
        </header>

        <div className="relative z-10 my-auto py-6">
          <div className="max-w-lg">
            <h1 className="text-4xl xl:text-[42px] font-semibold leading-[1.12] tracking-tight text-balance">
              <span className="block text-white">{t('auth.shell.heroLine1')}</span>
              <span className="block text-teal-400">{t('auth.shell.heroLine2')}</span>
            </h1>
            <p className="mt-3 text-sm sm:text-base text-slate-300 max-w-md leading-relaxed">
              {t('auth.shell.heroSubtitle')}
            </p>
          </div>

          <div className="mt-8 grid grid-cols-12 items-center gap-2">
            <div className="col-span-7 h-[360px] xl:h-[400px] relative">
              <ThreeCanvasShell fallback={<LoginFunnelFallback />} className="w-full h-full">
                <LazyLoginFunnel3D />
              </ThreeCanvasShell>
            </div>
            <div className="col-span-5 flex flex-col justify-between h-[310px] py-2">
              {PIPELINE_STAGES.map((stage) => (
                <div key={stage.id} className="flex items-center gap-3">
                  <span
                    className="flex-1 border-b border-dashed border-slate-600/80"
                    aria-hidden="true"
                  />
                  <span className="text-xs font-medium text-slate-200 whitespace-nowrap shrink-0">
                    {t(`common.stages.${stage.key}`)}
                  </span>
                </div>
              ))}
            </div>
          </div>
        </div>

        <footer className="relative z-10 text-xs text-slate-400">
          {t('auth.shell.footerLeft')}
        </footer>
      </section>

      {/* Panneau formulaire : Carte claire/sombre */}
      <section className="lg:col-span-5 relative overflow-hidden flex flex-col justify-between px-6 sm:px-10 py-6 sm:py-8 bg-[var(--bg-canvas)]">
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -top-24 -end-24 w-96 h-96 rounded-full bg-indigo-500/8 dark:bg-indigo-500/14 blur-3xl"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -bottom-24 -start-24 w-80 h-80 rounded-full bg-teal-500/8 dark:bg-teal-500/12 blur-3xl"
        />

        <header className="relative z-10 flex items-center justify-between lg:justify-end gap-2 sm:gap-3">
          <div className="flex lg:hidden items-center gap-2.5 shrink-0">
            <div className="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-display font-bold text-sm shadow-sm">
              Y
            </div>
            <span className="font-display font-semibold text-base text-[var(--text-primary)]">
              {t('common.brand')}
            </span>
          </div>

          <div className="flex items-center gap-2 flex-wrap justify-end">
            <LanguageSwitcher />
            <Link
              to="/contact"
              className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-medium text-[var(--text-primary)] bg-[var(--bg-surface)] border border-[var(--border-subtle)] hover:border-indigo-500/40 shadow-[var(--shadow-1)] transition-all duration-150 whitespace-nowrap shrink-0"
            >
              <span>{t('auth.shell.publicFormLink')}</span>
              <ArrowRight
                className="w-3.5 h-3.5 shrink-0 text-indigo-600 dark:text-indigo-400 rtl:rotate-180"
                aria-hidden="true"
              />
            </Link>
            <button
              type="button"
              onClick={toggleTheme}
              aria-label={isDark ? t('common.theme.enableLight') : t('common.theme.enableDark')}
              className="w-9 h-9 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)] flex items-center justify-center hover:border-[var(--border-strong)] shadow-[var(--shadow-1)] transition-colors cursor-pointer shrink-0"
            >
              {isDark ? <Sun className="w-4 h-4" /> : <Moon className="w-4 h-4" />}
            </button>
          </div>
        </header>

        <main className="relative z-10 my-auto py-8 w-full max-w-md mx-auto">
          <div className="rounded-2xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] ring-1 ring-inset ring-white/50 dark:ring-white/5 shadow-[var(--shadow-3)] p-7 sm:p-8">
            <div className="mb-6">
              <h2 className="text-xl font-semibold tracking-tight text-[var(--text-primary)]">
                {title}
              </h2>
              {subtitle ? (
                <p className="mt-1 text-sm text-[var(--text-secondary)]">{subtitle}</p>
              ) : null}
            </div>
            {children}
          </div>
        </main>

        <footer className="relative z-10 text-center lg:text-end text-xs text-[var(--text-muted)]">
          {t('auth.shell.footerRight')}
        </footer>
      </section>
    </div>
  );
}
