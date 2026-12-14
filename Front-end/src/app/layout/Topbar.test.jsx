import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { Topbar } from './Topbar.jsx';

const mockState = vi.hoisted(() => ({
  auth: {
    user: { id: 'usr-1', firstName: 'Kawtar', lastName: 'Saydi', role: 'ROLE_ADMIN' },
    logout: vi.fn(),
  },
  toast: {
    success: vi.fn(),
    error: vi.fn(),
    info: vi.fn(),
  },
  notificationsService: {
    list: vi.fn(),
    markAsRead: vi.fn(),
    markAllAsRead: vi.fn(),
  },
}));

vi.mock('../../features/auth/index.js', () => ({
  useAuth: () => mockState.auth,
}));

vi.mock('../../features/notifications/index.js', () => ({
  notificationsService: mockState.notificationsService,
}));

vi.mock('../providers/ToastProvider.jsx', () => ({
  useToast: () => ({ toast: mockState.toast }),
}));

describe('Topbar notifications', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('redirige vers /leads/:leadId au clic sur une notification liée à un lead', async () => {
    const items = [
      {
        id: 'notif-1',
        type: 'LEAD_ASSIGNED',
        title: 'Nouveau lead assigné',
        message: 'Atlas Digital',
        leadId: 'lead-42',
        read: false,
        createdAt: '2026-12-10T10:00:00Z',
      },
    ];
    mockState.notificationsService.list.mockResolvedValueOnce(items);
    mockState.notificationsService.markAsRead.mockResolvedValueOnce([{ ...items[0], read: true }]);

    render(
      <MemoryRouter initialEntries={['/']}>
        <Topbar onOpenMobileMenu={vi.fn()} onOpenSearch={vi.fn()} />
        <Routes>
          <Route path="/" element={<div>Accueil</div>} />
          <Route path="/leads/lead-42" element={<div>Fiche lead 42</div>} />
        </Routes>
      </MemoryRouter>,
    );

    const bell = await screen.findByRole('button', { name: /Notifications \(1 non lues\)/i });
    fireEvent.click(bell);
    fireEvent.click(screen.getByText('Nouveau lead assigné'));

    await waitFor(() => expect(screen.getByText('Fiche lead 42')).toBeInTheDocument());
    expect(mockState.notificationsService.markAsRead).toHaveBeenCalledWith('notif-1', 'usr-1');
  });

  it('gère proprement les erreurs de chargement des notifications', async () => {
    mockState.notificationsService.list.mockRejectedValueOnce(new Error('Réseau indisponible'));

    render(
      <MemoryRouter>
        <Topbar onOpenMobileMenu={vi.fn()} onOpenSearch={vi.fn()} />
      </MemoryRouter>,
    );

    fireEvent.click(screen.getByRole('button', { name: /Notifications/i }));
    const alert = await screen.findByRole('alert');
    expect(alert).toHaveTextContent('Réseau indisponible');
  });
});
