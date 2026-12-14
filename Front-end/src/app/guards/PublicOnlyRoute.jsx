import { Navigate } from 'react-router-dom';
import { useAuth } from '../../features/auth/index.js';

export function PublicOnlyRoute({ children }) {
  const { isAuthenticated, loading } = useAuth();

  if (!loading && isAuthenticated) {
    return <Navigate to="/" replace />;
  }

  return children;
}
