import {
  Area,
  AreaChart,
  Bar,
  BarChart,
  CartesianGrid,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts';
import { Card, DataTable, StatusLabel } from '../../../shared/ui/index.js';
import { formatMAD, formatPercent } from '../../../shared/utils/formatters.js';

export function DashboardCharts({ bySource, trend, lostReasons, leaderboard, isAdmin }) {
  const tooltipStyle = {
    backgroundColor: 'var(--bg-surface-elevated)',
    border: '1px solid var(--border-subtle)',
    borderRadius: '12px',
    fontSize: '12px',
    color: 'var(--text-primary)',
  };

  const leaderboardColumns = [
    {
      key: 'name',
      label: 'Commercial',
      render: (row) => (
        <div>
          <p className="font-medium text-[var(--text-primary)]">{row.name}</p>
          <p className="text-xs text-[var(--text-muted)]">{row.city}</p>
        </div>
      ),
    },
    {
      key: 'isActive',
      label: 'Statut',
      render: (row) => (
        <StatusLabel
          label={row.isActive ? 'Actif' : 'Inactif'}
          tone={row.isActive ? 'success' : 'neutral'}
        />
      ),
    },
    {
      key: 'activeCount',
      label: 'En cours',
      align: 'right',
      numeric: true,
    },
    {
      key: 'wonCount',
      label: 'Gagnés',
      align: 'right',
      numeric: true,
    },
    {
      key: 'conversion',
      label: 'Conversion',
      align: 'right',
      numeric: true,
      render: (row) => formatPercent(row.conversion),
    },
    {
      key: 'wonAmount',
      label: 'CA gagné',
      align: 'right',
      numeric: true,
      render: (row) => <span className="font-semibold">{formatMAD(row.wonAmount)}</span>,
    },
  ];

  return (
    <div className="space-y-6">
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card>
          <div className="mb-4">
            <h2 className="text-base font-semibold text-[var(--text-primary)]">
              Tendance des leads et gains
            </h2>
            <p className="text-xs text-[var(--text-muted)]">
              Créations quotidiennes vs dossiers gagnés (heure de Casablanca)
            </p>
          </div>
          {trend.length === 0 ? (
            <p className="py-12 text-center text-xs text-[var(--text-muted)]">
              Aucune donnée sur cette période.
            </p>
          ) : (
            <div className="h-64 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <AreaChart data={trend} margin={{ top: 8, right: 12, left: -16, bottom: 0 }}>
                  <defs>
                    <linearGradient id="dashLeadsGrad" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="5%" stopColor="#4f46e5" stopOpacity={0.35} />
                      <stop offset="95%" stopColor="#4f46e5" stopOpacity={0} />
                    </linearGradient>
                  </defs>
                  <CartesianGrid strokeDasharray="3 3" stroke="var(--border-subtle)" />
                  <XAxis dataKey="label" tick={{ fontSize: 11, fill: '#94a3b8' }} />
                  <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#94a3b8' }} />
                  <Tooltip contentStyle={tooltipStyle} />
                  <Area
                    type="monotone"
                    dataKey="leads"
                    name="Leads créés"
                    stroke="#4f46e5"
                    strokeWidth={2}
                    fillOpacity={1}
                    fill="url(#dashLeadsGrad)"
                  />
                  <Area
                    type="monotone"
                    dataKey="won"
                    name="Gagnés"
                    stroke="#10b981"
                    strokeWidth={2}
                    fillOpacity={0.15}
                    fill="#10b981"
                  />
                </AreaChart>
              </ResponsiveContainer>
            </div>
          )}
        </Card>

        <Card>
          <div className="mb-4">
            <h2 className="text-base font-semibold text-[var(--text-primary)]">
              Répartition par source d’acquisition
            </h2>
            <p className="text-xs text-[var(--text-muted)]">Volume de leads par canal</p>
          </div>
          {bySource.length === 0 ? (
            <p className="py-12 text-center text-xs text-[var(--text-muted)]">
              Aucune donnée par source sur cette période.
            </p>
          ) : (
            <div className="h-64 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={bySource} margin={{ top: 8, right: 12, left: -16, bottom: 0 }}>
                  <CartesianGrid strokeDasharray="3 3" stroke="var(--border-subtle)" />
                  <XAxis
                    dataKey="source"
                    tick={{ fontSize: 10, fill: '#94a3b8' }}
                    interval={0}
                    angle={-18}
                    textAnchor="end"
                    height={54}
                  />
                  <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#94a3b8' }} />
                  <Tooltip contentStyle={tooltipStyle} />
                  <Bar dataKey="count" name="Leads" fill="#0d9488" radius={[6, 6, 0, 0]} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          )}
        </Card>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <Card className={isAdmin ? 'lg:col-span-5' : 'lg:col-span-12'}>
          <div className="mb-4">
            <h2 className="text-base font-semibold text-[var(--text-primary)]">Motifs de perte</h2>
            <p className="text-xs text-[var(--text-muted)]">
              Analyse des opportunités clôturées « Perdu »
            </p>
          </div>
          {lostReasons.length === 0 ? (
            <p className="py-10 text-center text-xs text-[var(--text-muted)]">
              Aucun lead perdu enregistré sur cette période.
            </p>
          ) : (
            <div className="h-56 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart
                  layout="vertical"
                  data={lostReasons}
                  margin={{ top: 4, right: 16, left: 8, bottom: 4 }}
                >
                  <CartesianGrid strokeDasharray="3 3" stroke="var(--border-subtle)" />
                  <XAxis type="number" allowDecimals={false} tick={{ fontSize: 11, fill: '#94a3b8' }} />
                  <YAxis
                    type="category"
                    dataKey="reason"
                    width={150}
                    tick={{ fontSize: 11, fill: '#94a3b8' }}
                  />
                  <Tooltip contentStyle={tooltipStyle} />
                  <Bar dataKey="count" name="Dossiers perdus" fill="#e11d48" radius={[0, 6, 6, 0]} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          )}
        </Card>

        {isAdmin ? (
          <div className="lg:col-span-7 space-y-3">
            <div>
              <h2 className="text-base font-semibold text-[var(--text-primary)]">
                Classement par commercial
              </h2>
              <p className="text-xs text-[var(--text-muted)]">
                Performance et chiffre d’affaires gagné sur la période sélectionnée
              </p>
            </div>
            <DataTable columns={leaderboardColumns} data={leaderboard} />
          </div>
        ) : null}
      </div>
    </div>
  );
}
