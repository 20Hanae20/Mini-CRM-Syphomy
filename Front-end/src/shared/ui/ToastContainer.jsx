import { useTranslation } from 'react-i18next';
import { AlertCircle, CheckCircle2, Info, X } from 'lucide-react';

const ICONS = {
  success: CheckCircle2,
  error: AlertCircle,
  info: Info,
};

const STYLES = {
  success: 'border-emerald-500/30 text-emerald-700 dark:text-emerald-300',
  error: 'border-rose-500/30 text-rose-700 dark:text-rose-300',
  info: 'border-indigo-500/30 text-indigo-700 dark:text-indigo-300',
};

export function ToastContainer({ toasts = [], onDismiss }) {
  const { t } = useTranslation();

  if (!toasts.length) return null;

  return (
    <div
      aria-live="polite"
      className="fixed bottom-5 end-5 z-50 flex flex-col gap-2.5 max-w-sm w-[calc(100vw-2.5rem)]"
    >
      {toasts.map((toast) => {
        const Icon = ICONS[toast.type] || Info;
        return (
          <div
            key={toast.id}
            role="status"
            className={`surface-elevated flex items-start gap-3 px-4 py-3.5 border ${
              STYLES[toast.type] || STYLES.info
            }`}
          >
            <Icon className="w-4 h-4 mt-0.5 shrink-0" aria-hidden="true" />
            <div className="flex-1 min-w-0">
              {toast.title ? (
                <p className="text-sm font-semibold text-[var(--text-primary)]">{toast.title}</p>
              ) : null}
              <p className="text-xs text-[var(--text-secondary)] leading-relaxed">{toast.message}</p>
            </div>
            <button
              type="button"
              onClick={() => onDismiss(toast.id)}
              aria-label={t('common.actions.closeNotification')}
              className="p-1 rounded-md text-[var(--text-muted)] hover:text-[var(--text-primary)] cursor-pointer"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          </div>
        );
      })}
    </div>
  );
}
