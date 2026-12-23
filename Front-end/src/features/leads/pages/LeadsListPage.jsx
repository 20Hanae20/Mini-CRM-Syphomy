import { useCallback, useEffect, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';
import { Download, Plus, Search } from 'lucide-react';
import { useAuth } from '../../auth/index.js';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import { useDebounce } from '../../../shared/hooks/useDebounce.js';
import { LEAD_SOURCES, PIPELINE_STAGES } from '../../../shared/theme/tokens.js';
import {
  Button,
  Card,
  DataTable,
  ErrorState,
  PageHeader,
  Select,
  StatusLabel,
} from '../../../shared/ui/index.js';
import {
  downloadBlob,
  downloadCsv,
  formatDateCasablanca,
  formatMAD,
  getLeadDisplayName,
} from '../../../shared/utils/formatters.js';
import { getStageMeta } from '../../../shared/utils/pipelineRules.js';
import { LeadFormModal } from '../components/LeadFormModal.jsx';
import { leadsService } from '../services/leadsService.js';

export function LeadsListPage() {
  const { isAdmin } = useAuth();
  const { toast } = useToast();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();

  const [search, setSearch] = useState('');
  const debouncedSearch = useDebounce(search, 200);

  const [filters, setFilters] = useState(() => ({
    stageId: searchParams.get('stageId') || '',
    source: '',
    assigneeId: '',
    category: '',
    minAmount: '',
    maxAmount: '',
    dateFrom: '',
    dateTo: '',
  }));
  const [sortBy, setSortBy] = useState('updatedAt');
  const [sortDir, setSortDir] = useState('desc');
  const [page, setPage] = useState(1);
  const [limit, setLimit] = useState(15);

  const [result, setResult] = useState({ items: [], total: 0, page: 1, totalPages: 1, users: [] });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [createOpen, setCreateOpen] = useState(false);

  const loadLeads = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await leadsService.list({
        search: debouncedSearch,
        ...filters,
        sortBy,
        sortDir,
        page,
        limit,
      });
      setResult(data);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [debouncedSearch, filters, sortBy, sortDir, page, limit]);

  useEffect(() => {
    loadLeads();
  }, [loadLeads]);

  const handleSort = (colKey) => {
    if (sortBy === colKey) {
      setSortDir((d) => (d === 'asc' ? 'desc' : 'asc'));
    } else {
      setSortBy(colKey);
      setSortDir('asc');
    }
    setPage(1);
  };

  const handleExportCsv = async () => {
    try {
      const filename = `yallead-leads-${new Date().toISOString().slice(0, 10)}.csv`;
      const exported = await leadsService.exportCsv({
        search: debouncedSearch,
        ...filters,
        sortBy,
        sortDir,
      });
      if (exported?.blob) {
        downloadBlob(filename, exported.blob);
        toast.success('Export CSV téléchargé.');
        return;
      }
      const items = Array.isArray(exported?.items) ? exported.items : [];
      downloadCsv(
        filename,
        [
          { key: 'company', label: 'Entreprise' },
          { key: 'firstName', label: 'Prénom' },
          { key: 'lastName', label: 'Nom' },
          { key: 'email', label: 'Email' },
          { key: 'phone', label: 'Téléphone' },
          { key: 'city', label: 'Ville' },
          { key: 'source', label: 'Source' },
          { key: 'stageLabel', label: 'Étape' },
          { key: 'score', label: 'Score' },
          { key: 'estimatedAmount', label: 'Montant (MAD)' },
        ],
        items.map((l) => ({
          ...l,
          stageLabel: getStageMeta(l.stageId).label,
        })),
      );
      toast.success(`${items.length} lead(s) exporté(s) en CSV.`);
    } catch (err) {
      toast.error(err.message);
    }
  };

  const getUserName = (uid) => {
    const u = result.users.find((item) => item.id === uid);
    return u ? `${u.firstName} ${u.lastName}` : 'Non assigné';
  };

  const columns = [
    {
      key: 'company',
      label: 'Entreprise & Contact',
      sortable: true,
      render: (row) => (
        <div>
          <p className="font-medium text-[var(--text-primary)]">{getLeadDisplayName(row)}</p>
          <p className="text-xs text-[var(--text-muted)]">
            {row.firstName} {row.lastName} · {row.city}
          </p>
        </div>
      ),
    },
    {
      key: 'stageId',
      label: 'Étape',
      sortable: true,
      render: (row) => {
        const st = getStageMeta(row.stageId);
        return <StatusLabel label={st.label} colorHex={st.color} />;
      },
    },
    {
      key: 'source',
      label: 'Source',
      sortable: true,
      render: (row) => <span className="text-xs text-[var(--text-secondary)]">{row.source}</span>,
    },
    {
      key: 'score',
      label: 'Score',
      sortable: true,
      numeric: true,
      render: (row) => {
        const score = Number(row.score ?? 0);
        const tone = score >= 70 ? 'hot' : score >= 40 ? 'warm' : 'cold';
        const label = score >= 70 ? 'Chaud' : score >= 40 ? 'Tiède' : 'Froid';
        return (
          <span className="inline-flex items-center gap-2 tabular-nums">
            <span className="font-semibold">{score}</span>
            <StatusLabel label={label} tone={tone} />
          </span>
        );
      },
    },
    {
      key: 'estimatedAmount',
      label: 'Montant',
      sortable: true,
      align: 'right',
      numeric: true,
      render: (row) => formatMAD(row.estimatedAmount),
    },
    ...(isAdmin
      ? [
          {
            key: 'assigneeId',
            label: 'Commercial',
            render: (row) => (
              <span className="text-xs text-[var(--text-secondary)]">
                {getUserName(row.assigneeId)}
              </span>
            ),
          },
        ]
      : []),
    {
      key: 'updatedAt',
      label: 'Mis à jour',
      sortable: true,
      align: 'right',
      render: (row) => (
        <span className="text-xs text-[var(--text-muted)] tabular-nums">
          {formatDateCasablanca(row.updatedAt)}
        </span>
      ),
    },
  ];

  if (error) return <ErrorState message={error} onRetry={loadLeads} />;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Liste des leads"
        subtitle={`${result.total} lead(s) trouvé(s) · Recherche multicritères et export CSV`}
        actions={
          <>
            <Button variant="secondary" size="sm" onClick={handleExportCsv}>
              <Download className="w-3.5 h-3.5" aria-hidden="true" />
              Exporter CSV
            </Button>
            <Button size="sm" onClick={() => setCreateOpen(true)}>
              <Plus className="w-4 h-4" aria-hidden="true" />
              Nouveau lead
            </Button>
          </>
        }
      />

      {/* Filtres multicritères */}
      <Card padding="p-4">
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
          <div className="relative">
            <Search
              className="w-4 h-4 text-[var(--text-muted)] absolute left-3.5 top-1/2 -translate-y-1/2"
              aria-hidden="true"
            />
            <input
              type="search"
              value={search}
              onChange={(e) => {
                setSearch(e.target.value);
                setPage(1);
              }}
              placeholder="Nom, entreprise, email, ville..."
              aria-label="Rechercher un lead"
              className="w-full h-11 pl-10 pr-3.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-sm"
            />
          </div>

          <Select
            aria-label="Filtrer par étape"
            value={filters.stageId}
            onChange={(e) => {
              setFilters((f) => ({ ...f, stageId: e.target.value }));
              setPage(1);
            }}
            options={[
              { value: '', label: 'Toutes les étapes' },
              ...PIPELINE_STAGES.map((s) => ({ value: String(s.id), label: s.label })),
            ]}
          />

          <Select
            aria-label="Filtrer par source"
            value={filters.source}
            onChange={(e) => {
              setFilters((f) => ({ ...f, source: e.target.value }));
              setPage(1);
            }}
            options={[
              { value: '', label: 'Toutes les sources' },
              ...LEAD_SOURCES.map((s) => ({ value: s, label: s })),
            ]}
          />

          <Select
            aria-label="Filtrer par température"
            value={filters.category}
            onChange={(e) => {
              setFilters((f) => ({ ...f, category: e.target.value }));
              setPage(1);
            }}
            options={[
              { value: '', label: 'Toutes températures' },
              { value: 'CHAUD', label: 'Chaud (≥ 70)' },
              { value: 'TIEDE', label: 'Tiède (40–69)' },
              { value: 'FROID', label: 'Froid (< 40)' },
            ]}
          />

          {isAdmin ? (
            <Select
              aria-label="Filtrer par commercial"
              value={filters.assigneeId}
              onChange={(e) => {
                setFilters((f) => ({ ...f, assigneeId: e.target.value }));
                setPage(1);
              }}
              options={[
                { value: '', label: 'Tous les commerciaux' },
                { value: 'UNASSIGNED', label: 'Non assignés' },
                ...result.users
                  .filter((u) => u.role === 'ROLE_COMMERCIAL')
                  .map((u) => ({ value: u.id, label: `${u.firstName} ${u.lastName}` })),
              ]}
            />
          ) : null}

          <input
            type="number"
            min="0"
            placeholder="Montant min (MAD)"
            aria-label="Montant minimum en MAD"
            value={filters.minAmount}
            onChange={(e) => {
              setFilters((f) => ({ ...f, minAmount: e.target.value }));
              setPage(1);
            }}
            className="h-11 px-3.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-sm"
          />

          <input
            type="date"
            aria-label="Créé depuis le"
            value={filters.dateFrom}
            onChange={(e) => {
              setFilters((f) => ({ ...f, dateFrom: e.target.value }));
              setPage(1);
            }}
            className="h-11 px-3.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-sm"
          />

          <input
            type="date"
            aria-label="Créé jusqu'au"
            value={filters.dateTo}
            onChange={(e) => {
              setFilters((f) => ({ ...f, dateTo: e.target.value }));
              setPage(1);
            }}
            className="h-11 px-3.5 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-sm"
          />
        </div>
      </Card>

      <DataTable
        columns={columns}
        data={result.items}
        loading={loading}
        sortBy={sortBy}
        sortDir={sortDir}
        onSort={handleSort}
        onRowClick={(row) => navigate(`/leads/${row.id}`)}
        emptyTitle="Aucun lead ne correspond aux filtres"
        emptyAction={{ label: 'Créer un lead', onClick: () => setCreateOpen(true) }}
      />

      {/* Pagination (max 100) */}
      <div className="flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-[var(--text-secondary)]">
        <div className="flex items-center gap-2">
          <span>Lignes par page :</span>
          <select
            aria-label="Nombre de lignes par page"
            value={limit}
            onChange={(e) => {
              setLimit(Number(e.target.value));
              setPage(1);
            }}
            className="h-8 px-2 rounded-lg bg-[var(--bg-surface)] border border-[var(--border-subtle)]"
          >
            {[15, 25, 50, 100].map((val) => (
              <option key={val} value={val}>
                {val}
              </option>
            ))}
          </select>
        </div>

        <div className="flex items-center gap-2">
          <Button
            variant="secondary"
            size="sm"
            disabled={page <= 1}
            onClick={() => setPage((p) => Math.max(1, p - 1))}
          >
            Précédent
          </Button>
          <span className="tabular-nums px-2">
            Page {result.page} / {result.totalPages}
          </span>
          <Button
            variant="secondary"
            size="sm"
            disabled={page >= result.totalPages}
            onClick={() => setPage((p) => p + 1)}
          >
            Suivant
          </Button>
        </div>
      </div>

      <LeadFormModal
        open={createOpen}
        onClose={() => setCreateOpen(false)}
        onSaved={(created) => {
          toast.success(`Lead « ${getLeadDisplayName(created)} » créé.`);
          loadLeads();
        }}
      />
    </div>
  );
}
