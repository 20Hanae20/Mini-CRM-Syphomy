import { useTranslation } from 'react-i18next';
import { AlertTriangle, RefreshCw } from 'lucide-react';
import { Button } from './Button.jsx';

export function ErrorState({ title, message, onRetry }) {
  const { t } = useTranslation();

  return (
    <div
      role="alert"
      className="surface-card p-8 flex flex-col items-center text-center max-w-md mx-auto my-8"
    >
      <div className="w-11 h-11 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center mb-4">
        <AlertTriangle className="w-5 h-5" aria-hidden="true" />
      </div>
      <h3 className="text-base font-semibold text-[var(--text-primary)]">
        {title ?? t('common.states.errorTitle')}
      </h3>
      <p className="mt-1.5 text-sm text-[var(--text-secondary)]">
        {message ?? t('common.states.errorMessage')}
      </p>
      {onRetry ? (
        <Button variant="secondary" size="sm" onClick={onRetry} className="mt-5">
          <RefreshCw className="w-3.5 h-3.5" aria-hidden="true" />
          {t('common.actions.retry')}
        </Button>
      ) : null}
    </div>
  );
}
