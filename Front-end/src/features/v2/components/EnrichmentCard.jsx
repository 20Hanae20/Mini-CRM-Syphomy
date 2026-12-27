import { useCallback, useEffect, useState } from 'react';
import {
  AlertTriangle,
  Building2,
  CheckCircle2,
  Clock,
  Coins,
  Globe2,
  Mail,
  MapPin,
  RefreshCw,
} from 'lucide-react';
import { Card } from '../../../shared/ui/index.js';
import { formatDateTimeCasablanca } from '../../../shared/utils/formatters.js';
import { v2Service } from '../services/v2Service.js';

const CURRENCY_SOURCE_URL = 'https://open.er-api.com/v6/latest/MAD';
const OSM_ATTRIBUTION_URL = 'https://www.openstreetmap.org/copyright';

const TEXT = {
  title: 'Enrichissement entreprise (V2)',
  loading: 'Chargement de l\u2019enrichissement\u2026',
  loadError: 'Impossible de charger l\u2019enrichissement.',
  retry: 'R\u00e9essayer',
  refresh: 'Rafra\u00eechir',
  noLead: 'Enregistrez le lead pour lancer l\u2019enrichissement.',
  pendingTitle: 'Enrichissement en cours\u2026',
  pendingBody:
    'Les donn\u00e9es sont r\u00e9cup\u00e9r\u00e9es en arri\u00e8re-plan (Hunter + REST Countries). Revenez dans quelques secondes.',
  failedTitle: 'L\u2019enrichissement a \u00e9chou\u00e9.',
  failedBody: 'Les API externes n\u2019ont pas r\u00e9pondu apr\u00e8s le nombre maximal de tentatives.',
  success: 'Termin\u00e9',
  pending: 'En cours',
  failed: '\u00c9chou\u00e9',
  attempts: 'tentative(s)',
  company: 'Entreprise',
  industry: 'Secteur',
  country: 'Pays',
  website: 'Site web',
  emails: 'Emails d\u00e9couverts',
  noEmails: 'Aucun email d\u00e9couvert.',
  countryData: 'Donn\u00e9es pays',
  capital: 'Capitale',
  region: 'R\u00e9gion',
  currency: 'Montant estim\u00e9 converti',
  noAmount: 'Montant estim\u00e9 non renseign\u00e9.',
  ratesSource: 'Taux de change : open.er-api.com',
  fallbackRates: 'Taux de secours utilis\u00e9s (API indisponible).',
  location: 'Localisation',
  noLocation: 'Localisation indisponible pour cette ville.',
  updatedAt: 'Mis \u00e0 jour',
  mapData: 'OpenStreetMap',
  viewOnMap: 'Voir sur la carte',
};

