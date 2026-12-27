import { useCallback, useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import {
  ArrowLeft,
  Building2,
  Check,
  CheckCircle2,
  Edit2,
  Mail,
  MapPin,
  Phone,
  Plus,
  ShieldAlert,
  Trash2,
} from 'lucide-react';
import { useAuth } from '../../auth/index.js';
import { LeadInteractionsSection } from '../../interactions/index.js';
import { pipelineService } from '../../pipeline/index.js';
import { StageTransitionModal } from '../../pipeline/components/StageTransitionModal.jsx';
import { ScoreBreakdownCard } from '../../scoring/index.js';
import { EnrichmentCard } from '../../v2/components/EnrichmentCard.jsx';
import { tasksService } from '../../tasks/index.js';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import { ASSIGNMENT_MODE_LABELS, PIPELINE_STAGES, ROLES } from '../../../shared/theme/tokens.js';
import {
  Button,
  Card,
  ConfirmDialog,
  ErrorState,
  Input,
  Modal,
  Select,
  Skeleton,
  StatusLabel,
} from '../../../shared/ui/index.js';
import {
  formatDateTimeCasablanca,
  formatMAD,
  formatPhoneMA,
  getLeadDisplayName,
} from '../../../shared/utils/formatters.js';
import {
  evaluateStageTransitionIntent,
  getStageMeta,
} from '../../../shared/utils/pipelineRules.js';
import { LeadFormModal } from '../components/LeadFormModal.jsx';
import { leadsService } from '../services/leadsService.js';

const isV2Enabled =
  typeof import.meta !== 'undefined' &&
  Boolean(import.meta.env) &&
  import.meta.env.VITE_ENABLE_V2 === 'true';

export function LeadDetailPage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { user, isAdmin } = useAuth();
  const { toast } = useToast();

  const [detail, setDetail] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [editOpen, setEditOpen] = useState(false);
  const [pendingStage, setPendingStage] = useState(null);
  const [confirmAnon, setConfirmAnon] = useState(false);
  const [confirmDelete, setConfirmDelete] = useState(false);
  const [working, setWorking] = useState(false);
  const [selectedAssigneeId, setSelectedAssigneeId] = useState('');
  const [taskModalOpen, setTaskModalOpen] = useState(false);
  const [taskTitle, setTaskTitle] = useState('');
  const [taskDueAt, setTaskDueAt] = useState('');

  const loadDetail = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await leadsService.getById(id);
      setDetail(data);
      setSelectedAssigneeId(data?.lead?.assigneeId || '');
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [id]);

  useEffect(() => {
    loadDetail();
  }, [loadDetail]);

  const executeStageChange = async (toStageId, extra = {}) => {
    setWorking(true);
    try {
      await pipelineService.transitionStage(id, {
        toStageId,
        version: detail.lead.version,
        ...extra,
      });
      toast.success(`Étape mise à jour vers « ${getStageMeta(toStageId).label} ».`);
      setPendingStage(null);
      await loadDetail();
    } catch (err) {
      toast.error(err.message);
      if (err.status === 409) await loadDetail();
    } finally {
      setWorking(false);
    }
  };

  const handleStageClick = (toStageId) => {
    const lead = detail.lead;
    const intent = evaluateStageTransitionIntent({
      fromStageId: lead.stageId,
      toStageId,
      userRole: user?.role,
    });
    if (intent.action === 'noop') return;
    if (intent.action === 'reject') {
      toast.error(intent.reason);
      return;
    }
    if (intent.action === 'open_modal') {
      setPendingStage(toStageId);
      return;
    }
    executeStageChange(toStageId);
  };

  const handleReassignLead = async () => {
    if (!selectedAssigneeId || selectedAssigneeId === detail?.lead?.assigneeId) return;
    setWorking(true);
    try {
      // PUT /leads/{id}/assignee n'existe pas encore côté API : la réassignation
      // passe par la mise à jour du lead (champ assigneeId réservé à l'Admin).
      await leadsService.update(id, {
        assigneeId: selectedAssigneeId,
        version: detail.lead.version,
      });
      toast.success('Lead réassigné avec succès.');
      await loadDetail();
    } catch (err) {
      toast.error(err.message);
      if (err.status === 409) await loadDetail();
    } finally {
      setWorking(false);
    }
  };

  const handleAnonymize = async () => {
    setWorking(true);
    try {
      await leadsService.anonymize(id);
      toast.success('Données personnelles anonymisées (CNDP).');
      setConfirmAnon(false);
      await loadDetail();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setWorking(false);
    }
  };

  const handleDelete = async () => {
    setWorking(true);
    try {
      await leadsService.remove(id);
      toast.success('Lead supprimé.');
      navigate('/leads', { replace: true });
    } catch (err) {
      toast.error(err.message);
    } finally {
      setWorking(false);
    }
  };

  const handleCompleteFollowUp = async (followUpId) => {
    setWorking(true);
    try {
      await tasksService.completeFollowUp(followUpId);
      toast.success('Relance marquée comme terminée.');
      await loadDetail();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setWorking(false);
    }
  };

  const handleCreateLeadTask = async (e) => {
    e.preventDefault();
    setWorking(true);
    try {
      await tasksService.createTask({
        title: taskTitle,
        leadId: id,
        dueAt: taskDueAt || undefined,
      });
      toast.success('Tâche ajoutée au lead.');
      setTaskTitle('');
      setTaskDueAt('');
      setTaskModalOpen(false);
      await loadDetail();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setWorking(false);
    }
  };

  if (loading) {
    return (
      <div className="space-y-6">
        <Skeleton className="h-12 w-72" />
        <Skeleton className="h-32 w-full" />
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <Skeleton className="h-72 lg:col-span-2" />
          <Skeleton className="h-72" />
        </div>
      </div>
    );
  }

  if (error) return <ErrorState message={error} onRetry={loadDetail} />;

  const {
    lead,
    assignee,
    interactions,
    followUps,
    tasks,
    stageHistory,
    assignmentHistory,
    users,
    settings,
  } = detail;

  const currentStage = getStageMeta(lead.stageId);
  const activeCommercials = (users || []).filter(
    (u) => u.role === ROLES.COMMERCIAL && u.isActive,
  );
  const findUserName = (uid) => {
    if (!uid) return 'Non assigné';
    const found = users.find((u) => u.id === uid);
    return found ? `${found.firstName} ${found.lastName}` : uid;
  };

  return (
    <div className="space-y-6">
      {/* Barre supérieure */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-[var(--border-subtle)]">
        <div className="space-y-2">
          <Link
            to="/leads"
            className="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--text-muted)] hover:text-[var(--text-primary)]"
          >
            <ArrowLeft className="w-3.5 h-3.5" aria-hidden="true" />
            Retour à la liste des leads
          </Link>
          <div className="flex flex-wrap items-center gap-3">
            <h1 className="text-2xl font-semibold tracking-tight text-[var(--text-primary)]">
              {getLeadDisplayName(lead)}
            </h1>
            <StatusLabel label={currentStage.label} colorHex={currentStage.color} />
            {lead.isAnonymized ? (
              <StatusLabel label="Anonymisé CNDP" tone="neutral" />
            ) : null}
          </div>
          <p className="text-sm text-[var(--text-secondary)]">
            {lead.firstName} {lead.lastName} · {lead.source} · Responsable :{' '}
            <strong>{assignee ? `${assignee.firstName} ${assignee.lastName}` : 'Non assigné'}</strong>
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2 shrink-0">
          <Button variant="secondary" size="sm" onClick={() => setEditOpen(true)}>
            <Edit2 className="w-3.5 h-3.5" aria-hidden="true" />
            Modifier
          </Button>
          {isAdmin && !lead.isAnonymized ? (
            <Button variant="secondary" size="sm" onClick={() => setConfirmAnon(true)}>
              <ShieldAlert className="w-3.5 h-3.5" aria-hidden="true" />
              Anonymiser
            </Button>
          ) : null}
          {isAdmin ? (
            <Button variant="danger" size="sm" onClick={() => setConfirmDelete(true)}>
              <Trash2 className="w-3.5 h-3.5" aria-hidden="true" />
              Supprimer
            </Button>
          ) : null}
        </div>
      </div>

      {/* Stepper du pipeline */}
      <Card padding="p-4">
        <p className="text-xs font-semibold text-[var(--text-muted)] mb-3">
          Avancement dans le pipeline
        </p>
        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
          {PIPELINE_STAGES.map((stage) => {
            const isCurrent = lead.stageId === stage.id;
            const isPassed = lead.stageId < 6 && stage.id < lead.stageId;
            return (
              <button
                key={stage.id}
                type="button"
                disabled={working || isCurrent}
                onClick={() => handleStageClick(stage.id)}
                className={`px-3 py-2.5 rounded-xl border text-left transition-all cursor-pointer disabled:cursor-default ${
                  isCurrent
                    ? 'border-indigo-500 bg-indigo-500/10'
                    : isPassed
                      ? 'border-emerald-500/30 bg-emerald-500/5 hover:border-indigo-400'
                      : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)]'
                }`}
              >
                <span className="block text-[11px] font-mono text-[var(--text-muted)]">
                  0{stage.order}
                </span>
                <span className="block text-xs font-semibold text-[var(--text-primary)] truncate">
                  {stage.shortLabel}
                </span>
              </button>
            );
          })}
        </div>
        {lead.lostReason ? (
          <p className="mt-3 text-xs text-rose-600 dark:text-rose-400">
            Motif de perte : <strong>{lead.lostReason}</strong>
          </p>
        ) : null}
      </Card>

      {/* Grille principale */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div className="lg:col-span-8 space-y-6">
          <LeadInteractionsSection
            leadId={lead.id}
            interactions={interactions}
            users={users}
            onChanged={loadDetail}
          />

          {/* Relances & Tâches du lead */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <Card>
              <h3 className="text-base font-semibold text-[var(--text-primary)] mb-3">
                Relances programmées ({followUps.length})
              </h3>
              {followUps.length === 0 ? (
                <p className="text-xs text-[var(--text-muted)]">Aucune relance planifiée.</p>
              ) : (
                <ul className="space-y-2.5">
                  {followUps.map((f) => (
                    <li
                      key={f.id}
                      className="p-3 rounded-xl border border-[var(--border-subtle)] text-xs space-y-1.5"
                    >
                      <div className="flex items-center justify-between gap-2">
                        <span className="font-semibold text-[var(--text-primary)]">{f.note}</span>
                        {f.status === 'DONE' ? (
                          <CheckCircle2 className="w-3.5 h-3.5 text-emerald-500 shrink-0" />
                        ) : null}
                      </div>
                      <div className="flex items-center justify-between gap-2">
                        <p className="text-[var(--text-muted)] tabular-nums">
                          Échéance : {formatDateTimeCasablanca(f.dueAt)}
                        </p>
                        {f.status !== 'DONE' ? (
                          <Button
                            size="sm"
                            variant="secondary"
                            disabled={working}
                            onClick={() => handleCompleteFollowUp(f.id)}
                          >
                            <Check className="w-3 h-3" aria-hidden="true" />
                            Terminer
                          </Button>
                        ) : null}
                      </div>
                    </li>
                  ))}
                </ul>
              )}
            </Card>

            <Card>
              <div className="flex items-center justify-between gap-2 mb-3">
                <h3 className="text-base font-semibold text-[var(--text-primary)]">
                  Tâches associées ({tasks.length})
                </h3>
                <Button size="sm" variant="secondary" onClick={() => setTaskModalOpen(true)}>
                  <Plus className="w-3.5 h-3.5" aria-hidden="true" />
                  Nouvelle tâche
                </Button>
              </div>
              {tasks.length === 0 ? (
                <p className="text-xs text-[var(--text-muted)]">Aucune tâche liée.</p>
              ) : (
                <ul className="space-y-2.5">
                  {tasks.map((t) => (
                    <li
                      key={t.id}
                      className="p-3 rounded-xl border border-[var(--border-subtle)] text-xs space-y-1"
                    >
                      <p className="font-semibold text-[var(--text-primary)]">{t.title}</p>
                      <p className="text-[var(--text-muted)] tabular-nums">
                        {t.status === 'DONE' ? 'Terminée' : 'À faire'} ·{' '}
                        {formatDateTimeCasablanca(t.dueAt)}
                      </p>
                    </li>
                  ))}
                </ul>
              )}
            </Card>
          </div>

          {/* Historiques des étapes et des attributions */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <Card>
              <h3 className="text-base font-semibold text-[var(--text-primary)] mb-3">
                Historique des étapes
              </h3>
              {stageHistory.length === 0 ? (
                <p className="text-xs text-[var(--text-muted)]">
                  Aucun changement d’étape enregistré depuis la création.
                </p>
              ) : (
                <ul className="space-y-2.5 text-xs">
                  {stageHistory.map((h) => (
                    <li key={h.id} className="pb-2 border-b border-[var(--border-subtle)] last:border-0">
                      <p className="font-medium text-[var(--text-primary)]">
                        {getStageMeta(h.fromStageId).shortLabel} →{' '}
                        {getStageMeta(h.toStageId).shortLabel}
                      </p>
                      {h.reason ? (
                        <p className="text-[var(--text-secondary)]">Motif : {h.reason}</p>
                      ) : null}
                      <p className="text-[var(--text-muted)] tabular-nums">
                        {h.actorName} · {formatDateTimeCasablanca(h.createdAt)}
                      </p>
                    </li>
                  ))}
                </ul>
              )}
            </Card>

            <Card>
              <h3 className="text-base font-semibold text-[var(--text-primary)] mb-3">
                Historique des attributions
              </h3>
              {assignmentHistory.length === 0 ? (
                <p className="text-xs text-[var(--text-muted)]">
                  Attribution initiale inchangée.
                </p>
              ) : (
                <ul className="space-y-2.5 text-xs">
                  {assignmentHistory.map((ah) => (
                    <li key={ah.id} className="pb-2 border-b border-[var(--border-subtle)] last:border-0">
                      <p className="font-medium text-[var(--text-primary)]">
                        {findUserName(ah.fromUserId)} → {findUserName(ah.toUserId)}
                      </p>
                      <p className="text-[var(--text-muted)] tabular-nums">
                        Mode : {ASSIGNMENT_MODE_LABELS[ah.mode] || ah.mode} ·{' '}
                        {formatDateTimeCasablanca(ah.createdAt)}
                      </p>
                    </li>
                  ))}
                </ul>
              )}
            </Card>
          </div>
        </div>

        {/* Colonne latérale droite : Coordonnées + Score */}
        <div className="lg:col-span-4 space-y-6">
          <Card className="space-y-4">
            <div>
              <p className="text-xs text-[var(--text-muted)]">Montant estimé</p>
              <p className="mt-1 text-2xl font-display font-bold tabular-nums text-[var(--text-primary)]">
                {formatMAD(lead.estimatedAmount)}
              </p>
            </div>

            <div className="pt-3 border-t border-[var(--border-subtle)] space-y-2.5 text-sm">
              <div className="flex items-center gap-2.5 text-[var(--text-secondary)]">
                <Building2 className="w-4 h-4 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                <span>{getLeadDisplayName(lead)}</span>
              </div>
              <div className="flex items-center gap-2.5 text-[var(--text-secondary)]">
                <Mail className="w-4 h-4 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                <span className="truncate">{lead.email || '—'}</span>
              </div>
              <div className="flex items-center gap-2.5 text-[var(--text-secondary)] font-mono text-xs tabular-nums">
                <Phone className="w-4 h-4 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                <span>{formatPhoneMA(lead.phone)}</span>
              </div>
              <div className="flex items-center gap-2.5 text-[var(--text-secondary)]">
                <MapPin className="w-4 h-4 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                <span>
                  {lead.city}, {lead.country}
                </span>
              </div>
            </div>

            {lead.notes ? (
              <div className="pt-3 border-t border-[var(--border-subtle)]">
                <p className="text-xs font-semibold text-[var(--text-muted)] mb-1">Notes</p>
                <p className="text-xs text-[var(--text-secondary)] leading-relaxed">{lead.notes}</p>
              </div>
            ) : null}

            {isAdmin ? (
              <div className="pt-3 border-t border-[var(--border-subtle)] space-y-2.5">
                <Select
                  label="Réassigner le lead (Admin)"
                  aria-label="Réassigner à un commercial"
                  value={selectedAssigneeId}
                  onChange={(e) => setSelectedAssigneeId(e.target.value)}
                  options={[
                    { value: '', label: 'Sélectionner un commercial actif' },
                    ...activeCommercials.map((c) => ({
                      value: c.id,
                      label: `${c.firstName} ${c.lastName}`,
                    })),
                  ]}
                />
                <Button
                  size="sm"
                  variant="secondary"
                  loading={working}
                  disabled={
                    !selectedAssigneeId || selectedAssigneeId === (lead.assigneeId || '')
                  }
                  onClick={handleReassignLead}
                >
                  Réassigner
                </Button>
              </div>
            ) : null}

            <div className="pt-3 border-t border-[var(--border-subtle)] text-[11px] text-[var(--text-muted)] tabular-nums space-y-1">
              <p>Créé le : {formatDateTimeCasablanca(lead.createdAt)}</p>
              <p>Dernière activité : {formatDateTimeCasablanca(lead.lastActivityAt)}</p>
              <p>Version verrouillage : {lead.version}</p>
            </div>
          </Card>

          <ScoreBreakdownCard
            lead={lead}
            amountThreshold={settings?.scoreAmountThreshold ?? 25000}
          />

          {isV2Enabled ? (
            <EnrichmentCard leadId={lead.id} company={lead.company} />
          ) : null}
        </div>
      </div>

      <LeadFormModal
        open={editOpen}
        onClose={() => setEditOpen(false)}
        initialLead={lead}
        onSaved={() => {
          toast.success('Lead mis à jour.');
          loadDetail();
        }}
      />

      <StageTransitionModal
        open={Boolean(pendingStage)}
        onClose={() => setPendingStage(null)}
        lead={lead}
        targetStageId={pendingStage}
        loading={working}
        onConfirm={(extra) => executeStageChange(pendingStage, extra)}
      />

      <ConfirmDialog
        open={confirmAnon}
        onClose={() => setConfirmAnon(false)}
        onConfirm={handleAnonymize}
        loading={working}
        title="Anonymiser les données personnelles (CNDP) ?"
        message="Le nom, prénom, email, téléphone et notes seront remplacés de manière irréversible tout en conservant les statistiques financières."
        confirmLabel="Anonymiser"
      />

      <ConfirmDialog
        open={confirmDelete}
        onClose={() => setConfirmDelete(false)}
        onConfirm={handleDelete}
        loading={working}
        title="Supprimer définitivement ce lead ?"
        message={`Voulez-vous supprimer « ${getLeadDisplayName(lead)} » ? Cette action est irréversible.`}
        confirmLabel="Supprimer"
      />

      <Modal
        open={taskModalOpen}
        onClose={() => setTaskModalOpen(false)}
        title="Nouvelle tâche pour ce lead"
        maxWidth="max-w-md"
      >
        <form onSubmit={handleCreateLeadTask} className="space-y-4">
          <Input
            label="Intitulé de la tâche"
            value={taskTitle}
            onChange={(e) => setTaskTitle(e.target.value)}
            placeholder="Ex. Préparer la proposition commerciale"
            required
          />
          <Input
            label="Échéance"
            type="datetime-local"
            value={taskDueAt}
            onChange={(e) => setTaskDueAt(e.target.value)}
          />
          <div className="pt-2 flex justify-end gap-3">
            <Button variant="secondary" onClick={() => setTaskModalOpen(false)}>
              Annuler
            </Button>
            <Button type="submit" loading={working}>
              Créer la tâche
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
