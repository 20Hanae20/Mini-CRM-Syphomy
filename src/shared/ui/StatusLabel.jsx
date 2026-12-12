const TONE_CLASSES = {
  neutral: 'text-[var(--text-secondary)]',
  indigo: 'text-indigo-600 dark:text-indigo-400',
  teal: 'text-teal-700 dark:text-teal-400',
  hot: 'text-rose-600 dark:text-rose-400',
  warm: 'text-amber-700 dark:text-amber-400',
  cold: 'text-sky-700 dark:text-sky-400',
  success: 'text-emerald-700 dark:text-emerald-400',
  danger: 'text-rose-600 dark:text-rose-400',
};

/**
 * Indicateur de statut typographique épuré (sans capsule/pill, avec repère visuel optionnel).
 */
export function StatusLabel({ label, tone = 'neutral', colorHex = null, className = '' }) {
  return (
    <span
      className={`inline-flex items-center gap-2 text-xs font-semibold tracking-tight whitespace-nowrap ${
        TONE_CLASSES[tone] || TONE_CLASSES.neutral
      } ${className}`}
    >
      <span
        className="w-2 h-2 rounded-xs shrink-0"
        style={{ backgroundColor: colorHex || 'currentColor' }}
        aria-hidden="true"
      />
      <span>{label}</span>
    </span>
  );
}
