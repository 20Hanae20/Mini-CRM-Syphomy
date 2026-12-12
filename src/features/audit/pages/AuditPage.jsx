import { useCallback, useEffect, useState } from 'react';
import { ChevronDown, ChevronRight, Search } from 'lucide-react';
import {
  ASSIGNMENT_MODE_LABELS,
  AUDIT_ACTION_LABELS,
  AUDIT_ENTITY_LABELS,
  AUDIT_FIELD_LABELS,
  ROLE_LABELS,
} from '../../../shared/theme/tokens.js';
import {
  Card,
  EmptyState,
  ErrorState,
  PageHeader,
  Select,
  TableSkeleton,
} from '../../../shared/ui/index.js';
import { formatDateTimeCasablanca } from '../../../shared/utils/formatters.js';
import { auditService } from '../services/auditService.js';

function formatDiffValue(key, val) {
  if (val === null || val === undefined || val === '') return 'Aucun';
  if (typeof val === 'boolean') return val ? 'Oui' : 'Non';
  if (key === 'role' && ROLE_LABELS[val]) return ROLE_LABELS[val];
  if ((key === 'assignmentMode' || key === 'mode') && ASSIGNMENT_MODE_LABELS[val]) {
    return ASSIGNMENT_MODE_LABELS[val];
  }
  return typeof val === 'object' ? JSON.stringify(val) : String(val);
}

function formatDiffObject(obj) {
  if (!obj) return '— (aucune donnée antérieure)';
  return Object.entries(obj)
    .map(([k, v]) => `${AUDIT_FIELD_LABELS[k] || k} : ${formatDiffValue(k, v)}`)
    .join(' · ');
}

export function AuditPage() {
  const [logs, setLogs] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [entityType, setEntityType] = useState('');
  const [search, setSearch] = useState('');
  const [expandedId, setExpandedId] = useState(null);

  const loadLogs = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await auditService.list({ entityType, search });
      setLogs(data);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [entityType, search]);

  useEffect(() => {
    loadLogs();
  }, [loadLogs]);

  if (error) return <ErrorState message={error} onRetry={loadLogs} />;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Journal d’audit"
        subtitle="Traçabilité complète des actions critiques avec comparatif Avant / Après (heure de Casablanca)."
      />

      <div className="flex flex-col sm:flex-row gap-3">
        <div className="relative flex-1 max-w-sm">
          <Search
            className="w-4 h-4 text-[var(--text-muted)] absolute left-3.5 top-1/2 -translate-y-1/2"
            aria-hidden="true"
          />
          <input
            type="search"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Acteur, action ou cible..."
            aria-label="Filtrer le journal d'audit"
            className="w-full h-11 pl-10 pr-4 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-sm"
          />
        </div>
        <div className="w-full sm:w-52">
          <Select
            aria-label="Filtrer par type d'entité"
            value={entityType}
            onChange={(e) => setEntityType(e.target.value)}
            options={[
              { value: '', label: 'Toutes les entités' },
              { value: 'LEAD', label: 'Leads' },
              { value: 'USER', label: 'Utilisateurs' },
              { value: 'SETTINGS', label: 'Paramètres' },
            ]}
          />
        </div>
      </div>

      {loading ? (
        <TableSkeleton rows={6} columns={5} />
      ) : logs.length === 0 ? (
        <EmptyState title="Aucune entrée dans le journal" />
      ) : (
        <Card padding="p-0" className="overflow-hidden">
          <div className="divide-y divide-[var(--border-subtle)]">
            {logs.map((log) => {
              const isOpen = expandedId === log.id;
              const actionLabel = AUDIT_ACTION_LABELS[log.action] || log.action.replace(/_/g, ' ');
              const entityLabel = AUDIT_ENTITY_LABELS[log.entityType] || log.entityType;
              return (
                <div key={log.id} className="transition-colors">
                  <button
                    type="button"
                    onClick={() => setExpandedId(isOpen ? null : log.id)}
                    aria-expanded={isOpen}
                    className="w-full px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-left hover:bg-[var(--bg-surface-muted)]/50 cursor-pointer"
                  >
                    <div className="flex items-start gap-3 min-w-0">
                      <span className="mt-0.5 text-[var(--text-muted)]">
                        {isOpen ? (
                          <ChevronDown className="w-4 h-4" aria-hidden="true" />
                        ) : (
                          <ChevronRight className="w-4 h-4" aria-hidden="true" />
                        )}
                      </span>
                      <div className="min-w-0">
                        <p className="text-sm font-semibold text-[var(--text-primary)] truncate">
                          {actionLabel} · {log.entityLabel}
                        </p>
                        <p className="text-xs text-[var(--text-secondary)]">
                          Par {log.actorName} · {entityLabel}
                        </p>
                      </div>
                    </div>
                    <span className="text-xs font-mono tabular-nums text-[var(--text-muted)] shrink-0 pl-7 sm:pl-0">
                      {formatDateTimeCasablanca(log.createdAt)}
                    </span>
                  </button>

                  {isOpen ? (
                    <div className="px-5 pb-4 pl-12 grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                      <div className="p-3.5 rounded-xl bg-rose-500/6 border border-rose-500/20">
                        <p className="font-semibold text-rose-700 dark:text-rose-300 mb-1">
                          Avant
                        </p>
                        <p className="font-mono text-[var(--text-secondary)] break-words">
                          {formatDiffObject(log.before)}
                        </p>
                      </div>
                      <div className="p-3.5 rounded-xl bg-emerald-500/6 border border-emerald-500/20">
                        <p className="font-semibold text-emerald-700 dark:text-emerald-300 mb-1">
                          Après
                        </p>
                        <p className="font-mono text-[var(--text-secondary)] break-words">
                          {formatDiffObject(log.after)}
                        </p>
                      </div>
                    </div>
                  ) : null}
                </div>
              );
            })}
          </div>
        </Card>
      )}
    </div>
  );
}
