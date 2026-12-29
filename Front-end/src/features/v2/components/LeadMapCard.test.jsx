import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({
  setView: vi.fn(),
  fitBounds: vi.fn(),
  v2Service: { getLeadsMap: vi.fn() },
}));

vi.mock('leaflet/dist/leaflet.css', () => ({}));

vi.mock('react-leaflet', () => ({
  MapContainer: ({ children }) => <div data-testid="map-container">{children}</div>,
  TileLayer: () => <div data-testid="tile-layer" />,
  CircleMarker: ({ children }) => <div data-testid="map-marker">{children}</div>,
  Popup: ({ children }) => <div data-testid="map-popup">{children}</div>,
  useMap: () => ({ setView: mocks.setView, fitBounds: mocks.fitBounds }),
}));

vi.mock('../services/v2Service.js', () => ({
  v2Service: mocks.v2Service,
}));

import { LeadMapCard } from './LeadMapCard.jsx';

const MAP_PAYLOAD = {
  points: [
    { leadId: '1', city: 'Casablanca', company: 'Atlas Digital', lat: 33.5731, lon: -7.5898, estimatedAmount: 45000 },
    { leadId: '2', city: 'Rabat', company: 'Medina Tech', lat: 34.0209, lon: -6.8416, estimatedAmount: 32000 },
  ],
  unmapped: [{ leadId: '7', city: 'Ville inconnue', company: 'Test SARL' }],
  attribution: '\u00a9 OpenStreetMap contributors',
  source: 'https://nominatim.openstreetmap.org/search',
};

describe('LeadMapCard', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    mocks.v2Service.getLeadsMap.mockResolvedValue(MAP_PAYLOAD);
  });

  it('affiche la carte Leaflet, les marqueurs et les attributions', async () => {
    render(<LeadMapCard />);

    await waitFor(() => expect(mocks.v2Service.getLeadsMap).toHaveBeenCalledTimes(1));
    expect(await screen.findByTestId('map-container')).toBeInTheDocument();
    expect(screen.getAllByTestId('map-marker')).toHaveLength(2);
    expect(screen.getAllByText('Atlas Digital').length).toBeGreaterThanOrEqual(1);
    expect(screen.getAllByText('Medina Tech').length).toBeGreaterThanOrEqual(1);
    expect(screen.getByText(/Ville inconnue/)).toBeInTheDocument();
    expect(screen.getByText(/2 lead\(s\) localis/)).toBeInTheDocument();
    expect(screen.getAllByTestId('leads-map-list').length).toBe(1);
    expect(screen.getAllByText('Rabat').length).toBeGreaterThanOrEqual(1);
    expect(screen.getByRole('link', { name: /OpenStreetMap contributors/i })).toHaveAttribute(
      'href',
      'https://www.openstreetmap.org/copyright',
    );
    await waitFor(() => expect(mocks.fitBounds).toHaveBeenCalled());
  });

  it('affiche une erreur et recharge apres clic sur Reessayer', async () => {
    mocks.v2Service.getLeadsMap
      .mockRejectedValueOnce(new Error('Carte indisponible'))
      .mockResolvedValueOnce(MAP_PAYLOAD);
    render(<LeadMapCard />);

    expect(await screen.findByText('Carte indisponible')).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: /essayer/i }));

    expect(await screen.findByTestId('map-container')).toBeInTheDocument();
    expect(mocks.v2Service.getLeadsMap).toHaveBeenCalledTimes(2);
  });
});
