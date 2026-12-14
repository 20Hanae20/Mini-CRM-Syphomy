import { ForgotPasswordPage } from './pages/ForgotPasswordPage.jsx';
import { LoginPage } from './pages/LoginPage.jsx';
import { RegisterPage } from './pages/RegisterPage.jsx';
import { ResetPasswordPage } from './pages/ResetPasswordPage.jsx';

export const authRoutes = [
  {
    path: '/login',
    element: <LoginPage />,
  },
  {
    path: '/inscription',
    element: <RegisterPage />,
  },
  {
    path: '/mot-de-passe-oublie',
    element: <ForgotPasswordPage />,
  },
  {
    path: '/reinitialiser',
    element: <ResetPasswordPage />,
  },
];
