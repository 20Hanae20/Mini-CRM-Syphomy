export function Skeleton({ className = 'h-4 w-full' }) {
  return (
    <div
      aria-hidden="true"
      className={`animate-pulse rounded-lg bg-[var(--bg-surface-muted)] ${className}`}
    />
  );
}

export function TableSkeleton({ rows = 6, columns = 5 }) {
  return (
    <div className="surface-card overflow-hidden">
      <div className="p-4 border-b border-[var(--border-subtle)] flex items-center justify-between gap-4">
        <Skeleton className="h-5 w-40" />
        <Skeleton className="h-9 w-32" />
      </div>
      <div className="divide-y divide-[var(--border-subtle)]">
        {Array.from({ length: rows }).map((_, rowIdx) => (
          <div key={rowIdx} className="px-4 py-3.5 grid gap-4" style={{ gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))` }}>
            {Array.from({ length: columns }).map((__, colIdx) => (
              <Skeleton key={colIdx} className="h-4 w-3/4" />
            ))}
          </div>
        ))}
      </div>
    </div>
  );
}
