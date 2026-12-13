import { useState } from 'react';
import { Link } from 'react-router-dom';
import { AlertCircle, ArrowLeft, CheckCircle2, ShieldAlert, UserPlus } from 'lucide-react';
import { Button, Input } from '../../../shared/ui/index.js';
import { isValidEmail, validatePassword } from '../../../shared/utils/validators.js';
import { AuthShell } from '../components/AuthShell.jsx';
import { authService } from '../services/authService.js';

export function RegisterPage() {
  const [form, setForm] = useState({
    firstName: '',
    lastName: '',
    email: '',
    password: '',
    confirmPassword: '',
  });
  const [showPassword, setShowPassword] = useState(false);
  const [fieldErrors, setFieldErrors] = useState({});
  const [serverError, setServerError] = useState(null);
  const [submitting, setSubmitting] = useState(false);
  const [submittedMessage, setSubmittedMessage] = useState('');

  const validate = () => {
    const errors = {};
    if (!form.firstName.trim()) errors.firstName = 'Le prénom est requis.';
    if (!form.lastName.trim()) errors.lastName = 'Le nom est requis.';
    if (!form.email.trim()) {
      errors.email = 'L’adresse email est requise.';
    } else if (!isValidEmail(form.email)) {
      errors.email = 'Saisissez une adresse email valide.';
    }

    const pwdCheck = validatePassword(form.password);
    if (!pwdCheck.valid) {
      errors.password = pwdCheck.message;
    }
    if (form.confirmPassword !== form.password) {
      errors.confirmPassword = 'La confirmation du mot de passe ne correspond pas.';
    }

    setFieldErrors(errors);
    return Object.keys(errors).length === 0;
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setServerError(null);
    if (!validate()) return;

    setSubmitting(true);
    try {
      const res = await authService.register({
        firstName: form.firstName.trim(),
        lastName: form.lastName.trim(),
        email: form.email.trim(),
        password: form.password,
        confirmPassword: form.confirmPassword,
      });
      setSubmittedMessage(
        res?.message || 'Votre demande doit être validée par un administrateur.',
      );
    } catch (err) {
      setServerError(err);
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <AuthShell
      title="Créer un compte commercial"
      subtitle="Renseignez vos informations pour demander un accès à AtlasCRM."
    >
      {submittedMessage ? (
        <div className="py-4 text-center space-y-4">
          <div className="w-12 h-12 mx-auto rounded-2xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
            <CheckCircle2 className="w-6 h-6" aria-hidden="true" />
          </div>
          <div className="space-y-1.5">
            <h3 className="text-base font-semibold text-[var(--text-primary)]">
              Demande enregistrée
            </h3>
            <p className="text-sm text-[var(--text-secondary)] leading-relaxed">
              {submittedMessage}
            </p>
          </div>
          <div className="pt-2">
            <Link to="/login">
              <Button variant="secondary" className="w-full">
                <ArrowLeft className="w-4 h-4" aria-hidden="true" />
                Retour à la connexion
              </Button>
            </Link>
          </div>
        </div>
      ) : (
        <form onSubmit={handleSubmit} noValidate className="space-y-4">
          {serverError ? (
            <div
              role="alert"
              className={`flex items-start gap-3 p-3.5 rounded-xl border text-sm ${
                serverError.status === 429
                  ? 'bg-amber-500/10 border-amber-500/30 text-amber-800 dark:text-amber-300'
                  : 'bg-rose-500/10 border-rose-500/30 text-rose-700 dark:text-rose-300'
              }`}
            >
              {serverError.status === 429 ? (
                <ShieldAlert className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
              ) : (
                <AlertCircle className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
              )}
              <div className="space-y-0.5">
                <p className="font-medium">
                  {serverError.status === 429
                    ? 'Trop de demandes (429)'
                    : 'Données invalides (422)'}
                </p>
                <p className="text-xs opacity-90">{serverError.message}</p>
              </div>
            </div>
          ) : null}

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <Input
              label="Prénom"
              name="firstName"
              autoComplete="given-name"
              placeholder="Ex. Salma"
              value={form.firstName}
              onChange={(e) => setForm((f) => ({ ...f, firstName: e.target.value }))}
              error={fieldErrors.firstName}
              required
            />
            <Input
              label="Nom"
              name="lastName"
              autoComplete="family-name"
              placeholder="Ex. El Fassi"
              value={form.lastName}
              onChange={(e) => setForm((f) => ({ ...f, lastName: e.target.value }))}
              error={fieldErrors.lastName}
              required
            />
          </div>

          <Input
            label="Adresse email professionnelle"
            type="email"
            name="email"
            autoComplete="email"
            placeholder="nom@entreprise.ma"
            value={form.email}
            onChange={(e) => setForm((f) => ({ ...f, email: e.target.value }))}
            error={fieldErrors.email}
            required
          />

          <Input
            label="Mot de passe"
            type={showPassword ? 'text' : 'password'}
            name="password"
            autoComplete="new-password"
            placeholder="••••••••"
            value={form.password}
            onChange={(e) => setForm((f) => ({ ...f, password: e.target.value }))}
            error={fieldErrors.password}
            hint="Minimum 8 caractères, dont 1 majuscule et 1 chiffre."
            rightAction={
              <button
                type="button"
                onClick={() => setShowPassword((prev) => !prev)}
                aria-label={showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}
                className="px-2.5 py-1 rounded-lg text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]/60 cursor-pointer"
              >
                {showPassword ? 'Masquer' : 'Afficher'}
              </button>
            }
            required
          />

          <Input
            label="Confirmer le mot de passe"
            type={showPassword ? 'text' : 'password'}
            name="confirmPassword"
            autoComplete="new-password"
            placeholder="••••••••"
            value={form.confirmPassword}
            onChange={(e) => setForm((f) => ({ ...f, confirmPassword: e.target.value }))}
            error={fieldErrors.confirmPassword}
            required
          />

          <Button type="submit" className="w-full" size="lg" loading={submitting}>
            <UserPlus className="w-4 h-4" aria-hidden="true" />
            <span>Créer mon compte</span>
          </Button>

          <div className="pt-2 text-center">
            <Link
              to="/login"
              className="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)]"
            >
              <ArrowLeft className="w-3.5 h-3.5" aria-hidden="true" />
              <span>Déjà un compte ? Se connecter</span>
            </Link>
          </div>
        </form>
      )}
    </AuthShell>
  );
}
