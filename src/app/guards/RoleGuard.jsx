import { Navigate } from 'react-router-dom';
import { useAuth } from '../../features/auth/index.js';

export function RoleGuard({ allowedRoles = [], children }) {
  const { user } = useAuth();

  if (!user || !allowedRoles.includes(user.role)) {
    return <Navigate to="/403" replace />;
  }

  return children;
}
