import { useEffect, useState } from 'react';
import { ROLES } from '../../../shared/theme/tokens.js';
import { Button, Input, Modal, Select } from '../../../shared/ui/index.js';
import { isValidEmail, isValidPhoneMA, validatePassword } from '../../../shared/utils/validators.js';

export function UserFormModal({ open, onClose, initialUser = null, onSubmit, loading = false }) {
  const [form, setForm] = useState({
    firstName: '',
    lastName: '',
    email: '',
    password: '',
    phone: '',
    city: 'Casablanca',
    role: ROLES.COMMERCIAL,
  });
  const [errors, setErrors] = useState({});

  useEffect(() => {
    if (initialUser) {
      setForm({
        firstName: initialUser.firstName || '',
        lastName: initialUser.lastName || '',
        email: initialUser.email || '',
        password: '',
        phone: initialUser.phone || '',
        city: initialUser.city || 'Casablanca',
        role: initialUser.role || ROLES.COMMERCIAL,
      });
    } else {
      setForm({
        firstName: '',
        lastName: '',
        email: '',
        password: '',
        phone: '',
        city: 'Casablanca',
        role: ROLES.COMMERCIAL,
      });
    }
    setErrors({});
  }, [initialUser, open]);

  const handleSubmit = (e) => {
    e.preventDefault();
    const next = {};
    if (!form.firstName.trim()) next.firstName = 'Le prénom est requis.';
    if (!form.lastName.trim()) next.lastName = 'Le nom est requis.';
    if (!initialUser && !isValidEmail(form.email)) next.email = 'Adresse email invalide.';
    if (!initialUser) {
      const pwdCheck = validatePassword(form.password);
      if (!pwdCheck.valid) {
        next.password = pwdCheck.message;
      }
    }
    if (form.phone && !isValidPhoneMA(form.phone)) {
      next.phone = 'Téléphone marocain invalide (ex. +212 6 12 34 56 78).';
    }
    setErrors(next);
    if (Object.keys(next).length > 0) return;

    if (initialUser) {
      const { password: _unused, ...updatePayload } = form;
      onSubmit(updatePayload);
    } else {
      onSubmit(form);
    }
  };

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={initialUser ? 'Modifier le compte utilisateur' : 'Nouvel utilisateur CRM'}
      description="Définissez les coordonnées et le rôle d’accès dans Yallead."
    >
      <form onSubmit={handleSubmit} noValidate className="space-y-4">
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
          label="Email professionnel"
          type="email"
          disabled={Boolean(initialUser)}
          value={form.email}
          onChange={(e) => setForm((f) => ({ ...f, email: e.target.value }))}
          error={errors.email}
          placeholder="prenom.nom@yallead.ma"
          required
        />
        {!initialUser ? (
          <Input
            label="Mot de passe initial"
            type="password"
            value={form.password}
            onChange={(e) => setForm((f) => ({ ...f, password: e.target.value }))}
            error={errors.password}
            hint="Minimum 8 caractères, dont 1 majuscule et 1 chiffre."
            placeholder="••••••••"
            required
          />
        ) : null}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <Input
            label="Téléphone (+212)"
            value={form.phone}
            onChange={(e) => setForm((f) => ({ ...f, phone: e.target.value }))}
            error={errors.phone}
            placeholder="+212 6 61 00 00 00"
          />
          <Input
            label="Ville"
            value={form.city}
            onChange={(e) => setForm((f) => ({ ...f, city: e.target.value }))}
            placeholder="Casablanca"
          />
        </div>
        <Select
          label="Rôle"
          value={form.role}
          onChange={(e) => setForm((f) => ({ ...f, role: e.target.value }))}
          options={[
            { value: ROLES.COMMERCIAL, label: 'Commercial' },
            { value: ROLES.ADMIN, label: 'Administrateur' },
          ]}
        />
        <div className="pt-2 flex justify-end gap-3">
          <Button variant="secondary" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" loading={loading}>
            {initialUser ? 'Enregistrer' : 'Créer le compte'}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
