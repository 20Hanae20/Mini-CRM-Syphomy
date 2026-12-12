import { SettingsPage } from './pages/SettingsPage.jsx';
import { UsersPage } from './pages/UsersPage.jsx';

export const usersRoutes = [
  {
    path: 'admin/users',
    element: <UsersPage />,
  },
  {
    path: 'admin/settings',
    element: <SettingsPage />,
  },
];
