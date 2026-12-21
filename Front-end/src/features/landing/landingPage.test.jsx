import { fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ProtectedRoute } from '../../app/guards/ProtectedRoute.jsx';
import { ThemeProvider } from '../../app/providers/ThemeProvider.jsx';
import { ToastProvider } from '../../app/providers/ToastProvider.jsx';
import { ROLES } from '../../shared/theme/tokens.js';
import { LoginForm } from '../auth/components/LoginForm.jsx';
import { AuthProvider } from '../auth/context/AuthContext.jsx';
import { mockLogin } from '../auth/mocks/authMock.js';
import { authService } from '../auth/services/authService.js';
import { LandingPage } from './pages/LandingPage.jsx';

vi.mock('../../shared/three/webglCapabilities.js', () => ({
  getWebGLCapability: () => ({ available: false, isSoftwareGl: true }),
  scheduleAfterDraw: () => 0,
}));

function renderShowcaseApp(initialEntries = ['/accueil']) {
  return render(
    <ThemeProvider>
      <ToastProvider>
        <AuthProvider>
          <MemoryRouter initialEntries={initialEntries}>
            <Routes>
              <Route path="/accueil" element={<LandingPage />} />
              <Route path="/contact" element={<div data-testid="contact-route">Contact</div>} />
              <Route path="/login" element={<div data-testid="login-route">Login</div>} />
              <Route
                path="/"
                element={
                  <ProtectedRoute>
                    <div data-testid="dashboard-route">Dashboard</div>
                  </ProtectedRoute>
                }
              />
              <Route
                path="/leads"
                element={
                  <ProtectedRoute>
                    <div data-testid="leads-route">Leads</div>
                  </ProtectedRoute>
                }
              />
            </Routes>
          </MemoryRouter>
        </AuthProvider>
      </ToastProvider>
    </ThemeProvider>,
  );
}

