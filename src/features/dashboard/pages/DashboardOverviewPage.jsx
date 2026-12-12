import { lazy, useCallback, useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Download, GitBranch, Printer } from 'lucide-react';
import { useAuth } from '../../auth/index.js';
import { useTheme } from '../../../app/providers/ThemeProvider.jsx';
import { ThreeCanvasShell } from '../../../shared/three/ThreeCanvasShell.jsx';
import {
  Button,
  Card,
  DataTable,
  ErrorState,
  PageHeader,
  Select,
  Skeleton,
  StatusLabel,
} from '../../../shared/ui/index.js';
import {
  downloadCsv,
  formatDateCasablanca,
  formatMAD,
  formatPercent,
} from '../../../shared/utils/formatters.js';
import { getStageMeta } from '../../../shared/utils/pipelineRules.js';
import { DashboardCharts } from '../components/DashboardCharts.jsx';
import { PipelineFunnelFallback } from '../components/PipelineFunnelFallback.jsx';
import { TiltKpiCard } from '../components/TiltKpiCard.jsx';
import { dashboardService } from '../services/dashboardService.js';

const PipelineFunnel3D = lazy(() => import('../components/PipelineFunnel3D.jsx'));

const PERIOD_OPTIONS = [
  { value: '7d', label: '7 derniers jours' },
  { value: '30d', label: '30 derniers jours' },
  { value: '90d', label: '90 derniers jours' },
  { value: 'all', label: 'Toute la période' },
];

