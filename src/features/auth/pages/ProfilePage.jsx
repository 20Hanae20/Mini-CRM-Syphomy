import { useEffect, useState } from 'react';
import { AlertCircle, KeyRound, Moon, Save, Sun, UserCheck } from 'lucide-react';
import { useTheme } from '../../../app/providers/ThemeProvider.jsx';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import { ROLE_LABELS } from '../../../shared/theme/tokens.js';
import { Button, Card, Input, PageHeader } from '../../../shared/ui/index.js';
import { validatePassword } from '../../../shared/utils/validators.js';
import { useAuth } from '../context/AuthContext.jsx';
import { authService } from '../services/authService.js';

export function ProfilePage() {
  const { user, updateProfile } = useAuth();
  const { theme, setTheme } = useTheme();
  const { toast } = useToast();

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
    if (!profileForm.firstName.trim()) errors.firstName = 'Le prénom est requis.';
    if (!profileForm.lastName.trim()) errors.lastName = 'Le nom est requis.';
    setProfileErrors(errors);
    if (Object.keys(errors).length > 0) return;

    setSavingProfile(true);
    try {
      await updateProfile({
        firstName: profileForm.firstName.trim(),
        lastName: profileForm.lastName.trim(),
      });
      toast.success('Profil mis à jour.');
    } catch (err) {
      setProfileServerError(err);
      toast.error(err?.message || 'Impossible de mettre à jour le profil.');
    } finally {
      setSavingProfile(false);
    }
  };

  const handlePasswordSubmit = async (e) => {
    e.preventDefault();
    setPasswordServerError(null);

    const errors = {};
    if (!passwordForm.currentPassword) {
      errors.currentPassword = 'Le mot de passe actuel est requis.';
    }
    const pwdCheck = validatePassword(passwordForm.newPassword);
    if (!pwdCheck.valid) {
      errors.newPassword = pwdCheck.message;
    }
    if (passwordForm.confirmPassword !== passwordForm.newPassword) {
      errors.confirmPassword = 'La confirmation du mot de passe ne correspond pas.';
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
      toast.success('Mot de passe modifié avec succès.');
    } catch (err) {
      setPasswordServerError(err);
      toast.error(err?.message || 'Impossible de modifier le mot de passe.');
    } finally {
      setSavingPassword(false);
    }
  };

  return (
    <div className="space-y-6 max-w-4xl">
      <PageHeader
        title="Mon profil"
        subtitle="Gérez vos informations personnelles, votre mot de passe et vos préférences d’affichage."
      />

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
                  Informations du compte
                </h2>
                <p className="text-xs text-[var(--text-muted)]">
                  L’adresse email et le rôle sont gérés par l’administrateur.
                </p>
              </div>
            </div>

            <form onSubmit={handleProfileSubmit} noValidate className="space-y-4">
              {profileServerError ? (
                <div
                  role="alert"
                  className="flex items-start gap-2.5 p-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-xs text-rose-700 dark:text-rose-300"
                >
                  <AlertCircle className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
                  <span>{profileServerError.message}</span>
                </div>
              ) : null}

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  label="Prénom"
                  name="firstName"
                  value={profileForm.firstName}
                  onChange={(e) =>
                    setProfileForm((prev) => ({ ...prev, firstName: e.target.value }))
                  }
                  error={profileErrors.firstName}
                  required
                />
                <Input
                  label="Nom"
                  name="lastName"
                  value={profileForm.lastName}
                  onChange={(e) =>
                    setProfileForm((prev) => ({ ...prev, lastName: e.target.value }))
                  }
                  error={profileErrors.lastName}
                  required
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  label="Adresse email"
                  name="email"
                  type="email"
                  value={user?.email || ''}
                  readOnly
                  disabled
                  hint="Lecture seule"
                />
                <Input
                  label="Rôle"
                  name="role"
                  value={ROLE_LABELS[user?.role] || user?.role || ''}
                  readOnly
                  disabled
                  hint="Lecture seule"
                />
              </div>

              <div className="flex justify-end pt-1">
                <Button type="submit" loading={savingProfile}>
                  <Save className="w-4 h-4" aria-hidden="true" />
                  <span>Enregistrer le profil</span>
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
                    Changer le mot de passe
                  </h2>
                  <p className="text-xs text-[var(--text-muted)]">
                    Minimum 8 caractères, dont 1 majuscule et 1 chiffre.
                  </p>
                </div>
              </div>

              <button
                type="button"
                onClick={() => setShowPasswords((prev) => !prev)}
                className="px-2.5 py-1.5 rounded-lg text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]/60 cursor-pointer shrink-0"
              >
                {showPasswords ? 'Masquer' : 'Afficher'}
              </button>
            </div>

            <form onSubmit={handlePasswordSubmit} noValidate className="space-y-4">
              {passwordServerError ? (
                <div
                  role="alert"
                  className="flex items-start gap-2.5 p-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-xs text-rose-700 dark:text-rose-300"
                >
                  <AlertCircle className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
                  <span>{passwordServerError.message}</span>
                </div>
              ) : null}

              <Input
                label="Mot de passe actuel"
                name="currentPassword"
                type={showPasswords ? 'text' : 'password'}
                autoComplete="current-password"
                placeholder="••••••••"
                value={passwordForm.currentPassword}
                onChange={(e) =>
                  setPasswordForm((prev) => ({ ...prev, currentPassword: e.target.value }))
                }
                error={passwordErrors.currentPassword}
                required
              />

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  label="Nouveau mot de passe"
                  name="newPassword"
                  type={showPasswords ? 'text' : 'password'}
                  autoComplete="new-password"
                  placeholder="••••••••"
                  value={passwordForm.newPassword}
                  onChange={(e) =>
                    setPasswordForm((prev) => ({ ...prev, newPassword: e.target.value }))
                  }
                  error={passwordErrors.newPassword}
                  required
                />
                <Input
                  label="Confirmer le mot de passe"
                  name="confirmPassword"
                  type={showPasswords ? 'text' : 'password'}
                  autoComplete="new-password"
                  placeholder="••••••••"
                  value={passwordForm.confirmPassword}
                  onChange={(e) =>
                    setPasswordForm((prev) => ({ ...prev, confirmPassword: e.target.value }))
                  }
                  error={passwordErrors.confirmPassword}
                  required
                />
              </div>

              <div className="flex justify-end pt-1">
                <Button type="submit" loading={savingPassword}>
                  <KeyRound className="w-4 h-4" aria-hidden="true" />
                  <span>Mettre à jour le mot de passe</span>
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
                Apparence de l’interface
              </h2>
              <p className="text-xs text-[var(--text-muted)] mt-0.5">
                Votre préférence est enregistrée sur cet appareil.
              </p>
            </div>

            <div className="grid grid-cols-2 gap-3" role="radiogroup" aria-label="Choix du thème">
              <button
                type="button"
                role="radio"
                aria-checked={theme === 'light'}
                onClick={() => setTheme('light')}
                className={`flex flex-col items-start gap-2.5 p-4 rounded-xl border text-left transition-all cursor-pointer ${
                  theme === 'light'
                    ? 'border-indigo-500 bg-indigo-500/8 text-[var(--text-primary)] ring-2 ring-indigo-500/20'
                    : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:border-[var(--border-strong)]'
                }`}
              >
                <span className="w-8 h-8 rounded-lg bg-amber-500/15 text-amber-600 flex items-center justify-center">
                  <Sun className="w-4 h-4" aria-hidden="true" />
                </span>
                <div>
                  <p className="text-sm font-semibold text-[var(--text-primary)]">Thème clair</p>
                  <p className="text-[11px] text-[var(--text-muted)]">Lumineux et contrasté</p>
                </div>
              </button>

              <button
                type="button"
                role="radio"
                aria-checked={theme === 'dark'}
                onClick={() => setTheme('dark')}
                className={`flex flex-col items-start gap-2.5 p-4 rounded-xl border text-left transition-all cursor-pointer ${
                  theme === 'dark'
                    ? 'border-indigo-500 bg-indigo-500/12 text-[var(--text-primary)] ring-2 ring-indigo-500/20'
                    : 'border-[var(--border-subtle)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:border-[var(--border-strong)]'
                }`}
              >
                <span className="w-8 h-8 rounded-lg bg-indigo-500/15 text-indigo-400 flex items-center justify-center">
                  <Moon className="w-4 h-4" aria-hidden="true" />
                </span>
                <div>
                  <p className="text-sm font-semibold text-[var(--text-primary)]">Thème sombre</p>
                  <p className="text-[11px] text-[var(--text-muted)]">Confort nocturne</p>
                </div>
              </button>
            </div>
          </Card>
        </div>
      </div>
    </div>
  );
}
