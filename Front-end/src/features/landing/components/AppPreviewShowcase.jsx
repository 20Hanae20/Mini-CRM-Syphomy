import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { ArrowRight, CalendarClock, CheckCircle2, Columns3, FileText, ShieldCheck } from 'lucide-react';
import { PIPELINE_STAGES } from '../../../shared/theme/tokens.js';

const PREVIEW_TABS = [
  { id: 'kanban', icon: Columns3, labelKey: 'landing.previews.tabs.kanban' },
  { id: 'followups', icon: CalendarClock, labelKey: 'landing.previews.tabs.followups' },
  { id: 'webform', icon: FileText, labelKey: 'landing.previews.tabs.webform' },
];

export function AppPreviewShowcase() {
  const { t } = useTranslation();
  const [activeTab, setActiveTab] = useState('kanban');

  const kanbanColumns = [
    {
      stage: PIPELINE_STAGES[0],
      cards: [
        {
          name: t('landing.previews.kanbanPreview.sample1Name'),
          city: t('landing.previews.kanbanPreview.sample1City'),
          source: t('landing.previews.kanbanPreview.sample1Source'),
          temp: t('landing.previews.kanbanPreview.tempWarm'),
        },
      ],
    },
    {
      stage: PIPELINE_STAGES[1],
      cards: [
        {
          name: t('landing.previews.kanbanPreview.sample2Name'),
          city: t('landing.previews.kanbanPreview.sample2City'),
          source: t('landing.previews.kanbanPreview.sample2Source'),
          temp: t('landing.previews.kanbanPreview.tempHot'),
        },
      ],
    },
    {
      stage: PIPELINE_STAGES[2],
      cards: [
        {
          name: t('landing.previews.kanbanPreview.sample3Name'),
          city: t('landing.previews.kanbanPreview.sample3City'),
          source: t('landing.previews.kanbanPreview.sample3Source'),
          temp: t('landing.previews.kanbanPreview.tempCold'),
        },
      ],
    },
    {
      stage: PIPELINE_STAGES[3],
      cards: [
        {
          name: t('landing.previews.kanbanPreview.sample4Name'),
          city: t('landing.previews.kanbanPreview.sample4City'),
          source: t('landing.previews.kanbanPreview.sample4Source'),
          temp: t('landing.previews.kanbanPreview.tempHot'),
        },
      ],
    },
  ];

  const followups = [
    {
      id: 't1',
      title: t('landing.previews.followupsPreview.task1Title'),
      meta: t('landing.previews.followupsPreview.task1Meta'),
      status: t('landing.previews.followupsPreview.task1Status'),
      done: false,
    },
    {
      id: 't2',
      title: t('landing.previews.followupsPreview.task2Title'),
      meta: t('landing.previews.followupsPreview.task2Meta'),
      status: t('landing.previews.followupsPreview.task2Status'),
      done: false,
    },
    {
      id: 't3',
      title: t('landing.previews.followupsPreview.task3Title'),
      meta: t('landing.previews.followupsPreview.task3Meta'),
      status: t('landing.previews.followupsPreview.task3Status'),
      done: true,
    },
  ];

  return (
    <section
      id="apercus"
      aria-labelledby="landing-previews-title"
      className="scroll-mt-20 py-16 sm:py-20 bg-[var(--bg-canvas)] border-y border-[var(--border-subtle)]"
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="max-w-2xl text-start">
          <p className="text-xs font-semibold uppercase tracking-[0.14em] text-indigo-600 dark:text-indigo-400">
            {t('landing.previews.kicker')}
          </p>
          <h2
            id="landing-previews-title"
            className="mt-2 font-display text-2xl sm:text-3xl font-semibold tracking-tight text-[var(--text-primary)]"
          >
            {t('landing.previews.title')}
          </h2>
          <p className="mt-3 text-base text-[var(--text-secondary)]">
            {t('landing.previews.subtitle')}
          </p>
        </div>

        <div className="mt-8 flex flex-col gap-5">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div
              role="tablist"
              aria-label={t('landing.previews.kicker')}
              className="inline-flex flex-wrap items-center gap-1.5 p-1 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)]"
            >
              {PREVIEW_TABS.map((tab) => {
                const Icon = tab.icon;
                const isSelected = activeTab === tab.id;
                return (
                  <button
                    key={tab.id}
                    type="button"
                    role="tab"
                    id={`preview-tab-${tab.id}`}
                    aria-selected={isSelected}
                    aria-controls={`preview-panel-${tab.id}`}
                    onClick={() => setActiveTab(tab.id)}
                    className={`inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs sm:text-sm font-medium transition-colors cursor-pointer whitespace-nowrap shrink-0 ${
                      isSelected
                        ? 'bg-indigo-600 text-white'
                        : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                    }`}
                  >
                    <Icon className="w-4 h-4 shrink-0" aria-hidden="true" />
                    <span>{t(tab.labelKey)}</span>
                  </button>
                );
              })}
            </div>

            <p className="text-xs text-[var(--text-muted)] text-start">
              {t('landing.previews.disclaimer')}
            </p>
          </div>

          <div
            role="tabpanel"
            id={`preview-panel-${activeTab}`}
            aria-labelledby={`preview-tab-${activeTab}`}
            className="rounded-2xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-5 sm:p-6 shadow-[var(--shadow-2)]"
          >
            {activeTab === 'kanban' ? (
              <div>
                <div className="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[var(--border-subtle)]">
                  <h3 className="text-sm font-semibold text-[var(--text-primary)]">
                    {t('landing.previews.kanbanPreview.headerTitle')}
                  </h3>
                  <span className="text-xs text-[var(--text-secondary)]">
                    {t('landing.previews.kanbanPreview.headerMeta')}
                  </span>
                </div>

                <div className="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                  {kanbanColumns.map(({ stage, cards }) => (
                    <div
                      key={stage.id}
                      className="rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)] p-3.5 space-y-3"
                    >
                      <div className="flex items-center justify-between gap-2">
                        <div className="flex items-center gap-2">
                          <span
                            className="w-2.5 h-2.5 rounded-xs shrink-0"
                            style={{ backgroundColor: stage.color }}
                            aria-hidden="true"
                          />
                          <span className="text-xs font-semibold text-[var(--text-primary)]">
                            {t(`common.stages.${stage.key}`)}
                          </span>
                        </div>
                        <span className="text-[11px] font-medium text-[var(--text-muted)]">
                          0{stage.order}
                        </span>
                      </div>

                      {cards.map((card) => (
                        <div
                          key={card.name}
                          className="rounded-lg border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-3 space-y-1.5 text-start"
                        >
                          <p className="text-sm font-semibold text-[var(--text-primary)]">
                            {card.name}
                          </p>
                          <p className="text-xs text-[var(--text-secondary)]">
                            {card.city} · {card.source}
                          </p>
                          <p className="text-xs font-medium text-indigo-600 dark:text-indigo-400">
                            {card.temp}
                          </p>
                        </div>
                      ))}
                    </div>
                  ))}
                </div>
              </div>
            ) : null}

            {activeTab === 'followups' ? (
              <div>
                <div className="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-[var(--border-subtle)]">
                  <h3 className="text-sm font-semibold text-[var(--text-primary)]">
                    {t('landing.previews.followupsPreview.headerTitle')}
                  </h3>
                  <span className="text-xs text-[var(--text-secondary)]">
                    {t('landing.previews.followupsPreview.headerMeta')}
                  </span>
                </div>

                <ul className="mt-4 divide-y divide-[var(--border-subtle)]">
                  {followups.map((item) => (
                    <li
                      key={item.id}
                      className="py-3.5 flex flex-wrap items-center justify-between gap-3 text-start"
                    >
                      <div className="flex items-start gap-3">
                        <CheckCircle2
                          className={`w-4 h-4 mt-0.5 shrink-0 ${
                            item.done
                              ? 'text-teal-600 dark:text-teal-400'
                              : 'text-indigo-600 dark:text-indigo-400'
                          }`}
                          aria-hidden="true"
                        />
                        <div>
                          <p className="text-sm font-medium text-[var(--text-primary)]">
                            {item.title}
                          </p>
                          <p className="text-xs text-[var(--text-secondary)] mt-0.5">
                            {item.meta}
                          </p>
                        </div>
                      </div>

                      <span className="text-xs font-semibold text-[var(--text-secondary)] whitespace-nowrap">
                        {item.status}
                      </span>
                    </li>
                  ))}
                </ul>
              </div>
            ) : null}

            {activeTab === 'webform' ? (
              <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div className="lg:col-span-7 space-y-3 text-start">
                  <div className="pb-3 border-b border-[var(--border-subtle)]">
                    <h3 className="text-sm font-semibold text-[var(--text-primary)]">
                      {t('landing.previews.webformPreview.headerTitle')}
                    </h3>
                    <p className="text-xs text-[var(--text-secondary)] mt-1">
                      {t('landing.previews.webformPreview.headerMeta')}
                    </p>
                  </div>

                  <ul className="space-y-2.5 text-sm text-[var(--text-secondary)]">
                    <li className="px-3.5 py-2.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]">
                      {t('landing.previews.webformPreview.fieldIdentity')}
                    </li>
                    <li className="px-3.5 py-2.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]">
                      {t('landing.previews.webformPreview.fieldPhone')}
                    </li>
                    <li className="px-3.5 py-2.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]">
                      {t('landing.previews.webformPreview.fieldCity')}
                    </li>
                    <li className="px-3.5 py-2.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]">
                      {t('landing.previews.webformPreview.fieldNeed')}
                    </li>
                  </ul>
                </div>

                <div className="lg:col-span-5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)] p-5 space-y-4 text-start">
                  <div className="flex items-start gap-3">
                    <ShieldCheck
                      className="w-5 h-5 text-teal-700 dark:text-teal-400 shrink-0 mt-0.5"
                      aria-hidden="true"
                    />
                    <p className="text-sm text-[var(--text-primary)] leading-relaxed">
                      {t('landing.previews.webformPreview.consentLabel')}
                    </p>
                  </div>

                  <Link
                    to="/contact"
                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold bg-indigo-600 hover:bg-indigo-500 text-white transition-colors whitespace-nowrap"
                  >
                    <span>{t('landing.previews.webformPreview.ctaText')}</span>
                    <ArrowRight className="w-4 h-4 shrink-0 rtl:rotate-180" aria-hidden="true" />
                  </Link>
                </div>
              </div>
            ) : null}
          </div>
        </div>
      </div>
    </section>
  );
}
