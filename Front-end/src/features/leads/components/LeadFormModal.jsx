import { useEffect, useState } from 'react';
import { AlertTriangle } from 'lucide-react';
import { useAuth } from '../../auth/index.js';
import { usersService } from '../../users/index.js';
import { LEAD_SOURCES, ROLES } from '../../../shared/theme/tokens.js';
import { Button, Input, Modal, Select } from '../../../shared/ui/index.js';
import { formatMAD, getLeadDisplayName } from '../../../shared/utils/formatters.js';
import { validateLeadContact } from '../../../shared/utils/validators.js';
import { leadsService } from '../services/leadsService.js';

export function LeadFormModal({
  open,
  onClose,
  initialLead = null,
  onSaved,
}) {
  const { isAdmin } = useAuth();
  const [commercials, setCommercials] = useState([]);
  const [form, setForm] = useState({
    firstName: '',
    lastName: '',
    company: '',
    email: '',
    phone: '',
    city: 'Casablanca',
    country: 'Maroc',
    source: LEAD_SOURCES[0],
    estimatedAmount: '25000',
    assigneeId: '',
    notes: '',
  });
  const [errors, setErrors] = useState({});
  const [saving, setSaving] = useState(false);
  const [duplicateLead, setDuplicateLead] = useState(null);
  const [serverError, setServerError] = useState('');

  useEffect(() => {
    if (initialLead) {
      setForm({
        firstName: initialLead.firstName || '',
        lastName: initialLead.lastName || '',
        company: initialLead.company || '',
        email: initialLead.email || '',
        phone: initialLead.phone || '',
        city: initialLead.city || 'Casablanca',
        country: initialLead.country || 'Maroc',
        source: initialLead.source || LEAD_SOURCES[0],
        estimatedAmount: String(initialLead.estimatedAmount ?? 0),
        assigneeId: initialLead.assigneeId || '',
        notes: initialLead.notes || '',
      });
    } else {
      setForm({
        firstName: '',
        lastName: '',
        company: '',
        email: '',
        phone: '',
        city: 'Casablanca',
        country: 'Maroc',
        source: LEAD_SOURCES[0],
        estimatedAmount: '25000',
        assigneeId: '',
        notes: '',
      });
    }
    setErrors({});
    setDuplicateLead(null);
    setServerError('');
  }, [initialLead, open]);

  useEffect(() => {
    if (!open || !isAdmin || initialLead) return undefined;
    let active = true;
    usersService
      .list()
      .then((list) => {
        if (!active) return;
        setCommercials(
          (Array.isArray(list) ? list : []).filter(
            (u) => u.role === ROLES.COMMERCIAL && u.isActive,
          ),
        );
      })
      .catch(() => {
        if (active) setCommercials([]);
      });
    return () => {
      active = false;
    };
  }, [open, isAdmin, initialLead]);

  const validate = () => {
    const next = {};
    if (!form.firstName.trim()) next.firstName = 'Prénom requis.';
    if (!form.lastName.trim()) next.lastName = 'Nom requis.';
    const contactCheck = validateLeadContact({ email: form.email, phone: form.phone });
    if (!contactCheck.valid) {
      next.contact = contactCheck.message;
    }
    setErrors(next);
    return Object.keys(next).length === 0;
  };

  const submitPayload = async (forceDuplicate = false) => {
    if (!validate()) return;
    setSaving(true);
    setServerError('');
    try {
      const { assigneeId, ...restForm } = form;
      const payload = {
        ...restForm,
        estimatedAmount: Number(form.estimatedAmount || 0),
        forceDuplicate,
        ...(isAdmin && !initialLead && assigneeId ? { assigneeId } : {}),
      };
      const saved = initialLead
        ? await leadsService.update(initialLead.id, { ...payload, version: initialLead.version })
        : await leadsService.create(payload);
      onSaved(saved, Boolean(initialLead));
      onClose();
    } catch (err) {
      if (err.status === 409 && err.details?.existingLead) {
        setDuplicateLead(err.details.existingLead);
      } else if (err.status === 409) {
        setServerError(
          'Ce lead a été modifié entre-temps. Rechargez sa fiche avant de réessayer.',
        );
      } else {
        setServerError(err.message);
      }
    } finally {
      setSaving(false);
    }
  };

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={initialLead ? `Modifier · ${getLeadDisplayName(initialLead)}` : 'Nouveau lead'}
      description="Au moins un email ou un téléphone marocain (+212) est obligatoire."
      maxWidth="max-w-2xl"
    >
      <form
        onSubmit={(e) => {
          e.preventDefault();
          submitPayload(false);
        }}
        className="space-y-4"
      >
        {duplicateLead ? (
          <div
            role="alert"
            className="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 space-y-2"
          >
            <div className="flex items-start gap-2.5 text-amber-800 dark:text-amber-300">
              <AlertTriangle className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
              <div className="text-xs space-y-1">
                <p className="font-semibold">Doublon détecté (409)</p>
                <p>
                  Un lead existe déjà avec ces coordonnées :{' '}
                  <strong>{duplicateLead.company}</strong> ({duplicateLead.firstName}{' '}
                  {duplicateLead.lastName} · {duplicateLead.city} ·{' '}
                  {formatMAD(duplicateLead.estimatedAmount)}).
                </p>
              </div>
            </div>
            {isAdmin ? (
              <div className="flex justify-end">
                <Button
                  type="button"
                  size="sm"
                  variant="secondary"
                  loading={saving}
                  onClick={() => submitPayload(true)}
                >
                  {initialLead ? 'Forcer la modification (Admin)' : 'Forcer la création (Admin)'}
                </Button>
              </div>
            ) : null}
          </div>
        ) : null}

        {serverError ? (
          <p role="alert" className="text-xs text-rose-600 dark:text-rose-400">
            {serverError}
          </p>
        ) : null}

        {errors.contact ? (
          <p role="alert" className="text-xs text-rose-600 dark:text-rose-400">
            {errors.contact}
          </p>
        ) : null}

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Input
            label="Prénom"
            value={form.firstName}
            onChange={(e) => setForm((f) => ({ ...f, firstName: e.target.value }))}
            error={errors.firstName}
            required
          />
          <Input
            label="Nom"
            value={form.lastName}
            onChange={(e) => setForm((f) => ({ ...f, lastName: e.target.value }))}
            error={errors.lastName}
            required
          />
        </div>

        <Input
          label="Entreprise"
          value={form.company}
          onChange={(e) => setForm((f) => ({ ...f, company: e.target.value }))}
          placeholder="Ex. Atlas Digital Studio"
        />

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Input
            label="Email"
            type="email"
            value={form.email}
            onChange={(e) => setForm((f) => ({ ...f, email: e.target.value }))}
            placeholder="contact@entreprise.ma"
          />
          <Input
            label="Téléphone (+212)"
            value={form.phone}
            onChange={(e) => setForm((f) => ({ ...f, phone: e.target.value }))}
            placeholder="+212 6 12 34 56 78"
          />
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <Input
            label="Ville"
            value={form.city}
            onChange={(e) => setForm((f) => ({ ...f, city: e.target.value }))}
          />
          <Input
            label="Pays"
            value={form.country}
            onChange={(e) => setForm((f) => ({ ...f, country: e.target.value }))}
          />
          <Input
            label="Montant estimé (MAD)"
            type="number"
            min="0"
            step="500"
            value={form.estimatedAmount}
            onChange={(e) => setForm((f) => ({ ...f, estimatedAmount: e.target.value }))}
          />
        </div>

        <div className={`grid grid-cols-1 ${isAdmin && !initialLead ? 'sm:grid-cols-2' : ''} gap-4`}>
          <Select
            label="Source d’acquisition"
            value={form.source}
            onChange={(e) => setForm((f) => ({ ...f, source: e.target.value }))}
            options={LEAD_SOURCES.map((s) => ({ value: s, label: s }))}
          />
          {isAdmin && !initialLead ? (
            <Select
              label="Commercial assigné"
              value={form.assigneeId}
              onChange={(e) => setForm((f) => ({ ...f, assigneeId: e.target.value }))}
              options={[
                { value: '', label: 'Attribution automatique (règle active)' },
                ...commercials.map((c) => ({
                  value: c.id,
                  label: `${c.firstName} ${c.lastName}`,
                })),
              ]}
            />
          ) : null}
        </div>

        <div className="flex flex-col gap-1.5">
          <label htmlFor="lead-notes" className="text-sm font-medium text-[var(--text-primary)]">
            Notes
          </label>
          <textarea
            id="lead-notes"
            rows={3}
            value={form.notes}
            onChange={(e) => setForm((f) => ({ ...f, notes: e.target.value }))}
            className="w-full p-3 rounded-xl bg-[var(--bg-surface)] text-sm text-[var(--text-primary)] border border-[var(--border-subtle)] focus:border-indigo-500"
            placeholder="Contexte du besoin, budget, échéance..."
          />
        </div>

        <div className="pt-2 flex justify-end gap-3">
          <Button variant="secondary" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" loading={saving}>
            {initialLead ? 'Enregistrer les modifications' : 'Créer le lead'}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
