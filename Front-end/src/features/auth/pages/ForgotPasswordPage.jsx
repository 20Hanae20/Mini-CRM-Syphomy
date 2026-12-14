import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { AlertCircle, ArrowLeft, MailCheck, Send, ShieldAlert } from 'lucide-react';
import { API_MODE } from '../../../shared/api/httpClient.js';
import { Button, Input } from '../../../shared/ui/index.js';
import { isValidEmail } from '../../../shared/utils/validators.js';
import { AuthShell } from '../components/AuthShell.jsx';
import { authService } from '../services/authService.js';

export function ForgotPasswordPage() {
  const { t } = useTranslation();
  const [email, setEmail] = useState('');
  const [fieldErrorKey, setFieldErrorKey] = useState('');
  const [serverError, setServerError] = useState(null);
  const [submitting, setSubmitting] = useState(false);
  const [result, setResult] = useState(null);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setServerError(null);
    if (!email.trim() || !isValidEmail(email)) {
      setFieldErrorKey('common.validation.emailInvalid');
      return;
    }
    setFieldErrorKey('');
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
      title={t('auth.forgotPassword.title')}
      subtitle={t('auth.forgotPassword.subtitle')}
    >
      {result ? (
        <div className="py-3 space-y-4 text-center">
          <div className="w-12 h-12 mx-auto rounded-2xl bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
            <MailCheck className="w-6 h-6" aria-hidden="true" />
          </div>
          <p className="text-sm font-medium text-[var(--text-primary)]">
            {t('auth.forgotPassword.successMessage')}
          </p>

          {API_MODE === 'mock' && result.resetUrl ? (
            <div className="p-3.5 rounded-xl bg-indigo-500/8 border border-indigo-500/25 text-start space-y-1.5">
              <p className="text-[11px] font-semibold text-indigo-700 dark:text-indigo-300">
                {t('auth.forgotPassword.mockLinkTitle')}
              </p>
              <Link
                dir="ltr"
                to={result.resetUrl}
                className="block text-xs font-mono text-indigo-600 dark:text-indigo-400 underline break-all text-left rtl:text-right"
              >
                {result.resetUrl}
              </Link>
            </div>
          ) : null}

          <div className="pt-2">
            <Link to="/login">
              <Button variant="secondary" className="w-full">
                <ArrowLeft className="w-4 h-4 rtl:rotate-180" aria-hidden="true" />
                {t('auth.forgotPassword.backToLogin')}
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
                    ? t('auth.forgotPassword.rateLimitedTitle')
                    : t('auth.forgotPassword.inputErrorTitle')}
                </p>
                <p className="text-xs opacity-90">
                  {serverError.status === 429
                    ? t('auth.forgotPassword.rateLimitedMessage')
                    : serverError.message || t('common.errors.validationFailed')}
                </p>
              </div>
            </div>
          ) : null}

          <Input
            dir="ltr"
            label={t('auth.forgotPassword.emailLabel')}
            type="email"
            name="email"
            autoComplete="email"
            placeholder={t('auth.forgotPassword.emailPlaceholder')}
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            error={fieldErrorKey ? t(fieldErrorKey) : undefined}
            className="text-left"
            required
          />

          <Button type="submit" className="w-full" size="lg" loading={submitting}>
            <Send className="w-4 h-4 rtl:-scale-x-100" aria-hidden="true" />
            <span>{t('auth.forgotPassword.submit')}</span>
          </Button>

          <div className="pt-2 text-center">
            <Link
              to="/login"
              className="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)]"
            >
              <ArrowLeft className="w-3.5 h-3.5 rtl:rotate-180" aria-hidden="true" />
              <span>{t('auth.forgotPassword.backToLogin')}</span>
            </Link>
          </div>
        </form>
      )}
    </AuthShell>
  );
}
