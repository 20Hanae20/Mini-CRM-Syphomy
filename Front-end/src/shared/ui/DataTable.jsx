import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-react';
import { EmptyState } from './EmptyState.jsx';
import { TableSkeleton } from './Skeleton.jsx';

export function DataTable({
  columns = [],
  data = [],
  loading = false,
  sortBy = null,
  sortDir = 'asc',
  onSort = null,
  onRowClick = null,
  emptyTitle = 'Aucune donnée trouvée',
  emptyDescription = 'Modifiez vos critères ou ajoutez un élément.',
  emptyAction = null,
  rowKey = (row) => row.id,
}) {
  if (loading) {
    return <TableSkeleton rows={6} columns={Math.max(3, columns.length)} />;
  }

  if (!data.length) {
    return (
      <EmptyState
        title={emptyTitle}
        description={emptyDescription}
        actionLabel={emptyAction?.label}
        onAction={emptyAction?.onClick}
      />
    );
  }

  return (
    <div className="surface-card overflow-hidden">
      <div className="overflow-x-auto">
        <table className="w-full text-left border-collapse">
          <thead>
            <tr className="border-b border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]/60">
              {columns.map((col) => {
                const isSorted = sortBy === col.key;
                return (
                  <th
                    key={col.key}
                    scope="col"
                    className={`px-4 py-3 text-xs font-semibold text-[var(--text-secondary)] tracking-tight whitespace-nowrap ${
                      col.align === 'right' ? 'text-right' : ''
                    }`}
                  >
                    {col.sortable && onSort ? (
                      <button
                        type="button"
                        onClick={() => onSort(col.key)}
                        className="inline-flex items-center gap-1.5 hover:text-[var(--text-primary)] cursor-pointer"
                      >
                        <span>{col.label}</span>
                        {isSorted ? (
                          sortDir === 'asc' ? (
                            <ArrowUp className="w-3.5 h-3.5 text-indigo-500" aria-hidden="true" />
                          ) : (
                            <ArrowDown className="w-3.5 h-3.5 text-indigo-500" aria-hidden="true" />
                          )
                        ) : (
                          <ArrowUpDown className="w-3.5 h-3.5 opacity-45" aria-hidden="true" />
                        )}
                      </button>
                    ) : (
                      col.label
                    )}
                  </th>
                );
              })}
            </tr>
          </thead>
          <tbody className="divide-y divide-[var(--border-subtle)]">
            {data.map((row) => (
              <tr
                key={rowKey(row)}
                tabIndex={onRowClick ? 0 : undefined}
                onClick={onRowClick ? () => onRowClick(row) : undefined}
                onKeyDown={
                  onRowClick
                    ? (e) => {
                        if (
                          e.target !== e.currentTarget &&
                          ['BUTTON', 'A', 'INPUT', 'SELECT', 'TEXTAREA'].includes(e.target.tagName)
                        ) {
                          return;
                        }
                        if (e.key === 'Enter' || e.key === ' ') {
                          e.preventDefault();
                          onRowClick(row);
                        }
                      }
                    : undefined
                }
                className={`transition-colors duration-150 ${
                  onRowClick
                    ? 'hover:bg-[var(--bg-surface-muted)]/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-inset cursor-pointer'
                    : 'hover:bg-[var(--bg-surface-muted)]/35'
                }`}
              >
                {columns.map((col) => (
                  <td
                    key={col.key}
                    className={`px-4 py-3 text-sm text-[var(--text-primary)] ${
                      col.align === 'right' ? 'text-right tabular-nums' : ''
                    } ${col.numeric ? 'tabular-nums font-mono text-[13px]' : ''}`}
                  >
                    {col.render ? col.render(row) : row[col.key]}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
