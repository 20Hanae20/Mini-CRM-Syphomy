import { useState } from 'react';
import { Calendar, Mail, MessageSquare, Phone, Plus, Trash2, Users } from 'lucide-react';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import { Button, Card, ConfirmDialog, Input, Select } from '../../../shared/ui/index.js';
import { formatDateTimeCasablanca } from '../../../shared/utils/formatters.js';
import { interactionsService } from '../services/interactionsService.js';

const TYPE_META = {
  CALL: { label: 'Appel', icon: Phone },
  EMAIL: { label: 'Email', icon: Mail },
  MEETING: { label: 'Réunion', icon: Users },
  NOTE: { label: 'Note interne', icon: MessageSquare },
};

export function LeadInteractionsSection({ leadId, interactions = [], users = [], onChanged }) {
  const { toast } = useToast();
  const [type, setType] = useState('CALL');
  const [direction, setDirection] = useState('OUTBOUND');
  const [summary, setSummary] = useState('');
  const [withFollowUp, setWithFollowUp] = useState(false);
  const [followUpDueAt, setFollowUpDueAt] = useState('');
  const [followUpNote, setFollowUpNote] = useState('');
  const [saving, setSaving] = useState(false);
  const [deleteTarget, setDeleteTarget] = useState(null);

  const handleAdd = async (e) => {
    e.preventDefault();
    if (!summary.trim()) {
      toast.error('Veuillez décrire l’échange.');
      return;
    }
    setSaving(true);
    try {
      const res = await interactionsService.create(leadId, {
        type,
        direction: type === 'NOTE' ? 'INTERNAL' : direction,
        summary,
        followUpDueAt: withFollowUp && followUpDueAt ? followUpDueAt : null,
        followUpNote,
      });
      toast.success(
        res.lead?.stageId === 2 && type !== 'NOTE'
          ? 'Interaction ajoutée (lead passé à « Contacté »).'
          : 'Interaction enregistrée.',
      );
      setSummary('');
      setFollowUpDueAt('');
      setFollowUpNote('');
      setWithFollowUp(false);
      onChanged?.();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async () => {
    if (!deleteTarget) return;
    setSaving(true);
    try {
      await interactionsService.remove(deleteTarget.id);
      toast.success('Interaction supprimée.');
      setDeleteTarget(null);
      onChanged?.();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setSaving(false);
    }
  };

  const findUserName = (uid) => {
    const u = users.find((item) => item.id === uid);
    return u ? `${u.firstName} ${u.lastName}` : 'Équipe';
  };

  return (
    <Card className="space-y-6">
      <div>
        <h3 className="text-base font-semibold text-[var(--text-primary)]">
          Timeline des interactions ({interactions.length})
        </h3>
        <p className="text-xs text-[var(--text-muted)]">
          Un appel ou email sortant sur un lead « Nouveau » le passe automatiquement à « Contacté ».
        </p>
      </div>

      <form
        onSubmit={handleAdd}
        className="p-4 rounded-xl bg-[var(--bg-surface-muted)]/50 border border-[var(--border-subtle)] space-y-3"
      >
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <Select
            label="Type d’échange"
            value={type}
            onChange={(e) => setType(e.target.value)}
            options={[
              { value: 'CALL', label: 'Appel téléphonique' },
              { value: 'EMAIL', label: 'Email' },
              { value: 'MEETING', label: 'Réunion / Visio' },
              { value: 'NOTE', label: 'Note interne' },
            ]}
          />
          {type !== 'NOTE' ? (
            <Select
              label="Sens"
              value={direction}
              onChange={(e) => setDirection(e.target.value)}
              options={[
                { value: 'OUTBOUND', label: 'Sortant (vers le lead)' },
                { value: 'INBOUND', label: 'Entrant (du lead)' },
              ]}
            />
          ) : null}
        </div>

        <Input
          label="Compte-rendu"
          value={summary}
          onChange={(e) => setSummary(e.target.value)}
          placeholder="Ex. Présentation du devis et validation du budget..."
          required
        />

        <label className="inline-flex items-center gap-2 text-xs font-medium text-[var(--text-secondary)] cursor-pointer">
          <input
            type="checkbox"
            checked={withFollowUp}
            onChange={(e) => setWithFollowUp(e.target.checked)}
          />
          <span>Programmer une relance associée</span>
        </label>

        {withFollowUp ? (
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Input
              label="Date & heure de relance"
              type="datetime-local"
              value={followUpDueAt}
              onChange={(e) => setFollowUpDueAt(e.target.value)}
              required
            />
            <Input
              label="Objet de la relance"
              value={followUpNote}
              onChange={(e) => setFollowUpNote(e.target.value)}
              placeholder="Rappeler pour validation"
            />
          </div>
        ) : null}

        <div className="flex justify-end">
          <Button type="submit" size="sm" loading={saving}>
            <Plus className="w-3.5 h-3.5" aria-hidden="true" />
            Ajouter l’interaction
          </Button>
        </div>
      </form>

      <div className="divide-y divide-[var(--border-subtle)]">
        {interactions.length === 0 ? (
          <p className="py-6 text-center text-xs text-[var(--text-muted)]">
            Aucune interaction enregistrée pour ce lead.
          </p>
        ) : (
          interactions.map((item) => {
            const meta = TYPE_META[item.type] || TYPE_META.NOTE;
            const Icon = meta.icon;
            return (
              <div key={item.id} className="py-3.5 flex items-start justify-between gap-3">
                <div className="flex items-start gap-3 min-w-0">
                  <div className="w-8 h-8 rounded-lg bg-[var(--bg-surface-muted)] text-[var(--text-secondary)] flex items-center justify-center shrink-0 mt-0.5">
                    <Icon className="w-4 h-4" aria-hidden="true" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-xs font-semibold text-[var(--text-primary)]">
                      {meta.label} ·{' '}
                      <span className="font-normal text-[var(--text-muted)]">
                        {item.direction === 'OUTBOUND'
                          ? 'Sortant'
                          : item.direction === 'INBOUND'
                            ? 'Entrant'
                            : 'Interne'}{' '}
                        par {findUserName(item.userId)}
                      </span>
                    </p>
                    <p className="mt-1 text-sm text-[var(--text-secondary)]">{item.summary}</p>
                    <p className="mt-1 inline-flex items-center gap-1 text-[11px] text-[var(--text-muted)] tabular-nums">
                      <Calendar className="w-3 h-3" aria-hidden="true" />
                      {formatDateTimeCasablanca(item.createdAt)}
                    </p>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={() => setDeleteTarget(item)}
                  aria-label="Supprimer cette interaction"
                  className="p-1.5 rounded-lg text-[var(--text-muted)] hover:text-rose-600 cursor-pointer"
                >
                  <Trash2 className="w-3.5 h-3.5" />
                </button>
              </div>
            );
          })
        )}
      </div>

      <ConfirmDialog
        open={Boolean(deleteTarget)}
        onClose={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        loading={saving}
        title="Supprimer cette interaction ?"
        message="Cette entrée sera définitivement retirée de la timeline du lead."
        confirmLabel="Supprimer"
      />
    </Card>
  );
}
