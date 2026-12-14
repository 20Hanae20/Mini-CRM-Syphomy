import { lazy } from 'react';
import { useTranslation } from 'react-i18next';
import { Box } from 'lucide-react';
import { useTheme } from '../../app/providers/ThemeProvider.jsx';
import { ThreeCanvasShell } from '../three/ThreeCanvasShell.jsx';
import { Button } from './Button.jsx';

const LazyEmptyState3D = lazy(() => import('../three/EmptyState3D.jsx'));

export function EmptyState({
  title,
  description,
  actionLabel = null,
  onAction = null,
  isDark,
}) {
  const { t } = useTranslation();
  const { isDark: themeIsDark } = useTheme();
  const effectiveDark = isDark ?? themeIsDark;

  const fallbackIcon = (
    <div className="w-20 h-20 mx-auto rounded-2xl bg-[var(--accent-primary-soft)] text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
      <Box className="w-9 h-9" aria-hidden="true" />
    </div>
  );

  return (
    <div className="surface-card px-6 py-10 text-center max-w-lg mx-auto">
      <ThreeCanvasShell fallback={fallbackIcon} className="mb-4">
        <LazyEmptyState3D isDark={effectiveDark} />
      </ThreeCanvasShell>
      <h3 className="text-base font-semibold text-[var(--text-primary)]">
        {title ?? t('common.states.emptyTitle')}
      </h3>
      <p className="mt-1.5 text-sm text-[var(--text-secondary)] max-w-sm mx-auto">
        {description ?? t('common.states.emptyDescription')}
      </p>
      {actionLabel && onAction ? (
        <div className="mt-5">
          <Button onClick={onAction} size="sm">
            {actionLabel}
          </Button>
        </div>
      ) : null}
    </div>
  );
}
