import { getMockDb, saveMockDb } from '../../../shared/mocks/crmStore.js';
import { simulateLatency, throwMockError } from '../../../shared/api/httpClient.js';
import { ASSIGNMENT_MODES, LEAD_SOURCES, STAGE_IDS } from '../../../shared/theme/tokens.js';
import { computeLeadScore } from '../../../shared/utils/pipelineRules.js';
import { isValidEmail, isValidPhoneMA, normalizePhoneMA } from '../../../shared/utils/validators.js';
import { pickNextAssignee } from '../../assignment/index.js';

export const CSV_TEMPLATE_CONTENT =
  '\uFEFFprenom;nom;entreprise;email;telephone;ville;source;montant_mad;notes\r\n' +
  'Amine;Tounsi;Atlas Logistique;amine.tounsi@atlaslog.ma;+212 6 61 44 55 66;Casablanca;Site web;45000;Besoin CRM 12 licences\r\n' +
  'Salima;Kabbaj;Rabat Digital;salima@rabatdigital.ma;+212 6 62 77 88 99;Rabat;LinkedIn;32000;Demande de devis rapide\r\n';

const HEADER_ALIASES = {
  prenom: 'firstName',
  firstname: 'firstName',
  nom: 'lastName',
  lastname: 'lastName',
  entreprise: 'company',
  company: 'company',
  email: 'email',
  telephone: 'phone',
  phone: 'phone',
  tel: 'phone',
  ville: 'city',
  city: 'city',
  source: 'source',
  montant_mad: 'estimatedAmount',
  montant: 'estimatedAmount',
  estimatedamount: 'estimatedAmount',
  notes: 'notes',
};

function parseCsvLine(line, delimiter) {
  const result = [];
  let current = '';
  let inQuotes = false;
  for (let i = 0; i < line.length; i += 1) {
    const ch = line[i];
    if (ch === '"') {
      if (inQuotes && line[i + 1] === '"') {
        current += '"';
        i += 1;
      } else {
        inQuotes = !inQuotes;
      }
    } else if (ch === delimiter && !inQuotes) {
      result.push(current.trim());
      current = '';
    } else {
      current += ch;
    }
  }
  result.push(current.trim());
  return result;
}

export function parseCsvText(rawText) {
  const cleaned = String(rawText || '').replace(/^\uFEFF/, '');
  const lines = cleaned
    .split(/\r?\n/)
    .map((l) => l.trim())
    .filter((l) => l.length > 0);

  if (lines.length < 2) {
    return { headers: [], rows: [] };
  }

  const delimiter = lines[0].includes(';') ? ';' : ',';
  const rawHeaders = parseCsvLine(lines[0], delimiter);
  const mappedHeaders = rawHeaders.map(
    (h) => HEADER_ALIASES[h.toLowerCase().replace(/\s+/g, '_')] || h.toLowerCase(),
  );

  const rows = lines.slice(1).map((line, idx) => {
    const cells = parseCsvLine(line, delimiter);
    const obj = { _lineNumber: idx + 2, _raw: line };
    mappedHeaders.forEach((key, colIdx) => {
      obj[key] = cells[colIdx] ?? '';
    });
    return obj;
  });

  return { headers: mappedHeaders, rows };
}

