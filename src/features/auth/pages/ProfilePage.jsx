import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { AlertCircle, KeyRound, Moon, Save, Sun, UserCheck } from 'lucide-react';
import { useTheme } from '../../../app/providers/ThemeProvider.jsx';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import { ROLE_LABELS } from '../../../shared/theme/tokens.js';
import { Button, Card, Input, PageHeader } from '../../../shared/ui/index.js';
import { useAuth } from '../context/AuthContext.jsx';
import { authService } from '../services/authService.js';
import { getTranslatedPasswordError } from '../utils/authErrorI18n.js';

export function ProfilePage() {
  const { user, updateProfile } = useAuth();
  const { theme, setTheme } = useTheme();
  const { toast } = useToast();
  const { t } = useTranslation();

  const [profileForm, setProfileForm] = useState({
    firstName: user?.firstName || '',
    lastName: user?.lastName || '',
  });
  const [profileErrors, setProfileErrors] = useState({});
  const [profileServerError, setProfileServerError] = useState(null);
  const [savingProfile, setSavingProfile] = useState(false);

  const [passwordForm, setPasswordForm] = useState({
    currentPassword: '',
    newPassword: '',
    confirmPassword: '',
  });
  const [showPasswords, setShowPasswords] = useState(false);
  const [passwordErrors, setPasswordErrors] = useState({});
  const [passwordServerError, setPasswordServerError] = useState(null);
  const [savingPassword, setSavingPassword] = useState(false);

  useEffect(() => {
    setProfileForm({
      firstName: user?.firstName || '',
      lastName: user?.lastName || '',
    });
  }, [user?.firstName, user?.lastName]);

  const handleProfileSubmit = async (e) => {
    e.preventDefault();
    setProfileServerError(null);

    const errors = {};
    if (!profileForm.firstName.trim()) errors.firstName = 'common.validation.firstNameRequired';
    if (!profileForm.lastName.trim()) errors.lastName = 'common.validation.lastNameRequired';
    setProfileErrors(errors);
    if (Object.keys(errors).length > 0) return;

    setSavingProfile(true);
    try {
      await updateProfile({
        firstName: profileForm.firstName.trim(),
        lastName: profileForm.lastName.trim(),
      });
      toast.success(t('profile.account.updateSuccess'));
    } catch (err) {
      setProfileServerError(err);
      toast.error(err?.message || t('profile.account.updateError'));
    } finally {
      setSavingProfile(false);
    }
  };

  const getPasswordServerMessage = (err) => {
    if (!err) return '';
    if (typeof err.message === 'string' && /mot de passe actuel/i.test(err.message)) {
      return t('profile.password.incorrectCurrent');
    }
    return err.message || t('profile.password.updateError');
  };

  const handlePasswordSubmit = async (e) => {
    e.preventDefault();
    setPasswordServerError(null);

    const errors = {};
    if (!passwordForm.currentPassword) {
      errors.currentPassword = 'common.validation.currentPasswordRequired';
    }
    const pwdErrorKey = getTranslatedPasswordError(passwordForm.newPassword, (key) => key);
    if (pwdErrorKey) {
      errors.newPassword = pwdErrorKey;
    }
    if (passwordForm.confirmPassword !== passwordForm.newPassword) {
      errors.confirmPassword = 'common.validation.passwordConfirmMismatch';
    }
    setPasswordErrors(errors);
    if (Object.keys(errors).length > 0) return;

    setSavingPassword(true);
    try {
      await authService.changePassword({
        currentPassword: passwordForm.currentPassword,
        newPassword: passwordForm.newPassword,
        confirmPassword: passwordForm.confirmPassword,
      });
      setPasswordForm({
        currentPassword: '',
        newPassword: '',
        confirmPassword: '',
      });
      setPasswordErrors({});
      toast.success(t('profile.password.updateSuccess'));
    } catch (err) {
      setPasswordServerError(err);
      toast.error(getPasswordServerMessage(err));
    } finally {
      setSavingPassword(false);
    }
  };

  const translatedRole = user?.role
    ? t(`common.roles.${user.role}`, {
        defaultValue: ROLE_LABELS[user.role] || user.role,
      })
    : '';

  return (
    <div className="space-y-6 max-w-4xl">
      <PageHeader title={t('profile.title')} subtitle={t('profile.subtitle')} />

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div className="lg:col-span-7 space-y-6">
          {/* Informations du compte */}
          <Card>
            <div className="flex items-center gap-2.5 mb-5">
              <div className="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                <UserCheck className="w-4 h-4" aria-hidden="true" />
              </div>
              <div>
                <h2 className="text-base font-semibold text-[var(--text-primary)]">
                  {t('profile.account.title')}
                </h2>
                <p className="text-xs text-[var(--text-muted)]">{t('profile.account.subtitle')}</p>
              </div>
            </div>

            <form onSubmit={handleProfileSubmit} noValidate className="space-y-4">
              {profileServerError ? (
                <div
                  role="alert"
                  className="flex items-start gap-2.5 p-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-xs text-rose-700 dark:text-rose-300"
                >
                  <AlertCircle className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
                  <span>{profileServerError.message || t('profile.account.updateError')}</span>
                </div>
              ) : null}

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  label={t('profile.account.firstNameLabel')}
                  name="firstName"
                  value={profileForm.firstName}
                  onChange={(e) =>
                    setProfileForm((prev) => ({ ...prev, firstName: e.target.value }))
                  }
                  error={profileErrors.firstName ? t(profileErrors.firstName) : undefined}
                  required
                />
                <Input
                  label={t('profile.account.lastNameLabel')}
                  name="lastName"
                  value={profileForm.lastName}
                  onChange={(e) =>
                    setProfileForm((prev) => ({ ...prev, lastName: e.target.value }))
                  }
                  error={profileErrors.lastName ? t(profileErrors.lastName) : undefined}
                  required
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  dir="ltr"
                  label={t('profile.account.emailLabel')}
                  name="email"
                  type="email"
                  value={user?.email || ''}
                  readOnly
                  disabled
                  hint={t('profile.account.readOnlyHint')}
                  className="text-left"
                />
                <Input
                  label={t('profile.account.roleLabel')}
                  name="role"
                  value={translatedRole}
                  readOnly
                  disabled
                  hint={t('profile.account.readOnlyHint')}
                />
              </div>

              <div className="flex justify-end pt-1">
                <Button type="submit" loading={savingProfile}>
                  <Save className="w-4 h-4" aria-hidden="true" />
                  <span>{t('profile.account.saveButton')}</span>
                </Button>
              </div>
            </form>
          </Card>

          {/* Changement de mot de passe */}
          <Card>
            <div className="flex items-center justify-between gap-3 mb-5">
              <div className="flex items-center gap-2.5">
                <div className="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                  <KeyRound className="w-4 h-4" aria-hidden="true" />
                </div>
                <div>
                  <h2 className="text-base font-semibold text-[var(--text-primary)]">
                    {t('profile.password.title')}
                  </h2>
                  <p className="text-xs text-[var(--text-muted)]">
                    {t('profile.password.subtitle')}
                  </p>
                </div>
              </div>

              <button
                type="button"
                onClick={() => setShowPasswords((prev) => !prev)}
                className="px-2.5 py-1.5 rounded-lg text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]/60 cursor-pointer shrink-0"
              >
                {showPasswords ? t('common.actions.hide') : t('common.actions.show')}
              </button>
            </div>

            <form onSubmit={handlePasswordSubmit} noValidate className="space-y-4">
              {passwordServerError ? (
                <div
                  role="alert"
                  className="flex items-start gap-2.5 p-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-xs text-rose-700 dark:text-rose-300"
                >
                  <AlertCircle className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
                  <span>{getPasswordServerMessage(passwordServerError)}</span>
                </div>
              ) : null}

              <Input
                dir="ltr"
                label={t('profile.password.currentLabel')}
                name="currentPassword"
                type={showPasswords ? 'text' : 'password'}
                autoComplete="current-password"
                placeholder="••••••••"
                value={passwordForm.currentPassword}
                onChange={(e) =>
                  setPasswordForm((prev) => ({ ...prev, currentPassword: e.target.value }))
                }
                error={passwordErrors.currentPassword ? t(passwordErrors.currentPassword) : undefined}
                className="text-left"
                required
              />

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  dir="ltr"
                  label={t('profile.password.newLabel')}
                  name="newPassword"
                  type={showPasswords ? 'text' : 'password'}
                  autoComplete="new-password"
                  placeholder="••••••••"
                  value={passwordForm.newPassword}
                  onChange={(e) =>
                    setPasswordForm((prev) => ({ ...prev, newPassword: e.target.value }))
                  }
                  error={passwordErrors.newPassword ? t(passwordErrors.newPassword) : undefined}
                  className="text-left"
                  required
                />
                <Input
                  dir="ltr"
                  label={t('profile.password.confirmLabel')}
                  name="confirmPassword"
                  type={showPasswords ? 'text' : 'password'}
                  autoComplete="new-password"
                  placeholder="••••••••"
                  value={passwordForm.confirmPassword}
                  onChange={(e) =>
                    setPasswordForm((prev) => ({ ...prev, confirmPassword: e.target.value }))
                  }
                  error={
                    passwordErrors.confirmPassword ? t(passwordErrors.confirmPassword) : undefined
                  }
                  className="text-left"
                  required
                />
              </div>

              <div className="flex justify-end pt-1">
                <Button type="submit" loading={savingPassword}>
                  <KeyRound className="w-4 h-4" aria-hidden="true" />
                  <span>{t('profile.password.submitButton')}</span>
                </Button>
              </div>
            </form>
          </Card>
        </div>

        {/* Thème */}
        <div className="lg:col-span-5">
          <Card>
            <div className="mb-4">
              <h2 className="text-base font-semibold text-[var(--text-primary)]">
                {t('profile.appearance.title')}
              </h2>
              <p className="text-xs text-[var(--text-muted)] mt-0.5">
                {t('profile.appearance.subtitle')}
              </p>
            </div>

            <div
              className="grid grid-cols-2 gap-3"
              role="radiogroup"
              aria-label={t('profile.appearance.radioGroupAria')}
            >
              <button
                type="button"
                role="radio"
                aria-checked={theme === 'light'}
                onClick={() => setTheme('light')}
                className={`flex flex-col items-start gap-2.5 p-4 rounded-xl border text-start transition-all cursor-pointer ${
                  theme === 'light'
                    ? 'border-indigo-500 bg-indigo-500/8 text-[var(--text-primary)] ring-2 ring-indigo-500/20'
                    : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:border-[var(--border-strong)]'
                }`}
              >
                <span className="w-8 h-8 rounded-lg bg-amber-500/15 text-amber-600 flex items-center justify-center">
                  <Sun className="w-4 h-4" aria-hidden="true" />
                </span>
                <div>
                  <p className="text-sm font-semibold text-[var(--text-primary)]">
                    {t('profile.appearance.lightTitle')}
                  </p>
                  <p className="text-[11px] text-[var(--text-muted)]">
                    {t('profile.appearance.lightSubtitle')}
                  </p>
                </div>
              </button>

              <button
                type="button"
                role="radio"
                aria-checked={theme === 'dark'}
                onClick={() => setTheme('dark')}
                className={`flex flex-col items-start gap-2.5 p-4 rounded-xl border text-start transition-all cursor-pointer ${
                  theme === 'dark'
                    ? 'border-indigo-500 bg-indigo-500/12 text-[var(--text-primary)] ring-2 ring-indigo-500/20'
                    : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:border-[var(--border-strong)]'
                }`}
              >
                <span className="w-8 h-8 rounded-lg bg-indigo-500/15 text-indigo-400 flex items-center justify-center">
                  <Moon className="w-4 h-4" aria-hidden="true" />
                </span>
                <div>
                  <p className="text-sm font-semibold text-[var(--text-primary)]">
                    {t('profile.appearance.darkTitle')}
                  </p>
                  <p className="text-[11px] text-[var(--text-muted)]">
                    {t('profile.appearance.darkSubtitle')}
                  </p>
                </div>
              </button>
            </div>
          </Card>
        </div>
      </div>
    </div>
  );
}
