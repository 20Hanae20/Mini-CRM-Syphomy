import { lazy } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { ArrowRight, LogIn } from 'lucide-react';
import { ThreeCanvasShell } from '../../../shared/three/ThreeCanvasShell.jsx';
import { PIPELINE_STAGES } from '../../../shared/theme/tokens.js';
import { LoginFunnelFallback } from '../../auth/components/LoginFunnelFallback.jsx';

const LazyLoginFunnel3D = lazy(() => import('../../auth/components/LoginFunnel3D.jsx'));

export function LandingHero() {
  const { t } = useTranslation();

  return (
    <section
      aria-labelledby="landing-hero-title"
      className="relative overflow-hidden bg-[#070d24] text-white"
    >
      <div
        aria-hidden="true"
        className="pointer-events-none absolute -top-32 -end-24 w-[420px] h-[420px] rounded-full bg-indigo-600/20 blur-3xl"
      />
      <div
        aria-hidden="true"
        className="pointer-events-none absolute -bottom-32 -start-20 w-[360px] h-[360px] rounded-full bg-teal-400/15 blur-3xl"
      />

      <div className="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-16 lg:py-20 grid grid-cols-1 lg:grid-cols-12 items-center gap-10 lg:gap-8">
        <div className="lg:col-span-6 text-start">
          <p className="text-xs font-semibold uppercase tracking-[0.14em] text-teal-300">
            {t('landing.hero.eyebrow')}
          </p>

          <h1
            id="landing-hero-title"
            className="mt-4 font-display font-semibold tracking-tight text-balance leading-[1.08] text-[clamp(2.25rem,4vw,3.75rem)]"
          >
            <span className="block text-white">{t('landing.hero.titleLine1')}</span>
            <span className="block text-teal-300">{t('landing.hero.titleLine2')}</span>
          </h1>

          <p className="mt-5 text-base sm:text-lg text-slate-300 leading-relaxed max-w-xl">
            {t('landing.hero.subtitle')}
          </p>

          <div className="mt-8 flex flex-wrap items-center gap-3">
            <Link
              to="/contact"
              className="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl text-sm sm:text-base font-semibold bg-teal-400 hover:bg-teal-300 text-[#070d24] transition-colors shadow-sm whitespace-nowrap shrink-0"
            >
              <span>{t('landing.hero.primaryCta')}</span>
              <ArrowRight className="w-4 h-4 shrink-0 rtl:rotate-180" aria-hidden="true" />
            </Link>

            <Link
              to="/login"
              className="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl text-sm sm:text-base font-semibold border border-white/25 bg-white/8 hover:bg-white/15 text-white transition-colors whitespace-nowrap shrink-0"
            >
              <LogIn className="w-4 h-4 shrink-0 rtl:rotate-180" aria-hidden="true" />
              <span>{t('landing.hero.secondaryCta')}</span>
            </Link>
          </div>
        </div>

        <div className="lg:col-span-6">
          <div className="rounded-2xl border border-white/12 bg-[#0b1331]/90 p-5 sm:p-6">
            <div className="flex items-center justify-between gap-2 pb-3 border-b border-white/10">
              <span className="text-xs font-semibold uppercase tracking-[0.12em] text-slate-300">
                {t('landing.hero.funnelCaption')}
              </span>
              <span className="text-xs text-teal-300 font-medium whitespace-nowrap">
                {t('common.brand')}
              </span>
            </div>

            <div className="mt-4 grid grid-cols-1 sm:grid-cols-12 items-center gap-4">
              <div className="sm:col-span-7 h-[270px] sm:h-[340px] relative">
                <ThreeCanvasShell fallback={<LoginFunnelFallback />} className="w-full h-full">
                  <LazyLoginFunnel3D />
                </ThreeCanvasShell>
              </div>

              <ol className="sm:col-span-5 grid grid-cols-2 sm:grid-cols-1 gap-2.5 sm:gap-3">
                {PIPELINE_STAGES.map((stage) => (
                  <li key={stage.id} className="flex items-center gap-2.5">
                    <span
                      className="w-2.5 h-2.5 rounded-xs shrink-0"
                      style={{ backgroundColor: stage.color }}
                      aria-hidden="true"
                    />
                    <span className="text-xs font-medium text-slate-200 whitespace-nowrap">
                      0{stage.order}. {t(`common.stages.${stage.key}`)}
                    </span>
                  </li>
                ))}
              </ol>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
