import { useCallback, useEffect, useState } from 'react';
import { MapContainer, TileLayer, CircleMarker, Popup, useMap } from 'react-leaflet';
import 'leaflet/dist/leaflet.css';
import { AlertTriangle, MapPin, RefreshCw } from 'lucide-react';
import { Card } from '../../../shared/ui/index.js';
import { v2Service } from '../services/v2Service.js';

const MOROCCO_CENTER = [31.7917, -7.0926];
const DEFAULT_ZOOM = 6;
const OSM_ATTRIBUTION_URL = 'https://www.openstreetmap.org/copyright';

const TEXT = {
  title: 'Carte géographique des leads (V2)',
  subtitle: 'Localisation des leads par ville (OpenStreetMap / Nominatim)',
  refresh: 'Rafraîchir la carte',
  loading: 'Chargement de la carte…',
  loadError: 'Impossible de charger la carte des leads.',
  retry: 'Réessayer',
  empty: 'Aucun lead géolocalisé pour le moment.',
  unmapped: 'Villes non localisées',
  noAmount: 'Montant non renseigné',
  allLeads: 'Tous les leads affichés sur la carte',
  leadsCount: 'lead(s)',
};

function formatMAD(value) {
  const amount = Number(value);
  if (!Number.isFinite(amount)) return TEXT.noAmount;
  try {
    return new Intl.NumberFormat('fr-MA', {
      style: 'currency',
      currency: 'MAD',
      maximumFractionDigits: 2,
    }).format(amount);
  } catch {
    return `${amount.toFixed(2)} MAD`;
  }
}

function formatCurrency(value, currency) {
  const amount = Number(value);
  if (!Number.isFinite(amount)) return '—';
  try {
    return new Intl.NumberFormat('fr-MA', {
      style: 'currency',
      currency,
      maximumFractionDigits: 2,
    }).format(amount);
  } catch {
    return `${amount.toFixed(2)} ${currency}`;
  }
}

function FitBounds({ points }) {
  const map = useMap();

  useEffect(() => {
    if (!Array.isArray(points) || points.length === 0) return;
    try {
      const bounds = points.map((point) => [Number(point.lat), Number(point.lon)]);
      if (bounds.length === 1) {
        map.setView(bounds[0], 10);
      } else {
        map.fitBounds(bounds, { padding: [32, 32], maxZoom: 10 });
      }
    } catch {
      // La carte reste sur la vue par défaut si les coordonnées sont invalides.
    }
  }, [map, points]);

  return null;
}

/** Regroupe les points par ville pour afficher un marqueur lisible avec compteur. */
function groupByCity(points) {
  const groups = new Map();
  points.forEach((point) => {
    const key = `${point.city}|${Number(point.lat).toFixed(4)}|${Number(point.lon).toFixed(4)}`;
    const existing = groups.get(key);
    if (existing) {
      existing.leads.push(point);
      existing.totalAmount += Number(point.estimatedAmount) || 0;
      existing.convertedEur += Number(point.converted?.eur) || 0;
      existing.convertedUsd += Number(point.converted?.usd) || 0;
    } else {
      groups.set(key, {
        key,
        city: point.city,
        lat: Number(point.lat),
        lon: Number(point.lon),
        leads: [point],
        totalAmount: Number(point.estimatedAmount) || 0,
        convertedEur: Number(point.converted?.eur) || 0,
        convertedUsd: Number(point.converted?.usd) || 0,
      });
    }
  });
  return Array.from(groups.values());
}

