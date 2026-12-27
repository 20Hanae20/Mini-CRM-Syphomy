import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ForbiddenPage } from '../pages/ForbiddenPage.jsx';
import { NotFoundPage } from '../pages/NotFoundPage.jsx';
import { ThemeProvider } from '../providers/ThemeProvider.jsx';
import { ToastProvider } from '../providers/ToastProvider.jsx';
import { AuthProvider } from '../../features/auth/context/AuthContext.jsx';
import { LoginPage } from '../../features/auth/pages/LoginPage.jsx';
import { ProfilePage } from '../../features/auth/pages/ProfilePage.jsx';
import { RegisterPage } from '../../features/auth/pages/RegisterPage.jsx';
import { ForgotPasswordPage } from '../../features/auth/pages/ForgotPasswordPage.jsx';
import { ResetPasswordPage } from '../../features/auth/pages/ResetPasswordPage.jsx';
import { authService } from '../../features/auth/services/authService.js';
import { resetMockAuthState } from '../../features/auth/mocks/authMock.js';
import { leadsService } from '../../features/leads/index.js';
import i18n from '../../shared/i18n/index.js';
import { resetMockDb } from '../../shared/mocks/crmStore.js';
import { CommandPalette } from './CommandPalette.jsx';
import { Sidebar } from './Sidebar.jsx';
import { Topbar } from './Topbar.jsx';

vi.mock('../../shared/three/ThreeCanvasShell.jsx', () => ({
  ThreeCanvasShell: ({ fallback }) => fallback || null,
}));

function renderWithAppProviders(ui, initialEntries = ['/']) {
  return render(
    <ThemeProvider>
      <ToastProvider>
        <AuthProvider>
          <MemoryRouter initialEntries={initialEntries}>{ui}</MemoryRouter>
        </AuthProvider>
      </ToastProvider>
    </ThemeProvider>,
  );
}

