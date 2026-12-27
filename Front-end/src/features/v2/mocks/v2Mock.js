import { simulateLatency } from '../../../shared/api/httpClient.js';

const state = {
  models: [
    {
      id: '1',
      version: 'ml-v1',
      status: 'ACTIVE',
      metrics: { auc: 0.82, accuracy: 0.79, precision: 0.75, recall: 0.71, f1: 0.73 },
      trainedAt: '2026-12-15T09:00:00Z',
      activatedAt: '2026-12-16T10:00:00Z',
      createdAt: '2026-12-15T09:00:00Z',
    },
    {
      id: '2',
      version: 'ml-v2',
      status: 'CANDIDATE',
      metrics: { auc: 0.86, accuracy: 0.81, precision: 0.78, recall: 0.74, f1: 0.76 },
      trainedAt: '2026-12-20T09:00:00Z',
      activatedAt: null,
      createdAt: '2026-12-20T09:00:00Z',
    },
  ],
  nextId: 3,
};

function activeModel() {
  return state.models.find((model) => model.status === 'ACTIVE') || null;
}

export async function mockGetLeadScore(leadId) {
  await simulateLatency(60);
  return {
    leadId: String(leadId),
    score: 72,
    category: 'CHAUD',
    source: 'ML',
    mlAvailable: true,
    mlStale: false,
    mlConfigured: true,
    ml: { score: 72, category: 'CHAUD', modelVersion: 'ml-v1', scoredAt: '2026-12-21T09:00:00Z' },
    rules: { score: 55, category: 'TIEDE' },
  };
}

export async function mockRescoreLead(leadId) {
  await simulateLatency(80);
  return mockGetLeadScore(leadId);
}

export async function mockGetMlModels() {
  await simulateLatency(60);
  const active = activeModel();
  return {
    items: state.models.map((model) => ({ ...model })),
    activeId: active ? active.id : null,
    mlConfigured: true,
  };
}

export async function mockGetMlMetrics() {
  await simulateLatency(50);
  const active = activeModel();
  return {
    modelVersion: active?.version ?? null,
    metrics: active?.metrics ?? null,
    trainedAt: active?.trainedAt ?? null,
    activatedAt: active?.activatedAt ?? null,
    mlConfigured: true,
  };
}

export async function mockRetrainMl() {
  await simulateLatency(150);
  const id = String(state.nextId++);
  const version = `ml-v${state.nextId - 1}`;
  const model = {
    id,
    version,
    status: 'CANDIDATE',
    metrics: { auc: 0.88, accuracy: 0.83, precision: 0.8, recall: 0.76, f1: 0.78 },
    trainedAt: new Date().toISOString(),
    activatedAt: null,
    createdAt: new Date().toISOString(),
  };
  state.models.push(model);
  return model;
}

export async function mockActivateMlModel(id) {
  await simulateLatency(70);
  const target = state.models.find((model) => model.id === String(id));
  if (!target) {
    throw Object.assign(new Error('Modèle ML introuvable.'), { status: 404 });
  }
  state.models = state.models.map((model) => ({
    ...model,
    status: model.id === target.id ? 'ACTIVE' : 'ARCHIVED',
    activatedAt: model.id === target.id ? new Date().toISOString() : model.activatedAt,
  }));
  return { active: { ...target, status: 'ACTIVE' }, mlServiceSynced: true };
}

const MOCK_CURRENCY_SOURCE = 'https://open.er-api.com/v6/latest/MAD';
const MOCK_MAP_ATTRIBUTION = '\u00a9 OpenStreetMap contributors';

export async function mockGetLeadEnrichment(leadId) {
  await simulateLatency(60);
  return {
    leadId: String(leadId),
    status: 'success',
    data: {
      company: 'Atlas Digital',
      industry: 'Information Technology',
      country: 'Morocco',
      website: 'https://atlasdigital.ma',
      hunter_organization: 'Atlas Digital',
      hunter_emails: [
        { value: 'contact@atlasdigital.ma', type: 'generic', confidence: 92 },
        { value: 'direction@atlasdigital.ma', type: 'personal', confidence: 78 },
      ],
      country_data: {
        name: 'Morocco',
        capital: 'Rabat',
        region: 'Africa',
        currencies: { MAD: { name: 'Moroccan dirham', symbol: 'DH' } },
      },
    },
    attempts: 1,
    updatedAt: '2026-12-21T09:00:00Z',
    estimatedAmount: {
      mad: 45000,
      eur: 4140,
      usd: 4500,
      source: MOCK_CURRENCY_SOURCE,
      updatedAt: '2026-12-21T00:00:00Z',
      fallback: false,
    },
    location: {
      city: 'Casablanca',
      lat: 33.5731,
      lon: -7.5898,
      displayName: 'Casablanca, Morocco',
      attribution: MOCK_MAP_ATTRIBUTION,
    },
    attribution: {
      map: MOCK_MAP_ATTRIBUTION,
      currency: MOCK_CURRENCY_SOURCE,
    },
  };
}

export async function mockGetLeadsMap() {
  await simulateLatency(80);
  return {
    points: [
      {
        leadId: '1',
        city: 'Casablanca',
        company: 'Atlas Digital',
        lat: 33.5731,
        lon: -7.5898,
        estimatedAmount: 45000,
      },
      {
        leadId: '2',
        city: 'Rabat',
        company: 'Medina Tech',
        lat: 34.0209,
        lon: -6.8416,
        estimatedAmount: 32000,
      },
      {
        leadId: '4',
        city: 'Marrakech',
        company: 'Menara Conseil',
        lat: 31.6295,
        lon: -7.9811,
        estimatedAmount: 18000,
      },
      {
        leadId: '5',
        city: 'Tanger',
        company: 'Detroit Commerce',
        lat: 35.7595,
        lon: -5.834,
        estimatedAmount: 27000,
      },
    ],
    unmapped: [{ leadId: '7', city: 'Ville inconnue', company: 'Test SARL' }],
    attribution: MOCK_MAP_ATTRIBUTION,
    source: 'https://nominatim.openstreetmap.org/search',
  };
}
