import { useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router-dom';
import { ArrowRight, Loader2, Search } from 'lucide-react';
import { useAuth } from '../../features/auth/index.js';
import { leadsService } from '../../features/leads/index.js';
import { useDebounce } from '../../shared/hooks/useDebounce.js';
import { ROLES } from '../../shared/theme/tokens.js';
import { Modal } from '../../shared/ui/index.js';
import { formatMAD } from '../../shared/utils/formatters.js';
import { getStageMeta } from '../../shared/utils/pipelineRules.js';

const QUICK_ROUTES = [
  { key: 'dashboard', path: '/', adminOnly: false },
  { key: 'leads', path: '/leads', adminOnly: false },
  { key: 'pipeline', path: '/pipeline', adminOnly: false },
  { key: 'tasks', path: '/tasks', adminOnly: false },
  { key: 'users', path: '/admin/users', adminOnly: true },
  { key: 'assignment', path: '/admin/assignment', adminOnly: true },
  { key: 'import', path: '/admin/import', adminOnly: true },
  { key: 'audit', path: '/admin/audit', adminOnly: true },
  { key: 'settings', path: '/admin/settings', adminOnly: true },
  { key: 'mlModel', path: '/v2/ml-model', adminOnly: true },
];

export function CommandPalette({ open, onClose }) {
  const { t } = useTranslation();
  const [query, setQuery] = useState('');
  const debouncedQuery = useDebounce(query, 200);
  const [matchedLeads, setMatchedLeads] = useState([]);
  const [loadingLeads, setLoadingLeads] = useState(false);
  const [leadsError, setLeadsError] = useState(null);
  const { user } = useAuth();
  const navigate = useNavigate();

  const isAdmin = user?.role === ROLES.ADMIN;

  useEffect(() => {
    if (!open) return undefined;
    let active = true;
    setLoadingLeads(true);
    setLeadsError(null);

    leadsService
      .list({ search: debouncedQuery.trim(), limit: 6 })
      .then((res) => {
        if (!active) return;
        setMatchedLeads(Array.isArray(res?.items) ? res.items.slice(0, 6) : []);
      })
      .catch((err) => {
        if (!active) return;
        setMatchedLeads([]);
        setLeadsError({
          rawMessage: err?.message || '',
          fallbackKey: 'layout.commandPalette.searchError',
        });
      })
      .finally(() => {
        if (active) setLoadingLeads(false);
      });

    return () => {
      active = false;
    };
  }, [open, debouncedQuery]);

  const translatedRoutes = useMemo(
    () =>
      QUICK_ROUTES.map((r) => ({
        ...r,
        label: t(`layout.commandPalette.routes.${r.key}`),
      })),
    [t],
  );

  const matchedRoutes = useMemo(() => {
    const q = query.trim().toLowerCase();
    return translatedRoutes.filter(
      (r) => (!r.adminOnly || isAdmin) && (!q || r.label.toLowerCase().includes(q)),
    );
  }, [query, isAdmin, translatedRoutes]);

  const handleGo = (path) => {
    setQuery('');
    onClose();
    navigate(path);
  };

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={t('layout.commandPalette.title')}
      description={t('layout.commandPalette.description')}
      maxWidth="max-w-xl"
    >
      <div className="space-y-4">
        <div className="relative">
          <Search
            className="w-4 h-4 text-[var(--text-muted)] absolute start-3.5 top-1/2 -translate-y-1/2"
            aria-hidden="true"
          />
          <input
            type="search"
            autoFocus
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder={t('layout.commandPalette.inputPlaceholder')}
            aria-label={t('layout.commandPalette.inputAria')}
            className="w-full h-11 ps-10 pe-4 rounded-xl bg-[var(--bg-surface)] text-sm text-[var(--text-primary)] border border-[var(--border-subtle)] focus:border-indigo-500"
          />
        </div>

        <div className="max-h-72 overflow-y-auto space-y-4">
          {loadingLeads ? (
            <div className="flex items-center justify-center gap-2 py-4 text-xs text-[var(--text-muted)]">
              <Loader2 className="w-4 h-4 animate-spin" aria-hidden="true" />
              <span>{t('layout.commandPalette.searching')}</span>
            </div>
          ) : leadsError ? (
            <div
              role="alert"
              className="p-3 rounded-xl bg-rose-500/10 border border-rose-500/25 text-xs text-rose-600 dark:text-rose-400"
            >
              {leadsError.rawMessage || t(leadsError.fallbackKey)}
            </div>
          ) : matchedLeads.length > 0 ? (
            <div>
              <p className="text-xs font-semibold text-[var(--text-muted)] mb-1.5">
                {t('layout.commandPalette.leadsHeading', { count: matchedLeads.length })}
              </p>
              <div className="divide-y divide-[var(--border-subtle)] rounded-xl border border-[var(--border-subtle)] overflow-hidden">
                {matchedLeads.map((lead) => {
                  const stage = getStageMeta(lead.stageId);
                  return (
                    <button
                      key={lead.id}
                      type="button"
                      onClick={() => handleGo(`/leads/${lead.id}`)}
                      className="w-full px-3.5 py-2.5 flex items-center justify-between gap-3 text-start bg-[var(--bg-surface)] hover:bg-[var(--bg-surface-muted)] transition-colors cursor-pointer"
                    >
                      <div className="min-w-0">
                        <p className="text-sm font-medium text-[var(--text-primary)] truncate">
                          {lead.firstName} {lead.lastName} · {lead.company}
                        </p>
                        <p className="text-xs text-[var(--text-muted)] truncate">
                          {lead.city} · {t(`common.stages.${stage.key}`)}
                        </p>
                      </div>
                      <span className="text-xs font-mono font-medium tabular-nums text-[var(--text-primary)] shrink-0">
                        {formatMAD(lead.estimatedAmount)}
                      </span>
                    </button>
                  );
                })}
              </div>
            </div>
          ) : null}

          {matchedRoutes.length > 0 ? (
            <div>
              <p className="text-xs font-semibold text-[var(--text-muted)] mb-1.5">
                {t('layout.commandPalette.quickNavHeading')}
              </p>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                {matchedRoutes.map((route) => (
                  <button
                    key={route.path}
                    type="button"
                    onClick={() => handleGo(route.path)}
                    className="flex items-center justify-between px-3 py-2 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:bg-[var(--bg-surface-muted)] text-xs font-medium text-[var(--text-primary)] transition-colors cursor-pointer"
                  >
                    <span>{route.label}</span>
                    <ArrowRight
                      className="w-3.5 h-3.5 text-[var(--text-muted)] rtl:rotate-180"
                      aria-hidden="true"
                    />
                  </button>
                ))}
              </div>
            </div>
          ) : null}

          {!loadingLeads && !leadsError && matchedLeads.length === 0 && matchedRoutes.length === 0 ? (
            <p className="text-sm text-center text-[var(--text-muted)] py-6">
              {t('layout.commandPalette.emptyResult', { query })}
            </p>
          ) : null}
        </div>
      </div>
    </Modal>
  );
}
