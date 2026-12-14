import { useTranslation } from 'react-i18next';
import { PIPELINE_STAGES } from '../../../shared/theme/tokens.js';

export function LoginFunnelFallback() {
  const { t } = useTranslation();

  return (
    <div
      data-testid="login-funnel-fallback"
      className="absolute inset-0 flex items-center justify-center pointer-events-none overflow-hidden"
      aria-hidden="true"
    >
      <div className="w-full max-w-xl px-8 flex flex-col items-center gap-3 opacity-85">
        {PIPELINE_STAGES.map((stage, idx) => {
          const widthPct = 94 - idx * 11;
          return (
            <div
              key={stage.id}
              style={{ width: `${widthPct}%`, borderColor: `${stage.color}55` }}
              className="h-12 rounded-2xl border bg-[var(--bg-surface)]/75 shadow-sm flex items-center justify-between px-5"
            >
              <span className="text-xs font-semibold text-[var(--text-primary)]">
                0{stage.order}. {t(`common.stages.${stage.key}`)}
              </span>
              <span
                className="w-2.5 h-2.5 rounded-xs"
                style={{ backgroundColor: stage.color }}
              />
            </div>
          );
        })}
      </div>
    </div>
  );
}
