import { useCallback, useEffect, useMemo, useState } from 'react';
import { ArrowRightLeft, Check, Edit2, Plus, Power, Search, X } from 'lucide-react';
import { useToast } from '../../../app/providers/ToastProvider.jsx';
import { ROLES } from '../../../shared/theme/tokens.js';
import {
  Button,
  ConfirmDialog,
  DataTable,
  ErrorState,
  PageHeader,
  StatusLabel,
} from '../../../shared/ui/index.js';
import { formatDateCasablanca, formatPhoneMA } from '../../../shared/utils/formatters.js';
import { ReassignLeadsModal } from '../components/ReassignLeadsModal.jsx';
import { UserFormModal } from '../components/UserFormModal.jsx';
import { usersService } from '../services/usersService.js';

function isPendingUser(user) {
  return !user?.isActive && (user?.approvalStatus === 'PENDING' || user?.status === 'PENDING');
}

const STATUS_TABS = [
  { key: 'ALL', label: 'Tous' },
  { key: 'ACTIVE', label: 'Actifs' },
  { key: 'PENDING', label: 'En attente' },
  { key: 'DISABLED', label: 'Désactivés' },
];

export function UsersPage() {
  const { toast } = useToast();
  const [users, setUsers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState('ALL');

  const [formOpen, setFormOpen] = useState(false);
  const [editingUser, setEditingUser] = useState(null);
  const [saving, setSaving] = useState(false);

  const [reassignTarget, setReassignTarget] = useState(null);
  const [statusTarget, setStatusTarget] = useState(null);
  const [rejectTarget, setRejectTarget] = useState(null);

  const fetchUsers = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await usersService.list();
      setUsers(data);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchUsers();
  }, [fetchUsers]);

  const counts = useMemo(() => {
    let active = 0;
    let pending = 0;
    let disabled = 0;
    for (const u of users) {
      if (isPendingUser(u)) pending += 1;
      else if (u.isActive) active += 1;
      else disabled += 1;
    }
    return {
      ALL: users.length,
      ACTIVE: active,
      PENDING: pending,
      DISABLED: disabled,
    };
  }, [users]);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return users.filter((u) => {
      if (statusFilter === 'ACTIVE' && !u.isActive) return false;
      if (statusFilter === 'PENDING' && !isPendingUser(u)) return false;
      if (statusFilter === 'DISABLED' && (u.isActive || isPendingUser(u))) return false;
      if (!q) return true;
      return `${u.firstName} ${u.lastName} ${u.email} ${u.city}`.toLowerCase().includes(q);
    });
  }, [users, search, statusFilter]);

  const handleSaveUser = async (payload) => {
    setSaving(true);
    try {
      if (editingUser) {
        await usersService.update(editingUser.id, payload);
        toast.success('Compte utilisateur mis à jour.');
      } else {
        await usersService.create(payload);
        toast.success('Nouvel utilisateur créé.');
      }
      setFormOpen(false);
      setEditingUser(null);
      await fetchUsers();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleToggleStatus = async () => {
    if (!statusTarget) return;
    setSaving(true);
    try {
      await usersService.toggleStatus(statusTarget.id, !statusTarget.isActive);
      toast.success(
        statusTarget.isActive ? 'Compte désactivé.' : 'Compte réactivé.',
      );
      setStatusTarget(null);
      await fetchUsers();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleApprovePending = async (targetUser) => {
    setSaving(true);
    try {
      await usersService.toggleStatus(targetUser.id, true);
      toast.success(`Compte de ${targetUser.firstName} ${targetUser.lastName} activé.`);
      await fetchUsers();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleRejectPending = async () => {
    if (!rejectTarget) return;
    setSaving(true);
    try {
      await usersService.rejectPending(rejectTarget.id);
      toast.info(`Demande de ${rejectTarget.firstName} ${rejectTarget.lastName} refusée.`);
      setRejectTarget(null);
      await fetchUsers();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleReassign = async (fromId, toId) => {
    setSaving(true);
    try {
      const res = await usersService.reassignLeads(fromId, toId);
      toast.success(`${res.reassignedCount} leads transférés avec succès.`);
      setReassignTarget(null);
      await fetchUsers();
    } catch (err) {
      toast.error(err.message);
    } finally {
      setSaving(false);
    }
  };

  const columns = [
    {
      key: 'name',
      label: 'Collaborateur',
      render: (row) => (
        <div>
          <p className="font-medium text-[var(--text-primary)]">
            {row.firstName} {row.lastName}
          </p>
          <p className="text-xs text-[var(--text-muted)]">
            {row.email} · {row.city || 'Maroc'}
          </p>
        </div>
      ),
    },
    {
      key: 'role',
      label: 'Rôle',
      render: (row) => (
        <span className="text-xs font-medium text-[var(--text-secondary)]">
          {row.role === ROLES.ADMIN ? 'Administrateur' : 'Commercial'}
        </span>
      ),
    },
    {
      key: 'phone',
      label: 'Téléphone',
      render: (row) => (
        <span className="text-xs font-mono tabular-nums text-[var(--text-secondary)]">
          {formatPhoneMA(row.phone)}
        </span>
      ),
    },
    {
      key: 'leadsCount',
      label: 'Portefeuille',
      align: 'right',
      numeric: true,
      render: (row) => `${row.leadsCount} (${row.activeLeadsCount} actifs)`,
    },
    {
      key: 'isActive',
      label: 'Statut',
      render: (row) => {
        if (isPendingUser(row)) {
          return <StatusLabel label="En attente" tone="warm" />;
        }
        return (
          <StatusLabel
            label={row.isActive ? 'Actif' : 'Désactivé'}
            tone={row.isActive ? 'success' : 'danger'}
          />
        );
      },
    },
    {
      key: 'createdAt',
      label: 'Créé le',
      render: (row) => (
        <span className="text-xs text-[var(--text-muted)] tabular-nums">
          {formatDateCasablanca(row.createdAt)}
        </span>
      ),
    },
    {
      key: 'actions',
      label: 'Actions',
      align: 'right',
      render: (row) => {
        if (isPendingUser(row)) {
          return (
            <div className="inline-flex items-center gap-1.5">
              <button
                type="button"
                disabled={saving}
                onClick={(e) => {
                  e.stopPropagation();
                  handleApprovePending(row);
                }}
                aria-label={`Activer ${row.firstName} ${row.lastName}`}
                className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-500/10 hover:bg-emerald-500/20 disabled:opacity-50 transition-colors cursor-pointer"
              >
                <Check className="w-3.5 h-3.5" aria-hidden="true" />
                <span>Activer</span>
              </button>
              <button
                type="button"
                disabled={saving}
                onClick={(e) => {
                  e.stopPropagation();
                  setRejectTarget(row);
                }}
                aria-label={`Refuser ${row.firstName} ${row.lastName}`}
                className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-600 dark:text-rose-400 bg-rose-500/10 hover:bg-rose-500/20 disabled:opacity-50 transition-colors cursor-pointer"
              >
                <X className="w-3.5 h-3.5" aria-hidden="true" />
                <span>Refuser</span>
              </button>
            </div>
          );
        }

        return (
          <div className="inline-flex items-center gap-1.5">
            <button
              type="button"
              onClick={(e) => {
                e.stopPropagation();
                setEditingUser(row);
                setFormOpen(true);
              }}
              aria-label={`Modifier ${row.firstName} ${row.lastName}`}
              className="p-2 rounded-lg text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-muted)] cursor-pointer"
            >
              <Edit2 className="w-3.5 h-3.5" />
            </button>
            <button
              type="button"
              onClick={(e) => {
                e.stopPropagation();
                setReassignTarget(row);
              }}
              disabled={!row.leadsCount}
              aria-label={`Réassigner les leads de ${row.firstName} ${row.lastName}`}
              title="Réassigner les leads"
              className="p-2 rounded-lg text-[var(--text-secondary)] hover:text-indigo-600 hover:bg-[var(--bg-surface-muted)] disabled:opacity-40 cursor-pointer"
            >
              <ArrowRightLeft className="w-3.5 h-3.5" />
            </button>
            <button
              type="button"
              onClick={(e) => {
                e.stopPropagation();
                setStatusTarget(row);
              }}
              aria-label={
                row.isActive
                  ? `Désactiver ${row.firstName} ${row.lastName}`
                  : `Activer ${row.firstName} ${row.lastName}`
              }
              className={`p-2 rounded-lg hover:bg-[var(--bg-surface-muted)] cursor-pointer ${
                row.isActive ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600'
              }`}
            >
              <Power className="w-3.5 h-3.5" />
            </button>
          </div>
        );
      },
    },
  ];

  if (error) {
    return <ErrorState message={error} onRetry={fetchUsers} />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Gestion des utilisateurs"
        subtitle="Administrez l’équipe commerciale, les accès actifs et le transfert de portefeuilles."
        actions={
          <Button
            onClick={() => {
              setEditingUser(null);
              setFormOpen(true);
            }}
          >
            <Plus className="w-4 h-4" aria-hidden="true" />
            Nouvel utilisateur
          </Button>
        }
      />

      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div
          className="inline-flex flex-wrap items-center gap-1.5 p-1 rounded-xl bg-[var(--bg-surface-muted)] border border-[var(--border-subtle)]"
          role="tablist"
          aria-label="Filtrer par statut"
        >
          {STATUS_TABS.map((tab) => {
            const active = statusFilter === tab.key;
            return (
              <button
                key={tab.key}
                type="button"
                role="tab"
                aria-selected={active}
                onClick={() => setStatusFilter(tab.key)}
                className={`px-3 py-1.5 rounded-lg text-xs font-medium transition-colors cursor-pointer inline-flex items-center gap-1.5 ${
                  active
                    ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-xs'
                    : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                }`}
              >
                <span>{tab.label}</span>
                <span className="text-[11px] font-mono tabular-nums text-[var(--text-muted)]">
                  {counts[tab.key]}
                </span>
              </button>
            );
          })}
        </div>

        <div className="flex items-center gap-3 w-full sm:w-auto">
          <div className="relative flex-1 sm:w-72">
            <Search
              className="w-4 h-4 text-[var(--text-muted)] absolute left-3.5 top-1/2 -translate-y-1/2"
              aria-hidden="true"
            />
            <input
              type="search"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Filtrer par nom, email ou ville..."
              aria-label="Filtrer les utilisateurs"
              className="w-full h-10 pl-10 pr-4 rounded-xl bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-sm"
            />
          </div>
          <p className="text-xs text-[var(--text-muted)] tabular-nums shrink-0">
            {filtered.length} compte(s)
          </p>
        </div>
      </div>

      <DataTable
        columns={columns}
        data={filtered}
        loading={loading}
        emptyTitle="Aucun utilisateur correspondant"
      />

      <UserFormModal
        open={formOpen}
        onClose={() => {
          setFormOpen(false);
          setEditingUser(null);
        }}
        initialUser={editingUser}
        onSubmit={handleSaveUser}
        loading={saving}
      />

      <ReassignLeadsModal
        open={Boolean(reassignTarget)}
        onClose={() => setReassignTarget(null)}
        sourceUser={reassignTarget}
        users={users}
        onConfirm={handleReassign}
        loading={saving}
      />

      <ConfirmDialog
        open={Boolean(statusTarget)}
        onClose={() => setStatusTarget(null)}
        onConfirm={handleToggleStatus}
        loading={saving}
        variant={statusTarget?.isActive ? 'danger' : 'primary'}
        title={statusTarget?.isActive ? 'Désactiver ce compte ?' : 'Réactiver ce compte ?'}
        message={
          statusTarget?.isActive
            ? `${statusTarget.firstName} ${statusTarget.lastName} ne pourra plus se connecter à AtlasCRM. Pensez à réassigner ses leads si besoin.`
            : `${statusTarget?.firstName} ${statusTarget?.lastName} retrouvera l’accès à son portefeuille.`
        }
        confirmLabel={statusTarget?.isActive ? 'Désactiver' : 'Réactiver'}
      />

      <ConfirmDialog
        open={Boolean(rejectTarget)}
        onClose={() => setRejectTarget(null)}
        onConfirm={handleRejectPending}
        loading={saving}
        variant="danger"
        title="Refuser cette demande d’inscription ?"
        message={
          rejectTarget
            ? `La demande de ${rejectTarget.firstName} ${rejectTarget.lastName} (${rejectTarget.email}) sera supprimée.`
            : ''
        }
        confirmLabel="Refuser"
      />
    </div>
  );
}