export function DashboardOverviewPage() {
  const { user, isAdmin } = useAuth();
  const { isDark } = useTheme();
  const navigate = useNavigate();

  const [period, setPeriod] = useState('90d');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [data, setData] = useState(null);

  const loadDashboard = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const res = await dashboardService.getDashboardData({ period, user });
      setData(res);
    } catch (err) {
      setError(err?.message || 'Impossible de charger les indicateurs du tableau de bord.');
    } finally {
      setLoading(false);
    }
  }, [period, user]);

  useEffect(() => {
    loadDashboard();
  }, [loadDashboard]);

  const handleSelectStage = useCallback(
    (stage) => {
      navigate(`/leads?stageId=${stage.id}`);
    },
    [navigate],
  );

  const handleExportCsv = () => {
    if (!data) return;
    downloadCsv(
      `tableau_bord_atlascrm_${period}.csv`,
      [
        { key: 'metric', label: 'Indicateur' },
        { key: 'value', label: 'Valeur' },
      ],
      [
        { metric: 'Période', value: period },
        { metric: 'Total leads', value: data.kpis.totalLeads },
        { metric: 'Montant en cours (MAD)', value: Math.round(data.kpis.pipelineAmount) },
        { metric: 'Montant gagné (MAD)', value: Math.round(data.kpis.wonAmount) },
        { metric: 'Conversion globale (%)', value: data.kpis.globalConversion.toFixed(1) },
        { metric: 'Réussite des clos (%)', value: data.kpis.winRate.toFixed(1) },
        { metric: 'Délai moyen 1er contact (h)', value: data.kpis.avgFirstContactHours.toFixed(1) },
        { metric: 'Relances en retard', value: data.kpis.overdueFollowUpsCount },
      ],
    );
  };

  const recentColumns = [
    {
      key: 'company',
      label: 'Entreprise & Contact',
      render: (row) => (
        <div>
          <p className="font-medium text-[var(--text-primary)]">{row.company}</p>
          <p className="text-xs text-[var(--text-muted)]">
            {row.firstName} {row.lastName} · {row.city}
          </p>
        </div>
      ),
    },
    {
      key: 'stageId',
      label: 'Étape',
      render: (row) => {
        const st = getStageMeta(row.stageId);
        return <StatusLabel label={st.label} colorHex={st.color} />;
      },
    },
    {
      key: 'score',
      label: 'Score',
      numeric: true,
      render: (row) => {
        const tone = row.score >= 70 ? 'hot' : row.score >= 40 ? 'warm' : 'cold';
        const label = row.score >= 70 ? 'Chaud' : row.score >= 40 ? 'Tiède' : 'Froid';
        return (
          <span className="inline-flex items-center gap-2 tabular-nums">
            <span className="font-semibold">{row.score}</span>
            <StatusLabel label={label} tone={tone} />
          </span>
        );
      },
    },
    {
      key: 'estimatedAmount',
      label: 'Montant',
      align: 'right',
      numeric: true,
      render: (row) => formatMAD(row.estimatedAmount),
    },
    {
      key: 'updatedAt',
      label: 'Activité',
      align: 'right',
      render: (row) => (
        <span className="text-xs text-[var(--text-muted)] tabular-nums">
          {formatDateCasablanca(row.updatedAt)}
        </span>
      ),
    },
  ];

  return (
    <div className="space-y-8">
      <PageHeader
        title={`Bonjour ${user?.firstName || ''}`}
        subtitle={
          isAdmin
            ? `Vue globale du pipeline · ${data?.kpis?.totalLeads ?? 0} leads sur la période`
            : `Votre portefeuille commercial · ${data?.kpis?.totalLeads ?? 0} leads assignés`
        }
        actions={
          <div className="flex flex-wrap items-center gap-2.5 print:hidden">
            <div className="w-44">
              <Select
                aria-label="Période d’analyse"
                value={period}
                onChange={(e) => setPeriod(e.target.value)}
              >
                {PERIOD_OPTIONS.map((opt) => (
                  <option key={opt.value} value={opt.value}>
                    {opt.label}
                  </option>
                ))}
              </Select>
            </div>
            <Button variant="secondary" size="sm" onClick={handleExportCsv}>
              <Download className="w-3.5 h-3.5" aria-hidden="true" />
              Export CSV
            </Button>
            <Button variant="secondary" size="sm" onClick={() => window.print()}>
              <Printer className="w-3.5 h-3.5" aria-hidden="true" />
              Export PDF
            </Button>
            <Button size="sm" onClick={() => navigate('/pipeline')}>
              <GitBranch className="w-3.5 h-3.5" aria-hidden="true" />
              Pipeline Kanban
            </Button>
          </div>
        }
      />

      {error ? (
        <ErrorState message={error} onRetry={loadDashboard} />
      ) : loading || !data ? (
        <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-6 gap-4">
          {Array.from({ length: 6 }).map((_, idx) => (
            <Skeleton key={idx} className="h-28 w-full" />
          ))}
        </div>
      ) : (
        <>
          {/* 6 KPIs avec tilt subtil */}
          <section
            aria-label="Indicateurs clés"
            className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4"
          >
            <TiltKpiCard
              label="Conversion globale"
              value={formatPercent(data.kpis.globalConversion)}
              hint={`${data.kpis.wonCount} / ${data.kpis.totalLeads} leads gagnés`}
            />
            <TiltKpiCard
              label="Réussite des clos"
              value={formatPercent(data.kpis.winRate)}
              hint={`${data.kpis.wonCount} gagnés · ${data.kpis.lostCount} perdus`}
            />
            <TiltKpiCard
              label="Délai 1er contact"
              value={`${data.kpis.avgFirstContactHours.toFixed(1).replace('.', ',')} h`}
              hint="Moyenne des leads contactés"
            />
            <TiltKpiCard
              label="Montant gagné"
              value={formatMAD(data.kpis.wonAmount)}
              hint={`${data.kpis.wonCount} dossiers signés`}
              valueClassName="text-emerald-600 dark:text-emerald-400"
            />
            <TiltKpiCard
              label="Montant en cours"
              value={formatMAD(data.kpis.pipelineAmount)}
              hint={`${data.kpis.activeCount} opportunités actives`}
            />
            <TiltKpiCard
              label="Relances en retard"
              value={String(data.kpis.overdueFollowUpsCount)}
              hint={`${formatPercent(data.kpis.overdueRatio)} des relances ouvertes`}
              valueClassName="text-rose-600 dark:text-rose-400"
            />
          </section>

          {/* Entonnoir 3D interactif + récapitulatif des 6 étapes */}
          <section aria-label="Entonnoir 3D du pipeline" className="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <Card className="lg:col-span-7">
              <div className="mb-3">
                <h2 className="text-base font-semibold text-[var(--text-primary)]">
                  Entonnoir 3D du pipeline
                </h2>
                <p className="text-xs text-[var(--text-muted)]">
                  Survolez ou cliquez sur une strate pour inspecter l’étape
                </p>
              </div>
              <ThreeCanvasShell
                fallback={
                  <PipelineFunnelFallback
                    stageSummary={data.stageSummary}
                    onSelectStage={handleSelectStage}
                  />
                }
              >
                <PipelineFunnel3D
                  stageSummary={data.stageSummary}
                  isDark={isDark}
                  onSelectStage={handleSelectStage}
                />
              </ThreeCanvasShell>
            </Card>

            <Card className="lg:col-span-5 flex flex-col justify-between">
              <div>
                <h2 className="text-base font-semibold text-[var(--text-primary)]">
                  Synthèse des 6 étapes
                </h2>
                <p className="text-xs text-[var(--text-muted)] mb-4">
                  Volume et valeur cumulée en MAD
                </p>
              </div>
              <div className="divide-y divide-[var(--border-subtle)]">
                {data.stageSummary.map((stage) => (
                  <button
                    key={stage.id}
                    type="button"
                    onClick={() => handleSelectStage(stage)}
                    className="w-full py-2.5 flex items-center justify-between gap-3 hover:bg-[var(--bg-surface-muted)]/50 px-2 rounded-lg transition-colors text-left cursor-pointer"
                  >
                    <StatusLabel label={stage.label} colorHex={stage.color} />
                    <span className="text-xs font-mono tabular-nums text-[var(--text-primary)]">
                      {stage.count} · <span className="text-[var(--text-secondary)]">{formatMAD(stage.amount)}</span>
                    </span>
                  </button>
                ))}
              </div>
            </Card>
          </section>

          {/* Graphiques Recharts + Classement Admin */}
          <DashboardCharts
            bySource={data.bySource}
            trend={data.trend}
            lostReasons={data.lostReasons}
            leaderboard={data.leaderboard}
            isAdmin={isAdmin}
          />

          {/* Leads récents */}
          <section aria-label="Activité récente" className="space-y-3">
            <h2 className="text-base font-semibold text-[var(--text-primary)]">
              Derniers leads mis à jour
            </h2>
            <DataTable
              columns={recentColumns}
              data={data.recentLeads}
              onRowClick={(row) => navigate(`/leads/${row.id}`)}
            />
          </section>
        </>
      )}
    </div>
  );
}
