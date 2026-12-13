import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link, useSearchParams } from 'react-router-dom';
import { AlertCircle, ArrowLeft, CheckCircle2, KeyRound, ShieldAlert } from 'lucide-react';
import { Button, Input } from '../../../shared/ui/index.js';
import { AuthShell } from '../components/AuthShell.jsx';
import { authService } from '../services/authService.js';
import { getTranslatedPasswordError, getTranslatedResetError } from '../utils/authErrorI18n.js';

export function ResetPasswordPage() {
  const { t } = useTranslation();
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
    const pwdErrorKey = getTranslatedPasswordError(password, (key) => key);
    if (pwdErrorKey) errors.password = pwdErrorKey;
    if (confirmPassword !== password) {
      errors.confirmPassword = 'common.validation.passwordConfirmMismatch';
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
      title={t('auth.resetPassword.title')}
      subtitle={t('auth.resetPassword.subtitle')}
    >
      {done ? (
        <div className="py-4 text-center space-y-4">
          <div className="w-12 h-12 mx-auto rounded-2xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
            <CheckCircle2 className="w-6 h-6" aria-hidden="true" />
          </div>
          <div className="space-y-1.5">
            <h3 className="text-base font-semibold text-[var(--text-primary)]">
              {t('auth.resetPassword.doneTitle')}
            </h3>
            <p className="text-sm text-[var(--text-secondary)]">
              {t('auth.resetPassword.doneSubtitle')}
            </p>
          </div>
          <Link to="/login" className="block pt-2">
            <Button className="w-full" size="lg">
              {t('auth.resetPassword.loginButton')}
            </Button>
          </Link>
        </div>
      ) : !token ? (
        <div className="py-3 space-y-4 text-center">
          <div
            role="alert"
            className="flex items-start gap-3 p-3.5 rounded-xl border bg-rose-500/10 border-rose-500/30 text-rose-700 dark:text-rose-300 text-start text-sm"
          >
            <AlertCircle className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
            <div className="space-y-0.5">
              <p className="font-medium">{t('auth.resetPassword.invalidLinkTitle')}</p>
              <p className="text-xs opacity-90">{t('auth.resetPassword.missingOrInvalidLink')}</p>
            </div>
          </div>
          <Link to="/mot-de-passe-oublie" className="block">
            <Button className="w-full">{t('auth.resetPassword.requestNewLink')}</Button>
          </Link>
          <Link
            to="/login"
            className="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)]"
          >
            <ArrowLeft className="w-3.5 h-3.5 rtl:rotate-180" aria-hidden="true" />
            <span>{t('auth.resetPassword.backToLogin')}</span>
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
                      ? t('auth.resetPassword.rateLimitedTitle')
                      : t('auth.resetPassword.invalidLinkTitle')}
                  </p>
                  <p className="text-xs opacity-90">{getTranslatedResetError(serverError, t)}</p>
                </div>
              </div>
              {isTokenRejected ? (
                <Link to="/mot-de-passe-oublie" className="block">
                  <Button type="button" variant="secondary" size="sm" className="w-full">
                    {t('auth.resetPassword.requestNewLink')}
                  </Button>
                </Link>
              ) : null}
            </div>
          ) : null}

          <Input
            dir="ltr"
            label={t('auth.resetPassword.newPasswordLabel')}
            type={showPassword ? 'text' : 'password'}
            name="password"
            autoComplete="new-password"
            placeholder="••••••••"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            error={fieldErrors.password ? t(fieldErrors.password) : undefined}
            hint={t('auth.resetPassword.passwordHint')}
            className="text-left"
            rightAction={
              <button
                type="button"
                onClick={() => setShowPassword((prev) => !prev)}
                aria-label={
                  showPassword ? t('auth.login.hidePasswordAria') : t('auth.login.showPasswordAria')
                }
                className="px-2.5 py-1 rounded-lg text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]/60 cursor-pointer"
              >
                {showPassword ? t('common.actions.hide') : t('common.actions.show')}
              </button>
            }
            required
          />

          <Input
            dir="ltr"
            label={t('auth.resetPassword.confirmNewPasswordLabel')}
            type={showPassword ? 'text' : 'password'}
            name="confirmPassword"
            autoComplete="new-password"
            placeholder="••••••••"
            value={confirmPassword}
            onChange={(e) => setConfirmPassword(e.target.value)}
            error={fieldErrors.confirmPassword ? t(fieldErrors.confirmPassword) : undefined}
            className="text-left"
            required
          />

          <Button type="submit" className="w-full" size="lg" loading={submitting}>
            <KeyRound className="w-4 h-4" aria-hidden="true" />
            <span>{t('auth.resetPassword.submit')}</span>
          </Button>

          <div className="pt-2 text-center">
            <Link
              to="/login"
              className="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)]"
            >
              <ArrowLeft className="w-3.5 h-3.5 rtl:rotate-180" aria-hidden="true" />
              <span>{t('auth.resetPassword.backToLogin')}</span>
            </Link>
          </div>
        </form>
      )}
    </AuthShell>
  );
}
