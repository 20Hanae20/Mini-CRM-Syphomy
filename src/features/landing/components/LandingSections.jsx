import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import {
  ArrowRight,
  BellRing,
  Building2,
  CalendarClock,
  ChevronDown,
  Columns3,
  CopyCheck,
  FileSpreadsheet,
  Flame,
  Inbox,
  Layers,
  LogIn,
  ShieldCheck,
  ShoppingBag,
  Users,
} from 'lucide-react';
import { useReducedMotion } from '../../../shared/hooks/useReducedMotion.js';
import { PIPELINE_STAGES } from '../../../shared/theme/tokens.js';

function RevealBlock({ children, className = '', delay = 0 }) {
  const reducedMotion = useReducedMotion();

  return (
    <motion.div
      initial={reducedMotion ? false : { opacity: 0, y: 16 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true, amount: 0.15 }}
      transition={{ duration: reducedMotion ? 0 : 0.35, delay: reducedMotion ? 0 : delay, ease: 'easeOut' }}
      className={className}
    >
      {children}
    </motion.div>
  );
}

const PROBLEM_ITEMS = [
  { key: 'lostLeads', icon: Inbox },
  { key: 'forgottenFollowups', icon: CalendarClock },
  { key: 'duplicates', icon: CopyCheck },
  { key: 'noPipeline', icon: Columns3 },
  { key: 'noTraceability', icon: ShieldCheck },
];

const FEATURE_ITEMS = [
  { key: 'webToLead', icon: Inbox },
  { key: 'kanban', icon: Columns3 },
  { key: 'scoring', icon: Flame },
  { key: 'followups', icon: CalendarClock },
  { key: 'assignment', icon: BellRing },
  { key: 'governance', icon: FileSpreadsheet },
];

const AUDIENCE_ITEMS = [
  { key: 'agencies', icon: Layers },
  { key: 'smbs', icon: Building2 },
  { key: 'minishops', icon: ShoppingBag },
];

const FAQ_KEYS = ['q1', 'q2', 'q3', 'q4', 'q5'];

export function ProblemsSection() {
  const { t } = useTranslation();

  return (
    <section id="problemes" aria-labelledby="landing-problems-title" className="scroll-mt-20 py-16 sm:py-20 bg-[var(--bg-canvas)]">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <RevealBlock className="max-w-2xl text-start">
          <p className="text-xs font-semibold uppercase tracking-[0.14em] text-indigo-600 dark:text-indigo-400">
            {t('landing.problems.kicker')}
          </p>
          <h2
            id="landing-problems-title"
            className="mt-2 font-display text-2xl sm:text-3xl font-semibold tracking-tight text-[var(--text-primary)]"
          >
            {t('landing.problems.title')}
          </h2>
          <p className="mt-3 text-base text-[var(--text-secondary)]">
            {t('landing.problems.subtitle')}
          </p>
        </RevealBlock>

        <div className="mt-10 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          {PROBLEM_ITEMS.map(({ key, icon: Icon }, idx) => (
            <RevealBlock key={key} delay={idx * 0.04}>
              <article className="h-full rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-6 text-start">
                <div className="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                  <Icon className="w-5 h-5" aria-hidden="true" />
                </div>
                <h3 className="mt-4 text-base font-semibold text-[var(--text-primary)]">
                  {t(`landing.problems.items.${key}.title`)}
                </h3>
                <p className="mt-2 text-sm text-[var(--text-secondary)] leading-relaxed">
                  {t(`landing.problems.items.${key}.description`)}
                </p>
              </article>
            </RevealBlock>
          ))}
        </div>
      </div>
    </section>
  );
}

export function FeaturesSection() {
  const { t } = useTranslation();

  return (
    <section
      id="fonctionnalites"
      aria-labelledby="landing-features-title"
      className="scroll-mt-20 py-16 sm:py-20 bg-[var(--bg-surface)] border-t border-[var(--border-subtle)]"
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <RevealBlock className="max-w-2xl text-start">
          <p className="text-xs font-semibold uppercase tracking-[0.14em] text-teal-700 dark:text-teal-400">
            {t('landing.features.kicker')}
          </p>
          <h2
            id="landing-features-title"
            className="mt-2 font-display text-2xl sm:text-3xl font-semibold tracking-tight text-[var(--text-primary)]"
          >
            {t('landing.features.title')}
          </h2>
          <p className="mt-3 text-base text-[var(--text-secondary)]">
            {t('landing.features.subtitle')}
          </p>
        </RevealBlock>

        <div className="mt-10 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          {FEATURE_ITEMS.map(({ key, icon: Icon }, idx) => (
            <RevealBlock key={key} delay={idx * 0.04}>
              <article className="h-full rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)] p-6 text-start">
                <div className="w-10 h-10 rounded-xl bg-teal-500/12 text-teal-700 dark:text-teal-400 flex items-center justify-center">
                  <Icon className="w-5 h-5" aria-hidden="true" />
                </div>
                <h3 className="mt-4 text-base font-semibold text-[var(--text-primary)]">
                  {t(`landing.features.items.${key}.title`)}
                </h3>
                <p className="mt-2 text-sm text-[var(--text-secondary)] leading-relaxed">
                  {t(`landing.features.items.${key}.description`)}
                </p>
              </article>
            </RevealBlock>
          ))}
        </div>
      </div>
    </section>
  );
}

