import { useDroppable } from '@dnd-kit/core';
import { StatusLabel } from '../../../shared/ui/index.js';
import { formatMAD } from '../../../shared/utils/formatters.js';
import { KanbanCard } from './KanbanCard.jsx';

export function KanbanColumn({ column, users = [], onSelectStage }) {
  const { setNodeRef, isOver } = useDroppable({
    id: `stage-${column.id}`,
    data: { stageId: column.id },
  });

  const getUserName = (uid) => {
    const u = users.find((item) => item.id === uid);
    return u ? `${u.firstName} ${u.lastName}` : null;
  };

  return (
    <section
      ref={setNodeRef}
      aria-label={`Colonne ${column.label}`}
      className={`w-[290px] shrink-0 flex flex-col rounded-2xl border p-3 transition-colors duration-150 ${
        isOver
          ? 'bg-indigo-500/8 border-indigo-500/50'
          : 'bg-[var(--bg-surface-muted)]/55 border-[var(--border-subtle)]'
      }`}
    >
      <header className="px-1.5 pb-3 border-b border-[var(--border-subtle)] flex items-start justify-between gap-2">
        <div>
          <StatusLabel label={column.label} colorHex={column.color} />
          <p className="mt-1.5 text-xs font-mono font-semibold tabular-nums text-[var(--text-secondary)]">
            {formatMAD(column.totalAmount)}
          </p>
        </div>
        <span className="text-xs font-mono font-semibold tabular-nums px-2 py-0.5 rounded-md bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[var(--text-primary)]">
          {column.count}
        </span>
      </header>

      <div className="mt-3 flex-1 space-y-2.5 min-h-[240px]">
        {column.items.length === 0 ? (
          <p className="text-xs text-center text-[var(--text-muted)] py-10">
            Aucun lead à cette étape
          </p>
        ) : (
          column.items.map((lead) => (
            <KanbanCard
              key={lead.id}
              lead={lead}
              assigneeName={getUserName(lead.assigneeId)}
              onSelectStage={onSelectStage}
            />
          ))
        )}
      </div>
    </section>
  );
}
