import { Navigate, useLocation } from 'react-router-dom';
import { useAuth } from '../../features/auth/index.js';
import { Skeleton } from '../../shared/ui/index.js';

export function ProtectedRoute({ children }) {
  const { isAuthenticated, loading } = useAuth();
  const location = useLocation();

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-[var(--bg-canvas)] p-6">
        <div className="w-full max-w-sm space-y-3">
          <Skeleton className="h-8 w-44 mx-auto" />
          <Skeleton className="h-32 w-full" />
        </div>
      </div>
    );
  }

  if (!isAuthenticated) {
    if (location.pathname === '/') {
      return <Navigate to="/accueil" replace />;
    }
    return <Navigate to="/login" state={{ from: location }} replace />;
  }

  return children;
}
