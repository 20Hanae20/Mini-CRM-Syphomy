import { MapPin } from 'lucide-react';
import { Card } from '../../../shared/ui/index.js';

export function LeadsMapCard({ leads = [] }) {
  const byCity = leads.reduce((acc, l) => {
    const city = l.city || 'Autre';
    acc[city] = (acc[city] || 0) + 1;
    return acc;
  }, {});

  return (
    <Card>
      <div className="flex items-center gap-2 mb-3">
        <MapPin className="w-4 h-4 text-teal-500" aria-hidden="true" />
        <h3 className="text-sm font-semibold text-[var(--text-primary)]">
          Carte géographique des leads (V2)
        </h3>
      </div>
      <div className="grid grid-cols-2 sm:grid-cols-3 gap-2">
        {Object.entries(byCity).map(([city, count]) => (
          <div
            key={city}
            className="px-3 py-2 rounded-xl bg-[var(--bg-surface-muted)]/60 flex items-center justify-between text-xs"
          >
            <span className="text-[var(--text-primary)] font-medium">{city}</span>
            <span className="font-mono tabular-nums text-[var(--text-secondary)]">{count}</span>
          </div>
        ))}
      </div>
    </Card>
  );
}