describe('Phase 1 Multilingue & RTL (Layout, Auth, Profil, 403, 404)', () => {
  beforeEach(async () => {
    localStorage.clear();
    resetMockDb();
    resetMockAuthState();
    vi.restoreAllMocks();
    await i18n.changeLanguage('fr');
  });

  it('Topbar et Sidebar basculent en AR (RTL) et EN avec classes logiques et icônes inversées', async () => {
    await authService.login({ email: 'admin@crm.ma', password: 'Admin123' });

    renderWithAppProviders(
      <div className="flex">
        <Sidebar collapsed={false} onToggleCollapse={vi.fn()} mobileOpen={false} onCloseMobile={vi.fn()} />
        <Topbar onOpenMobileMenu={vi.fn()} onOpenSearch={vi.fn()} />
      </div>,
    );

    expect(screen.getByText('Tableau de bord')).toBeInTheDocument();
    expect(screen.getByText('Rechercher un lead...')).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'AR' }));

    await waitFor(() => {
      expect(document.documentElement.getAttribute('dir')).toBe('rtl');
      expect(document.documentElement.getAttribute('lang')).toBe('ar');
    });

    expect(screen.getByText('لوحة القيادة')).toBeInTheDocument();
    expect(screen.getByText('ابحث عن عميل محتمل...')).toBeInTheDocument();

    const desktopSidebar = document.querySelector('aside');
    expect(desktopSidebar.className).toContain('border-e');
    const collapseBtn = screen.getByRole('button', { name: 'طي الشريط الجانبي' });
    expect(collapseBtn.querySelector('svg').getAttribute('class')).toContain('rtl:rotate-180');

    fireEvent.click(screen.getByRole('button', { name: 'EN' }));
    await waitFor(() => {
      expect(document.documentElement.getAttribute('dir')).toBe('ltr');
      expect(document.documentElement.getAttribute('lang')).toBe('en');
    });
    expect(screen.getByText('Dashboard')).toBeInTheDocument();
    expect(screen.getByText('Search a lead...')).toBeInTheDocument();
  });

  it('CommandPalette traduit les étapes, routes et conserve MAD en AR et EN', async () => {
    vi.spyOn(leadsService, 'list').mockResolvedValue({
      items: [
        {
          id: 'lead-1',
          firstName: 'Mehdi',
          lastName: 'Berrada',
          company: 'Atlas Digital',
          city: 'Casablanca',
          stageId: 4,
          estimatedAmount: 50000,
        },
      ],
    });

    await i18n.changeLanguage('ar');
    renderWithAppProviders(<CommandPalette open onClose={vi.fn()} />);

    await waitFor(() => expect(screen.getByText(/Atlas Digital/)).toBeInTheDocument());
    expect(screen.getByText('بحث شامل')).toBeInTheDocument();
    expect(screen.getByText(/عرض سعر/)).toBeInTheDocument();
    expect(screen.getByText(/50.*000 MAD/)).toBeInTheDocument();

    await i18n.changeLanguage('en');
    expect(screen.getByText('Global search')).toBeInTheDocument();
    expect(screen.getByText(/Proposal \/ Quote/)).toBeInTheDocument();
  });

  it('Le lien Modèle ML est réservé à l’administrateur et traduit en FR/EN/AR', async () => {
    await i18n.changeLanguage('fr');
    await authService.login({ email: 'admin@crm.ma', password: 'Admin123' });

    renderWithAppProviders(
      <div className="flex">
        <Sidebar collapsed={false} onToggleCollapse={vi.fn()} mobileOpen={false} onCloseMobile={vi.fn()} />
        <Topbar onOpenMobileMenu={vi.fn()} onOpenSearch={vi.fn()} />
      </div>,
    );

    const mlLink = screen.getByRole('link', { name: 'Modèle ML' });
    expect(mlLink).toHaveAttribute('href', '/v2/ml-model');

    fireEvent.click(screen.getByRole('button', { name: 'EN' }));
    await waitFor(() => expect(screen.getByRole('link', { name: 'ML Model' })).toBeInTheDocument());

    fireEvent.click(screen.getByRole('button', { name: 'AR' }));
    await waitFor(() =>
      expect(screen.getByRole('link', { name: 'نموذج الذكاء الاصطناعي' })).toBeInTheDocument(),
    );
  });

  it('Le lien Modèle ML est masqué pour un commercial', async () => {
    await i18n.changeLanguage('fr');
    await authService.login({ email: 'commercial@crm.ma', password: 'Commercial123' });

    renderWithAppProviders(
      <Sidebar collapsed={false} onToggleCollapse={vi.fn()} mobileOpen={false} onCloseMobile={vi.fn()} />,
    );

    expect(screen.queryByRole('link', { name: /Modèle ML/ })).not.toBeInTheDocument();
  });

  it('Pages Auth (Login, Inscription, Mot de passe oublié, Réinitialisation) supportent FR/AR/EN et gardent email LTR', async () => {
    renderWithAppProviders(<LoginPage />, ['/login']);

    expect(screen.getByRole('button', { name: 'AR' })).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: 'AR' }));

    await waitFor(() => expect(document.documentElement.getAttribute('dir')).toBe('rtl'));
    expect(screen.getByText('تسجيل الدخول إلى مساحتك')).toBeInTheDocument();
    const emailInput = screen.getByLabelText('البريد الإلكتروني المهني');
    expect(emailInput).toHaveAttribute('dir', 'ltr');

    fireEvent.click(screen.getByRole('button', { name: 'EN' }));
    await waitFor(() => expect(document.documentElement.getAttribute('lang')).toBe('en'));
    expect(screen.getByText('Sign in to your workspace')).toBeInTheDocument();

    renderWithAppProviders(<RegisterPage />, ['/inscription']);
    expect(screen.getByText('Create a sales account')).toBeInTheDocument();

    renderWithAppProviders(<ForgotPasswordPage />, ['/mot-de-passe-oublie']);
    expect(screen.getByRole('heading', { name: 'Forgot password' })).toBeInTheDocument();

    renderWithAppProviders(<ResetPasswordPage />, ['/reinitialiser']);
    expect(screen.getByText('Invalid or expired link')).toBeInTheDocument();
  });

  it('ProfilePage, ForbiddenPage (403) et NotFoundPage (404) sont traduits en AR et EN', async () => {
    await authService.login({ email: 'commercial@crm.ma', password: 'Commercial123' });
    await i18n.changeLanguage('ar');

    renderWithAppProviders(<ProfilePage />, ['/profil']);
    expect(await screen.findByRole('heading', { name: 'ملفي الشخصي' })).toBeInTheDocument();
    expect(screen.getByLabelText('البريد الإلكتروني')).toHaveAttribute('dir', 'ltr');
    expect(screen.getByLabelText('الدور')).toHaveValue('مستشار تجاري');

    await i18n.changeLanguage('en');
    renderWithAppProviders(
      <>
        <ForbiddenPage />
        <NotFoundPage />
      </>,
    );
    expect(screen.getByText('Error 403')).toBeInTheDocument();
    expect(screen.getByText('Access denied')).toBeInTheDocument();
    expect(screen.getByText('Error 404')).toBeInTheDocument();
    expect(screen.getByText('Page not found')).toBeInTheDocument();
  });
});
