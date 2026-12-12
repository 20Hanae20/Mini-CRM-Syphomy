export class ApiError extends Error {
  constructor({ status = 500, code = 'API_ERROR', message = 'Une erreur est survenue.', details = null }) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.code = code;
    this.details = details;
  }
}

export function normalizeApiError(err) {
  if (err instanceof ApiError) return err;
  const status = err?.response?.status ?? err?.status ?? 500;
  const data = err?.response?.data ?? err?.details ?? null;
  const message =
    data?.message ||
    err?.message ||
    (status === 401
      ? 'Session expirée ou identifiants invalides.'
      : status === 403
        ? 'Accès refusé pour votre rôle.'
        : status === 409
          ? 'Conflit de version ou doublon détecté.'
          : status === 422
            ? 'Données ou transition non valides.'
            : status === 429
              ? 'Trop de tentatives. Veuillez patienter avant de réessayer.'
              : 'Erreur de communication avec le serveur.');

  return new ApiError({
    status,
    code: data?.code || `HTTP_${status}`,
    message,
    details: data,
  });
}
