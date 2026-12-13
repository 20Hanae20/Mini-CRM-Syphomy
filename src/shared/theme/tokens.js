export const ROLES = {
  ADMIN: 'ROLE_ADMIN',
  COMMERCIAL: 'ROLE_COMMERCIAL',
};

export const PIPELINE_STAGES = [
  { id: 1, key: 'NOUVEAU', label: 'Nouveau', shortLabel: 'Nouveau', color: '#0284C7', order: 1 },
  { id: 2, key: 'CONTACTE', label: 'Contacté', shortLabel: 'Contacté', color: '#4F46E5', order: 2 },
  { id: 3, key: 'QUALIFICATION', label: 'Qualification', shortLabel: 'Qualif.', color: '#7C3AED', order: 3 },
  { id: 4, key: 'PROPOSITION', label: 'Proposition / Devis', shortLabel: 'Devis', color: '#D97706', order: 4 },
  { id: 5, key: 'GAGNE', label: 'Gagné', shortLabel: 'Gagné', color: '#16A34A', order: 5 },
  { id: 6, key: 'PERDU', label: 'Perdu', shortLabel: 'Perdu', color: '#E11D48', order: 6 },
];

export const STAGE_IDS = {
  NOUVEAU: 1,
  CONTACTE: 2,
  QUALIFICATION: 3,
  PROPOSITION: 4,
  GAGNE: 5,
  PERDU: 6,
};

export const LEAD_SOURCES = [
  'Site web',
  'WhatsApp Business',
  'Recommandation',
  'LinkedIn',
  'Salon / Événement',
  'Import CSV',
  'Appel entrant',
];

export const LOST_REASONS = [
  'Budget insuffisant',
  'Concurrent retenu',
  'Projet reporté',
  'Pas de réponse après relances',
  'Besoin non aligné',
];

export const ASSIGNMENT_MODES = {
  MANUAL: 'MANUAL',
  ROUND_ROBIN: 'ROUND_ROBIN',
  LOAD_BALANCING: 'LOAD_BALANCING',
};

export const ASSIGNMENT_MODE_LABELS = {
  MANUAL: 'Manuel',
  ROUND_ROBIN: 'Tour de rôle',
  LOAD_BALANCING: 'Équilibrage de charge',
  MANUAL_BULK: 'Assignation en masse',
  MANUAL_BULK_USER: 'Transfert de portefeuille',
};

export const ROLE_LABELS = {
  ROLE_ADMIN: 'Administrateur',
  ROLE_COMMERCIAL: 'Commercial',
};

export const AUDIT_ENTITY_LABELS = {
  LEAD: 'Lead',
  USER: 'Utilisateur',
  SETTINGS: 'Paramètres',
};

export const AUDIT_ACTION_LABELS = {
  CREATION_LEAD: 'Création de lead',
  CREATION_LEAD_FORCEE: 'Création de lead (doublon forcé)',
  MODIFICATION_LEAD: 'Modification de lead',
  MODIFICATION_LEAD_FORCEE: 'Modification de lead (doublon forcé)',
  SUPPRESSION_LEAD: 'Suppression de lead',
  ANONYMISATION_CNDP: 'Anonymisation CNDP',
  ASSIGNATION_AUTOMATIQUE: 'Assignation automatique',
  ASSIGNATION_MASSE: 'Assignation en masse',
  CHANGEMENT_MODE_ASSIGNATION: 'Changement du mode d’assignation',
  CREATION_UTILISATEUR: 'Création d’utilisateur',
  INSCRIPTION_UTILISATEUR: 'Demande d’inscription',
  REFUS_INSCRIPTION: 'Refus d’inscription',
  MODIFICATION_UTILISATEUR: 'Modification d’utilisateur',
  MODIFICATION_PROFIL: 'Modification du profil',
  CHANGEMENT_MOT_DE_PASSE: 'Changement de mot de passe',
  ACTIVATION_UTILISATEUR: 'Activation d’utilisateur',
  DESACTIVATION_UTILISATEUR: 'Désactivation d’utilisateur',
  REASSIGNATION_PORTEFEUILLE: 'Réassignation de portefeuille',
  MODIFICATION_PARAMETRES: 'Modification des paramètres',
  REOUVERTURE_LEAD: 'Réouverture de lead',
  CHANGEMENT_ETAPE: 'Changement d’étape',
  IMPORT_CSV: 'Import CSV',
};

export const AUDIT_FIELD_LABELS = {
  assigneeId: 'Commercial attribué',
  isActive: 'Compte actif',
  estimatedAmount: 'Montant estimé (MAD)',
  scoreAmountThreshold: 'Seuil montant score (MAD)',
  retentionMonths: 'Durée de conservation (mois)',
  assignmentMode: 'Mode d’assignation',
  company: 'Entreprise',
  stage: 'Étape',
  email: 'Email',
  phone: 'Téléphone',
  role: 'Rôle',
  firstName: 'Prénom',
  lastName: 'Nom',
  city: 'Ville',
  isAnonymized: 'Anonymisé',
  count: 'Nombre de leads',
  targetName: 'Nouveau responsable',
  mode: 'Mode',
  unassigned: 'Non assignés',
};

export const TEMPERATURE_LABELS = {
  CHAUD: 'Chaud',
  TIEDE: 'Tiède',
  FROID: 'Froid',
};
