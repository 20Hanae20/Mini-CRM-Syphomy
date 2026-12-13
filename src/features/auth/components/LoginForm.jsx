import { useState } from 'react';
import { Link } from 'react-router-dom';
import { AlertCircle, ArrowRight, ShieldAlert } from 'lucide-react';
import { Button, Input } from '../../../shared/ui/index.js';
import { isValidEmail, validatePassword } from '../../../shared/utils/validators.js';

export function LoginForm({ onSubmit, submitting = false, serverError = null }) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [fieldErrors, setFieldErrors] = useState({});

  const validate = () => {
    const nextErrors = {};
    if (!email.trim()) {
      nextErrors.email = 'L’adresse email est requise.';
    } else if (!isValidEmail(email)) {
      nextErrors.email = 'Saisissez une adresse email valide.';
    }

    const pwdCheck = validatePassword(password);
    if (!pwdCheck.valid) {
      nextErrors.password = pwdCheck.message;
    }

    setFieldErrors(nextErrors);
    return Object.keys(nextErrors).length === 0;
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    if (!validate()) return;
    onSubmit({ email: email.trim(), password });
  };

  const fillDemo = (demoEmail, demoPassword) => {
    setEmail(demoEmail);
    setPassword(demoPassword);
    setFieldErrors({});
  };

  return (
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
                ? 'Accès temporairement limité (429)'
                : serverError.status === 403
                  ? 'Compte inactif'
                  : 'Échec de connexion (401)'}
            </p>
            <p className="text-xs opacity-90">{serverError.message}</p>
          </div>
        </div>
      ) : null}

      <Input
        label="Adresse email professionnelle"
        type="email"
        name="email"
        autoComplete="email"
        placeholder="nom@entreprise.ma"
        value={email}
        onChange={(e) => setEmail(e.target.value)}
        error={fieldErrors.email}
        required
      />

      <Input
        label="Mot de passe"
        type={showPassword ? 'text' : 'password'}
        name="password"
        autoComplete="current-password"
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

      <div className="flex items-center justify-between gap-2 text-xs">
        <Link
          to="/inscription"
          className="font-medium text-indigo-600 dark:text-indigo-400 hover:underline"
        >
          Créer un compte
        </Link>
        <Link
          to="/mot-de-passe-oublie"
          className="font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:underline"
        >
          Mot de passe oublié ?
        </Link>
      </div>

      <Button type="submit" className="w-full" size="lg" loading={submitting}>
        <span>Se connecter à l’espace CRM</span>
        <ArrowRight className="w-4 h-4" aria-hidden="true" />
      </Button>

      <div className="pt-3 border-t border-[var(--border-subtle)]">
        <p className="text-xs font-medium text-[var(--text-muted)] mb-2.5">
          Comptes de démonstration
        </p>
        <div className="grid grid-cols-2 gap-2.5">
          <button
            type="button"
            onClick={() => fillDemo('admin@crm.ma', 'Admin123')}
            className={`px-3.5 py-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer ${
              email === 'admin@crm.ma'
                ? 'border-indigo-500 bg-indigo-500/12 ring-2 ring-indigo-500/20'
                : 'border-indigo-500/20 bg-indigo-500/6 hover:bg-indigo-500/12'
            }`}
          >
            <span className="block text-xs font-semibold text-[var(--text-primary)]">
              Administrateur
            </span>
            <span className="block text-[11px] text-indigo-600 dark:text-indigo-400 truncate">
              admin@crm.ma
            </span>
          </button>
          <button
            type="button"
            onClick={() => fillDemo('commercial@crm.ma', 'Commercial123')}
            className={`px-3.5 py-2.5 rounded-xl border text-left transition-all duration-150 cursor-pointer ${
              email === 'commercial@crm.ma'
                ? 'border-teal-500 bg-teal-500/12 ring-2 ring-teal-500/20'
                : 'border-teal-500/25 bg-teal-500/6 hover:bg-teal-500/12'
            }`}
          >
            <span className="block text-xs font-semibold text-[var(--text-primary)]">
              Commercial
            </span>
            <span className="block text-[11px] text-teal-700 dark:text-teal-400 truncate">
              commercial@crm.ma
            </span>
          </button>
        </div>
      </div>
    </form>
  );
}
