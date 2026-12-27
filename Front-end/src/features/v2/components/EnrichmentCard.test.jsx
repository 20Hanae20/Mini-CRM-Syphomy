import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { EnrichmentCard } from './EnrichmentCard.jsx';

const mocks = vi.hoisted(() => ({
  v2Service: { getLeadEnrichment: vi.fn() },
}));

vi.mock('../services/v2Service.js', () => ({
  v2Service: mocks.v2Service,
}));

const SUCCESS_PAYLOAD = {
  leadId: '12',
  status: 'success',
  data: {
    company: 'Atlas Digital',
    industry: 'Information Technology',
    country: 'Morocco',
    website: 'https://atlasdigital.ma',
    hunter_emails: [{ value: 'contact@atlasdigital.ma', type: 'generic' }],
    country_data: { name: 'Morocco', capital: 'Rabat', region: 'Africa' },
  },
  attempts: 1,
  updatedAt: '2026-12-21T09:00:00Z',
  estimatedAmount: {
    mad: 45000,
    eur: 4140,
    usd: 4500,
    source: 'https://open.er-api.com/v6/latest/MAD',
    updatedAt: '2026-12-21T00:00:00Z',
    fallback: false,
  },
  location: {
    city: 'Casablanca',
    lat: 33.5731,
    lon: -7.5898,
    displayName: 'Casablanca, Morocco',
  },
  attribution: {
    map: '\u00a9 OpenStreetMap contributors',
    currency: 'https://open.er-api.com/v6/latest/MAD',
  },
};

describe('EnrichmentCard', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    mocks.v2Service.getLeadEnrichment.mockResolvedValue(SUCCESS_PAYLOAD);
  });

  it('affiche les donnees d enrichissement, les devises et les sources', async () => {
    render(<EnrichmentCard leadId="12" company="Atlas Digital" />);

    await waitFor(() =>
      expect(mocks.v2Service.getLeadEnrichment).toHaveBeenCalledWith('12'),
    );
    expect(await screen.findByText('Atlas Digital')).toBeInTheDocument();
    expect(screen.getByText('contact@atlasdigital.ma')).toBeInTheDocument();
    expect(screen.getByText('Rabat')).toBeInTheDocument();
    expect(screen.getByText('EUR')).toBeInTheDocument();
    expect(screen.getByText('USD')).toBeInTheDocument();
    expect(screen.getByText('Casablanca, Morocco')).toBeInTheDocument();
    expect(
      screen.getByRole('link', { name: /open\.er-api\.com/i }),
    ).toHaveAttribute('href', 'https://open.er-api.com/v6/latest/MAD');
    expect(
      screen.getByRole('link', { name: /OpenStreetMap contributors/i }),
    ).toHaveAttribute('href', 'https://www.openstreetmap.org/copyright');
  });

  it('affiche l etat en cours puis echoue avec possibilite de reessayer', async () => {
    mocks.v2Service.getLeadEnrichment.mockResolvedValueOnce({
      leadId: '12',
      status: 'pending',
      data: null,
      attempts: 1,
      updatedAt: '2026-12-21T09:00:00Z',
    });
    const { rerender } = render(<EnrichmentCard leadId="12" />);

    expect(await screen.findByText(/Enrichissement en cours/i)).toBeInTheDocument();

    mocks.v2Service.getLeadEnrichment.mockResolvedValueOnce({
      leadId: '12',
      status: 'failed',
      data: [],
      attempts: 2,
      updatedAt: '2026-12-21T09:00:05Z',
    });
    rerender(<EnrichmentCard leadId="13" />);

    expect(await screen.findByText(/a .*chou/i)).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: /essayer/i }));
    await waitFor(() =>
      expect(mocks.v2Service.getLeadEnrichment).toHaveBeenCalledWith('13'),
    );
  });

  it('affiche une erreur reseau et permet de reessayer', async () => {
    mocks.v2Service.getLeadEnrichment
      .mockRejectedValueOnce(new Error('Reseau indisponible'))
      .mockResolvedValueOnce(SUCCESS_PAYLOAD);
    render(<EnrichmentCard leadId="12" />);

    expect(await screen.findByText('Reseau indisponible')).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: /essayer/i }));

    expect(await screen.findByText('Atlas Digital')).toBeInTheDocument();
    expect(mocks.v2Service.getLeadEnrichment).toHaveBeenCalledTimes(2);
  });
});