export async function mockImportCsvText(rawText, actor, onProgress) {
  if (!rawText || !String(rawText).trim()) {
    throwMockError(422, 'Le fichier CSV est vide.');
  }

  const { rows } = parseCsvText(rawText);
  if (rows.length === 0) {
    throwMockError(422, 'Aucune ligne de données détectée après l’en-tête CSV.');
  }
  if (rows.length > 500) {
    throwMockError(422, 'L’import est limité à 500 lignes par lot.');
  }

  const db = getMockDb();
  const mode = db.settings?.assignmentMode || ASSIGNMENT_MODES.ROUND_ROBIN;
  const nowIso = new Date().toISOString();
  const errors = [];
  let importedCount = 0;

  const existingEmails = new Set(
    db.leads.filter((l) => l.email).map((l) => l.email.toLowerCase()),
  );
  const existingPhones = new Set(
    db.leads.filter((l) => l.phone).map((l) => normalizePhoneMA(l.phone)),
  );

  for (let i = 0; i < rows.length; i += 1) {
    if (onProgress && i % 5 === 0) {
      onProgress(Math.round(((i + 1) / rows.length) * 100));
    }

    const row = rows[i];
    const line = row._lineNumber;
    const firstName = String(row.firstName || '').trim();
    const lastName = String(row.lastName || '').trim();
    const company = String(row.company || '').trim();
    const email = String(row.email || '').trim().toLowerCase();
    const phoneRaw = String(row.phone || '').trim();
    const city = String(row.city || '').trim() || 'Casablanca';
    const rawSource = String(row.source || '').trim();
    const source = LEAD_SOURCES.includes(rawSource) ? rawSource : 'Import CSV';
    const amountNum = Number(String(row.estimatedAmount || '0').replace(/\s+/g, '').replace(',', '.'));
    const notes = String(row.notes || '').trim();

    if (!firstName && !lastName && !company) {
      errors.push({ line, field: 'nom / entreprise', reason: 'Identité du contact manquante', raw: row._raw });
      continue;
    }
    if (!email && !phoneRaw) {
      errors.push({
        line,
        field: 'email / telephone',
        reason: 'Au moins un email ou un téléphone +212 est requis',
        raw: row._raw,
      });
      continue;
    }
    if (email && !isValidEmail(email)) {
      errors.push({ line, field: 'email', reason: `Email invalide (${email})`, raw: row._raw });
      continue;
    }
    if (phoneRaw && !isValidPhoneMA(phoneRaw)) {
      errors.push({
        line,
        field: 'telephone',
        reason: `Téléphone marocain invalide (${phoneRaw})`,
        raw: row._raw,
      });
      continue;
    }
    if (Number.isNaN(amountNum) || amountNum < 0) {
      errors.push({
        line,
        field: 'montant_mad',
        reason: `Montant MAD invalide (${row.estimatedAmount})`,
        raw: row._raw,
      });
      continue;
    }

    const normalizedPhone = phoneRaw ? normalizePhoneMA(phoneRaw) : '';
    if ((email && existingEmails.has(email)) || (normalizedPhone && existingPhones.has(normalizedPhone))) {
      errors.push({
        line,
        field: 'doublon',
        reason: 'Contact déjà existant dans le CRM (email ou téléphone)',
        raw: row._raw,
      });
      continue;
    }

    const assigneeId = mode === ASSIGNMENT_MODES.MANUAL ? null : pickNextAssignee(db, mode);
    const newLead = {
      id: `lead-csv-${Date.now()}-${i}`,
      firstName: firstName || 'Contact',
      lastName: lastName || 'CSV',
      company: company || `${firstName} ${lastName}`.trim(),
      email,
      phone: normalizedPhone,
      city,
      country: 'Maroc',
      source,
      estimatedAmount: Math.round(amountNum),
      stageId: STAGE_IDS.NOUVEAU,
      lostReason: null,
      notes,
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
    if (email) existingEmails.add(email);
    if (normalizedPhone) existingPhones.add(normalizedPhone);
    importedCount += 1;
  }

  db.auditLogs.unshift({
    id: `aud-csv-${Date.now()}`,
    actorId: actor?.id || 'usr-1',
    actorName: actor ? `${actor.firstName} ${actor.lastName}` : 'Administrateur',
    action: 'IMPORT_CSV',
    entityType: 'LEAD',
    entityId: 'csv-batch',
    entityLabel: `${importedCount} importés · ${errors.length} rejetés`,
    before: null,
    after: { importedCount, rejectedCount: errors.length },
    createdAt: nowIso,
  });

  saveMockDb(db);
  await simulateLatency(180);
  if (onProgress) onProgress(100);

  return {
    totalRows: rows.length,
    importedCount,
    rejectedCount: errors.length,
    errors,
  };
}
