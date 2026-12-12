import { LeadDetailPage } from './pages/LeadDetailPage.jsx';
import { LeadsListPage } from './pages/LeadsListPage.jsx';

export const leadsRoutes = [
  {
    path: 'leads',
    element: <LeadsListPage />,
  },
  {
    path: 'leads/:id',
    element: <LeadDetailPage />,
  },
];
