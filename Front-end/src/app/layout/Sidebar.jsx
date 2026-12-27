import { useTranslation } from 'react-i18next';
import { NavLink } from 'react-router-dom';
import {
  Activity,
  BarChart3,
  BrainCircuit,
  ChevronLeft,
  ChevronRight,
  Clock,
  FileSpreadsheet,
  GitBranch,
  LayoutDashboard,
  MapPin,
  Settings,
  ShieldCheck,
  Users,
  X,
} from 'lucide-react';
import { useAuth } from '../../features/auth/index.js';

const COMMON_LINKS = [
  { to: '/', labelKey: 'dashboard', icon: LayoutDashboard, end: true },
  { to: '/leads', labelKey: 'leads', icon: BarChart3 },
  { to: '/pipeline', labelKey: 'pipeline', icon: GitBranch },
  { to: '/tasks', labelKey: 'tasks', icon: Clock },
];

const ADMIN_LINKS = [
  { to: '/admin/users', labelKey: 'users', icon: Users },
  { to: '/admin/assignment', labelKey: 'assignment', icon: ShieldCheck },
  { to: '/admin/import', labelKey: 'import', icon: FileSpreadsheet },
  { to: '/admin/audit', labelKey: 'audit', icon: Activity },
  { to: '/admin/settings', labelKey: 'settings', icon: Settings },
  { to: '/v2/ml-model', labelKey: 'mlModel', icon: BrainCircuit },
  { to: '/v2/carte', labelKey: 'leadsMap', icon: MapPin },
];

export function Sidebar({ collapsed, onToggleCollapse, mobileOpen, onCloseMobile }) {
  const { isAdmin } = useAuth();
  const { t } = useTranslation();

  const renderLinks = (items) =>
    items.map((item) => {
      const Icon = item.icon;
      const label = t(`layout.sidebar.links.${item.labelKey}`);
      return (
        <NavLink
          key={item.to}
          to={item.to}
          end={item.end}
          onClick={onCloseMobile}
          title={collapsed ? label : undefined}
          className={({ isActive }) =>
            `flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors duration-150 whitespace-nowrap ${
              isActive
                ? 'bg-indigo-600/12 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300'
                : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-muted)]/80'
            } ${collapsed ? 'justify-center px-2' : ''}`
          }
        >
          <Icon className="w-4 h-4 shrink-0" aria-hidden="true" />
          {!collapsed ? <span className="truncate">{label}</span> : null}
        </NavLink>
      );
    });

  const navContent = (
    <div className="flex flex-col h-full">
      <div
        className={`h-16 flex items-center border-b border-[var(--border-subtle)] px-4 ${
          collapsed ? 'justify-center' : 'justify-between'
        }`}
      >
        <div className="flex items-center gap-2.5 min-w-0">
          <div className="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-display font-bold text-sm shrink-0">
            Y
          </div>
          {!collapsed ? (
            <span className="font-display font-semibold text-base tracking-tight text-[var(--text-primary)] truncate">
              {t('common.brand')}
            </span>
          ) : null}
        </div>
        <button
          type="button"
          onClick={onCloseMobile}
          aria-label={t('layout.sidebar.closeMenu')}
          className="lg:hidden p-1.5 rounded-lg text-[var(--text-muted)] hover:text-[var(--text-primary)] cursor-pointer"
        >
          <X className="w-4 h-4" />
        </button>
      </div>

      <nav
        aria-label={t('layout.sidebar.navAriaLabel')}
        className="flex-1 overflow-y-auto px-3 py-4 space-y-6"
      >
        <div className="space-y-1">
          {!collapsed ? (
            <p className="px-3 pb-1 text-[11px] font-semibold text-[var(--text-muted)]">
              {t('layout.sidebar.sections.sales')}
            </p>
          ) : null}
          {renderLinks(COMMON_LINKS)}
        </div>

        {isAdmin ? (
          <div className="space-y-1 pt-3 border-t border-[var(--border-subtle)]">
            {!collapsed ? (
              <p className="px-3 pb-1 text-[11px] font-semibold text-[var(--text-muted)]">
                {t('layout.sidebar.sections.admin')}
              </p>
            ) : null}
            {renderLinks(ADMIN_LINKS)}
          </div>
        ) : null}
      </nav>

      <div className="p-3 border-t border-[var(--border-subtle)] flex items-center justify-between gap-2">
        {!collapsed ? (
          <NavLink
            to="/contact"
            className="text-xs font-medium text-[var(--text-muted)] hover:text-indigo-600 dark:hover:text-indigo-400 truncate px-2 py-1.5"
          >
            {t('layout.sidebar.publicFormLink')}
          </NavLink>
        ) : null}
        <button
          type="button"
          onClick={onToggleCollapse}
          aria-label={collapsed ? t('layout.sidebar.expand') : t('layout.sidebar.collapse')}
          className="hidden lg:inline-flex items-center justify-center w-8 h-8 rounded-lg text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-muted)] transition-colors cursor-pointer shrink-0"
        >
          {collapsed ? (
            <ChevronRight className="w-4 h-4 rtl:rotate-180" />
          ) : (
            <ChevronLeft className="w-4 h-4 rtl:rotate-180" />
          )}
        </button>
      </div>
    </div>
  );

  return (
    <>
      {/* Desktop sidebar */}
      <aside
        className={`hidden lg:flex flex-col shrink-0 sticky top-0 h-screen surface-glass border-e border-[var(--border-subtle)] transition-all duration-200 z-20 ${
          collapsed ? 'w-[72px]' : 'w-64'
        }`}
      >
        {navContent}
      </aside>

      {/* Mobile drawer */}
      {mobileOpen ? (
        <div
          className="fixed inset-0 z-50 lg:hidden flex"
          role="dialog"
          aria-modal="true"
          aria-label={t('layout.sidebar.mobileNavAriaLabel')}
        >
          <div
            className="fixed inset-0 bg-slate-950/50 backdrop-blur-xs"
            onClick={onCloseMobile}
          />
          <aside className="relative w-72 max-w-[82vw] h-full surface-glass border-e border-[var(--border-subtle)] shadow-2xl z-10">
            {navContent}
          </aside>
        </div>
      ) : null}
    </>
  );
}
