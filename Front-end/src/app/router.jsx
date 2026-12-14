import { createBrowserRouter, Navigate } from 'react-router-dom';
import { assignmentRoutes } from '../features/assignment/index.js';
import { auditRoutes } from '../features/audit/index.js';
import { authRoutes, ProfilePage } from '../features/auth/index.js';
import { dashboardRoutes } from '../features/dashboard/index.js';
import { importRoutes } from '../features/import/index.js';
import { landingRoutes } from '../features/landing/index.js';
import { leadsRoutes } from '../features/leads/index.js';
import { pipelineRoutes } from '../features/pipeline/index.js';
import { publicFormRoutes } from '../features/public-form/index.js';
import { tasksRoutes } from '../features/tasks/index.js';
import { usersRoutes } from '../features/users/index.js';
import { v2Routes } from '../features/v2/index.js';
import { ROLES } from '../shared/theme/tokens.js';
import { ProtectedRoute } from './guards/ProtectedRoute.jsx';
import { PublicOnlyRoute } from './guards/PublicOnlyRoute.jsx';
import { RoleGuard } from './guards/RoleGuard.jsx';
import { AppLayout } from './layout/AppLayout.jsx';
import { ForbiddenPage } from './pages/ForbiddenPage.jsx';
import { NotFoundPage } from './pages/NotFoundPage.jsx';

const isV2Enabled =
  typeof import.meta !== 'undefined' &&
  import.meta.env &&
  import.meta.env.VITE_ENABLE_V2 === 'true';

const wrapAdminRoutes = (routes) =>
  routes.map((route) => ({
    ...route,
    element: <RoleGuard allowedRoles={[ROLES.ADMIN]}>{route.element}</RoleGuard>,
  }));

export const router = createBrowserRouter([
  ...landingRoutes,
  ...authRoutes.map((route) => ({
    ...route,
    element: <PublicOnlyRoute>{route.element}</PublicOnlyRoute>,
  })),
  ...publicFormRoutes,
  {
    path: '/403',
    element: <ForbiddenPage />,
  },
  {
    path: '/',
    element: (
      <ProtectedRoute>
        <AppLayout />
      </ProtectedRoute>
    ),
    children: [
      ...dashboardRoutes,
      ...leadsRoutes,
      ...pipelineRoutes,
      ...tasksRoutes,
      {
        path: '/profil',
        element: <ProfilePage />,
      },
      ...wrapAdminRoutes([...usersRoutes, ...assignmentRoutes, ...auditRoutes, ...importRoutes]),
      ...(isV2Enabled ? wrapAdminRoutes(v2Routes) : []),
    ],
  },
  {
    path: '/404',
    element: <NotFoundPage />,
  },
  {
    path: '*',
    element: <Navigate to="/404" replace />,
  },
]);