export function PipelineStagesSection() {
  const { t } = useTranslation();

  return (
    <section
      id="etapes"
      aria-labelledby="landing-stages-title"
      className="scroll-mt-20 py-16 sm:py-20 bg-[var(--bg-surface)] border-t border-[var(--border-subtle)]"
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <RevealBlock className="max-w-2xl text-start">
          <p className="text-xs font-semibold uppercase tracking-[0.14em] text-indigo-600 dark:text-indigo-400">
            {t('landing.stages.kicker')}
          </p>
          <h2
            id="landing-stages-title"
            className="mt-2 font-display text-2xl sm:text-3xl font-semibold tracking-tight text-[var(--text-primary)]"
          >
            {t('landing.stages.title')}
          </h2>
          <p className="mt-3 text-base text-[var(--text-secondary)]">
            {t('landing.stages.subtitle')}
          </p>
        </RevealBlock>

        <ol className="mt-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
          {PIPELINE_STAGES.map((stage, idx) => (
            <li key={stage.id} className="h-full">
              <RevealBlock delay={idx * 0.04} className="h-full">
                <article className="h-full rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)] p-6 text-start">
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-xs font-mono font-semibold text-[var(--text-muted)]">
                      0{stage.order}
                    </span>
                    <span
                      className="w-3 h-3 rounded-xs shrink-0"
                      style={{ backgroundColor: stage.color }}
                      aria-hidden="true"
                    />
                  </div>
                  <h3 className="mt-3 text-base font-semibold text-[var(--text-primary)]">
                    {t(`common.stages.${stage.key}`)}
                  </h3>
                  <p className="mt-2 text-sm text-[var(--text-secondary)] leading-relaxed">
                    {t(`landing.stages.items.${stage.key}`)}
                  </p>
                </article>
              </RevealBlock>
            </li>
          ))}
        </ol>

        <p className="mt-6 text-sm text-[var(--text-secondary)] text-start">
          {t('landing.stages.ruleNote')}
        </p>
      </div>
    </section>
  );
}

export function AudienceSection() {
  const { t } = useTranslation();

  return (
    <section
      id="pour-qui"
      aria-labelledby="landing-audience-title"
      className="scroll-mt-20 py-16 sm:py-20 bg-[var(--bg-surface)]"
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <RevealBlock className="max-w-2xl text-start">
          <p className="text-xs font-semibold uppercase tracking-[0.14em] text-teal-700 dark:text-teal-400">
            {t('landing.audience.kicker')}
          </p>
          <h2
            id="landing-audience-title"
            className="mt-2 font-display text-2xl sm:text-3xl font-semibold tracking-tight text-[var(--text-primary)]"
          >
            {t('landing.audience.title')}
          </h2>
          <p className="mt-3 text-base text-[var(--text-secondary)]">
            {t('landing.audience.subtitle')}
          </p>
        </RevealBlock>

        <div className="mt-10 grid grid-cols-1 lg:grid-cols-3 gap-6">
          {AUDIENCE_ITEMS.map(({ key, icon: Icon }, idx) => (
            <RevealBlock key={key} delay={idx * 0.05}>
              <article className="h-full rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-canvas)] p-6 text-start flex flex-col justify-between">
                <div>
                  <div className="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                    <Icon className="w-5 h-5" aria-hidden="true" />
                  </div>
                  <h3 className="mt-4 text-lg font-semibold text-[var(--text-primary)]">
                    {t(`landing.audience.items.${key}.title`)}
                  </h3>
                  <p className="mt-1 text-xs font-medium text-teal-700 dark:text-teal-400">
                    {t(`landing.audience.items.${key}.focus`)}
                  </p>
                  <p className="mt-3 text-sm text-[var(--text-secondary)] leading-relaxed">
                    {t(`landing.audience.items.${key}.description`)}
                  </p>
                </div>
              </article>
            </RevealBlock>
          ))}
        </div>
      </div>
    </section>
  );
}

