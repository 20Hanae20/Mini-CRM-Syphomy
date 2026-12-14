import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { UserFormModal } from './UserFormModal.jsx';

describe('UserFormModal', () => {
  it('exige un mot de passe initial valide (8 caractères, 1 majuscule, 1 chiffre) à la création et utilise des libellés français', () => {
    const onSubmit = vi.fn();
    render(<UserFormModal open onClose={vi.fn()} onSubmit={onSubmit} />);

    expect(screen.getByLabelText(/Mot de passe initial/i)).toBeInTheDocument();
    expect(screen.queryByText(/ROLE_COMMERCIAL/i)).not.toBeInTheDocument();
    expect(screen.queryByText(/ROLE_ADMIN/i)).not.toBeInTheDocument();

    fireEvent.change(screen.getByLabelText(/Prénom/i), { target: { value: 'Hajar' } });
    fireEvent.change(screen.getByLabelText(/^Nom/i), { target: { value: 'Tazi' } });
    fireEvent.change(screen.getByLabelText(/Email professionnel/i), {
      target: { value: 'hajar@crm.ma' },
    });
    fireEvent.change(screen.getByLabelText(/Mot de passe initial/i), {
      target: { value: 'faible' },
    });

    fireEvent.click(screen.getByRole('button', { name: 'Créer le compte' }));
    expect(onSubmit).not.toHaveBeenCalled();
    expect(screen.getByText(/Au moins 8 caractères requis/i)).toBeInTheDocument();

    fireEvent.change(screen.getByLabelText(/Mot de passe initial/i), {
      target: { value: 'Valide123' },
    });
    fireEvent.click(screen.getByRole('button', { name: 'Créer le compte' }));
    expect(onSubmit).toHaveBeenCalledTimes(1);
    expect(onSubmit.mock.calls[0][0].password).toBe('Valide123');
  });
});
