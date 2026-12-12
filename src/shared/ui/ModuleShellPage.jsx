import { useNavigate } from 'react-router-dom';
import { ArrowLeft } from 'lucide-react';
import { useTheme } from '../../app/providers/ThemeProvider.jsx';
import { Button, EmptyState, PageHeader } from './index.js';

export function ModuleShellPage({ title, subtitle, phaseLabel, description }) {
  const navigate = useNavigate();
  const { isDark } = useTheme();

  return (
    <div className="space-y-6">
      <PageHeader
        title={title}
        subtitle={subtitle}
        actions={
          <Button variant="secondary" size="sm" onClick={() => navigate('/')}>
            <ArrowLeft className="w-3.5 h-3.5" aria-hidden="true" />
            Retour au tableau de bord
          </Button>
        }
      />
      <div className="py-6">
        <EmptyState
          title={`${title} · ${phaseLabel}`}
          description={description}
          actionLabel="Ouvrir le tableau de bord"
          onAction={() => navigate('/')}
          isDark={isDark}
        />
      </div>
    </div>
  );
}