describe('Site vitrine Yallead (/accueil) et redirections', () => {
  beforeEach(() => {
    localStorage.clear();
    document.documentElement.classList.remove('dark');
    vi.restoreAllMocks();

    let metaDesc = document.querySelector('meta[name="description"]');
    if (!metaDesc) {
      metaDesc = document.createElement('meta');
      metaDesc.setAttribute('name', 'description');
      document.head.appendChild(metaDesc);
    }
    metaDesc.setAttribute('content', 'Description initiale');
    document.title = 'Yallead';
  });

  it('redirige un visiteur non connecté de "/" vers "/accueil" et garde "/leads" vers "/login"', async () => {
    vi.spyOn(authService, 'getCachedUser').mockReturnValue(null);
    vi.spyOn(authService, 'me').mockResolvedValue(null);

    renderShowcaseApp(['/']);

    await waitFor(() => {
      expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent(/Chaque lead compte/i);
    }, { timeout: 3000 });

    const { unmount } = renderShowcaseApp(['/leads']);
    await waitFor(() => {
      expect(screen.getByTestId('login-route')).toBeInTheDocument();
    });
    unmount();
  });

  it('maintient un utilisateur connecté sur son tableau de bord lorsqu’il ouvre "/"', async () => {
    const user = {
      id: 'u1',
      firstName: 'Youssef',
      lastName: 'Amrani',
      email: 'admin@crm.ma',
      role: ROLES.ADMIN,
    };
    vi.spyOn(authService, 'getCachedUser').mockReturnValue(user);
    vi.spyOn(authService, 'me').mockResolvedValue(user);

    renderShowcaseApp(['/']);

    await waitFor(() => {
      expect(screen.getByTestId('dashboard-route')).toBeInTheDocument();
    });
    expect(screen.queryByRole('heading', { level: 1, name: /Chaque lead compte/i })).not.toBeInTheDocument();
  });

  it('affiche toutes les sections requises, les deux boutons CTA, les 6 étapes, aucune mention loi 09-08 et le repli 3D sans WebGL', async () => {
    vi.spyOn(authService, 'getCachedUser').mockReturnValue(null);
    vi.spyOn(authService, 'me').mockResolvedValue(null);

    const { container } = renderShowcaseApp(['/accueil']);

    await waitFor(() => {
      expect(document.title).toContain('Yallead');
      expect(document.querySelector('meta[name="description"]')?.getAttribute('content')).toContain('Yallead');
      expect(document.title).not.toMatch(/09-08|09\.08/i);
      expect(document.querySelector('meta[name="description"]')?.getAttribute('content')).not.toMatch(/09-08|09\.08/i);
    });

    // Marque Yallead, logo Y et slogan
    const header = container.querySelector('header');
    expect(within(header).getByText('Y')).toBeInTheDocument();
    expect(within(header).getByText('Yallead')).toBeInTheDocument();
    expect(screen.getAllByText(/Yalla, on conclut\./i).length).toBeGreaterThanOrEqual(2);

    // Héros : titre + deux boutons vers /contact et /login + repli entonnoir
    const heroSection = container.querySelector('section[aria-labelledby="landing-hero-title"]');
    expect(heroSection).toBeInTheDocument();
    expect(within(heroSection).getByRole('link', { name: /Nous contacter/i })).toHaveAttribute('href', '/contact');
    expect(within(heroSection).getByRole('link', { name: /Connexion équipe/i })).toHaveAttribute('href', '/login');
    expect(within(heroSection).getByTestId('login-funnel-fallback')).toBeInTheDocument();

    // Problèmes résolus & Fonctionnalités
    expect(screen.getByRole('heading', { name: /Ce que votre équipe n’a plus à subir/i })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: /Tout le cycle prospect, sans superflu/i })).toBeInTheDocument();

    // 6 étapes du pipeline
    const stagesSection = container.querySelector('#etapes');
    expect(stagesSection).toBeInTheDocument();
    for (const label of ['Nouveau', 'Contacté', 'Qualification', 'Proposition / Devis', 'Gagné', 'Perdu']) {
      expect(within(stagesSection).getByText(label)).toBeInTheDocument();
    }

    // Aperçus interactifs de l'application
    expect(screen.getByText(/Atelier Dar Al-Amal/i)).toBeInTheDocument();
    fireEvent.click(screen.getByRole('tab', { name: /Relances & tâches/i }));
    expect(screen.getByText(/Rappeler après envoi du devis/i)).toBeInTheDocument();
    fireEvent.click(screen.getByRole('tab', { name: /Formulaire client/i }));
    expect(screen.getByRole('link', { name: /Tester le formulaire sur \/contact/i })).toHaveAttribute('href', '/contact');

    // Pour qui : Agences, PME, Mini-shops
    const audienceSection = container.querySelector('#pour-qui');
    expect(within(audienceSection).getByText(/Agences de services/i)).toBeInTheDocument();
    expect(within(audienceSection).getByText(/PME et équipes B2B/i)).toBeInTheDocument();
    expect(within(audienceSection).getByText(/Mini-shops et commerces en ligne/i)).toBeInTheDocument();

    // FAQ accordéon interactif
    const q2Button = screen.getByRole('button', { name: /Comment la confidentialité et la traçabilité sont-elles gérées/i });
    expect(q2Button).toHaveAttribute('aria-expanded', 'false');
    fireEvent.click(q2Button);
    expect(q2Button).toHaveAttribute('aria-expanded', 'true');
    expect(screen.getByText(/journal d’audit et propose l’anonymisation/i)).toBeInTheDocument();

    // Section L'équipe avant le pied de page
    const teamSection = container.querySelector('#equipe');
    expect(teamSection).toBeInTheDocument();
    expect(teamSection.nextElementSibling).toBeNull();
    expect(within(teamSection).getByRole('heading', { name: /L’équipe/i })).toBeInTheDocument();
    expect(within(teamSection).getByText('Projet académique EMSI, 3IIR-G8, 2026-2027')).toBeInTheDocument();
    const supervisorCard = within(teamSection).getByRole('article', { name: /Encadrant/i });
    expect(within(supervisorCard).getByText('Youness Tace')).toBeInTheDocument();
    expect(within(supervisorCard).getByText('YT')).toBeInTheDocument();
    expect(within(teamSection).getByText('Hanae Chaiboub')).toBeInTheDocument();
    expect(within(teamSection).getByText('HC')).toBeInTheDocument();
    expect(within(teamSection).getByText('Nouhail Bouanan')).toBeInTheDocument();
    expect(within(teamSection).getByText('NB')).toBeInTheDocument();
    expect(within(teamSection).getByText('Kawtar Saydi')).toBeInTheDocument();
    expect(within(teamSection).getByText('KS')).toBeInTheDocument();
    expect(teamSection.querySelectorAll('img')).toHaveLength(0);
    expect(teamSection.querySelectorAll('a')).toHaveLength(0);

    // Pied de page avec logo Y sans bloc loi 09-08
    const footer = container.querySelector('footer');
    expect(within(footer).getByText('Y')).toBeInTheDocument();
    expect(within(footer).getByText('Yallead')).toBeInTheDocument();

    // Aucun faux tarif, aucun faux témoignage, aucun reste d'AtlasCRM ni mention 09-08
    expect(container.textContent).not.toMatch(/€|\/mois|DH\/mois|Gratuit|Tarifs|AtlasCRM|09-08|09\.08/i);
  });

  it('bascule correctement en arabe (RTL avec Yallead en lettres latines), en anglais et entre les thèmes clair/sombre', async () => {
    vi.spyOn(authService, 'getCachedUser').mockReturnValue(null);
    vi.spyOn(authService, 'me').mockResolvedValue(null);

    const { container } = renderShowcaseApp(['/accueil']);

    const arButton = screen.getAllByRole('button', { name: 'AR' })[0];
    fireEvent.click(arButton);

    await waitFor(() => {
      expect(document.documentElement.getAttribute('dir')).toBe('rtl');
      expect(document.documentElement.getAttribute('lang')).toBe('ar');
      const rootWrapper = container.querySelector('[lang="ar"]');
      expect(rootWrapper).toHaveAttribute('dir', 'rtl');
      expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent(/كل عميل محتمل مهم/i);
      expect(document.title).toContain('Yallead');
      expect(screen.getByText('Youness Tace')).toBeInTheDocument();
      expect(screen.getByText('Hanae Chaiboub')).toBeInTheDocument();
    });

    const enButton = screen.getAllByRole('button', { name: 'EN' })[0];
    fireEvent.click(enButton);

    await waitFor(() => {
      expect(document.documentElement.getAttribute('dir')).toBe('ltr');
      expect(document.documentElement.getAttribute('lang')).toBe('en');
      expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent(/Every lead counts/i);
      expect(document.title).toContain('Sales pipeline and follow-ups');
      expect(document.title).not.toMatch(/09-08|09\.08/i);
    });

    const themeBtn = screen.getByRole('button', { name: /Switch to dark theme|Activer le mode sombre/i });
    fireEvent.click(themeBtn);
    await waitFor(() => {
      expect(document.documentElement.classList.contains('dark')).toBe(true);
    });
  });

  it('affiche les emails de démonstration Yallead dans LoginForm et conserve les comptes de test crm.ma', async () => {
    render(
      <ThemeProvider>
        <MemoryRouter>
          <LoginForm onSubmit={vi.fn()} />
        </MemoryRouter>
      </ThemeProvider>,
    );

    expect(screen.getByText('admin@yallead.ma')).toBeInTheDocument();
    expect(screen.getByText('commercial@yallead.ma')).toBeInTheDocument();

    const aliasSession = await mockLogin({ email: 'admin@yallead.ma', password: 'Admin123' });
    expect(aliasSession.user.email).toBe('admin@crm.ma');

    const originalSession = await mockLogin({ email: 'admin@crm.ma', password: 'Admin123' });
    expect(originalSession.user.email).toBe('admin@crm.ma');
  });
});
