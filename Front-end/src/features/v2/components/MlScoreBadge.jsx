import { useEffect, useState } from 'react';
import { AlertTriangle, Sparkles } from 'lucide-react';
import { v2Service } from '../services/v2Service.js';

function toPercent({ score, probability }) {
  if (score !== undefined && score !== null && score !== '') {
    const value = Number(score);
    if (Number.isFinite(value)) return Math.round(value);
  }
  if (probability !== undefined && probability !== null && probability !== '') {
    const value = Number(probability);
    if (Number.isFinite(value)) return Math.round(value * 100);
  }
  return null;
}

const BASE_CLASS =
  'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium tabular-nums';

/**
 * Badge du score ML. Peut recevoir un leadId (chargement via l'API) ou des
 * valeurs déjà calculées. Ne bloque jamais l'affichage : en cas d'échec il
 * retombe sur le score fourni en props, sinon sur un badge neutre.
 */
export function MlScoreBadge({
  leadId = null,
  score,
  probability,
  source = null,
  modelVersion = null,
  label = 'Prédiction conversion',
  className = '',
}) {
  const [remote, setRemote] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (null === leadId || undefined === leadId) return undefined;
    let active = true;
    setLoading(true);
    setError(null);
    v2Service
      .getLeadScore(leadId)
      .then((data) => {
        if (active) setRemote(data);
      })
      .catch((err) => {
        if (active) setError(err.message);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [leadId]);

  const percent = remote?.score ?? toPercent({ score, probability });
  const effectiveSource = remote?.source ?? source;
  const effectiveVersion = remote?.ml?.modelVersion ?? modelVersion;
  const isRules = effectiveSource === 'RULES';

  if (loading && null === percent) {
    return (
      <span
        className={`${BASE_CLASS} bg-[var(--bg-surface-muted)] text-[var(--text-muted)] ${className}`}
        aria-busy="true"
      >
        <Sparkles className="w-3.5 h-3.5 animate-pulse" aria-hidden="true" />
        Calcul du score…
      </span>
    );
  }

  if (error && null === percent) {
    return (
      <span
        title={error}
        className={`${BASE_CLASS} bg-amber-500/12 text-amber-700 dark:text-amber-300 ${className}`}
      >
        <AlertTriangle className="w-3.5 h-3.5" aria-hidden="true" />
        Score ML indisponible
      </span>
    );
  }

  if (null === percent) return null;

  return (
    <span
      title={
        isRules
          ? 'Service ML indisponible : score calculé par règles'
          : effectiveVersion
            ? `Modèle ${effectiveVersion}`
            : undefined
      }
      className={`${BASE_CLASS} ${
        isRules
          ? 'bg-[var(--bg-surface-muted)] text-[var(--text-secondary)]'
          : 'bg-indigo-500/12 text-indigo-700 dark:text-indigo-300'
      } ${className}`}
    >
      {isRules ? (
        <AlertTriangle className="w-3.5 h-3.5" aria-hidden="true" />
      ) : (
        <Sparkles className="w-3.5 h-3.5" aria-hidden="true" />
      )}
      {label} : {percent} %
      {effectiveVersion ? <span className="opacity-70">· {effectiveVersion}</span> : null}
    </span>
  );
}
