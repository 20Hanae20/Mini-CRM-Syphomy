import { useDraggable } from '@dnd-kit/core';
import { CSS } from '@dnd-kit/utilities';
import { GripVertical } from 'lucide-react';
import { Link } from 'react-router-dom';
import { PIPELINE_STAGES } from '../../../shared/theme/tokens.js';
import { StatusLabel } from '../../../shared/ui/index.js';
import { formatMAD, getLeadDisplayName } from '../../../shared/utils/formatters.js';
import { MlScoreBadge } from '../../v2/components/MlScoreBadge.jsx';

const V2_ENABLED = String(import.meta.env?.VITE_ENABLE_V2 ?? 'false').toLowerCase() === 'true';

export function KanbanCard({
  lead,
  assigneeName,
  onSelectStage,
  isOverlay = false,
}) {
  const { attributes, listeners, setNodeRef, transform, isDragging } = useDraggable({
    id: lead.id,
    data: { lead },
  });

  const style = transform
    ? {
        transform: CSS.Translate.toString(transform),
      }
    : undefined;

  const score = Number(lead.score ?? 0);
  const tone = score >= 70 ? 'hot' : score >= 40 ? 'warm' : 'cold';
  const tempLabel = score >= 70 ? 'Chaud' : score >= 40 ? 'Tiède' : 'Froid';
  const displayName = getLeadDisplayName(lead);

  return (
    <article
      ref={isOverlay ? undefined : setNodeRef}
      style={style}
      className={`rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] p-3.5 transition-all duration-150 ${
        isOverlay
          ? 'shadow-2xl rotate-[1.5deg] scale-[1.03] border-indigo-500/60 cursor-grabbing'
          : isDragging
            ? 'opacity-35'
            : 'shadow-[var(--shadow-1)] hover:shadow-[var(--shadow-2)]'
      }`}
    >
      <div className="flex items-start justify-between gap-2">
        <Link
          to={`/leads/${lead.id}`}
          className="text-sm font-semibold text-[var(--text-primary)] hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors leading-snug"
        >
          {displayName}
        </Link>
        {!isOverlay ? (
          <button
            type="button"
            {...listeners}
            {...attributes}
            aria-label={`Déplacer ${displayName}`}
            className="p-1 rounded-md text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-muted)] cursor-grab active:cursor-grabbing shrink-0"
          >
            <GripVertical className="w-3.5 h-3.5" aria-hidden="true" />
          </button>
        ) : null}
      </div>

      <p className="mt-1 text-xs text-[var(--text-secondary)] truncate">
        {lead.firstName} {lead.lastName} · {lead.city}
      </p>

      <div className="mt-3 flex items-center justify-between gap-2 text-xs">
        <span className="font-mono font-semibold tabular-nums text-[var(--text-primary)]">
          {formatMAD(lead.estimatedAmount)}
        </span>
        <StatusLabel label={`${score} · ${tempLabel}`} tone={tone} />
      </div>

      {V2_ENABLED ? (
        <div className="mt-2">
          <MlScoreBadge leadId={lead.id} label="ML" />
        </div>
      ) : null}

      <div className="mt-3 pt-2.5 border-t border-[var(--border-subtle)] flex items-center justify-between gap-2">
        <span className="text-[11px] text-[var(--text-muted)] truncate">
          {assigneeName || 'Non assigné'}
        </span>
        {!isOverlay && onSelectStage ? (
          <select
            aria-label={`Changer l’étape de ${displayName}`}
            value={lead.stageId}
            onChange={(e) => onSelectStage(lead, Number(e.target.value))}
            className="h-7 px-2 rounded-lg bg-[var(--bg-surface-muted)] border border-[var(--border-subtle)] text-[11px] font-medium text-[var(--text-primary)] cursor-pointer"
          >
            {PIPELINE_STAGES.map((st) => (
              <option key={st.id} value={st.id}>
                {st.shortLabel}
              </option>
            ))}
          </select>
        ) : null}
      </div>
    </article>
  );
}
