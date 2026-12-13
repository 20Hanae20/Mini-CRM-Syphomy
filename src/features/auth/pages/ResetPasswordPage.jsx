import { useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { AlertCircle, ArrowLeft, CheckCircle2, KeyRound, ShieldAlert } from 'lucide-react';
import { Button, Input } from '../../../shared/ui/index.js';
import { validatePassword } from '../../../shared/utils/validators.js';
import { AuthShell } from '../components/AuthShell.jsx';
import { authService } from '../services/authService.js';

export function ResetPasswordPage() {
  const [searchParams] = useSearchParams();
  const token = searchParams.get('token') || '';

  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [fieldErrors, setFieldErrors] = useState({});
  const [serverError, setServerError] = useState(null);
  const [submitting, setSubmitting] = useState(false);
  const [done, setDone] = useState(false);

  const validate = () => {
    const errors = {};
    const pwdCheck = validatePassword(password);
    if (!pwdCheck.valid) errors.password = pwdCheck.message;
    if (confirmPassword !== password) {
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
      await authService.resetPassword({ token, password, confirmPassword });
      setDone(true);
    } catch (err) {
      setServerError(err);
    } finally {
      setSubmitting(false);
    }
  };

  const isTokenRejected =
    !token ||
    Boolean(serverError?.details?.reason) ||
    /lien|expir|utilisé|invalide/i.test(serverError?.message || '');

  return (
    <AuthShell
      title="Réinitialiser le mot de passe"
      subtitle="Choisissez un nouveau mot de passe sécurisé pour votre compte AtlasCRM."
    >
      {done ? (
        <div className="py-4 text-center space-y-4">
          <div className="w-12 h-12 mx-auto rounded-2xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
            <CheckCircle2 className="w-6 h-6" aria-hidden="true" />
          </div>
          <div className="space-y-1.5">
            <h3 className="text-base font-semibold text-[var(--text-primary)]">
              Mot de passe mis à jour
            </h3>
            <p className="text-sm text-[var(--text-secondary)]">
              Votre nouveau mot de passe est actif. Vous pouvez vous connecter.
            </p>
          </div>
          <Link to="/login" className="block pt-2">
            <Button className="w-full" size="lg">
              Se connecter
            </Button>
          </Link>
        </div>
      ) : !token ? (
        <div className="py-3 space-y-4 text-center">
          <div
            role="alert"
            className="flex items-start gap-3 p-3.5 rounded-xl border bg-rose-500/10 border-rose-500/30 text-rose-700 dark:text-rose-300 text-left text-sm"
          >
            <AlertCircle className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
            <div className="space-y-0.5">
              <p className="font-medium">Lien invalide ou expiré</p>
              <p className="text-xs opacity-90">
                Ce lien de réinitialisation est manquant ou n’est plus valide.
              </p>
            </div>
          </div>
          <Link to="/mot-de-passe-oublie" className="block">
            <Button className="w-full">Demander un nouveau lien</Button>
          </Link>
          <Link
            to="/login"
            className="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)]"
          >
            <ArrowLeft className="w-3.5 h-3.5" aria-hidden="true" />
            <span>Retour à la connexion</span>
          </Link>
        </div>
      ) : (
        <form onSubmit={handleSubmit} noValidate className="space-y-4">
          {serverError ? (
            <div
              role="alert"
              className={`space-y-2.5 p-3.5 rounded-xl border text-sm ${
                serverError.status === 429
                  ? 'bg-amber-500/10 border-amber-500/30 text-amber-800 dark:text-amber-300'
                  : 'bg-rose-500/10 border-rose-500/30 text-rose-700 dark:text-rose-300'
              }`}
            >
              <div className="flex items-start gap-3">
                {serverError.status === 429 ? (
                  <ShieldAlert className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
                ) : (
                  <AlertCircle className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
                )}
                <div className="space-y-0.5">
                  <p className="font-medium">
                    {serverError.status === 429
                      ? 'Trop de tentatives (429)'
                      : 'Lien invalide ou expiré'}
                  </p>
                  <p className="text-xs opacity-90">{serverError.message}</p>
                </div>
              </div>
              {isTokenRejected ? (
                <Link to="/mot-de-passe-oublie" className="block">
                  <Button type="button" variant="secondary" size="sm" className="w-full">
                    Demander un nouveau lien
                  </Button>
                </Link>
              ) : null}
            </div>
          ) : null}

          <Input
            label="Nouveau mot de passe"
            type={showPassword ? 'text' : 'password'}
            name="password"
            autoComplete="new-password"
            placeholder="••••••••"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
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
            label="Confirmer le nouveau mot de passe"
            type={showPassword ? 'text' : 'password'}
            name="confirmPassword"
            autoComplete="new-password"
            placeholder="••••••••"
            value={confirmPassword}
            onChange={(e) => setConfirmPassword(e.target.value)}
            error={fieldErrors.confirmPassword}
            required
          />

          <Button type="submit" className="w-full" size="lg" loading={submitting}>
            <KeyRound className="w-4 h-4" aria-hidden="true" />
            <span>Enregistrer le nouveau mot de passe</span>
          </Button>

          <div className="pt-2 text-center">
            <Link
              to="/login"
              className="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)]"
            >
              <ArrowLeft className="w-3.5 h-3.5" aria-hidden="true" />
              <span>Retour à la connexion</span>
            </Link>
          </div>
        </form>
      )}
    </AuthShell>
  );
}