export function FaqSection() {
  const { t } = useTranslation();
  const [openKey, setOpenKey] = useState('q1');

  return (
    <section
      id="faq"
      aria-labelledby="landing-faq-title"
      className="scroll-mt-20 py-16 sm:py-20 bg-[var(--bg-canvas)] border-t border-[var(--border-subtle)]"
    >
      <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <RevealBlock className="text-start">
          <p className="text-xs font-semibold uppercase tracking-[0.14em] text-indigo-600 dark:text-indigo-400">
            {t('landing.faq.kicker')}
          </p>
          <h2
            id="landing-faq-title"
            className="mt-2 font-display text-2xl sm:text-3xl font-semibold tracking-tight text-[var(--text-primary)]"
          >
            {t('landing.faq.title')}
          </h2>
          <p className="mt-3 text-base text-[var(--text-secondary)]">
            {t('landing.faq.subtitle')}
          </p>
        </RevealBlock>

        <div className="mt-8 space-y-3">
          {FAQ_KEYS.map((key) => {
            const isOpen = openKey === key;
            return (
              <div
                key={key}
                className="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] overflow-hidden"
              >
                <button
                  type="button"
                  aria-expanded={isOpen}
                  aria-controls={`faq-panel-${key}`}
                  onClick={() => setOpenKey(isOpen ? null : key)}
                  className="w-full px-5 py-4 flex items-center justify-between gap-4 text-start cursor-pointer hover:bg-[var(--bg-surface-muted)]/60 transition-colors"
                >
                  <span className="text-sm sm:text-base font-semibold text-[var(--text-primary)]">
                    {t(`landing.faq.items.${key}.question`)}
                  </span>
                  <ChevronDown
                    className={`w-4 h-4 shrink-0 text-[var(--text-secondary)] transition-transform ${
                      isOpen ? 'rotate-180' : ''
                    }`}
                    aria-hidden="true"
                  />
                </button>

                {isOpen ? (
                  <div
                    id={`faq-panel-${key}`}
                    className="px-5 pb-4 pt-1 text-sm text-[var(--text-secondary)] leading-relaxed text-start border-t border-[var(--border-subtle)]"
                  >
                    {t(`landing.faq.items.${key}.answer`)}
                  </div>
                ) : null}
              </div>
            );
          })}
        </div>
      </div>
    </section>
  );
}

export function CtaSection() {
  const { t } = useTranslation();

  return (
    <section
      aria-labelledby="landing-cta-title"
      className="py-16 sm:py-20 bg-[#070d24] text-white"
    >
      <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <RevealBlock className="rounded-2xl border border-white/12 bg-[#0b1331] px-6 py-10 sm:px-10 sm:py-12 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8 text-start">
          <div className="max-w-xl">
            <h2
              id="landing-cta-title"
              className="font-display text-2xl sm:text-3xl font-semibold tracking-tight text-white text-balance"
            >
              {t('landing.cta.title')}
            </h2>
            <p className="mt-3 text-sm sm:text-base text-slate-300 leading-relaxed">
              {t('landing.cta.subtitle')}
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-3 shrink-0">
            <Link
              to="/contact"
              className="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl text-sm font-semibold bg-teal-400 hover:bg-teal-300 text-[#070d24] transition-colors whitespace-nowrap shrink-0"
            >
              <span>{t('landing.cta.primaryCta')}</span>
              <ArrowRight className="w-4 h-4 shrink-0 rtl:rotate-180" aria-hidden="true" />
            </Link>
            <Link
              to="/login"
              className="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl text-sm font-semibold border border-white/25 bg-white/8 hover:bg-white/15 text-white transition-colors whitespace-nowrap shrink-0"
            >
              <LogIn className="w-4 h-4 shrink-0 rtl:rotate-180" aria-hidden="true" />
              <span>{t('landing.cta.secondaryCta')}</span>
            </Link>
          </div>
        </RevealBlock>
      </div>
    </section>
  );
}

const TEAM_MEMBER_KEYS = ['hanae', 'nouhail', 'kawtar'];

