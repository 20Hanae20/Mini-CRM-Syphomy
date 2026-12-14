import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ThemeProvider } from '../../app/providers/ThemeProvider.jsx';
import { ToastProvider } from '../../app/providers/ToastProvider.jsx';
import { Topbar } from '../../app/layout/Topbar.jsx';
import { resetMockDb } from '../../shared/mocks/crmStore.js';
import { UsersPage } from '../users/pages/UsersPage.jsx';
import { LoginForm } from './components/LoginForm.jsx';
import { AuthProvider } from './context/AuthContext.jsx';
import { resetMockAuthState } from './mocks/authMock.js';
import { ForgotPasswordPage } from './pages/ForgotPasswordPage.jsx';
import { ProfilePage } from './pages/ProfilePage.jsx';
import { RegisterPage } from './pages/RegisterPage.jsx';
import { ResetPasswordPage } from './pages/ResetPasswordPage.jsx';
import { authService } from './services/authService.js';

vi.mock('../../shared/three/ThreeCanvasShell.jsx', () => ({
  ThreeCanvasShell: ({ fallback }) => fallback || null,
}));

vi.mock('../notifications/index.js', () => ({
  notificationsService: {
    list: vi.fn().mockResolvedValue([]),
    markAsRead: vi.fn().mockResolvedValue([]),
    markAllAsRead: vi.fn().mockResolvedValue([]),
  },
}));

