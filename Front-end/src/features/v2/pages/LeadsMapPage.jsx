import { PageHeader } from '../../../shared/ui/index.js';
import { LeadMapCard } from '../components/LeadMapCard.jsx';

export function LeadsMapPage() {
  return (
    <div className="space-y-6">
      <PageHeader
        title="Carte des leads (V2)"
        subtitle="R\u00e9partition g\u00e9ographique des leads par ville et montants estim\u00e9s"
      />
      <LeadMapCard />
    </div>
  );
}
