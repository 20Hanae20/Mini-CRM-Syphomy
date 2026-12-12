import { useEffect, useMemo, useState } from 'react';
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
  { label: 'Tableau de bord', path: '/', adminOnly: false },
  { label: 'Liste des leads', path: '/leads', adminOnly: false },
  { label: 'Pipeline Kanban', path: '/pipeline', adminOnly: false },
  { label: 'Relances & tâches', path: '/tasks', adminOnly: false },
  { label: 'Utilisateurs', path: '/admin/users', adminOnly: true },
  { label: 'Règles d’assignation', path: '/admin/assignment', adminOnly: true },
  { label: 'Import CSV', path: '/admin/import', adminOnly: true },
  { label: 'Journal d’audit', path: '/admin/audit', adminOnly: true },
  { label: 'Paramètres scoring & CNDP', path: '/admin/settings', adminOnly: true },
];

export function CommandPalette({ open, onClose }) {
  const [query, setQuery] = useState('');
  const debouncedQuery = useDebounce(query, 200);
  const [matchedLeads, setMatchedLeads] = useState([]);
  const [loadingLeads, setLoadingLeads] = useState(false);
  const [leadsError, setLeadsError] = useState('');
  const { user } = useAuth();
  const navigate = useNavigate();

  const isAdmin = user?.role === ROLES.ADMIN;

  useEffect(() => {
    if (!open) return undefined;
    let active = true;
    setLoadingLeads(true);
    setLeadsError('');

    leadsService
      .list({ search: debouncedQuery.trim(), limit: 6 })
      .then((res) => {
        if (!active) return;
        setMatchedLeads(Array.isArray(res?.items) ? res.items.slice(0, 6) : []);
      })
      .catch((err) => {
        if (!active) return;
        setMatchedLeads([]);
        setLeadsError(err?.message || 'Impossible de rechercher les leads.');
      })
      .finally(() => {
        if (active) setLoadingLeads(false);
      });

    return () => {
      active = false;
    };
  }, [open, debouncedQuery]);

  const matchedRoutes = useMemo(() => {
    const q = query.trim().toLowerCase();
    return QUICK_ROUTES.filter(
      (r) => (!r.adminOnly || isAdmin) && (!q || r.label.toLowerCase().includes(q)),
    );
  }, [query, isAdmin]);

  const handleGo = (path) => {
    setQuery('');
    onClose();
    navigate(path);
  };

  return (
    <Modal
      open={open}
      onClose={onClose}
      title="Recherche globale"
      description="Accédez rapidement à un lead marocain ou à un écran du CRM."
      maxWidth="max-w-xl"
    >
      <div className="space-y-4">
        <div className="relative">
          <Search
            className="w-4 h-4 text-[var(--text-muted)] absolute left-3.5 top-1/2 -translate-y-1/2"
            aria-hidden="true"
          />
          <input
            type="search"
            autoFocus
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Nom, entreprise, ville (Casablanca, Rabat...), écran..."
            aria-label="Rechercher dans le CRM"
            className="w-full h-11 pl-10 pr-4 rounded-xl bg-[var(--bg-surface)] text-sm text-[var(--text-primary)] border border-[var(--border-subtle)] focus:border-indigo-500"
          />
        </div>

        <div className="max-h-72 overflow-y-auto space-y-4">
          {loadingLeads ? (
            <div className="flex items-center justify-center gap-2 py-4 text-xs text-[var(--text-muted)]">
              <Loader2 className="w-4 h-4 animate-spin" aria-hidden="true" />
              <span>Recherche des leads...</span>
            </div>
          ) : leadsError ? (
            <div
              role="alert"
              className="p-3 rounded-xl bg-rose-500/10 border border-rose-500/25 text-xs text-rose-600 dark:text-rose-400"
            >
              {leadsError}
            </div>
          ) : matchedLeads.length > 0 ? (
            <div>
              <p className="text-xs font-semibold text-[var(--text-muted)] mb-1.5">
                Leads ({matchedLeads.length})
              </p>
              <div className="divide-y divide-[var(--border-subtle)] rounded-xl border border-[var(--border-subtle)] overflow-hidden">
                {matchedLeads.map((lead) => {
                  const stage = getStageMeta(lead.stageId);
                  return (
                    <button
                      key={lead.id}
                      type="button"
                      onClick={() => handleGo(`/leads/${lead.id}`)}
                      className="w-full px-3.5 py-2.5 flex items-center justify-between gap-3 text-left bg-[var(--bg-surface)] hover:bg-[var(--bg-surface-muted)] transition-colors cursor-pointer"
                    >
                      <div className="min-w-0">
                        <p className="text-sm font-medium text-[var(--text-primary)] truncate">
                          {lead.firstName} {lead.lastName} · {lead.company}
                        </p>
                        <p className="text-xs text-[var(--text-muted)] truncate">
                          {lead.city} · {stage.label}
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
                Navigation rapide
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
                    <ArrowRight className="w-3.5 h-3.5 text-[var(--text-muted)]" aria-hidden="true" />
                  </button>
                ))}
              </div>
            </div>
          ) : null}

          {!loadingLeads && !leadsError && matchedLeads.length === 0 && matchedRoutes.length === 0 ? (
            <p className="text-sm text-center text-[var(--text-muted)] py-6">
              Aucun résultat pour « {query} ».
            </p>
          ) : null}
        </div>
      </div>
    </Modal>
  );
}
