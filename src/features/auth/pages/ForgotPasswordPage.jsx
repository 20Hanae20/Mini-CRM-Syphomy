import { useState } from 'react';
import { Link } from 'react-router-dom';
import { AlertCircle, ArrowLeft, MailCheck, Send, ShieldAlert } from 'lucide-react';
import { API_MODE } from '../../../shared/api/httpClient.js';
import { Button, Input } from '../../../shared/ui/index.js';
import { isValidEmail } from '../../../shared/utils/validators.js';
import { AuthShell } from '../components/AuthShell.jsx';
import { authService } from '../services/authService.js';

export function ForgotPasswordPage() {
  const [email, setEmail] = useState('');
  const [fieldError, setFieldError] = useState('');
  const [serverError, setServerError] = useState(null);
  const [submitting, setSubmitting] = useState(false);
  const [result, setResult] = useState(null);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setServerError(null);
    if (!email.trim() || !isValidEmail(email)) {
      setFieldError('Saisissez une adresse email valide.');
      return;
    }
    setFieldError('');
    setSubmitting(true);
    try {
      const res = await authService.forgotPassword({ email: email.trim() });
      setResult(res);
    } catch (err) {
      setServerError(err);
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <AuthShell
      title="Mot de passe oublié"
      subtitle="Saisissez votre adresse email professionnelle pour recevoir un lien de réinitialisation."
    >
      {result ? (
        <div className="py-3 space-y-4 text-center">
          <div className="w-12 h-12 mx-auto rounded-2xl bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
            <MailCheck className="w-6 h-6" aria-hidden="true" />
          </div>
          <p className="text-sm font-medium text-[var(--text-primary)]">{result.message}</p>

          {API_MODE === 'mock' && result.resetUrl ? (
            <div className="p-3.5 rounded-xl bg-indigo-500/8 border border-indigo-500/25 text-left space-y-1.5">
              <p className="text-[11px] font-semibold text-indigo-700 dark:text-indigo-300">
                Lien de test (mode mock uniquement)
              </p>
              <Link
                to={result.resetUrl}
                className="block text-xs font-mono text-indigo-600 dark:text-indigo-400 underline break-all"
              >
                {result.resetUrl}
              </Link>
            </div>
          ) : null}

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
                  {serverError.status === 429 ? 'Trop de demandes (429)' : 'Erreur de saisie (422)'}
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
            error={fieldError}
            required
          />

          <Button type="submit" className="w-full" size="lg" loading={submitting}>
            <Send className="w-4 h-4" aria-hidden="true" />
            <span>Envoyer le lien de réinitialisation</span>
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
