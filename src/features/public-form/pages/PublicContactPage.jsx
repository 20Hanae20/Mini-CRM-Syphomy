import { lazy, useEffect, useId, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import { CheckCircle2, Moon, Send, ShieldCheck, Sun } from 'lucide-react';
import { useTheme } from '../../../app/providers/ThemeProvider.jsx';
import { SUPPORTED_LANGUAGES } from '../../../shared/i18n/index.js';
import { ThreeCanvasShell } from '../../../shared/three/ThreeCanvasShell.jsx';
import { Button, Input, Select } from '../../../shared/ui/index.js';
import { isValidEmail, isValidPhoneMA } from '../../../shared/utils/validators.js';
import { PublicFloatingFallback } from '../components/PublicFloatingFallback.jsx';
import { publicFormService } from '../services/publicFormService.js';

const PublicFloating3D = lazy(() => import('../components/PublicFloating3D.jsx'));

const CITY_VALUES = [
  'Casablanca',
  'Rabat',
  'Marrakech',
  'Tanger',
  'Agadir',
  'Fès',
  'Meknès',
  'Oujda',
  'Kénitra',
  'Autre',
];

const INITIAL_FORM = {
  firstName: '',
  lastName: '',
  company: '',
  email: '',
  phone: '',
  city: '',
  notes: '',
  consentCndp: false,
  website: '', // Champ piège invisible anti-robot
};

const VALIDATION_ORDER = ['firstName', 'lastName', 'email', 'phone', 'consentCndp'];

export function PublicContactPage() {
  const { isDark, toggleTheme } = useTheme();
  const { t, i18n } = useTranslation();
  const needId = useId();
  const needHintId = useId();
  const consentErrorId = useId();

  const currentLang = SUPPORTED_LANGUAGES.includes(i18n.resolvedLanguage)
    ? i18n.resolvedLanguage
    : SUPPORTED_LANGUAGES.includes(i18n.language)
      ? i18n.language
      : 'fr';
  const isRtl = currentLang === 'ar';

  const [form, setForm] = useState(INITIAL_FORM);
  const [fieldErrors, setFieldErrors] = useState({});
  const [serverErrorKey, setServerErrorKey] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [submittedResult, setSubmittedResult] = useState(null);

  const firstNameRef = useRef(null);
  const lastNameRef = useRef(null);
  const emailRef = useRef(null);
  const phoneRef = useRef(null);
  const consentRef = useRef(null);

  const fieldRefs = {
    firstName: firstNameRef,
    lastName: lastNameRef,
    email: emailRef,
    phone: phoneRef,
    consentCndp: consentRef,
  };

  useEffect(() => {
    const dir = isRtl ? 'rtl' : 'ltr';
    document.documentElement.setAttribute('dir', dir);
    document.documentElement.setAttribute('lang', currentLang);
  }, [currentLang, isRtl]);

  useEffect(() => {
    return () => {
      document.documentElement.setAttribute('dir', 'ltr');
      document.documentElement.setAttribute('lang', 'fr');
    };
  }, []);

  const handleLanguageChange = (code) => {
    if (code !== currentLang) {
      i18n.changeLanguage(code);
    }
  };

  const updateField = (key, value) => {
    setForm((prev) => ({ ...prev, [key]: value }));
    if (fieldErrors[key]) {
      setFieldErrors((prev) => {
        const next = { ...prev };
        delete next[key];
        return next;
      });
    }
  };

  const validate = () => {
    const errors = {};
    if (!form.firstName.trim()) {
      errors.firstName = 'contact.errors.firstNameRequired';
    }
    if (!form.lastName.trim()) {
      errors.lastName = 'contact.errors.lastNameRequired';
    }
    if (!form.email.trim()) {
      errors.email = 'contact.errors.emailRequired';
    } else if (!isValidEmail(form.email)) {
      errors.email = 'contact.errors.emailInvalid';
    }
    if (form.phone.trim() && !isValidPhoneMA(form.phone)) {
      errors.phone = 'contact.errors.phoneInvalid';
    }
    if (!form.consentCndp) {
      errors.consentCndp = 'contact.errors.consentRequired';
    }

    setFieldErrors(errors);

    const firstInvalidKey = VALIDATION_ORDER.find((key) => errors[key]);
    if (firstInvalidKey) {
      fieldRefs[firstInvalidKey]?.current?.focus();
      return false;
    }
    return true;
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (submitting) return;
    setServerErrorKey('');
    if (!validate()) return;

    setSubmitting(true);
    try {
      const res = await publicFormService.submitLead(form);
      setSubmittedResult(res);
    } catch (err) {
      if (err?.status === 429) {
        setServerErrorKey('contact.errors.rateLimited');
      } else if (err?.status === 422) {
        setServerErrorKey('contact.errors.validationFailed');
      } else {
        setServerErrorKey('contact.errors.submitFailed');
      }
    } finally {
      setSubmitting(false);
    }
  };

  const handleResetForNewRequest = () => {
    setSubmittedResult(null);
    setServerErrorKey('');
    setFieldErrors({});
    setForm(INITIAL_FORM);
  };

  return (
    <div
      dir={isRtl ? 'rtl' : 'ltr'}
      lang={currentLang}
      className="min-h-screen bg-[var(--bg-canvas)] text-[var(--text-primary)] flex flex-col"
    >
      <header className="h-16 px-3 sm:px-8 border-b border-[var(--border-subtle)] bg-[var(--bg-surface)] flex items-center justify-between gap-2 sm:gap-4">
        <div className="flex items-center gap-2 sm:gap-2.5 shrink-0">
          <div className="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-display font-bold text-sm">
            A
          </div>
          <span className="font-display font-semibold text-sm sm:text-base tracking-tight whitespace-nowrap">
            {t('contact.brand')}
          </span>
        </div>

        <div className="flex items-center gap-2 sm:gap-3.5 shrink-0">
          <div
            role="group"
            aria-label={t('contact.header.languageSwitcher')}
            className="inline-flex items-center p-0.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface-muted)]"
          >
            {SUPPORTED_LANGUAGES.map((code) => {
              const active = currentLang === code;
              return (
                <button
                  key={code}
                  type="button"
                  onClick={() => handleLanguageChange(code)}
                  aria-pressed={active}
                  className={`px-2 sm:px-2.5 py-1 rounded-lg text-[11px] font-semibold transition-colors cursor-pointer whitespace-nowrap shrink-0 ${
                    active
                      ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-xs'
                      : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                  }`}
                >
                  {t(`contact.languages.${code}`)}
                </button>
              );
            })}
          </div>

          <Link
            to="/login"
            className="text-xs font-medium text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:underline transition-colors whitespace-nowrap shrink-0"
          >
            {t('contact.header.teamLogin')}
          </Link>

          <button
            type="button"
            onClick={toggleTheme}
            aria-label={
              isDark
                ? t('contact.header.enableLightTheme')
                : t('contact.header.enableDarkTheme')
            }
            className="w-9 h-9 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)] flex items-center justify-center cursor-pointer transition-colors shrink-0"
          >
            {isDark ? <Sun className="w-4 h-4" /> : <Moon className="w-4 h-4" />}
          </button>
        </div>
      </header>

      <main className="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-8 py-8 lg:py-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {/* Panneau illustration : après le formulaire sur mobile, colonne de début sur bureau (miroir en RTL) */}
        <section className="order-2 lg:order-1 lg:col-span-5 space-y-5 text-start">
          <div className="overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-[#091026] text-white shadow-xl">
            <div className="h-52 sm:h-60 relative">
              <ThreeCanvasShell fallback={<PublicFloatingFallback />} className="w-full h-full">
                <PublicFloating3D />
              </ThreeCanvasShell>
            </div>
            <div className="p-6 space-y-3 border-t border-white/10">
              <p className="text-xs font-medium text-teal-300">{t('contact.aside.kicker')}</p>
              <h2 className="text-xl font-display font-semibold leading-tight text-balance">
                {t('contact.aside.title')}
              </h2>
              <p className="text-sm text-slate-300 leading-relaxed">
                {t('contact.aside.description')}
              </p>
              <div className="pt-2 flex items-center gap-2 text-xs text-slate-400">
                <ShieldCheck className="w-4 h-4 text-teal-400 shrink-0" aria-hidden="true" />
                <span>{t('contact.aside.privacy')}</span>
              </div>
            </div>
          </div>
        </section>

        {/* Formulaire : affiché en premier sur mobile */}
        <section className="order-1 lg:order-2 lg:col-span-7 surface-elevated p-6 sm:p-8 text-start">
          {submittedResult ? (
            <div className="py-10 text-center space-y-4">
              <div className="w-14 h-14 mx-auto rounded-2xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <CheckCircle2 className="w-7 h-7" aria-hidden="true" />
              </div>
              <h1 className="text-2xl font-display font-semibold text-[var(--text-primary)]">
                {t('contact.confirmation.title')}
              </h1>
              <p className="text-sm text-[var(--text-secondary)] max-w-md mx-auto leading-relaxed">
                {t('contact.confirmation.message')}
              </p>
              {submittedResult.reference ? (
                <p className="text-xs font-mono tabular-nums text-[var(--text-muted)]">
                  <span>{t('contact.confirmation.referenceLabel')} </span>
                  <span dir="ltr" className="inline-block">
                    {submittedResult.reference}
                  </span>
                </p>
              ) : null}
              <div className="pt-3 flex items-center justify-center">
                <Button variant="secondary" onClick={handleResetForNewRequest}>
                  {t('contact.confirmation.sendAnother')}
                </Button>
              </div>
            </div>
          ) : (
            <form onSubmit={handleSubmit} noValidate className="space-y-5">
              <div>
                <h1 className="text-2xl font-display font-semibold tracking-tight text-[var(--text-primary)] text-balance">
                  {t('contact.form.title')}
                </h1>
                <p className="mt-1.5 text-sm text-[var(--text-secondary)]">
                  {t('contact.form.requiredHint')}
                </p>
              </div>

              {serverErrorKey ? (
                <div
                  role="alert"
                  className="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/25 text-xs text-rose-600 dark:text-rose-400"
                >
                  {t(serverErrorKey)}
                </div>
              ) : null}

              {/* Champ piège invisible pour bloquer les soumissions automatisées */}
              <div className="sr-only" aria-hidden="true">
                <label htmlFor="contact-website-trap">{t('contact.form.honeypotLabel')}</label>
                <input
                  id="contact-website-trap"
                  type="text"
                  name="website"
                  tabIndex={-1}
                  autoComplete="off"
                  value={form.website}
                  onChange={(e) => setForm((p) => ({ ...p, website: e.target.value }))}
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  ref={firstNameRef}
                  label={t('contact.fields.firstName.label')}
                  name="firstName"
                  autoComplete="given-name"
                  value={form.firstName}
                  onChange={(e) => updateField('firstName', e.target.value)}
                  error={fieldErrors.firstName ? t(fieldErrors.firstName) : undefined}
                  placeholder={t('contact.fields.firstName.placeholder')}
                  required
                />
                <Input
                  ref={lastNameRef}
                  label={t('contact.fields.lastName.label')}
                  name="lastName"
                  autoComplete="family-name"
                  value={form.lastName}
                  onChange={(e) => updateField('lastName', e.target.value)}
                  error={fieldErrors.lastName ? t(fieldErrors.lastName) : undefined}
                  placeholder={t('contact.fields.lastName.placeholder')}
                  required
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  ref={emailRef}
                  dir="ltr"
                  label={t('contact.fields.email.label')}
                  type="email"
                  name="email"
                  autoComplete="email"
                  value={form.email}
                  onChange={(e) => updateField('email', e.target.value)}
                  error={fieldErrors.email ? t(fieldErrors.email) : undefined}
                  placeholder={t('contact.fields.email.placeholder')}
                  className="text-left"
                  required
                />
                <Input
                  ref={phoneRef}
                  dir="ltr"
                  label={t('contact.fields.phone.label')}
                  type="tel"
                  name="phone"
                  autoComplete="tel"
                  value={form.phone}
                  onChange={(e) => updateField('phone', e.target.value)}
                  error={fieldErrors.phone ? t(fieldErrors.phone) : undefined}
                  placeholder={t('contact.fields.phone.placeholder')}
                  className="text-left"
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  label={t('contact.fields.company.label')}
                  name="company"
                  autoComplete="organization"
                  value={form.company}
                  onChange={(e) => updateField('company', e.target.value)}
                  placeholder={t('contact.fields.company.placeholder')}
                />
                <Select
                  label={t('contact.fields.city.label')}
                  name="city"
                  placeholder={t('contact.fields.city.placeholder')}
                  value={form.city}
                  onChange={(e) => updateField('city', e.target.value)}
                >
                  {CITY_VALUES.map((cityCode) => (
                    <option key={cityCode} value={cityCode}>
                      {t(`contact.cities.${cityCode}`)}
                    </option>
                  ))}
                </Select>
              </div>

              <div className="flex flex-col gap-1.5">
                <label
                  htmlFor={needId}
                  className="text-sm font-medium text-[var(--text-primary)] select-none"
                >
                  {t('contact.fields.need.label')}
                </label>
                <textarea
                  id={needId}
                  name="notes"
                  rows={3}
                  aria-describedby={needHintId}
                  value={form.notes}
                  onChange={(e) => updateField('notes', e.target.value)}
                  placeholder={t('contact.fields.need.placeholder')}
                  className="w-full rounded-xl border border-[var(--border-subtle)] hover:border-[var(--border-strong)] bg-[var(--bg-surface)] px-3.5 py-2.5 text-sm text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-indigo-500 transition-colors duration-150"
                />
                <p id={needHintId} className="text-xs text-[var(--text-muted)]">
                  {t('contact.fields.need.hint')}
                </p>
              </div>

              <div>
                <label className="flex items-start gap-2.5 text-xs text-[var(--text-secondary)] cursor-pointer">
                  <input
                    ref={consentRef}
                    type="checkbox"
                    name="consentCndp"
                    checked={form.consentCndp}
                    aria-invalid={fieldErrors.consentCndp ? 'true' : undefined}
                    aria-describedby={fieldErrors.consentCndp ? consentErrorId : undefined}
                    onChange={(e) => updateField('consentCndp', e.target.checked)}
                    className="mt-0.5 rounded border-[var(--border-strong)] text-indigo-600 focus:ring-indigo-500 shrink-0"
                  />
                  <span>
                    {t('contact.fields.consent.prefix')}
                    <strong className="text-[var(--text-primary)]">
                      {t('contact.fields.consent.law')}
                    </strong>
                    {t('contact.fields.consent.suffix')}
                  </span>
                </label>
                {fieldErrors.consentCndp ? (
                  <p
                    id={consentErrorId}
                    role="alert"
                    className="mt-1.5 text-xs text-rose-600 dark:text-rose-400"
                  >
                    {t(fieldErrors.consentCndp)}
                  </p>
                ) : null}
              </div>

              <div className="pt-2 flex items-center justify-end">
                <Button type="submit" loading={submitting} disabled={submitting} size="lg">
                  <Send className="w-4 h-4" aria-hidden="true" />
                  <span>
                    {submitting ? t('contact.actions.submitting') : t('contact.actions.submit')}
                  </span>
                </Button>
              </div>
            </form>
          )}
        </section>
      </main>
    </div>
  );
}
