import { useCallback, useEffect, useState } from 'react';
import { CheckCircle2, RefreshCw } from 'lucide-react';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import {
  Button,
  Card,
  ErrorState,
  PageHeader,
  Skeleton,
  StatusLabel,
} from '../../../shared/ui/index.js';
import { formatDateTimeCasablanca } from '../../../shared/utils/formatters.js';
import { MlScoreBadge } from '../components/MlScoreBadge.jsx';
import { v2Service } from '../services/v2Service.js';

const METRIC_LABELS = {
  auc: 'AUC',
  accuracy: 'Exactitude',
  precision: 'Précision',
  recall: 'Rappel',
  f1: 'F1',
};

function formatMetric(value) {
  if (typeof value !== 'number' || !Number.isFinite(value)) return '—';
  if (value >= 0 && value <= 1) return `${(value * 100).toFixed(1)} %`;
  return value.toFixed(2);
}

export function MlModelPage() {
  const { toast } = useToast();
  const [models, setModels] = useState(null);
  const [metrics, setMetrics] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [working, setWorking] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const [modelsResult, metricsResult] = await Promise.all([
        v2Service.getModels(),
        v2Service.getMetrics(),
      ]);
      setModels(modelsResult);
      setMetrics(metricsResult);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const handleRetrain = async () => {
    setWorking(true);
    try {
      await v2Service.retrain();
      toast.success('Réentraînement terminé, nouveau modèle enregistré.');
      await load();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setWorking(false);
    }
  };

  const handleActivate = async (id) => {
    setWorking(true);
    try {
      await v2Service.activateModel(id);
      toast.success('Modèle activé.');
      await load();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setWorking(false);
    }
  };

  if (error) return <ErrorState message={error} onRetry={load} />;

  const activeMetrics = metrics?.metrics ?? null;
  const metricEntries = activeMetrics
    ? Object.entries(activeMetrics).filter(([, value]) => typeof value === 'number')
    : [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Scoring prédictif ML (V2)"
        subtitle="Suivi du modèle de conversion et des variables explicatives"
        actions={
          <Button variant="secondary" size="sm" loading={working} onClick={handleRetrain}>
            <RefreshCw className="w-3.5 h-3.5" aria-hidden="true" />
            Réentraîner
          </Button>
        }
      />

      {loading ? (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <Card>
            <Skeleton className="h-36 w-full" />
          </Card>
          <Card>
            <Skeleton className="h-36 w-full" />
          </Card>
        </div>
      ) : (
        <>
          {metrics && metrics.mlConfigured === false ? (
            <Card className="border-amber-500/30 bg-amber-500/5">
              <p className="text-sm text-amber-800 dark:text-amber-300">
                Service ML non configuré (<code>ML_SERVICE_URL</code> absent) : le scoring par
                règles reste actif et ces écrans affichent le dernier état connu.
              </p>
            </Card>
          ) : null}

          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <Card className="space-y-4">
              <div className="flex items-start justify-between gap-3">
                <div>
                  <h2 className="text-base font-semibold text-[var(--text-primary)]">
                    Modèle actif
                  </h2>
                  <p className="text-xs text-[var(--text-muted)]">
                    Version déployée pour le scoring des leads
                  </p>
                </div>
                {metrics?.modelVersion ? (
                  <StatusLabel label={metrics.modelVersion} tone="success" />
                ) : (
                  <StatusLabel label="Aucun modèle actif" tone="neutral" />
                )}
              </div>

              <MlScoreBadge
                probability={activeMetrics?.auc}
                label="AUC du modèle"
                modelVersion={metrics?.modelVersion}
              />

              <dl className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-[var(--text-secondary)]">
                <div>
                  <dt className="text-[var(--text-muted)]">Entraîné le</dt>
                  <dd className="tabular-nums">{formatDateTimeCasablanca(metrics?.trainedAt)}</dd>
                </div>
                <div>
                  <dt className="text-[var(--text-muted)]">Activé le</dt>
                  <dd className="tabular-nums">{formatDateTimeCasablanca(metrics?.activatedAt)}</dd>
                </div>
              </dl>
            </Card>

            <Card className="space-y-4">
              <div>
                <h2 className="text-base font-semibold text-[var(--text-primary)]">
                  Métriques du modèle
                </h2>
                <p className="text-xs text-[var(--text-muted)]">
                  Évaluation du modèle actif sur les derniers leads
                </p>
              </div>

              {metricEntries.length === 0 ? (
                <p className="text-xs text-[var(--text-muted)]">Aucune métrique disponible.</p>
              ) : (
                <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
                  {metricEntries.map(([key, value]) => (
                    <div
                      key={key}
                      className="p-3 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]/40"
                    >
                      <p className="text-[11px] font-medium text-[var(--text-muted)]">
                        {METRIC_LABELS[key] || key}
                      </p>
                      <p className="mt-1 text-xl font-display font-bold tabular-nums text-[var(--text-primary)]">
                        {formatMetric(value)}
                      </p>
                    </div>
                  ))}
                </div>
              )}
            </Card>
          </div>

          <Card className="space-y-4">
            <div>
              <h2 className="text-base font-semibold text-[var(--text-primary)]">
                Registre des modèles
              </h2>
              <p className="text-xs text-[var(--text-muted)]">
                Un seul modèle est actif à la fois ; l'activation est réservée aux administrateurs.
              </p>
            </div>

            {!models?.items?.length ? (
              <p className="text-xs text-[var(--text-muted)]">
                Aucun modèle enregistré. Lancez un réentraînement pour en créer un.
              </p>
            ) : (
              <ul className="divide-y divide-[var(--border-subtle)]">
                {models.items.map((model) => (
                  <li
                    key={model.id}
                    className="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                  >
                    <div className="min-w-0">
                      <p className="text-sm font-semibold text-[var(--text-primary)]">
                        {model.version}
                      </p>
                      <p className="text-xs text-[var(--text-muted)] tabular-nums">
                        Entraîné le {formatDateTimeCasablanca(model.trainedAt)} · AUC{' '}
                        {formatMetric(model.metrics?.auc)}
                      </p>
                    </div>
                    <div className="flex items-center gap-3 shrink-0">
                      <StatusLabel
                        label={model.status}
                        tone={model.status === 'ACTIVE' ? 'success' : 'neutral'}
                      />
                      {model.status === 'ACTIVE' ? (
                        <CheckCircle2
                          className="w-4 h-4 text-emerald-500"
                          aria-label="Modèle actif"
                        />
                      ) : (
                        <Button
                          variant="secondary"
                          size="sm"
                          disabled={working}
                          onClick={() => handleActivate(model.id)}
                        >
                          Activer
                        </Button>
                      )}
                    </div>
                  </li>
                ))}
              </ul>
            )}
          </Card>
        </>
      )}
    </div>
  );
}