export function TeamSection() {
  const { t } = useTranslation();

  return (
    <section
      id="equipe"
      aria-labelledby="landing-team-title"
      className="scroll-mt-20 py-16 sm:py-20 bg-[var(--bg-canvas)] border-t border-[var(--border-subtle)]"
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <RevealBlock className="flex flex-col md:flex-row md:items-end md:justify-between gap-4 text-start">
          <div className="max-w-2xl">
            <p className="text-xs font-semibold uppercase tracking-[0.14em] text-indigo-600 dark:text-indigo-400">
              {t('landing.team.kicker')}
            </p>
            <h2
              id="landing-team-title"
              className="mt-2 font-display text-2xl sm:text-3xl font-semibold tracking-tight text-[var(--text-primary)]"
            >
              {t('landing.team.title')}
            </h2>
            <p className="mt-3 text-base text-[var(--text-secondary)]">
              {t('landing.team.subtitle')}
            </p>
          </div>

          <p className="text-sm font-medium text-teal-700 dark:text-teal-400 shrink-0">
            {t('landing.team.academicMention')}
          </p>
        </RevealBlock>

        <RevealBlock className="mt-10">
          <article
            aria-label={t('landing.team.supervisor.role')}
            className="rounded-2xl border border-indigo-500/35 bg-[var(--bg-surface)] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5 text-start"
          >
            <div className="flex items-center gap-4">
              <div
                aria-hidden="true"
                className="w-14 h-14 rounded-2xl bg-[#070d24] text-teal-300 border border-indigo-500/40 flex items-center justify-center font-display font-bold text-lg shrink-0"
              >
                {t('landing.team.supervisor.initials')}
              </div>
              <div>
                <p className="text-xs font-semibold uppercase tracking-[0.12em] text-indigo-600 dark:text-indigo-400">
                  {t('landing.team.supervisor.role')}
                </p>
                <h3 className="mt-1 font-display text-lg sm:text-xl font-semibold text-[var(--text-primary)]">
                  {t('landing.team.supervisor.name')}
                </h3>
              </div>
            </div>

            <p className="text-xs sm:text-sm font-medium text-[var(--text-secondary)]">
              {t('landing.team.supervisor.affiliation')}
            </p>
          </article>
        </RevealBlock>

        <div className="mt-6 grid grid-cols-1 md:grid-cols-3 gap-5">
          {TEAM_MEMBER_KEYS.map((key, idx) => (
            <RevealBlock key={key} delay={idx * 0.04}>
              <article className="h-full rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-6 flex items-center gap-4 text-start">
                <div
                  aria-hidden="true"
                  className="w-12 h-12 rounded-xl bg-indigo-600/12 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20 flex items-center justify-center font-display font-bold text-base shrink-0"
                >
                  {t(`landing.team.members.${key}.initials`)}
                </div>
                <div className="min-w-0">
                  <h3 className="text-base font-semibold text-[var(--text-primary)]">
                    {t(`landing.team.members.${key}.name`)}
                  </h3>
                  <p className="mt-0.5 text-xs text-[var(--text-secondary)]">
                    {t(`landing.team.members.${key}.tag`)}
                  </p>
                </div>
              </article>
            </RevealBlock>
          ))}
        </div>
      </div>
    </section>
  );
}

export function LandingFooter() {
  const { t } = useTranslation();

  return (
    <footer className="border-t border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-secondary)]">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div className="grid grid-cols-1 md:grid-cols-12 gap-8 text-start">
          <div className="md:col-span-8 space-y-3">
            <div className="flex items-center gap-2.5">
              <span className="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-display font-bold text-sm">
                Y
              </span>
              <span className="font-display font-semibold text-base text-[var(--text-primary)]">
                {t('landing.footer.brand')}
              </span>
            </div>
            <p className="text-sm leading-relaxed max-w-xl">
              {t('landing.footer.summary')}
            </p>
            <p className="text-xs text-[var(--text-muted)]">
              {t('landing.footer.timezoneNote')}
            </p>
          </div>

          <div className="md:col-span-4 space-y-2">
            <h2 className="text-sm font-semibold text-[var(--text-primary)] flex items-center gap-2">
              <Users className="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" aria-hidden="true" />
              <span>{t('landing.footer.linksTitle')}</span>
            </h2>
            <ul className="space-y-1.5 text-sm">
              <li>
                <Link to="/accueil" className="hover:text-[var(--text-primary)] transition-colors">
                  {t('landing.footer.links.home')}
                </Link>
              </li>
              <li>
                <Link to="/contact" className="hover:text-[var(--text-primary)] transition-colors">
                  {t('landing.footer.links.contact')}
                </Link>
              </li>
              <li>
                <Link to="/login" className="hover:text-[var(--text-primary)] transition-colors">
                  {t('landing.footer.links.login')}
                </Link>
              </li>
            </ul>
          </div>
        </div>

        <div className="mt-10 pt-6 border-t border-[var(--border-subtle)] text-xs text-[var(--text-muted)] text-start">
          {t('landing.footer.copyright')}
        </div>
      </div>
    </footer>
  );
}
