import { useCallback, useEffect, useState } from 'react';
import { Check, Hand, RefreshCw, Scale, Users } from 'lucide-react';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import { ASSIGNMENT_MODES, ASSIGNMENT_MODE_LABELS } from '../../../shared/theme/tokens.js';
import {
  Button,
  Card,
  EmptyState,
  ErrorState,
  PageHeader,
  Select,
  Skeleton,
  StatusLabel,
} from '../../../shared/ui/index.js';
import { formatDateCasablanca, formatMAD } from '../../../shared/utils/formatters.js';
import { assignmentService } from '../services/assignmentService.js';

const MODE_CARDS = [
  {
    id: ASSIGNMENT_MODES.MANUAL,
    title: 'Manuel',
    icon: Hand,
    summary: 'Chaque nouveau lead reste dans la file « Non assignés » jusqu’à attribution explicite par l’administrateur.',
    steps: ['Lead entrant -> File d’attente', 'Contrôle manuel Admin', 'Attribution ciblée'],
  },
  {
    id: ASSIGNMENT_MODES.ROUND_ROBIN,
    title: 'Tour de rôle',
    icon: RefreshCw,
    summary: 'Distribution équitable séquentielle entre tous les commerciaux actifs, un lead après l’autre.',
    steps: ['Commercial A -> Commercial B', 'Puis Commercial C -> Retour A', 'Comptes inactifs ignorés'],
  },
  {
    id: ASSIGNMENT_MODES.LOAD_BALANCING,
    title: 'Équilibrage de charge',
    icon: Scale,
    summary: 'Attribue automatiquement chaque nouveau lead au commercial actif ayant le moins d’opportunités en cours (étapes 1–4).',
    steps: ['Calcul charge active (1–4)', 'Sélection du portefeuille le plus léger', 'Équilibre continu'],
  },
];

