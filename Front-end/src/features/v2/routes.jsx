import { MlModelPage } from './pages/MlModelPage.jsx';
import { LeadsMapPage } from './pages/LeadsMapPage.jsx';

export const v2Routes = [
  {
    path: 'v2/ml-model',
    element: <MlModelPage />,
  },
  {
    path: 'v2/carte',
    element: <LeadsMapPage />,
  },
];
