import { getMockDb, saveMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency, throwMockError } from '../../../shared/api/httpClient.js';
import { ASSIGNMENT_MODES, STAGE_IDS } from '../../../shared/theme/tokens.js';
import { computeLeadScore } from '../../../shared/utils/pipelineRules.js';
import { isValidEmail, isValidPhoneMA, normalizePhoneMA } from '../../../shared/utils/validators.js';
import { pickNextAssignee } from '../../assignment/index.js';

const RATE_LIMIT_WINDOW_MS = 60_000;
const RATE_LIMIT_MAX_ATTEMPTS = 10;
let submissionTimestamps = [];

export function resetPublicFormRateLimit() {
  submissionTimestamps = [];
}

function makeUniqueId(prefix) {
  return `${prefix}-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`;
}

export async function mockSubmitPublicLead(payload) {
  await simulateLatency(140);

  // Protection honeypot : si le champ piège invisible est rempli, succès silencieux sans écriture
  if (payload?.website && String(payload.website).trim() !== '') {
    return {
      accepted: true,
      reference: `DEM-${Date.now().toString().slice(-6)}`,
      message: 'Votre demande a bien été envoyée. Un conseiller vous recontactera prochainement.',
    };
  }

  // Limitation de débit (429 après 10 soumissions en 60s)
  const nowMs = Date.now();
  submissionTimestamps = submissionTimestamps.filter((ts) => nowMs - ts < RATE_LIMIT_WINDOW_MS);
  if (submissionTimestamps.length >= RATE_LIMIT_MAX_ATTEMPTS) {
    throwMockError(
      429,
      'Trop de demandes envoyées en peu de temps. Merci de patienter une minute avant de réessayer.',
    );
  }
  submissionTimestamps.push(nowMs);

  const firstName = String(payload?.firstName || '').trim();
  const lastName = String(payload?.lastName || '').trim();
  const company = String(payload?.company || '').trim();
  const email = String(payload?.email || '').trim().toLowerCase();
  const phoneRaw = String(payload?.phone || '').trim();
  const city = String(payload?.city || '').trim();
  const notes = String(payload?.notes || '').trim();
  const consentCndp = Boolean(payload?.consentCndp);

  if (!firstName || !lastName) {
    throwMockError(422, 'Veuillez renseigner votre prénom et votre nom.');
  }
  if (!isValidEmail(email)) {
    throwMockError(422, 'Veuillez saisir une adresse email valide.');
  }
  if (phoneRaw && !isValidPhoneMA(phoneRaw)) {
    throwMockError(422, 'Le numéro de téléphone doit être au format marocain (+212 6/7/5...).');
  }
  if (!consentCndp) {
    throwMockError(
      422,
      'Votre accord pour le traitement de vos données est nécessaire pour envoyer la demande.',
    );
  }

  const normalizedPhone = phoneRaw ? normalizePhoneMA(phoneRaw) : '';
  const db = getMockDb();

  // Contact déjà connu : ajoute une note au lead existant sans fuite d'information
  const existingIdx = db.leads.findIndex(
    (l) =>
      !l.isAnonymized &&
      ((l.email && l.email.toLowerCase() === email) ||
        (normalizedPhone && l.phone && normalizePhoneMA(l.phone) === normalizedPhone)),
  );

  const nowIso = new Date().toISOString();

  if (existingIdx !== -1) {
    const existing = db.leads[existingIdx];
    const noteEntry = `[Demande web ${nowIso.slice(0, 10)}] ${
      notes || 'Nouvelle prise de contact depuis le formulaire.'
    }`;
    const appendedNote = existing.notes ? `${existing.notes}\n${noteEntry}` : noteEntry;

    db.leads[existingIdx] = {
      ...existing,
      notes: appendedNote,
      consentCndp: true,
      consentAt: nowIso,
      lastActivityAt: nowIso,
      updatedAt: nowIso,
      version: (existing.version || 1) + 1,
    };
    db.interactions.unshift({
      id: makeUniqueId('int'),
      leadId: existing.id,
      userId: existing.assigneeId || 'usr-1',
      type: 'NOTE',
      direction: 'INBOUND',
      summary: `Nouvelle demande via le formulaire de contact${notes ? ` : ${notes}` : '.'}`,
      createdAt: nowIso,
    });
    saveMockDb(db);
  } else {
    const mode = db.settings?.assignmentMode || ASSIGNMENT_MODES.ROUND_ROBIN;
    const assigneeId = mode === ASSIGNMENT_MODES.MANUAL ? null : pickNextAssignee(db, mode);
    const hasExplicitAmount =
      payload?.estimatedAmount !== undefined &&
      payload?.estimatedAmount !== null &&
      payload?.estimatedAmount !== '';

    const newLead = {
      id: makeUniqueId('lead'),
      firstName,
      lastName,
      company: company || `${firstName} ${lastName}`,
      email,
      phone: normalizedPhone,
      city,
      country: 'Maroc',
      source: 'Site web',
      estimatedAmount: hasExplicitAmount ? Number(payload.estimatedAmount) : null,
      stageId: STAGE_IDS.NOUVEAU,
      lostReason: null,
      notes,
      consentCndp: true,
      consentAt: nowIso,
      assigneeId,
      version: 1,
      createdAt: nowIso,
      updatedAt: nowIso,
      lastActivityAt: nowIso,
      firstContactedAt: null,
      isAnonymized: false,
      outboundCount: 0,
    };

    const scoreRes = computeLeadScore(newLead, 0, {
      amountThreshold: db.settings?.scoreAmountThreshold || 25000,
    });
    newLead.score = scoreRes.score;
    newLead.scoreCategory = scoreRes.category;

    db.leads.unshift(newLead);
    if (assigneeId) {
      db.assignmentHistory.unshift({
        id: makeUniqueId('ah'),
        leadId: newLead.id,
        fromUserId: null,
        toUserId: assigneeId,
        assignedBy: null,
        mode,
        createdAt: nowIso,
      });
      db.notifications.unshift({
        id: makeUniqueId('notif'),
        userId: assigneeId,
        type: 'LEAD_ASSIGNED',
        title: 'Nouvelle demande web reçue',
        message: `${newLead.company}${city ? ` (${city})` : ''} vous a été assigné automatiquement.`,
        leadId: newLead.id,
        read: false,
        createdAt: nowIso,
      });
    }
    saveMockDb(db);
  }

  return {
    accepted: true,
    reference: `DEM-${Date.now().toString().slice(-6)}`,
    message: 'Votre demande a bien été envoyée. Un conseiller vous recontactera prochainement.',
  };
}
