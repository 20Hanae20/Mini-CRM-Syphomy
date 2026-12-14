import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useLocation, useNavigate } from 'react-router-dom';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import { AuthShell } from '../components/AuthShell.jsx';
import { LoginForm } from '../components/LoginForm.jsx';
import { useAuth } from '../context/AuthContext.jsx';

export function LoginPage() {
  const { login } = useAuth();
  const { toast } = useToast();
  const { t } = useTranslation();
  const navigate = useNavigate();
  const location = useLocation();
  const [submitting, setSubmitting] = useState(false);
  const [serverError, setServerError] = useState(null);

  const redirectTo = location.state?.from?.pathname || '/';

  const handleLogin = async (credentials) => {
    setSubmitting(true);
    setServerError(null);
    try {
      const loggedUser = await login(credentials);
      toast.success(
        t('auth.login.welcomeToastMessage', {
          firstName: loggedUser.firstName,
          lastName: loggedUser.lastName,
        }),
        t('auth.login.welcomeToastTitle'),
      );
      navigate(redirectTo, { replace: true });
    } catch (err) {
      setServerError(err);
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <AuthShell title={t('auth.login.title')} subtitle={t('auth.login.subtitle')}>
      <LoginForm onSubmit={handleLogin} submitting={submitting} serverError={serverError} />
    </AuthShell>
  );
}