export function AssignmentPage() {
  const { toast } = useToast();
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [selectedIds, setSelectedIds] = useState([]);
  const [bulkAssignee, setBulkAssignee] = useState('');
  const [working, setWorking] = useState(false);

  const loadOverview = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await assignmentService.getOverview();
      setData(res);
      const firstActive = res.commercials.find((c) => c.isActive);
      setBulkAssignee(firstActive?.id || '');
      setSelectedIds([]);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadOverview();
  }, [loadOverview]);

  const handleModeChange = async (mode) => {
    setWorking(true);
    try {
      await assignmentService.updateMode(mode);
      toast.success(`Mode d’assignation mis à jour : ${ASSIGNMENT_MODE_LABELS[mode] || mode}.`);
      await loadOverview();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setWorking(false);
    }
  };

  const toggleSelect = (id) => {
    setSelectedIds((prev) =>
      prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id],
    );
  };

  const toggleSelectAll = () => {
    if (!data?.unassignedLeads.length) return;
    if (selectedIds.length === data.unassignedLeads.length) setSelectedIds([]);
    else setSelectedIds(data.unassignedLeads.map((l) => l.id));
  };

  const handleBulkAssignManual = async () => {
    setWorking(true);
    try {
      const res = await assignmentService.bulkAssign({
        leadIds: selectedIds,
        assigneeId: bulkAssignee,
      });
      toast.success(`${res.assignedCount} lead(s) assigné(s) manuellement.`);
      await loadOverview();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setWorking(false);
    }
  };

  const handleBulkAssignAuto = async () => {
    setWorking(true);
    try {
      const modeToApply =
        data.mode === ASSIGNMENT_MODES.MANUAL ? ASSIGNMENT_MODES.ROUND_ROBIN : data.mode;
      const res = await assignmentService.bulkAssign({
        leadIds: selectedIds,
        mode: modeToApply,
      });
      toast.success(
        `${res.assignedCount} lead(s) réparti(s) via ${ASSIGNMENT_MODE_LABELS[modeToApply] || modeToApply}.`,
      );
      await loadOverview();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setWorking(false);
    }
  };

  if (error) return <ErrorState message={error} onRetry={loadOverview} />;

  const activeCommercials = data?.commercials.filter((c) => c.isActive) || [];

  return (
    <div className="space-y-8">
      <PageHeader
        title="Règles d’assignation"
        subtitle="Configurez la distribution des nouveaux leads et traitez la file des leads non assignés."
      />

      {loading ? (
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          <Skeleton className="h-44" />
          <Skeleton className="h-44" />
          <Skeleton className="h-44" />
        </div>
      ) : (
        <>
          {/* Sélection visuelle des 3 modes */}
          <section aria-label="Modes d'assignation" className="grid grid-cols-1 lg:grid-cols-3 gap-4">
            {MODE_CARDS.map((card) => {
              const Icon = card.icon;
              const isActive = data.mode === card.id;
              return (
                <button
                  key={card.id}
                  type="button"
                  disabled={working}
                  onClick={() => handleModeChange(card.id)}
                  className={`text-left p-6 rounded-2xl border transition-all duration-150 cursor-pointer ${
                    isActive
                      ? 'bg-[var(--bg-surface)] border-indigo-500 shadow-[var(--shadow-2)]'
                      : 'bg-[var(--bg-surface)] border-[var(--border-subtle)] hover:border-[var(--border-strong)]'
                  }`}
                >
                  <div className="flex items-center justify-between gap-3">
                    <div
                      className={`w-10 h-10 rounded-xl flex items-center justify-center ${
                        isActive
                          ? 'bg-indigo-600 text-white'
                          : 'bg-[var(--bg-surface-muted)] text-[var(--text-secondary)]'
                      }`}
                    >
                      <Icon className="w-4 h-4" aria-hidden="true" />
                    </div>
                    {isActive ? (
                      <span className="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                        <Check className="w-3.5 h-3.5" aria-hidden="true" />
                        Actif
                      </span>
                    ) : null}
                  </div>
                  <h2 className="mt-4 text-base font-semibold text-[var(--text-primary)]">
                    {card.title}
                  </h2>
                  <p className="mt-1.5 text-xs text-[var(--text-secondary)] leading-relaxed">
                    {card.summary}
                  </p>
                  <div className="mt-4 pt-3 border-t border-[var(--border-subtle)] space-y-1">
                    {card.steps.map((step, i) => (
                      <p key={i} className="text-[11px] font-mono text-[var(--text-muted)]">
                        0{i + 1}. {step}
                      </p>
                    ))}
                  </div>
                </button>
              );
            })}
          </section>

          {/* Charge actuelle de l'équipe */}
          <Card>
            <div className="flex items-center justify-between mb-4">
              <div>
                <h2 className="text-base font-semibold text-[var(--text-primary)]">
                  Charge commerciale actuelle
                </h2>
                <p className="text-xs text-[var(--text-muted)]">
                  Nombre de leads actifs (étapes 1 à 4) utilisés par l’équilibrage de charge
                </p>
              </div>
              <Users className="w-4 h-4 text-[var(--text-muted)]" aria-hidden="true" />
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-[var(--border-subtle)] border-t border-[var(--border-subtle)] pt-4">
              {data.commercials.map((c) => (
                <div key={c.id} className="py-2 sm:px-4 first:sm:pl-0 last:sm:pr-0">
                  <div className="flex items-center justify-between gap-2">
                    <p className="text-sm font-semibold text-[var(--text-primary)] truncate">
                      {c.firstName} {c.lastName}
                    </p>
                    <StatusLabel
                      label={c.isActive ? 'Actif' : 'Inactif'}
                      tone={c.isActive ? 'success' : 'danger'}
                    />
                  </div>
                  <p className="mt-2 text-xl font-display font-semibold tabular-nums">
                    {c.activeLeads} actifs
                  </p>
                  <p className="text-xs text-[var(--text-muted)] tabular-nums">
                    {c.totalLeads} total · {c.city}
                  </p>
                </div>
              ))}
            </div>
          </Card>

          {/* Leads non assignés + assignation en masse */}
          <Card>
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-[var(--border-subtle)]">
              <div>
                <h2 className="text-base font-semibold text-[var(--text-primary)]">
                  Leads non assignés ({data.unassignedLeads.length})
                </h2>
                <p className="text-xs text-[var(--text-muted)]">
                  Sélectionnez un ou plusieurs leads pour les attribuer en masse.
                </p>
              </div>

              {selectedIds.length > 0 ? (
                <div className="flex flex-wrap items-center gap-2.5">
                  <div className="w-52">
                    <Select
                      aria-label="Commercial pour assignation en masse"
                      value={bulkAssignee}
                      onChange={(e) => setBulkAssignee(e.target.value)}
                      options={activeCommercials.map((c) => ({
                        value: c.id,
                        label: `${c.firstName} ${c.lastName}`,
                      }))}
                    />
                  </div>
                  <Button
                    size="sm"
                    onClick={handleBulkAssignManual}
                    loading={working}
                    disabled={!bulkAssignee}
                  >
                    Assigner ({selectedIds.length})
                  </Button>
                  <Button
                    variant="secondary"
                    size="sm"
                    onClick={handleBulkAssignAuto}
                    loading={working}
                  >
                    Auto-répartir
                  </Button>
                </div>
              ) : null}
            </div>

            {data.unassignedLeads.length === 0 ? (
              <div className="pt-6">
                <EmptyState
                  title="Aucun lead en attente"
                  description="Tous les leads du portefeuille sont actuellement attribués à un commercial."
                />
              </div>
            ) : (
              <div className="overflow-x-auto pt-2">
                <table className="w-full text-left border-collapse">
                  <thead>
                    <tr className="border-b border-[var(--border-subtle)] text-xs text-[var(--text-muted)]">
                      <th className="py-3 pr-3 w-10">
                        <input
                          type="checkbox"
                          aria-label="Tout sélectionner"
                          checked={selectedIds.length === data.unassignedLeads.length}
                          onChange={toggleSelectAll}
                        />
                      </th>
                      <th className="py-3 px-3">Lead & Entreprise</th>
                      <th className="py-3 px-3">Source</th>
                      <th className="py-3 px-3 text-right">Montant</th>
                      <th className="py-3 px-3 text-right">Créé le</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-[var(--border-subtle)]">
                    {data.unassignedLeads.map((lead) => (
                      <tr key={lead.id} className="hover:bg-[var(--bg-surface-muted)]/40">
                        <td className="py-3 pr-3">
                          <input
                            type="checkbox"
                            aria-label={`Sélectionner ${lead.company}`}
                            checked={selectedIds.includes(lead.id)}
                            onChange={() => toggleSelect(lead.id)}
                          />
                        </td>
                        <td className="py-3 px-3">
                          <p className="text-sm font-medium text-[var(--text-primary)]">
                            {lead.company}
                          </p>
                          <p className="text-xs text-[var(--text-muted)]">
                            {lead.firstName} {lead.lastName} · {lead.city}
                          </p>
                        </td>
                        <td className="py-3 px-3 text-xs text-[var(--text-secondary)]">
                          {lead.source}
                        </td>
                        <td className="py-3 px-3 text-sm font-mono tabular-nums text-right">
                          {formatMAD(lead.estimatedAmount)}
                        </td>
                        <td className="py-3 px-3 text-xs text-[var(--text-muted)] text-right tabular-nums">
                          {formatDateCasablanca(lead.createdAt)}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </Card>
        </>
      )}
    </div>
  );
}
