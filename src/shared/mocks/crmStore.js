import {
  ASSIGNMENT_MODES,
  LEAD_SOURCES,
  LOST_REASONS,
  ROLES,
  STAGE_IDS,
} from '../theme/tokens.js';
import { computeLeadScore } from '../utils/pipelineRules.js';
import { getStoredItem, setStoredItem } from '../utils/storage.js';

const STORE_KEY = 'atlascrm_mock_db_v1';

const INITIAL_USERS = [
  {
    id: 'usr-1',
    firstName: 'Kawtar',
    lastName: 'Saydi',
    email: 'admin@crm.ma',
    role: ROLES.ADMIN,
    phone: '+212 6 61 10 20 30',
    city: 'Casablanca',
    isActive: true,
    createdAt: '2026-01-10T09:00:00Z',
  },
  {
    id: 'usr-2',
    firstName: 'Salma',
    lastName: 'El Fassi',
    email: 'commercial@crm.ma',
    role: ROLES.COMMERCIAL,
    phone: '+212 6 62 21 32 43',
    city: 'Casablanca',
    isActive: true,
    createdAt: '2026-01-15T09:00:00Z',
  },
  {
    id: 'usr-3',
    firstName: 'Youssef',
    lastName: 'Amrani',
    email: 'youssef.amrani@crm.ma',
    role: ROLES.COMMERCIAL,
    phone: '+212 6 63 34 45 56',
    city: 'Rabat',
    isActive: true,
    createdAt: '2026-01-18T09:00:00Z',
  },
  {
    id: 'usr-4',
    firstName: 'Nadia',
    lastName: 'Tazi',
    email: 'nadia.tazi@crm.ma',
    role: ROLES.COMMERCIAL,
    phone: '+212 6 64 45 56 67',
    city: 'Marrakech',
    isActive: true,
    createdAt: '2026-02-01T09:00:00Z',
  },
  {
    id: 'usr-5',
    firstName: 'Karim',
    lastName: 'Bennani',
    email: 'karim.bennani@crm.ma',
    role: ROLES.COMMERCIAL,
    phone: '+212 6 65 56 67 78',
    city: 'Tanger',
    isActive: false,
    createdAt: '2026-02-10T09:00:00Z',
  },
];

const MOROCCAN_CONTACTS = [
  ['Mehdi', 'Berrada', 'Atlas Digital Studio', 'Casablanca'],
  ['Ghita', 'Chraïbi', 'Casa Fintech', 'Casablanca'],
  ['Omar', 'Kettani', 'Rabat Cloud Services', 'Rabat'],
  ['Zineb', 'Benslimane', 'Kech Artisanat Export', 'Marrakech'],
  ['Hamza', 'Alaoui', 'Tanger Med Logistique', 'Tanger'],
  ['Soukaina', 'Idrissi', 'Souss Agro Distribution', 'Agadir'],
  ['Tariq', 'Lahlou', 'Fès Céramique & Design', 'Fès'],
  ['Imane', 'Benjelloun', 'Meknès Oléicole', 'Meknès'],
  ['Rachid', 'El Mansouri', 'Oriental Énergie Solaire', 'Oujda'],
  ['Meryem', 'Sefrioui', 'Kénitra Packaging', 'Kénitra'],
  ['Anas', 'Filali', 'Tétouan Textile Pro', 'Tétouan'],
  ['Hajar', 'Tazi', 'Darna Immobilier', 'Casablanca'],
  ['Adil', 'Zniber', 'Maroc Équipement Médical', 'Rabat'],
  ['Sanaa', 'Bennouna', 'Oasis Hospitality', 'Marrakech'],
  ['Badr', 'Chaoui', 'Nord Transit Services', 'Tanger'],
  ['Kenza', 'Guessous', 'Agadir Marine Tech', 'Agadir'],
  ['Yassine', 'Skalli', 'Médina Commerce', 'Fès'],
  ['Houda', 'Mekouar', 'Maghreb BTP Conseil', 'Casablanca'],
  ['Driss', 'Ouazzani', 'Horizon E-Commerce', 'Rabat'],
  ['Loubna', 'Lazrak', 'Palmeraie Évents', 'Marrakech'],
];

const STAGE_DISTRIBUTION = [
  ...Array(18).fill(STAGE_IDS.NOUVEAU),
  ...Array(16).fill(STAGE_IDS.CONTACTE),
  ...Array(15).fill(STAGE_IDS.QUALIFICATION),
  ...Array(12).fill(STAGE_IDS.PROPOSITION),
  ...Array(11).fill(STAGE_IDS.GAGNE),
  ...Array(8).fill(STAGE_IDS.PERDU),
];

