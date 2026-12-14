import { useCallback, useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { CalendarClock, Check, CheckCircle2, Pencil, Plus, Trash2 } from 'lucide-react';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import {
  Button,
  Card,
  ConfirmDialog,
  EmptyState,
  ErrorState,
  Input,
  Modal,
  PageHeader,
  Select,
  Skeleton,
  StatusLabel,
} from '../../../shared/ui/index.js';
import { formatDateTimeCasablanca } from '../../../shared/utils/formatters.js';
import { tasksService } from '../services/tasksService.js';

const TABS = [
  { id: 'TODAY', label: 'Aujourd’hui' },
  { id: 'OVERDUE', label: 'En retard' },
  { id: 'UPCOMING', label: 'À venir' },
  { id: 'DONE', label: 'Terminées' },
];

function toDateTimeLocalValue(iso) {
  if (!iso) return '';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '';
  const pad = (n) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

export function TasksFollowUpsPage() {
  const { toast } = useToast();
  const [data, setData] = useState({ followUps: [], tasks: [], leads: [] });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [activeTab, setActiveTab] = useState('TODAY');

  const [busyId, setBusyId] = useState(null);

  // Modale tâche (création ou modification)
  const [taskModalOpen, setTaskModalOpen] = useState(false);
  const [editingTask, setEditingTask] = useState(null);
  const [taskTitle, setTaskTitle] = useState('');
  const [taskLeadId, setTaskLeadId] = useState('');
  const [taskDueAt, setTaskDueAt] = useState('');
  const [saving, setSaving] = useState(false);

  // Suppression tâche
  const [taskToDelete, setTaskToDelete] = useState(null);

  // Reprogrammation de relance
  const [rescheduleTarget, setRescheduleTarget] = useState(null);
  const [rescheduleDueAt, setRescheduleDueAt] = useState('');

  const loadData = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await tasksService.listAll();
      setData(res);
      setTaskLeadId((prev) => prev || res.leads[0]?.id || '');
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const counts = useMemo(() => {
    const map = { TODAY: 0, OVERDUE: 0, UPCOMING: 0, DONE: 0 };
    data.followUps.forEach((f) => {
      map[f.bucket] = (map[f.bucket] || 0) + 1;
    });
    return map;
  }, [data.followUps]);

  const visibleFollowUps = useMemo(
    () => data.followUps.filter((f) => f.bucket === activeTab),
    [data.followUps, activeTab],
  );

  const visibleTasks = useMemo(
    () =>
      data.tasks.filter((t) =>
        activeTab === 'DONE' ? t.status === 'DONE' : t.status !== 'DONE' && t.bucket === activeTab,
      ),
    [data.tasks, activeTab],
  );

  const handleCompleteFollowUp = async (id) => {
    if (busyId === id) return;
    setBusyId(id);
    try {
      await tasksService.completeFollowUp(id);
      toast.success('Relance marquée comme terminée.');
      await loadData();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setBusyId(null);
    }
  };

  const openRescheduleModal = (followUp) => {
    setRescheduleTarget(followUp);
    setRescheduleDueAt(toDateTimeLocalValue(followUp.dueAt));
  };

  const handleRescheduleFollowUp = async (e) => {
    e.preventDefault();
    if (!rescheduleTarget) return;
    setSaving(true);
    setBusyId(rescheduleTarget.id);
    try {
      await tasksService.rescheduleFollowUp(rescheduleTarget.id, rescheduleDueAt);
      toast.success('Relance reprogrammée.');
      setRescheduleTarget(null);
      setRescheduleDueAt('');
      await loadData();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setSaving(false);
      setBusyId(null);
    }
  };

  const handleToggleTask = async (id) => {
    if (busyId === id) return;
    setBusyId(id);
    try {
      await tasksService.toggleTask(id);
      toast.success('Statut de la tâche mis à jour.');
      await loadData();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setBusyId(null);
    }
  };

  const openCreateTaskModal = () => {
    setEditingTask(null);
    setTaskTitle('');
    setTaskLeadId(data.leads[0]?.id || '');
    setTaskDueAt('');
    setTaskModalOpen(true);
  };

  const openEditTaskModal = (task) => {
    setEditingTask(task);
    setTaskTitle(task.title || '');
    setTaskLeadId(task.leadId || data.leads[0]?.id || '');
    setTaskDueAt(toDateTimeLocalValue(task.dueAt));
    setTaskModalOpen(true);
  };

  const handleSaveTask = async (e) => {
    e.preventDefault();
    setSaving(true);
    try {
      if (editingTask) {
        await tasksService.updateTask(editingTask.id, {
          title: taskTitle,
          leadId: taskLeadId,
          dueAt: taskDueAt || undefined,
        });
        toast.success('Tâche mise à jour.');
      } else {
        await tasksService.createTask({
          title: taskTitle,
          leadId: taskLeadId,
          dueAt: taskDueAt || undefined,
        });
        toast.success('Tâche ajoutée.');
      }
      setEditingTask(null);
      setTaskTitle('');
      setTaskDueAt('');
      setTaskModalOpen(false);
      await loadData();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleDeleteTask = async () => {
    if (!taskToDelete) return;
    setBusyId(taskToDelete.id);
    try {
      await tasksService.deleteTask(taskToDelete.id);
      toast.success('Tâche supprimée.');
      setTaskToDelete(null);
      await loadData();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setBusyId(null);
    }
  };

  if (error) return <ErrorState message={error} onRetry={loadData} />;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Relances & tâches"
        subtitle="Priorités quotidiennes calculées sur le fuseau Africa/Casablanca (00:00 – 23:59)."
        actions={
          <Button size="sm" onClick={openCreateTaskModal}>
            <Plus className="w-4 h-4" aria-hidden="true" />
            Nouvelle tâche
          </Button>
        }
      />

      {/* Onglets */}
      <div
        role="tablist"
        aria-label="Filtrer par échéance"
        className="inline-flex flex-wrap items-center gap-1 p-1 rounded-xl bg-[var(--bg-surface-muted)] border border-[var(--border-subtle)]"
      >
        {TABS.map((tab) => {
          const active = activeTab === tab.id;
          return (
            <button
              key={tab.id}
              role="tab"
              type="button"
              aria-selected={active}
              onClick={() => setActiveTab(tab.id)}
              className={`px-3.5 py-2 rounded-lg text-xs font-medium transition-colors cursor-pointer whitespace-nowrap ${
                active
                  ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-xs'
                  : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
              }`}
            >
              {tab.label} ({counts[tab.id] || 0})
            </button>
          );
        })}
      </div>

      {loading ? (
        <div className="space-y-4">
          <Skeleton className="h-40" />
          <Skeleton className="h-40" />
        </div>
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <section className="lg:col-span-7 space-y-3">
            <h2 className="text-base font-semibold text-[var(--text-primary)]">
              Relances ({visibleFollowUps.length})
            </h2>
            {visibleFollowUps.length === 0 ? (
              <EmptyState
                title="Aucune relance dans cet onglet"
                description="Toutes vos relances planifiées pour cette tranche sont à jour."
              />
            ) : (
              <Card padding="p-0" className="divide-y divide-[var(--border-subtle)] overflow-hidden">
                {visibleFollowUps.map((f) => {
                  const isBusy = busyId === f.id;
                  return (
                    <div
                      key={f.id}
                      className="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                    >
                      <div className="min-w-0 space-y-1">
                        <div className="flex items-center gap-2">
                          <Link
                            to={`/leads/${f.leadId}`}
                            className="text-sm font-semibold text-[var(--text-primary)] hover:text-indigo-600 truncate"
                          >
                            {f.leadCompany}
                          </Link>
                          {f.bucket === 'OVERDUE' ? (
                            <StatusLabel label="En retard" tone="hot" />
                          ) : f.bucket === 'TODAY' ? (
                            <StatusLabel label="Aujourd’hui" tone="warm" />
                          ) : null}
                        </div>
                        <p className="text-xs text-[var(--text-secondary)]">{f.note}</p>
                        <p className="text-[11px] text-[var(--text-muted)] tabular-nums">
                          {formatDateTimeCasablanca(f.dueAt)} · {f.ownerName}
                        </p>
                      </div>
                      {f.status !== 'DONE' ? (
                        <div className="flex flex-wrap items-center gap-2 shrink-0">
                          <Button
                            size="sm"
                            variant="ghost"
                            disabled={isBusy}
                            onClick={() => openRescheduleModal(f)}
                          >
                            <CalendarClock className="w-3.5 h-3.5" aria-hidden="true" />
                            Reprogrammer
                          </Button>
                          <Button
                            size="sm"
                            variant="secondary"
                            loading={isBusy}
                            disabled={isBusy}
                            onClick={() => handleCompleteFollowUp(f.id)}
                          >
                            <Check className="w-3.5 h-3.5" aria-hidden="true" />
                            Marquer terminée
                          </Button>
                        </div>
                      ) : (
                        <span className="inline-flex items-center gap-1 text-xs font-medium text-emerald-600 shrink-0">
                          <CheckCircle2 className="w-3.5 h-3.5" aria-hidden="true" />
                          Terminée
                        </span>
                      )}
                    </div>
                  );
                })}
              </Card>
            )}
          </section>

          <section className="lg:col-span-5 space-y-3">
            <h2 className="text-base font-semibold text-[var(--text-primary)]">
              Tâches ({visibleTasks.length})
            </h2>
            {visibleTasks.length === 0 ? (
              <Card>
                <p className="text-xs text-center text-[var(--text-muted)] py-6">
                  Aucune tâche pour cet onglet.
                </p>
              </Card>
            ) : (
              <Card padding="p-0" className="divide-y divide-[var(--border-subtle)] overflow-hidden">
                {visibleTasks.map((t) => {
                  const isBusy = busyId === t.id;
                  return (
                    <div key={t.id} className="p-4 flex items-start justify-between gap-3">
                      <label className="flex items-start gap-3 cursor-pointer flex-1 min-w-0">
                        <input
                          type="checkbox"
                          checked={t.status === 'DONE'}
                          disabled={isBusy}
                          onChange={() => handleToggleTask(t.id)}
                          className="mt-1"
                        />
                        <div className="min-w-0">
                          <p
                            className={`text-sm font-medium ${
                              t.status === 'DONE'
                                ? 'line-through text-[var(--text-muted)]'
                                : 'text-[var(--text-primary)]'
                            }`}
                          >
                            {t.title}
                          </p>
                          <p className="text-xs text-[var(--text-muted)] tabular-nums">
                            {t.leadCompany} · {formatDateTimeCasablanca(t.dueAt)}
                          </p>
                        </div>
                      </label>
                      <div className="flex items-center gap-1 shrink-0">
                        <button
                          type="button"
                          disabled={isBusy}
                          onClick={() => openEditTaskModal(t)}
                          aria-label={`Modifier la tâche ${t.title}`}
                          className="w-8 h-8 rounded-lg flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-muted)] disabled:opacity-50 cursor-pointer"
                        >
                          <Pencil className="w-3.5 h-3.5" aria-hidden="true" />
                        </button>
                        <button
                          type="button"
                          disabled={isBusy}
                          onClick={() => setTaskToDelete(t)}
                          aria-label={`Supprimer la tâche ${t.title}`}
                          className="w-8 h-8 rounded-lg flex items-center justify-center text-[var(--text-muted)] hover:text-rose-600 hover:bg-rose-500/10 disabled:opacity-50 cursor-pointer"
                        >
                          <Trash2 className="w-3.5 h-3.5" aria-hidden="true" />
                        </button>
                      </div>
                    </div>
                  );
                })}
              </Card>
            )}
          </section>
        </div>
      )}

      <Modal
        open={taskModalOpen}
        onClose={() => {
          setTaskModalOpen(false);
          setEditingTask(null);
        }}
        title={editingTask ? 'Modifier la tâche' : 'Nouvelle tâche commerciale'}
        maxWidth="max-w-md"
      >
        <form onSubmit={handleSaveTask} className="space-y-4">
          <Input
            label="Intitulé de la tâche"
            value={taskTitle}
            onChange={(e) => setTaskTitle(e.target.value)}
            placeholder="Ex. Envoyer contrat signé à Rabat Cloud"
            required
          />
          <Select
            label="Lead associé"
            value={taskLeadId}
            onChange={(e) => setTaskLeadId(e.target.value)}
            options={data.leads.map((l) => ({ value: l.id, label: l.company }))}
          />
          <Input
            label="Échéance"
            type="datetime-local"
            value={taskDueAt}
            onChange={(e) => setTaskDueAt(e.target.value)}
          />
          <div className="pt-2 flex justify-end gap-3">
            <Button
              variant="secondary"
              onClick={() => {
                setTaskModalOpen(false);
                setEditingTask(null);
              }}
            >
              Annuler
            </Button>
            <Button type="submit" loading={saving}>
              {editingTask ? 'Enregistrer' : 'Créer la tâche'}
            </Button>
          </div>
        </form>
      </Modal>

      <Modal
        open={Boolean(rescheduleTarget)}
        onClose={() => setRescheduleTarget(null)}
        title="Reprogrammer la relance"
        description={rescheduleTarget ? `${rescheduleTarget.leadCompany} · ${rescheduleTarget.note}` : undefined}
        maxWidth="max-w-md"
      >
        <form onSubmit={handleRescheduleFollowUp} className="space-y-4">
          <Input
            label="Nouvelle échéance"
            type="datetime-local"
            value={rescheduleDueAt}
            onChange={(e) => setRescheduleDueAt(e.target.value)}
            required
          />
          <div className="pt-2 flex justify-end gap-3">
            <Button variant="secondary" onClick={() => setRescheduleTarget(null)}>
              Annuler
            </Button>
            <Button type="submit" loading={saving}>
              Valider la nouvelle date
            </Button>
          </div>
        </form>
      </Modal>

      <ConfirmDialog
        open={Boolean(taskToDelete)}
        onClose={() => setTaskToDelete(null)}
        onConfirm={handleDeleteTask}
        loading={Boolean(taskToDelete && busyId === taskToDelete.id)}
        title="Supprimer cette tâche ?"
        message={
          taskToDelete
            ? `Voulez-vous supprimer « ${taskToDelete.title} » ? Cette action est irréversible.`
            : ''
        }
        confirmLabel="Supprimer"
      />
    </div>
  );
}