export function LeadMapCard({ className = '' }) {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  const load = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const result = await v2Service.getLeadsMap();
      setData(result);
    } catch (err) {
      setError(err?.message || TEXT.loadError);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const rawPoints = Array.isArray(data?.points)
    ? data.points.filter(
        (point) =>
          Number.isFinite(Number(point?.lat)) && Number.isFinite(Number(point?.lon)),
      )
    : [];
  const cityGroups = groupByCity(rawPoints);
  const unmapped = Array.isArray(data?.unmapped) ? data.unmapped : [];
  const attribution = data?.attribution || '© OpenStreetMap contributors';
  const sourceUrl = data?.source || 'https://nominatim.openstreetmap.org/search';

  return (
    <Card className={className}>
      <div className="flex items-start justify-between gap-2 mb-3">
        <div className="flex items-center gap-2 min-w-0">
          <MapPin className="w-4 h-4 text-teal-500 shrink-0" aria-hidden="true" />
          <div className="min-w-0">
            <h3 className="text-sm font-semibold text-[var(--text-primary)]">{TEXT.title}</h3>
            <p className="text-[11px] text-[var(--text-muted)]">{TEXT.subtitle}</p>
          </div>
        </div>
        <button
          type="button"
          onClick={load}
          disabled={loading}
          aria-label={TEXT.refresh}
          title={TEXT.refresh}
          className="inline-flex items-center justify-center w-7 h-7 rounded-lg text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-muted)] transition-colors cursor-pointer disabled:opacity-50 shrink-0"
        >
          <RefreshCw
            className={`w-3.5 h-3.5 ${loading ? 'animate-spin' : ''}`}
            aria-hidden="true"
          />
        </button>
      </div>

      {loading && !data ? (
        <div
          className="h-80 w-full rounded-xl bg-[var(--bg-surface-muted)] animate-pulse flex items-center justify-center"
          aria-busy="true"
        >
          <span className="text-xs text-[var(--text-muted)]">{TEXT.loading}</span>
        </div>
      ) : error && !data ? (
        <div
          role="alert"
          className="rounded-xl border border-rose-500/25 bg-rose-500/8 p-4 space-y-2"
        >
          <p className="flex items-center gap-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300">
            <AlertTriangle className="w-3.5 h-3.5" aria-hidden="true" />
            {TEXT.loadError}
          </p>
          <p className="text-xs text-[var(--text-secondary)]">{error}</p>
          <button
            type="button"
            onClick={load}
            className="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer"
          >
            {TEXT.retry}
          </button>
        </div>
      ) : (
        <div className="space-y-3">
          {rawPoints.length === 0 ? (
            <p className="text-xs text-[var(--text-muted)]">{TEXT.empty}</p>
          ) : (
            <div
              className="h-80 w-full rounded-xl overflow-hidden border border-[var(--border-subtle)] relative"
              style={{ isolation: 'isolate' }}
              data-testid="leads-map"
            >
              <MapContainer
                center={MOROCCO_CENTER}
                zoom={DEFAULT_ZOOM}
                scrollWheelZoom={false}
                style={{ height: '100%', width: '100%' }}
                className="z-0"
              >
                <TileLayer
                  attribution={attribution}
                  url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
                />
                <FitBounds points={cityGroups} />
                {cityGroups.map((group) => (
                  <CircleMarker
                    key={group.key}
                    center={[group.lat, group.lon]}
                    radius={Math.min(18, 7 + group.leads.length)}
                    pathOptions={{
                      color: '#4f46e5',
                      fillColor: '#6366f1',
                      fillOpacity: 0.85,
                      weight: 2,
                    }}
                  >
                    <Popup>
                      <div className="text-xs space-y-0.5">
                        <p className="font-semibold">
                          {group.city} · {group.leads.length} lead(s)
                        </p>
                        <p className="tabular-nums">Total : {formatMAD(group.totalAmount)}</p>
                        <p className="tabular-nums">
                          {formatCurrency(group.convertedEur, 'EUR')} ·{' '}
                          {formatCurrency(group.convertedUsd, 'USD')}
                        </p>
                      </div>
                    </Popup>
                  </CircleMarker>
                ))}
              </MapContainer>
            </div>
          )}

          <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] text-[var(--text-muted)]">
            <span className="tabular-nums" data-testid="leads-map-count">
              {rawPoints.length} {TEXT.leadsCount} localisé(s) · {TEXT.leadsCount} :{' '}
              {rawPoints.length + unmapped.length}
            </span>
            {data?.rates ? (
              <span className="tabular-nums">
                Taux : 1 MAD = {Number(data.rates.eur).toFixed(4)} EUR /{' '}
                {Number(data.rates.usd).toFixed(4)} USD
                {data.rates.fallback ? ' (secours)' : ''}
              </span>
            ) : null}
            <span className="flex flex-wrap items-center gap-x-3 gap-y-1">
              <a
                href={OSM_ATTRIBUTION_URL}
                target="_blank"
                rel="noreferrer noopener"
                className="underline hover:text-[var(--text-primary)]"
              >
                {attribution}
              </a>
              <a
                href={sourceUrl}
                target="_blank"
                rel="noreferrer noopener"
                className="underline hover:text-[var(--text-primary)]"
              >
                Nominatim / OpenStreetMap
              </a>
            </span>
          </div>

          {rawPoints.length > 0 ? (
            <div className="pt-3 border-t border-[var(--border-subtle)]" data-testid="leads-map-list">
              <p className="text-[11px] font-semibold uppercase tracking-wide text-[var(--text-muted)] mb-2">
                {TEXT.allLeads} ({rawPoints.length})
              </p>
              <ul className="max-h-64 overflow-y-auto divide-y divide-[var(--border-subtle)] rounded-xl border border-[var(--border-subtle)]">
                {rawPoints.map((point) => (
                  <li
                    key={point.leadId}
                    className="px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs"
                  >
                    <div className="min-w-0">
                      <span className="font-medium text-[var(--text-primary)]">
                        {point.company || `Lead #${point.leadId}`}
                      </span>
                      <span className="ms-2 text-[var(--text-muted)]">{point.city}</span>
                    </div>
                    <span className="font-mono tabular-nums text-[var(--text-secondary)] text-end">
                      <span className="block">{formatMAD(point.estimatedAmount)}</span>
                      {point.converted ? (
                        <span className="block text-[10px] text-[var(--text-muted)]">
                          {formatCurrency(point.converted.eur, 'EUR')} ·{' '}
                          {formatCurrency(point.converted.usd, 'USD')}
                        </span>
                      ) : null}
                    </span>
                  </li>
                ))}
              </ul>
            </div>
          ) : null}

          {unmapped.length > 0 ? (
            <div className="pt-3 border-t border-[var(--border-subtle)]">
              <p className="text-[11px] font-semibold text-[var(--text-muted)] uppercase tracking-wide mb-1.5">
                {TEXT.unmapped} ({unmapped.length})
              </p>
              <ul className="flex flex-wrap gap-1.5">
                {unmapped.map((item) => (
                  <li
                    key={`${item.leadId}-${item.city}`}
                    className="px-2 py-1 rounded-lg bg-[var(--bg-surface-muted)]/60 text-[11px] text-[var(--text-secondary)]"
                  >
                    {item.city}
                    {item.company ? ` · ${item.company}` : ''}
                  </li>
                ))}
              </ul>
            </div>
          ) : null}
        </div>
      )}
    </Card>
  );
}
