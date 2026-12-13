import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { AlertCircle, ArrowRight, ShieldAlert } from 'lucide-react';
import { Button, Input } from '../../../shared/ui/index.js';
import { isValidEmail } from '../../../shared/utils/validators.js';
import { getTranslatedLoginError, getTranslatedPasswordError } from '../utils/authErrorI18n.js';

export function LoginForm({ onSubmit, submitting = false, serverError = null }) {
  const { t } = useTranslation();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [fieldErrors, setFieldErrors] = useState({});

  const validate = () => {
    const nextErrors = {};
    if (!email.trim()) {
      nextErrors.email = 'common.validation.emailRequired';
    } else if (!isValidEmail(email)) {
      nextErrors.email = 'common.validation.emailInvalid';
    }

    const pwdError = getTranslatedPasswordError(password, (key) => key);
    if (pwdError) {
      nextErrors.password = pwdError;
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
                ? t('auth.login.errors.rateLimitedTitle')
                : serverError.status === 403
                  ? t('auth.login.errors.inactiveTitle')
                  : t('auth.login.errors.failedTitle')}
            </p>
            <p className="text-xs opacity-90">{getTranslatedLoginError(serverError, t)}</p>
          </div>
        </div>
      ) : null}

      <Input
        dir="ltr"
        label={t('auth.login.emailLabel')}
        type="email"
        name="email"
        autoComplete="email"
        placeholder={t('auth.login.emailPlaceholder')}
        value={email}
        onChange={(e) => setEmail(e.target.value)}
        error={fieldErrors.email ? t(fieldErrors.email) : undefined}
        className="text-left"
        required
      />

      <Input
        dir="ltr"
        label={t('auth.login.passwordLabel')}
        type={showPassword ? 'text' : 'password'}
        name="password"
        autoComplete="current-password"
        placeholder={t('auth.login.passwordPlaceholder')}
        value={password}
        onChange={(e) => setPassword(e.target.value)}
        error={fieldErrors.password ? t(fieldErrors.password) : undefined}
        hint={t('auth.login.passwordHint')}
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

      <div className="flex items-center justify-between gap-2 text-xs">
        <Link
          to="/inscription"
          className="font-medium text-indigo-600 dark:text-indigo-400 hover:underline"
        >
          {t('auth.login.createAccount')}
        </Link>
        <Link
          to="/mot-de-passe-oublie"
          className="font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:underline"
        >
          {t('auth.login.forgotPassword')}
        </Link>
      </div>

      <Button type="submit" className="w-full" size="lg" loading={submitting}>
        <span>{t('auth.login.submit')}</span>
        <ArrowRight className="w-4 h-4 rtl:rotate-180" aria-hidden="true" />
      </Button>

      <div className="pt-3 border-t border-[var(--border-subtle)]">
        <p className="text-xs font-medium text-[var(--text-muted)] mb-2.5">
          {t('auth.login.demoTitle')}
        </p>
        <div className="grid grid-cols-2 gap-2.5">
          <button
            type="button"
            onClick={() => fillDemo('admin@yallead.ma', 'Admin123')}
            className={`px-3.5 py-2.5 rounded-xl border text-start transition-all duration-150 cursor-pointer ${
              email === 'admin@yallead.ma' || email === 'admin@crm.ma'
                ? 'border-indigo-500 bg-indigo-500/12 ring-2 ring-indigo-500/20'
                : 'border-indigo-500/20 bg-indigo-500/6 hover:bg-indigo-500/12'
            }`}
          >
            <span className="block text-xs font-semibold text-[var(--text-primary)]">
              {t('common.roles.ROLE_ADMIN')}
            </span>
            <span
              dir="ltr"
              className="block text-[11px] text-indigo-600 dark:text-indigo-400 truncate text-left rtl:text-right"
            >
              admin@yallead.ma
            </span>
          </button>
          <button
            type="button"
            onClick={() => fillDemo('commercial@yallead.ma', 'Commercial123')}
            className={`px-3.5 py-2.5 rounded-xl border text-start transition-all duration-150 cursor-pointer ${
              email === 'commercial@yallead.ma' || email === 'commercial@crm.ma'
                ? 'border-teal-500 bg-teal-500/12 ring-2 ring-teal-500/20'
                : 'border-teal-500/25 bg-teal-500/6 hover:bg-teal-500/12'
            }`}
          >
            <span className="block text-xs font-semibold text-[var(--text-primary)]">
              {t('common.roles.ROLE_COMMERCIAL')}
            </span>
            <span
              dir="ltr"
              className="block text-[11px] text-teal-700 dark:text-teal-400 truncate text-left rtl:text-right"
            >
              commercial@yallead.ma
            </span>
          </button>
        </div>
      </div>
    </form>
  );
}
