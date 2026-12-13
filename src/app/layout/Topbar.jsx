import { useEffect, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Bell, CheckCheck, LogOut, Menu, Moon, Search, Sun, User } from 'lucide-react';
import { useAuth } from '../../features/auth/index.js';
import { notificationsService } from '../../features/notifications/index.js';
import { ROLES } from '../../shared/theme/tokens.js';
import { formatDateTimeCasablanca, getInitials } from '../../shared/utils/formatters.js';
import { useTheme } from '../providers/ThemeProvider.jsx';
import { useToast } from '../providers/ToastProvider.jsx';

export function Topbar({ onOpenMobileMenu, onOpenSearch }) {
  const { user, logout } = useAuth();
  const { isDark, toggleTheme } = useTheme();
  const { toast } = useToast();
  const navigate = useNavigate();

  const [notifOpen, setNotifOpen] = useState(false);
  const [profileOpen, setProfileOpen] = useState(false);
  const [notifications, setNotifications] = useState([]);
  const [notifError, setNotifError] = useState('');

  const notifRef = useRef(null);
  const profileRef = useRef(null);

  useEffect(() => {
    let active = true;
    if (!user?.id) return undefined;
    setNotifError('');
    notificationsService
      .list(user.id)
      .then((items) => {
        if (active) setNotifications(items);
      })
      .catch((err) => {
        if (active) setNotifError(err?.message || 'Impossible de charger les notifications.');
      });
    return () => {
      active = false;
    };
  }, [user?.id]);

  useEffect(() => {
    const onClickOutside = (e) => {
      if (notifRef.current && !notifRef.current.contains(e.target)) setNotifOpen(false);
      if (profileRef.current && !profileRef.current.contains(e.target)) setProfileOpen(false);
    };
    document.addEventListener('mousedown', onClickOutside);
    return () => document.removeEventListener('mousedown', onClickOutside);
  }, []);

  const unreadCount = notifications.filter((n) => !n.read).length;

  const markAsRead = async (notifId) => {
    try {
      const updated = await notificationsService.markAsRead(notifId, user?.id);
      setNotifications(updated);
    } catch (err) {
      toast.error(err?.message || 'Impossible de mettre à jour la notification.');
    }
  };

  const markAllRead = async () => {
    try {
      const updated = await notificationsService.markAllAsRead(user?.id);
      setNotifications(updated);
      toast.info('Toutes les notifications ont été marquées comme lues.');
    } catch (err) {
      toast.error(err?.message || 'Impossible de marquer les notifications comme lues.');
    }
  };

  const handleLogout = async () => {
    await logout();
    toast.info('Vous avez été déconnecté.');
    navigate('/login', { replace: true });
  };

  return (
    <header className="sticky top-0 z-30 h-16 surface-glass border-b border-[var(--border-subtle)] px-4 sm:px-6 flex items-center justify-between gap-4">
      <div className="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
        <button
          type="button"
          onClick={onOpenMobileMenu}
          aria-label="Ouvrir le menu de navigation"
          className="lg:hidden w-10 h-10 shrink-0 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] flex items-center justify-center text-[var(--text-primary)] cursor-pointer"
        >
          <Menu className="w-4 h-4" />
        </button>

        <button
          type="button"
          onClick={onOpenSearch}
          className="h-10 px-3 sm:px-3.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)] text-[var(--text-muted)] text-xs flex items-center gap-2 flex-1 max-w-xs sm:flex-none sm:w-72 min-w-0 transition-colors cursor-pointer"
        >
          <Search className="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
          <span className="truncate flex-1 text-left">Rechercher un lead...</span>
          <kbd className="hidden sm:inline-block px-1.5 py-0.5 rounded bg-[var(--bg-surface-muted)] text-[10px] font-mono text-[var(--text-secondary)]">
            Ctrl+K
          </kbd>
        </button>
      </div>

      <div className="flex items-center gap-2 sm:gap-3 shrink-0">
        {/* Notifications */}
        <div className="relative" ref={notifRef}>
          <button
            type="button"
            onClick={() => {
              setNotifOpen((prev) => !prev);
              setProfileOpen(false);
            }}
            aria-label={`Notifications (${unreadCount} non lues)`}
            aria-expanded={notifOpen}
            className="relative w-10 h-10 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)] flex items-center justify-center text-[var(--text-primary)] transition-colors cursor-pointer"
          >
            <Bell className="w-4 h-4" />
            {unreadCount > 0 ? (
              <span className="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-md bg-rose-600 text-white text-[10px] font-mono font-semibold flex items-center justify-center tabular-nums">
                {unreadCount}
              </span>
            ) : null}
          </button>

          {notifOpen ? (
            <div className="absolute right-0 mt-2 w-80 sm:w-96 surface-elevated border border-[var(--border-subtle)] shadow-2xl overflow-hidden z-40">
              <div className="px-4 py-3 border-b border-[var(--border-subtle)] flex items-center justify-between">
                <span className="text-sm font-semibold text-[var(--text-primary)]">
                  Notifications
                </span>
                {unreadCount > 0 ? (
                  <button
                    type="button"
                    onClick={markAllRead}
                    className="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer"
                  >
                    <CheckCheck className="w-3.5 h-3.5" aria-hidden="true" />
                    Tout marquer comme lu
                  </button>
                ) : null}
              </div>
              <div className="max-h-80 overflow-y-auto divide-y divide-[var(--border-subtle)]">
                {notifError ? (
                  <p role="alert" className="p-6 text-center text-xs text-rose-600 dark:text-rose-400">
                    {notifError}
                  </p>
                ) : notifications.length === 0 ? (
                  <p className="p-6 text-center text-xs text-[var(--text-muted)]">
                    Aucune notification récente.
                  </p>
                ) : (
                  notifications.map((n) => (
                    <button
                      key={n.id}
                      type="button"
                      onClick={() => {
                        markAsRead(n.id);
                        setNotifOpen(false);
                        navigate(
                          n.leadId
                            ? `/leads/${n.leadId}`
                            : n.type === 'LEAD_OVERDUE'
                              ? '/tasks'
                              : '/leads',
                        );
                      }}
                      className={`w-full text-left px-4 py-3 hover:bg-[var(--bg-surface-muted)]/70 transition-colors cursor-pointer ${
                        !n.read ? 'bg-indigo-500/5' : ''
                      }`}
                    >
                      <div className="flex items-center justify-between gap-2">
                        <span className="text-xs font-semibold text-[var(--text-primary)]">
                          {n.title}
                        </span>
                        {!n.read ? (
                          <span className="text-[11px] font-medium text-indigo-600 dark:text-indigo-400">
                            Nouveau
                          </span>
                        ) : null}
                      </div>
                      <p className="mt-1 text-xs text-[var(--text-secondary)] leading-relaxed">
                        {n.message}
                      </p>
                      <p className="mt-1 text-[11px] text-[var(--text-muted)] tabular-nums">
                        {formatDateTimeCasablanca(n.createdAt)}
                      </p>
                    </button>
                  ))
                )}
              </div>
            </div>
          ) : null}
        </div>

        {/* Thème */}
        <button
          type="button"
          onClick={toggleTheme}
          aria-label={isDark ? 'Passer au thème clair' : 'Passer au thème sombre'}
          className="w-10 h-10 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)] flex items-center justify-center text-[var(--text-primary)] transition-colors cursor-pointer"
        >
          {isDark ? <Sun className="w-4 h-4" /> : <Moon className="w-4 h-4" />}
        </button>

        {/* Profil */}
        <div className="relative" ref={profileRef}>
          <button
            type="button"
            onClick={() => {
              setProfileOpen((prev) => !prev);
              setNotifOpen(false);
            }}
            aria-expanded={profileOpen}
            aria-label="Menu du profil utilisateur"
            className="h-10 pl-2 pr-3 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)] flex items-center gap-2.5 transition-colors cursor-pointer"
          >
            <span className="w-7 h-7 rounded-lg bg-indigo-600/15 text-indigo-700 dark:text-indigo-300 text-xs font-semibold flex items-center justify-center shrink-0">
              {getInitials(user?.firstName, user?.lastName)}
            </span>
            <span className="hidden md:block text-left leading-tight">
              <span className="block text-xs font-semibold text-[var(--text-primary)] whitespace-nowrap">
                {user?.firstName} {user?.lastName}
              </span>
              <span className="block text-[11px] text-[var(--text-muted)] whitespace-nowrap">
                {user?.role === ROLES.ADMIN ? 'Administrateur' : 'Commercial'}
              </span>
            </span>
          </button>

          {profileOpen ? (
            <div className="absolute right-0 mt-2 w-60 surface-elevated border border-[var(--border-subtle)] shadow-2xl p-2 z-40">
              <div className="px-3 py-2 border-b border-[var(--border-subtle)] mb-1">
                <p className="text-xs font-semibold text-[var(--text-primary)] truncate">
                  {user?.firstName} {user?.lastName}
                </p>
                <p className="text-[11px] text-[var(--text-muted)] truncate">{user?.email}</p>
              </div>
              <Link
                to="/profil"
                onClick={() => setProfileOpen(false)}
                className="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium text-[var(--text-primary)] hover:bg-[var(--bg-surface-muted)] transition-colors mb-0.5"
              >
                <User className="w-3.5 h-3.5" aria-hidden="true" />
                <span>Mon profil</span>
              </Link>
              <button
                type="button"
                onClick={handleLogout}
                className="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-500/10 transition-colors cursor-pointer"
              >
                <LogOut className="w-3.5 h-3.5" aria-hidden="true" />
                <span>Se déconnecter</span>
              </button>
            </div>
          ) : null}
        </div>
      </div>
    </header>
  );
}
