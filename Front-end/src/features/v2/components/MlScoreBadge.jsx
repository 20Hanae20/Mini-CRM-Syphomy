import { Sparkles } from 'lucide-react';

export function MlScoreBadge({ probability = 0.72 }) {
  const pct = Math.round(probability * 100);
  return (
    <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-500/12 text-indigo-700 dark:text-indigo-300 text-xs font-medium tabular-nums">
      <Sparkles className="w-3.5 h-3.5" aria-hidden="true" />
      Prédiction conversion : {pct} %
    </span>
  );
}