function buildSeedData() {
  const anchorMs = Date.UTC(2026, 11, 12, 10, 0, 0); // 2026-12-12 10:00 UTC
  const activeCommercialIds = ['usr-2', 'usr-3', 'usr-4'];
  const leads = [];
  const interactions = [];
  const followUps = [];
  const tasks = [];

  for (let i = 0; i < 80; i += 1) {
    const template = MOROCCAN_CONTACTS[i % MOROCCAN_CONTACTS.length];
    const variant = Math.floor(i / MOROCCAN_CONTACTS.length);
    const firstName = template[0];
    const lastName = variant === 0 ? template[1] : `${template[1]} ${variant + 1}`;
    const company = variant === 0 ? template[2] : `${template[2]} ${['Maroc', 'Plus', 'Group', 'Pro'][variant]}`;
    const city = template[3];
    const stageId = STAGE_DISTRIBUTION[i];
    const assigneeId = i % 16 === 15 ? null : activeCommercialIds[i % activeCommercialIds.length];

    const createdDaysAgo = (i % 42) + 1;
    const createdAt = new Date(anchorMs - createdDaysAgo * 86400000 - (i % 7) * 3600000).toISOString();
    const hasPhone = i % 9 !== 0;
    const phoneSuffix = String(10000000 + ((i * 7919) % 89999999)).slice(0, 8);
    const phone = hasPhone ? `+212 6 ${phoneSuffix.slice(0, 2)} ${phoneSuffix.slice(2, 4)} ${phoneSuffix.slice(4, 6)} ${phoneSuffix.slice(6, 8)}` : '';
    const emailSlug = `${firstName}.${template[1]}`.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z.]/g, '');
    const companySlug = template[2].toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]/g, '');
    const email = `${emailSlug}${variant ? variant + 1 : ''}@${companySlug}.ma`;

    const estimatedAmount = 12000 + ((i * 13500) % 165000);
    const source = LEAD_SOURCES[i % LEAD_SOURCES.length];
    const outboundCount = stageId === 1 ? (i % 2) : Math.min(3, stageId - 1 + (i % 2));
    const isStale = i % 8 === 0 && stageId <= 4;
    const lastActivityAt = new Date(anchorMs - (isStale ? 9 : (i % 4)) * 86400000).toISOString();
    const firstContactedAt = stageId >= 2 ? new Date(new Date(createdAt).getTime() + ((i % 18) + 2) * 3600000).toISOString() : null;

    const baseLead = {
      id: `lead-${i + 1}`,
      firstName,
      lastName,
      company,
      email,
      phone,
      city,
      country: 'Maroc',
      source,
      estimatedAmount,
      stageId,
      lostReason: stageId === STAGE_IDS.PERDU ? LOST_REASONS[i % LOST_REASONS.length] : null,
      notes: `Projet d'équipement CRM et suivi commercial pour ${company} à ${city}.`,
      assigneeId,
      version: 1,
      createdAt,
      updatedAt: lastActivityAt,
      lastActivityAt,
      firstContactedAt,
      isAnonymized: false,
    };

    const scoreResult = computeLeadScore(baseLead, outboundCount, {
      amountThreshold: 25000,
      nowMs: anchorMs,
    });

    leads.push({
      ...baseLead,
      score: scoreResult.score,
      scoreCategory: scoreResult.category,
      outboundCount,
    });

    // Interactions & relances réalistes sur les 24 premiers leads
    if (i < 24) {
      const intId = `int-${i + 1}`;
      interactions.push({
        id: intId,
        leadId: baseLead.id,
        userId: assigneeId || 'usr-2',
        type: ['CALL', 'EMAIL', 'MEETING', 'NOTE'][i % 4],
        direction: i % 4 === 3 ? 'INTERNAL' : 'OUTBOUND',
        summary: `Premier échange qualification avec ${firstName} (${company})`,
        createdAt: lastActivityAt,
      });

      const dueOffsetHours = i < 6 ? -28 : i < 14 ? 4 : 48;
      followUps.push({
        id: `fu-${i + 1}`,
        interactionId: intId,
        leadId: baseLead.id,
        userId: assigneeId || 'usr-2',
        note: i < 6 ? `Relance urgente devis ${company}` : `Suivi proposition ${company}`,
        dueAt: new Date(anchorMs + dueOffsetHours * 3600000).toISOString(),
        completedAt: i >= 20 ? new Date(anchorMs - 3600000).toISOString() : null,
        status: i >= 20 ? 'DONE' : 'PENDING',
      });
    }

    if (i < 12) {
      tasks.push({
        id: `task-${i + 1}`,
        leadId: baseLead.id,
        userId: assigneeId || 'usr-2',
        title: `Préparer devis personnalisé pour ${company}`,
        dueAt: new Date(anchorMs + (i - 3) * 86400000).toISOString(),
        status: i % 4 === 0 ? 'DONE' : 'TODO',
      });
    }
  }

  const notifications = [
    {
      id: 'notif-1',
      userId: 'usr-1',
      type: 'LEAD_OVERDUE',
      title: 'Relance en retard',
      message: 'Atlas Digital Studio (Casablanca) attend une relance depuis hier.',
      messageKey: 'notifications.seed.notif-1',
      leadId: 'lead-1',
      read: false,
      createdAt: new Date(anchorMs - 2 * 3600000).toISOString(),
    },
    {
      id: 'notif-2',
      userId: 'usr-1',
      type: 'FOLLOWUP_TODAY',
      title: 'Relance du jour',
      message: '3 relances commerciales programmées aujourd’hui (heure de Casablanca).',
      messageKey: 'notifications.seed.notif-2',
      leadId: 'lead-7',
      read: false,
      createdAt: new Date(anchorMs - 4 * 3600000).toISOString(),
    },
    {
      id: 'notif-3',
      userId: 'usr-1',
      type: 'LEAD_ASSIGNED',
      title: 'Nouveau lead assigné',
      message: 'Casa Fintech (85 000 MAD) assigné automatiquement à Salma El Fassi.',
      messageKey: 'notifications.seed.notif-3',
      leadId: 'lead-2',
      read: true,
      createdAt: new Date(anchorMs - 24 * 3600000).toISOString(),
    },
    {
      id: 'notif-4',
      userId: 'usr-2',
      type: 'LEAD_ASSIGNED',
      title: 'Nouveau lead assigné',
      message: 'Atlas Digital Studio vous a été assigné par tour de rôle.',
      messageKey: 'notifications.seed.notif-4',
      leadId: 'lead-1',
      read: false,
      createdAt: new Date(anchorMs - 3 * 3600000).toISOString(),
    },
    {
      id: 'notif-5',
      userId: 'usr-2',
      type: 'LEAD_OVERDUE',
      title: 'Relance en retard',
      message: 'Kech Artisanat Export n’a pas encore été relancé.',
      messageKey: 'notifications.seed.notif-5',
      leadId: 'lead-4',
      read: false,
      createdAt: new Date(anchorMs - 5 * 3600000).toISOString(),
    },
  ];

  const auditLogs = [
    {
      id: 'aud-1',
      actorId: 'usr-1',
      actorName: 'Kawtar Saydi',
      action: 'ASSIGNATION_AUTOMATIQUE',
      entityType: 'LEAD',
      entityId: 'lead-2',
      entityLabel: 'Casa Fintech',
      before: { assigneeId: null },
      after: { assigneeId: 'usr-2' },
      createdAt: new Date(anchorMs - 24 * 3600000).toISOString(),
    },
    {
      id: 'aud-2',
      actorId: 'usr-1',
      actorName: 'Kawtar Saydi',
      action: 'DESACTIVATION_UTILISATEUR',
      entityType: 'USER',
      entityId: 'usr-5',
      entityLabel: 'Karim Bennani',
      before: { isActive: true },
      after: { isActive: false },
      createdAt: new Date(anchorMs - 72 * 3600000).toISOString(),
    },
  ];

  return {
    users: INITIAL_USERS,
    leads,
    interactions,
    followUps,
    tasks,
    notifications,
    auditLogs,
    stageHistory: [],
    assignmentHistory: [],
    settings: {
      assignmentMode: ASSIGNMENT_MODES.ROUND_ROBIN,
      roundRobinCursor: 0,
      scoreAmountThreshold: 25000,
      retentionMonths: 24,
    },
  };
}

export function getMockDb() {
  const existing = getStoredItem(STORE_KEY, null);
  if (existing && Array.isArray(existing.leads) && existing.leads.length >= 80) {
    return existing;
  }
  const seeded = buildSeedData();
  setStoredItem(STORE_KEY, seeded);
  return seeded;
}

export function saveMockDb(db) {
  setStoredItem(STORE_KEY, db);
  return db;
}

export function resetMockDb() {
  const seeded = buildSeedData();
  setStoredItem(STORE_KEY, seeded);
  return seeded;
}
