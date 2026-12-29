import { Card, StatusLabel } from '../../../shared/ui/index.js';
import { computeLeadScore } from '../../../shared/utils/pipelineRules.js';

export function ScoreBreakdownCard({ lead, amountThreshold = 25000 }) {
  const rules = computeLeadScore(
    lead,
    lead?.outboundCount || 0,
    { amountThreshold },
  );

  const isMl = lead?.scoreSource === 'ML' || lead?.mlScore != null;
  const score = isMl ? Number(lead.score ?? lead.mlScore ?? 0) : rules.score;
  const category = isMl ? (lead.scoreCategory || lead.mlCategory || rules.category) : rules.category;

  const tone = category === 'CHAUD' ? 'hot' : category === 'TIEDE' ? 'warm' : 'cold';
  const label =
    category === 'CHAUD'
      ? 'Chaud (≥ 70)'
      : category === 'TIEDE'
        ? 'Tiède (40–69)'
        : 'Froid (< 40)';

  return (
    <Card>
      <div className="flex items-start justify-between gap-4">
        <div>
          <h3 className="text-base font-semibold text-[var(--text-primary)]">
            {isMl ? 'Score prédictif ML' : 'Score par règles'}
          </h3>
          <p className="text-xs text-[var(--text-muted)]">
            {isMl
              ? `Calculé par le modèle ${lead.mlModelVersion || 'ML'}`
              : 'Calculé automatiquement selon le profil et l’activité'}
          </p>
        </div>
        <div className="text-right">
          <p className="text-3xl font-display font-bold tabular-nums text-[var(--text-primary)]">
            {score}
            <span className="text-sm font-normal text-[var(--text-muted)]">/100</span>
          </p>
          <StatusLabel label={label} tone={tone} />
        </div>
      </div>

      {isMl ? (
        <p className="mt-3 text-xs text-[var(--text-muted)]">
          Score issu du modèle : {lead.mlScore ?? score}/100 · catégorie {category}.
        </p>
      ) : null}

      <div className="mt-4 pt-4 border-t border-[var(--border-subtle)] space-y-2">
        <p className="text-[11px] font-semibold uppercase tracking-wide text-[var(--text-muted)]">
          Détail du scoring par règles
        </p>
        {rules.breakdown.length === 0 ? (
          <p className="text-xs text-[var(--text-muted)]">
            Aucun critère positif détecté pour le moment.
          </p>
        ) : (
          rules.breakdown.map((item, idx) => (
            <div key={idx} className="flex items-center justify-between text-xs">
              <span className="text-[var(--text-secondary)]">{item.label}</span>
              <span
                className={`font-mono font-semibold tabular-nums ${
                  item.points >= 0
                    ? 'text-emerald-600 dark:text-emerald-400'
                    : 'text-rose-600 dark:text-rose-400'
                }`}
              >
                {item.points > 0 ? `+${item.points}` : item.points}
              </span>
            </div>
          ))
        )}
      </div>
    </Card>
  );
}
