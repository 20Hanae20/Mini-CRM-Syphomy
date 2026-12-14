import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { AlertCircle, ArrowLeft, CheckCircle2, ShieldAlert, UserPlus } from 'lucide-react';
import { Button, Input } from '../../../shared/ui/index.js';
import { isValidEmail } from '../../../shared/utils/validators.js';
import { AuthShell } from '../components/AuthShell.jsx';
import { authService } from '../services/authService.js';
import { getTranslatedPasswordError } from '../utils/authErrorI18n.js';

export function RegisterPage() {
  const { t } = useTranslation();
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
  const [submitted, setSubmitted] = useState(false);

  const validate = () => {
    const errors = {};
    if (!form.firstName.trim()) errors.firstName = 'common.validation.firstNameRequired';
    if (!form.lastName.trim()) errors.lastName = 'common.validation.lastNameRequired';
    if (!form.email.trim()) {
      errors.email = 'common.validation.emailRequired';
    } else if (!isValidEmail(form.email)) {
      errors.email = 'common.validation.emailInvalid';
    }

    const pwdErrorKey = getTranslatedPasswordError(form.password, (key) => key);
    if (pwdErrorKey) {
      errors.password = pwdErrorKey;
    }
    if (form.confirmPassword !== form.password) {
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
      await authService.register({
        firstName: form.firstName.trim(),
        lastName: form.lastName.trim(),
        email: form.email.trim(),
        password: form.password,
        confirmPassword: form.confirmPassword,
      });
      setSubmitted(true);
    } catch (err) {
      setServerError(err);
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <AuthShell title={t('auth.register.title')} subtitle={t('auth.register.subtitle')}>
      {submitted ? (
        <div className="py-4 text-center space-y-4">
          <div className="w-12 h-12 mx-auto rounded-2xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
            <CheckCircle2 className="w-6 h-6" aria-hidden="true" />
          </div>
          <div className="space-y-1.5">
            <h3 className="text-base font-semibold text-[var(--text-primary)]">
              {t('auth.register.successTitle')}
            </h3>
            <p className="text-sm text-[var(--text-secondary)] leading-relaxed">
              {t('auth.register.successMessage')}
            </p>
          </div>
          <div className="pt-2">
            <Link to="/login">
              <Button variant="secondary" className="w-full">
                <ArrowLeft className="w-4 h-4 rtl:rotate-180" aria-hidden="true" />
                {t('auth.register.backToLogin')}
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
                    ? t('auth.register.rateLimitedTitle')
                    : t('auth.register.invalidDataTitle')}
                </p>
                <p className="text-xs opacity-90">
                  {serverError.status === 429
                    ? t('auth.register.rateLimitedMessage')
                    : serverError.message || t('common.errors.validationFailed')}
                </p>
              </div>
            </div>
          ) : null}

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <Input
              label={t('auth.register.firstNameLabel')}
              name="firstName"
              autoComplete="given-name"
              placeholder={t('auth.register.firstNamePlaceholder')}
              value={form.firstName}
              onChange={(e) => setForm((f) => ({ ...f, firstName: e.target.value }))}
              error={fieldErrors.firstName ? t(fieldErrors.firstName) : undefined}
              required
            />
            <Input
              label={t('auth.register.lastNameLabel')}
              name="lastName"
              autoComplete="family-name"
              placeholder={t('auth.register.lastNamePlaceholder')}
              value={form.lastName}
              onChange={(e) => setForm((f) => ({ ...f, lastName: e.target.value }))}
              error={fieldErrors.lastName ? t(fieldErrors.lastName) : undefined}
              required
            />
          </div>

          <Input
            dir="ltr"
            label={t('auth.register.emailLabel')}
            type="email"
            name="email"
            autoComplete="email"
            placeholder={t('auth.register.emailPlaceholder')}
            value={form.email}
            onChange={(e) => setForm((f) => ({ ...f, email: e.target.value }))}
            error={fieldErrors.email ? t(fieldErrors.email) : undefined}
            className="text-left"
            required
          />

          <Input
            dir="ltr"
            label={t('auth.register.passwordLabel')}
            type={showPassword ? 'text' : 'password'}
            name="password"
            autoComplete="new-password"
            placeholder="••••••••"
            value={form.password}
            onChange={(e) => setForm((f) => ({ ...f, password: e.target.value }))}
            error={fieldErrors.password ? t(fieldErrors.password) : undefined}
            hint={t('auth.register.passwordHint')}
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
            label={t('auth.register.confirmPasswordLabel')}
            type={showPassword ? 'text' : 'password'}
            name="confirmPassword"
            autoComplete="new-password"
            placeholder="••••••••"
            value={form.confirmPassword}
            onChange={(e) => setForm((f) => ({ ...f, confirmPassword: e.target.value }))}
            error={fieldErrors.confirmPassword ? t(fieldErrors.confirmPassword) : undefined}
            className="text-left"
            required
          />

          <Button type="submit" className="w-full" size="lg" loading={submitting}>
            <UserPlus className="w-4 h-4" aria-hidden="true" />
            <span>{t('auth.register.submit')}</span>
          </Button>

          <div className="pt-2 text-center">
            <Link
              to="/login"
              className="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)]"
            >
              <ArrowLeft className="w-3.5 h-3.5 rtl:rotate-180" aria-hidden="true" />
              <span>{t('auth.register.alreadyHaveAccount')}</span>
            </Link>
          </div>
        </form>
      )}
    </AuthShell>
  );
}
