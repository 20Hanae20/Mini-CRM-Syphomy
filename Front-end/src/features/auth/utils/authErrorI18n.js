import { validatePassword } from '../../../shared/utils/validators.js';

export function getTranslatedPasswordError(password, t) {
  const pwdCheck = validatePassword(password);
  if (pwdCheck.valid) return '';
  if (!password || typeof password !== 'string') {
    return t('common.validation.passwordRequired');
  }
  if (password.length < 8) {
    return t('common.validation.passwordMinLength');
  }
  if (!/[A-Z]/.test(password)) {
    return t('common.validation.passwordUppercase');
  }
  if (!/\d/.test(password)) {
    return t('common.validation.passwordDigit');
  }
  return pwdCheck.message;
}

export function getTranslatedLoginError(err, t) {
  if (!err) return '';
  if (err.status === 403) {
    return t('auth.login.errors.inactiveMessage');
  }
  if (err.status === 429) {
    if (typeof err.message === 'string' && err.message.includes('5/5')) {
      return t('auth.login.errors.rateLockedMessage');
    }
    if (err.details?.retryAfter) {
      return t('auth.login.errors.rateRetryMessage', { seconds: err.details.retryAfter });
    }
    return t('common.errors.rateLimited');
  }
  if (err.status === 401) {
    if (err.details?.attemptsUsed && err.details?.maxAttempts) {
      return t('auth.login.errors.invalidCredentialsMessage', {
        used: err.details.attemptsUsed,
        max: err.details.maxAttempts,
      });
    }
    return t('auth.login.errors.genericFailed');
  }
  return err.message || t('common.errors.unexpected');
}

export function getTranslatedResetError(err, t) {
  if (!err) return '';
  if (err.status === 429) {
    return t('auth.resetPassword.rateLimitedMessage');
  }
  const reason = err.details?.reason;
  if (reason && ['INVALID_TOKEN', 'ALREADY_USED', 'EXPIRED'].includes(reason)) {
    return t(`auth.resetPassword.reasons.${reason}`);
  }
  return err.message || t('common.errors.unexpected');
}
