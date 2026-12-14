import { formatMAD } from '../../../shared/utils/formatters.js';

export function PipelineFunnelFallback({ stageSummary, onSelectStage }) {
  return (
    <div className="space-y-2.5 p-4">
      {stageSummary.map((stage, idx) => {
        const widthPct = Math.max(36, 100 - idx * 11);
        return (
          <button
            key={stage.id}
            type="button"
            onClick={() => onSelectStage?.(stage)}
            style={{ width: `${widthPct}%` }}
            className="mx-auto flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]/60 hover:bg-[var(--bg-surface-muted)] text-left transition-colors cursor-pointer"
          >
            <span className="flex items-center gap-2 text-xs font-semibold text-[var(--text-primary)]">
              <span
                className="w-2.5 h-2.5 rounded-sm shrink-0"
                style={{ backgroundColor: stage.color }}
              />
              {stage.label}
            </span>
            <span className="text-xs font-mono tabular-nums text-[var(--text-secondary)]">
              {stage.count} · {formatMAD(stage.amount)}
            </span>
          </button>
        );
      })}
    </div>
  );
}