function formatMoney(value, currency) {
  const amount = Number(value);
  if (!Number.isFinite(amount)) return '\u2014';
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

function formatCoords(lat, lon) {
  const latNum = Number(lat);
  const lonNum = Number(lon);
  if (!Number.isFinite(latNum) || !Number.isFinite(lonNum)) return null;
  return `${latNum.toFixed(4)}, ${lonNum.toFixed(4)}`;
}

function StatusPill({ status }) {
  const meta =
    status === 'success'
      ? { label: TEXT.success, className: 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' }
      : status === 'failed'
        ? { label: TEXT.failed, className: 'bg-rose-500/12 text-rose-700 dark:text-rose-300' }
        : { label: TEXT.pending, className: 'bg-amber-500/12 text-amber-700 dark:text-amber-300' };
  const Icon = status === 'success' ? CheckCircle2 : status === 'failed' ? AlertTriangle : Clock;

  return (
    <span
      className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-medium ${meta.className}`}
    >
      <Icon className="w-3 h-3" aria-hidden="true" />
      {meta.label}
    </span>
  );
}

function InfoRow({ label, children }) {
  return (
    <div className="flex items-start justify-between gap-3 text-xs">
      <span className="text-[var(--text-muted)] shrink-0">{label}</span>
      <span className="text-right text-[var(--text-primary)] font-medium break-words min-w-0">
        {children}
      </span>
    </div>
  );
}

function AttributionLinks({ mapAttribution, currencySource }) {
  return (
    <div className="pt-3 border-t border-[var(--border-subtle)] flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-[var(--text-muted)]">
      <a
        href={currencySource || CURRENCY_SOURCE_URL}
        target="_blank"
        rel="noreferrer noopener"
        className="underline hover:text-[var(--text-primary)]"
      >
        {TEXT.ratesSource}
      </a>
      <a
        href={OSM_ATTRIBUTION_URL}
        target="_blank"
        rel="noreferrer noopener"
        className="underline hover:text-[var(--text-primary)]"
      >
        {mapAttribution || `\u00a9 OpenStreetMap contributors`}
      </a>
    </div>
  );
}

export function EnrichmentCard({ leadId = null, company = '', className = '' }) {
  const [enrichment, setEnrichment] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  const load = useCallback(async () => {
    if (null === leadId || undefined === leadId || '' === leadId) return;
    setLoading(true);
    setError(null);
    try {
      const data = await v2Service.getLeadEnrichment(leadId);
      setEnrichment(data);
    } catch (err) {
      setError(err?.message || TEXT.loadError);
    } finally {
      setLoading(false);
    }
  }, [leadId]);

  useEffect(() => {
    load();
  }, [load]);

  const hasLead = null !== leadId && undefined !== leadId && '' !== leadId;
  const status = enrichment?.status || (error ? 'failed' : 'pending');
  const data = enrichment?.data || {};
  const amount = enrichment?.estimatedAmount || null;
  const location = enrichment?.location || null;
  const emails = Array.isArray(data.hunter_emails) ? data.hunter_emails : [];
  const countryData = data.country_data || null;

  return (
    <Card className={className}>
      <div className="flex items-center justify-between gap-2 mb-3">
        <div className="flex items-center gap-2 min-w-0">
          <Building2 className="w-4 h-4 text-indigo-500 shrink-0" aria-hidden="true" />
          <h3 className="text-sm font-semibold text-[var(--text-primary)] truncate">
            {TEXT.title}
          </h3>
        </div>
        {hasLead ? (
          <div className="flex items-center gap-2 shrink-0">
            {enrichment ? <StatusPill status={status} /> : null}
            <button
              type="button"
              onClick={load}
              disabled={loading}
              aria-label={TEXT.refresh}
              title={TEXT.refresh}
              className="inline-flex items-center justify-center w-7 h-7 rounded-lg text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-muted)] transition-colors cursor-pointer disabled:opacity-50"
            >
              <RefreshCw
                className={`w-3.5 h-3.5 ${loading ? 'animate-spin' : ''}`}
                aria-hidden="true"
              />
            </button>
          </div>
        ) : null}
      </div>

      {!hasLead ? (
        <p className="text-xs text-[var(--text-secondary)]">{TEXT.noLead}</p>
      ) : loading && !enrichment ? (
        <div className="space-y-2" aria-busy="true">
          <div className="h-3 w-2/3 rounded bg-[var(--bg-surface-muted)] animate-pulse" />
          <div className="h-3 w-1/2 rounded bg-[var(--bg-surface-muted)] animate-pulse" />
          <p className="text-xs text-[var(--text-muted)]">{TEXT.loading}</p>
        </div>
      ) : error && !enrichment ? (
        <div role="alert" className="space-y-2">
          <p className="text-xs text-rose-600 dark:text-rose-400">{error}</p>
          <button
            type="button"
            onClick={load}
            className="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer"
          >
            {TEXT.retry}
          </button>
        </div>
      ) : status === 'pending' ? (
        <div className="space-y-2 rounded-xl bg-amber-500/8 border border-amber-500/25 p-3">
          <p className="text-xs font-semibold text-amber-700 dark:text-amber-300">
            {TEXT.pendingTitle}
          </p>
          <p className="text-xs text-[var(--text-secondary)]">{TEXT.pendingBody}</p>
          {enrichment?.attempts ? (
            <p className="text-[11px] text-[var(--text-muted)] tabular-nums">
              {enrichment.attempts} {TEXT.attempts}
            </p>
          ) : null}
        </div>
      ) : status === 'failed' ? (
        <div role="alert" className="space-y-2 rounded-xl bg-rose-500/8 border border-rose-500/25 p-3">
          <p className="text-xs font-semibold text-rose-700 dark:text-rose-300">
            {TEXT.failedTitle}
          </p>
          <p className="text-xs text-[var(--text-secondary)]">{TEXT.failedBody}</p>
          {enrichment?.attempts ? (
            <p className="text-[11px] text-[var(--text-muted)] tabular-nums">
              {enrichment.attempts} {TEXT.attempts}
            </p>
          ) : null}
          {error ? <p className="text-[11px] text-rose-600 dark:text-rose-400">{error}</p> : null}
          <button
            type="button"
            onClick={load}
            className="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer"
          >
            {TEXT.retry}
          </button>
        </div>
      ) : (
        <div className="space-y-4">
          <div className="space-y-2">
            <InfoRow label={TEXT.company}>
              {data.company || data.hunter_organization || company || '\u2014'}
            </InfoRow>
            {data.industry ? <InfoRow label={TEXT.industry}>{data.industry}</InfoRow> : null}
            {data.country ? (
              <InfoRow label={TEXT.country}>
                <span className="inline-flex items-center gap-1">
                  <Globe2 className="w-3 h-3 text-[var(--text-muted)]" aria-hidden="true" />
                  {data.country}
                </span>
              </InfoRow>
            ) : null}
            {data.website ? (
              <InfoRow label={TEXT.website}>
                <a
                  href={
                    String(data.website).startsWith('http')
                      ? data.website
                      : `https://${data.website}`
                  }
                  target="_blank"
                  rel="noreferrer noopener"
                  className="text-indigo-600 dark:text-indigo-400 hover:underline"
                >
                  {data.website}
                </a>
              </InfoRow>
            ) : null}
          </div>

          <div className="pt-3 border-t border-[var(--border-subtle)] space-y-1.5">
            <p className="text-[11px] font-semibold text-[var(--text-muted)] uppercase tracking-wide">
              {TEXT.emails}
            </p>
            {emails.length === 0 ? (
              <p className="text-xs text-[var(--text-muted)]">{TEXT.noEmails}</p>
            ) : (
              <ul className="space-y-1">
                {emails.map((item, index) => {
                  const value = typeof item === 'string' ? item : item?.value;
                  if (!value) return null;
                  return (
                    <li
                      key={`${value}-${index}`}
                      className="flex items-center gap-1.5 text-xs text-[var(--text-secondary)] min-w-0"
                    >
                      <Mail className="w-3 h-3 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                      <span className="truncate">{value}</span>
                    </li>
                  );
                })}
              </ul>
            )}
          </div>

          {countryData && (countryData.capital || countryData.region) ? (
            <div className="pt-3 border-t border-[var(--border-subtle)] space-y-1.5">
              <p className="text-[11px] font-semibold text-[var(--text-muted)] uppercase tracking-wide">
                {TEXT.countryData}
              </p>
              {countryData.capital ? (
                <InfoRow label={TEXT.capital}>{countryData.capital}</InfoRow>
              ) : null}
              {countryData.region ? (
                <InfoRow label={TEXT.region}>{countryData.region}</InfoRow>
              ) : null}
            </div>
          ) : null}

          <div className="pt-3 border-t border-[var(--border-subtle)] space-y-2">
            <p className="flex items-center gap-1.5 text-[11px] font-semibold text-[var(--text-muted)] uppercase tracking-wide">
              <Coins className="w-3.5 h-3.5" aria-hidden="true" />
              {TEXT.currency}
            </p>
            {amount ? (
              <>
                <div className="grid grid-cols-3 gap-2">
                  {['MAD', 'EUR', 'USD'].map((currency) => (
                    <div
                      key={currency}
                      className="rounded-xl bg-[var(--bg-surface-muted)]/60 px-2.5 py-2"
                    >
                      <p className="text-[10px] font-semibold text-[var(--text-muted)]">{currency}</p>
                      <p className="text-xs font-semibold tabular-nums text-[var(--text-primary)] break-words">
                        {formatMoney(amount[currency.toLowerCase()], currency)}
                      </p>
                    </div>
                  ))}
                </div>
                {amount.fallback ? (
                  <p className="text-[11px] text-amber-700 dark:text-amber-300">
                    {TEXT.fallbackRates}
                  </p>
                ) : null}
                {amount.updatedAt ? (
                  <p className="text-[11px] text-[var(--text-muted)] tabular-nums">
                    {TEXT.updatedAt} : {formatDateTimeCasablanca(amount.updatedAt)}
                  </p>
                ) : null}
              </>
            ) : (
              <p className="text-xs text-[var(--text-muted)]">{TEXT.noAmount}</p>
            )}
          </div>

          <div className="pt-3 border-t border-[var(--border-subtle)] space-y-1.5">
            <p className="flex items-center gap-1.5 text-[11px] font-semibold text-[var(--text-muted)] uppercase tracking-wide">
              <MapPin className="w-3.5 h-3.5" aria-hidden="true" />
              {TEXT.location}
            </p>
            {location ? (
              <div className="space-y-1 text-xs">
                {location.displayName ? (
                  <p className="text-[var(--text-primary)]">{location.displayName}</p>
                ) : null}
                <p className="text-[var(--text-secondary)] tabular-nums">
                  {location.city ? `${location.city} \u00b7 ` : ''}
                  {formatCoords(location.lat, location.lon) || '\u2014'}
                </p>
                {formatCoords(location.lat, location.lon) ? (
                  <a
                    href={`https://www.openstreetmap.org/?mlat=${location.lat}&mlon=${location.lon}#map=12/${location.lat}/${location.lon}`}
                    target="_blank"
                    rel="noreferrer noopener"
                    className="inline-block text-[11px] font-medium text-indigo-600 dark:text-indigo-400 hover:underline"
                  >
                    {TEXT.viewOnMap}
                  </a>
                ) : null}
              </div>
            ) : (
              <p className="text-xs text-[var(--text-muted)]">{TEXT.noLocation}</p>
            )}
          </div>

          <div className="text-[11px] text-[var(--text-muted)] tabular-nums flex flex-wrap gap-x-3 gap-y-1">
            {enrichment?.updatedAt ? (
              <span>
                {TEXT.updatedAt} : {formatDateTimeCasablanca(enrichment.updatedAt)}
              </span>
            ) : null}
            {enrichment?.attempts ? (
              <span>
                {enrichment.attempts} {TEXT.attempts}
              </span>
            ) : null}
          </div>

          <AttributionLinks
            mapAttribution={enrichment?.attribution?.map || location?.attribution}
            currencySource={enrichment?.attribution?.currency || amount?.source}
          />
        </div>
      )}
    </Card>
  );
}
