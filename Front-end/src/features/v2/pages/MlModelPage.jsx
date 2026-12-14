import { Card, PageHeader } from '../../../shared/ui/index.js';
import { MlScoreBadge } from '../components/MlScoreBadge.jsx';

export function MlModelPage() {
  return (
    <div className="space-y-6">
      <PageHeader
        title="Scoring prédictif ML (V2)"
        subtitle="Suivi du modèle de conversion et des variables explicatives"
      />
      <Card className="space-y-3">
        <MlScoreBadge probability={0.78} />
        <p className="text-sm text-[var(--text-secondary)]">
          Extension V2 désactivée par défaut (`VITE_ENABLE_V2=false`). Activez le flag pour tester
          les écrans expérimentaux de scoring ML et de cartographie Maroc.
        </p>
      </Card>
    </div>
  );
}
