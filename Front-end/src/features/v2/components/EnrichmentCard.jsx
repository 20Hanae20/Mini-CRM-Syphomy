import { Building2 } from 'lucide-react';
import { Card } from '../../../shared/ui/index.js';

export function EnrichmentCard({ company }) {
  return (
    <Card>
      <div className="flex items-center gap-2 mb-2">
        <Building2 className="w-4 h-4 text-indigo-500" aria-hidden="true" />
        <h3 className="text-sm font-semibold text-[var(--text-primary)]">
          Enrichissement entreprise (V2)
        </h3>
      </div>
      <p className="text-xs text-[var(--text-secondary)]">
        Fiche ICE / RC et secteur d’activité prête pour l’intégration registre marocain ({company}).
      </p>
    </Card>
  );
}