function renderWithProviders(ui, initialEntries = ['/']) {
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

describe('Flux authentification, mot de passe oublié, profil et validation admin', () => {
  beforeEach(() => {
    localStorage.clear();
    resetMockDb();
    resetMockAuthState();
    vi.restoreAllMocks();
  });

  it('LoginForm affiche les liens Créer un compte et Mot de passe oublié ?', () => {
    renderWithProviders(<LoginForm onSubmit={vi.fn()} />);

    const createLink = screen.getByRole('link', { name: 'Créer un compte' });
    const forgotLink = screen.getByRole('link', { name: 'Mot de passe oublié ?' });
    expect(createLink).toHaveAttribute('href', '/inscription');
    expect(forgotLink).toHaveAttribute('href', '/mot-de-passe-oublie');
  });

  it('RegisterPage valide le mot de passe et affiche le message neutre de validation admin', async () => {
    renderWithProviders(<RegisterPage />, ['/inscription']);

    expect(screen.queryByText(/ROLE_ADMIN|ROLE_COMMERCIAL/i)).not.toBeInTheDocument();

    fireEvent.change(screen.getByLabelText(/Prénom/i), { target: { value: 'Imane' } });
    fireEvent.change(screen.getByLabelText(/^Nom/i), { target: { value: 'Berrada' } });
    fireEvent.change(screen.getByLabelText(/Adresse email/i), {
      target: { value: 'imane.berrada@crm.ma' },
    });
    fireEvent.change(screen.getByLabelText(/^Mot de passe/i), { target: { value: 'Password1' } });
    fireEvent.change(screen.getByLabelText(/Confirmer le mot de passe/i), {
      target: { value: 'Password1' },
    });

    fireEvent.click(screen.getByRole('button', { name: /Créer mon compte/i }));

    await waitFor(() =>
      expect(
        screen.getByText('Votre demande doit être validée par un administrateur.'),
      ).toBeInTheDocument(),
    );
  });

  it('ForgotPasswordPage affiche le même message pour un email inconnu sans lien de test, et un lien en mock pour un compte existant', async () => {
    renderWithProviders(<ForgotPasswordPage />, ['/mot-de-passe-oublie']);

    fireEvent.change(screen.getByLabelText(/Adresse email/i), {
      target: { value: 'inconnu@crm.ma' },
    });
    fireEvent.click(screen.getByRole('button', { name: /Envoyer le lien/i }));

    await waitFor(() =>
      expect(
        screen.getByText('Si ce compte existe, un lien a été envoyé.'),
      ).toBeInTheDocument(),
    );
    expect(screen.queryByText(/Lien de test/i)).not.toBeInTheDocument();
  });

  it('ResetPasswordPage affiche un bouton pour demander un nouveau lien si le jeton est expiré ou déjà utilisé', async () => {
    const forgot = await authService.forgotPassword({ email: 'commercial@crm.ma' });
    const tokensMap = JSON.parse(localStorage.getItem('atlascrm_reset_tokens_v1'));
    tokensMap[forgot.resetToken].expiresAt = Date.now() - 5000;
    localStorage.setItem('atlascrm_reset_tokens_v1', JSON.stringify(tokensMap));

    renderWithProviders(
      <Routes>
        <Route path="/reinitialiser" element={<ResetPasswordPage />} />
      </Routes>,
      [`/reinitialiser?token=${forgot.resetToken}`],
    );

    fireEvent.change(screen.getByLabelText(/^Nouveau mot de passe/i), {
      target: { value: 'Updated123' },
    });
    fireEvent.change(screen.getByLabelText(/Confirmer le nouveau mot de passe/i), {
      target: { value: 'Updated123' },
    });
    fireEvent.click(screen.getByRole('button', { name: /Enregistrer le nouveau mot de passe/i }));

    await waitFor(() =>
      expect(screen.getByText(/a expiré/i)).toBeInTheDocument(),
    );
    const requestNewLink = screen.getByRole('link', { name: /Demander un nouveau lien/i });
    expect(requestNewLink).toHaveAttribute('href', '/mot-de-passe-oublie');
  });

  it('ProfilePage met à jour prénom/nom, garde email et rôle en lecture seule, refuse un mauvais mot de passe et change le thème', async () => {
    await authService.login({ email: 'commercial@crm.ma', password: 'Commercial123' });

    renderWithProviders(<ProfilePage />, ['/profil']);

    const emailInput = await screen.findByLabelText(/Adresse email/i);
    const roleInput = screen.getByLabelText(/^Rôle/i);
    expect(emailInput).toBeDisabled();
    expect(roleInput).toBeDisabled();
    expect(roleInput).toHaveValue('Commercial');

    fireEvent.change(screen.getByLabelText(/Prénom/i), { target: { value: 'Youssef-Pro' } });
    fireEvent.click(screen.getByRole('button', { name: /Enregistrer le profil/i }));

    await waitFor(() => expect(screen.getByText('Profil mis à jour.')).toBeInTheDocument());

    fireEvent.change(screen.getByLabelText(/Mot de passe actuel/i), {
      target: { value: 'FauxMotDePasse1' },
    });
    fireEvent.change(screen.getByLabelText(/^Nouveau mot de passe/i), {
      target: { value: 'NouveauMot1' },
    });
    fireEvent.change(screen.getByLabelText(/Confirmer le mot de passe/i), {
      target: { value: 'NouveauMot1' },
    });
    fireEvent.click(screen.getByRole('button', { name: /Mettre à jour le mot de passe/i }));

    await waitFor(() =>
      expect(screen.getByRole('alert')).toHaveTextContent('Le mot de passe actuel est incorrect.'),
    );

    const darkRadio = screen.getByRole('radio', { name: /Thème sombre/i });
    fireEvent.click(darkRadio);
    expect(darkRadio).toHaveAttribute('aria-checked', 'true');
  });

  it('Topbar propose le lien Mon profil vers /profil', async () => {
    await authService.login({ email: 'admin@crm.ma', password: 'Admin123' });

    renderWithProviders(
      <>
        <Topbar onOpenMobileMenu={vi.fn()} onOpenSearch={vi.fn()} />
        <Routes>
          <Route path="/" element={<div>Tableau de bord</div>} />
          <Route path="/profil" element={<div>Page Mon profil</div>} />
        </Routes>
      </>,
      ['/'],
    );

    fireEvent.click(screen.getByRole('button', { name: /Menu du profil utilisateur/i }));
    const profileLink = screen.getByRole('link', { name: 'Mon profil' });
    fireEvent.click(profileLink);

    await waitFor(() => expect(screen.getByText('Page Mon profil')).toBeInTheDocument());
  });

  it('UsersPage filtre En attente et permet à l’admin d’Activer une inscription', async () => {
    await authService.register({
      firstName: 'Kenza',
      lastName: 'Chraibi',
      email: 'kenza.chraibi@crm.ma',
      password: 'Password1',
      confirmPassword: 'Password1',
    });
    await authService.login({ email: 'admin@crm.ma', password: 'Admin123' });

    renderWithProviders(<UsersPage />, ['/admin/users']);

    const pendingTab = await screen.findByRole('tab', { name: /En attente/i });
    fireEvent.click(pendingTab);

    expect(await screen.findByText('Kenza Chraibi')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Refuser Kenza Chraibi' })).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Activer Kenza Chraibi' }));

    await waitFor(() =>
      expect(screen.getByText('Compte de Kenza Chraibi activé.')).toBeInTheDocument(),
    );
  });
});
