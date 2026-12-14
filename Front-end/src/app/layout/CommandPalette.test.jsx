import { render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import { describe, expect, it, vi } from 'vitest';
import { leadsService } from '../../features/leads/index.js';
import { CommandPalette } from './CommandPalette.jsx';

describe('CommandPalette', () => {
  it('appelle leadsService.list({ search, limit: 6 }) et affiche une erreur en cas d’échec', async () => {
    const listSpy = vi.spyOn(leadsService, 'list').mockResolvedValueOnce({
      items: [
        {
          id: 'lead-99',
          firstName: 'Yasmine',
          lastName: 'Benali',
          company: 'Atlas Cloud',
          city: 'Rabat',
          stageId: 2,
          estimatedAmount: 45000,
        },
      ],
    });

    const { rerender } = render(
      <MemoryRouter>
        <CommandPalette open onClose={vi.fn()} />
      </MemoryRouter>,
    );

    await waitFor(() => {
      expect(listSpy).toHaveBeenCalledWith({ search: '', limit: 6 });
      expect(screen.getByText(/Atlas Cloud/)).toBeInTheDocument();
    });

    listSpy.mockRejectedValueOnce(new Error('Service indisponible'));
    rerender(
      <MemoryRouter>
        <CommandPalette open={false} onClose={vi.fn()} />
      </MemoryRouter>,
    );
    rerender(
      <MemoryRouter>
        <CommandPalette open onClose={vi.fn()} />
      </MemoryRouter>,
    );

    await waitFor(() => {
      expect(screen.getByRole('alert')).toHaveTextContent('Service indisponible');
    });

    listSpy.mockRestore();
  });
});
