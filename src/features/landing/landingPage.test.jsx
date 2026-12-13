import { fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ProtectedRoute } from '../../app/guards/ProtectedRoute.jsx';
import { ThemeProvider } from '../../app/providers/ThemeProvider.jsx';
import { ToastProvider } from '../../app/providers/ToastProvider.jsx';
import { ROLES } from '../../shared/theme/tokens.js';
import { AuthProvider } from '../auth/context/AuthContext.jsx';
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

describe('Site vitrine AtlasCRM (/accueil) et redirections', () => {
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
    document.title = 'AtlasCRM';
  });

  it('redirige un visiteur non connecté de "/" vers "/accueil" et garde "/leads" vers "/login"', async () => {
    vi.spyOn(authService, 'getCachedUser').mockReturnValue(null);
    vi.spyOn(authService, 'me').mockResolvedValue(null);

    renderShowcaseApp(['/']);

    await waitFor(() => {
      expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent(/Chaque lead compte/i);
    });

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

  it('affiche toutes les sections requises, les deux boutons CTA, les 6 étapes, la loi 09-08 et le repli 3D sans WebGL', async () => {
    vi.spyOn(authService, 'getCachedUser').mockReturnValue(null);
    vi.spyOn(authService, 'me').mockResolvedValue(null);

    const { container } = renderShowcaseApp(['/accueil']);

    await waitFor(() => {
      expect(document.title).toContain('AtlasCRM');
      expect(document.querySelector('meta[name="description"]')?.getAttribute('content')).toContain('loi 09-08');
    });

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
    const q2Button = screen.getByRole('button', { name: /Comment la loi 09-08 est-elle respectée/i });
    expect(q2Button).toHaveAttribute('aria-expanded', 'false');
    fireEvent.click(q2Button);
    expect(q2Button).toHaveAttribute('aria-expanded', 'true');
    expect(screen.getByText(/anonymisation CNDP/i)).toBeInTheDocument();

    // Pied de page avec mention explicite loi 09-08
    const footer = container.querySelector('footer');
    expect(within(footer).getByText(/Loi 09-08/i)).toBeInTheDocument();
    expect(within(footer).getByText(/loi marocaine n° 09-08/i)).toBeInTheDocument();

    // Aucun faux tarif ni faux témoignage
    expect(container.textContent).not.toMatch(/€|\/mois|DH\/mois|Gratuit|Tarifs/i);
  });

  it('bascule correctement en arabe (RTL), en anglais et entre les thèmes clair/sombre', async () => {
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
    });

    const enButton = screen.getAllByRole('button', { name: 'EN' })[0];
    fireEvent.click(enButton);

    await waitFor(() => {
      expect(document.documentElement.getAttribute('dir')).toBe('ltr');
      expect(document.documentElement.getAttribute('lang')).toBe('en');
      expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent(/Every lead counts/i);
      expect(document.title).toContain('Law 09-08');
    });

    const themeBtn = screen.getByRole('button', { name: /Switch to dark theme|Activer le mode sombre/i });
    fireEvent.click(themeBtn);
    await waitFor(() => {
      expect(document.documentElement.classList.contains('dark')).toBe(true);
    });
  });
});
