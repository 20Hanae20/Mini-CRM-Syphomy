import { lazy, useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowLeft, CheckCircle2, Moon, ShieldCheck, Sun } from 'lucide-react';
import { useTheme } from '../../../app/providers/ThemeProvider.jsx';
import { ThreeCanvasShell } from '../../../shared/three/ThreeCanvasShell.jsx';
import { Button, Input, Select } from '../../../shared/ui/index.js';
import { isValidEmail, isValidPhoneMA } from '../../../shared/utils/validators.js';
import { PublicFloatingFallback } from '../components/PublicFloatingFallback.jsx';
import { publicFormService } from '../services/publicFormService.js';

const PublicFloating3D = lazy(() => import('../components/PublicFloating3D.jsx'));

const CITIES = ['Casablanca', 'Rabat', 'Marrakech', 'Tanger', 'Agadir', 'Fès', 'Oujda', 'Kénitra', 'Autre'];

export function PublicContactPage() {
  const { isDark, toggleTheme } = useTheme();

  const [form, setForm] = useState({
    firstName: '',
    lastName: '',
    company: '',
    email: '',
    phone: '',
    city: 'Casablanca',
    notes: '',
    consentCndp: false,
    website: '', // Honeypot invisible anti-bot
  });
  const [fieldErrors, setFieldErrors] = useState({});
  const [serverError, setServerError] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [submittedResult, setSubmittedResult] = useState(null);

  const validate = () => {
    const errors = {};
    if (!form.firstName.trim()) errors.firstName = 'Le prénom est obligatoire.';
    if (!form.lastName.trim()) errors.lastName = 'Le nom est obligatoire.';
    if (!isValidEmail(form.email)) errors.email = 'Adresse email valide requise.';
    if (form.phone.trim() && !isValidPhoneMA(form.phone)) {
      errors.phone = 'Format marocain attendu (+212 6/7/5 XX XX XX XX).';
    }
    if (!form.consentCndp) {
      errors.consentCndp = 'Le consentement CNDP (loi 09-08) est obligatoire.';
    }
    setFieldErrors(errors);
    return Object.keys(errors).length === 0;
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setServerError('');
    if (!validate()) return;

    setSubmitting(true);
    try {
      const res = await publicFormService.submitLead(form);
      setSubmittedResult(res);
    } catch (err) {
      setServerError(err.message || 'Impossible d’envoyer votre demande.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen bg-[var(--bg-canvas)] text-[var(--text-primary)] flex flex-col">
      <header className="h-16 px-4 sm:px-8 border-b border-[var(--border-subtle)] bg-[var(--bg-surface)] flex items-center justify-between gap-3">
        <div className="flex items-center gap-2.5">
          <div className="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-display font-bold text-sm">
            A
          </div>
          <span className="font-display font-semibold text-base tracking-tight">AtlasCRM</span>
        </div>
        <div className="flex items-center gap-2.5">
          <Link to="/login">
            <Button variant="secondary" size="sm">
              <ArrowLeft className="w-3.5 h-3.5" aria-hidden="true" />
              Espace client
            </Button>
          </Link>
          <button
            type="button"
            onClick={toggleTheme}
            aria-label={isDark ? 'Activer le thème clair' : 'Activer le thème sombre'}
            className="w-9 h-9 rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] flex items-center justify-center cursor-pointer"
          >
            {isDark ? <Sun className="w-4 h-4" /> : <Moon className="w-4 h-4" />}
          </button>
        </div>
      </header>

      <main className="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-8 py-8 lg:py-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {/* Panneau latéral éditorial + 3D légère */}
        <section className="lg:col-span-5 space-y-5">
          <div className="overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-[#091026] text-white shadow-xl">
            <div className="h-52 sm:h-60 relative">
              <ThreeCanvasShell fallback={<PublicFloatingFallback />} className="w-full h-full">
                <PublicFloating3D />
              </ThreeCanvasShell>
            </div>
            <div className="p-6 space-y-3 border-t border-white/10">
              <p className="text-xs font-medium text-teal-300">
                Demande d’accompagnement B2B · Maroc
              </p>
              <h1 className="text-2xl font-display font-semibold leading-tight">
                Parlez-nous de votre projet commercial
              </h1>
              <p className="text-sm text-slate-300 leading-relaxed">
                Un conseiller basé à Casablanca ou Rabat prend en charge votre demande et vous
                recontacte aux horaires d’ouverture (GMT+1).
              </p>
              <div className="pt-2 flex items-center gap-2 text-xs text-slate-400">
                <ShieldCheck className="w-4 h-4 text-teal-400 shrink-0" aria-hidden="true" />
                <span>Données protégées conformément à la loi 09-08 (CNDP).</span>
              </div>
            </div>
          </div>
        </section>

        {/* Formulaire Web-to-Lead */}
        <section className="lg:col-span-7 surface-elevated p-6 sm:p-8">
          {submittedResult ? (
            <div className="py-10 text-center space-y-4">
              <div className="w-14 h-14 mx-auto rounded-2xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <CheckCircle2 className="w-7 h-7" aria-hidden="true" />
              </div>
              <h2 className="text-xl font-display font-semibold text-[var(--text-primary)]">
                Demande transmise avec succès
              </h2>
              <p className="text-sm text-[var(--text-secondary)] max-w-md mx-auto leading-relaxed">
                {submittedResult.message}
              </p>
              <p className="text-xs font-mono text-[var(--text-muted)]">
                Référence : {submittedResult.reference}
              </p>
              <div className="pt-2 flex items-center justify-center gap-3">
                <Button
                  variant="secondary"
                  onClick={() => {
                    setSubmittedResult(null);
                    setForm({
                      firstName: '',
                      lastName: '',
                      company: '',
                      email: '',
                      phone: '',
                      city: 'Casablanca',
                      notes: '',
                      consentCndp: false,
                      website: '',
                    });
                  }}
                >
                  Envoyer une autre demande
                </Button>
                <Link to="/login">
                  <Button>Retour à la connexion</Button>
                </Link>
              </div>
            </div>
          ) : (
            <form onSubmit={handleSubmit} noValidate className="space-y-5">
              <div>
                <h2 className="text-xl font-display font-semibold text-[var(--text-primary)]">
                  Formulaire de contact commercial
                </h2>
                <p className="mt-1 text-xs text-[var(--text-secondary)]">
                  Les champs marqués * sont obligatoires.
                </p>
              </div>

              {serverError ? (
                <div
                  role="alert"
                  className="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/25 text-xs text-rose-600 dark:text-rose-400"
                >
                  {serverError}
                </div>
              ) : null}

              {/* Champ honeypot invisible pour bloquer les soumissions automatisées */}
              <div className="sr-only" aria-hidden="true">
                <label htmlFor="contact-website-trap">Site web (laisser vide)</label>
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
                  label="Prénom *"
                  name="firstName"
                  value={form.firstName}
                  onChange={(e) => setForm((p) => ({ ...p, firstName: e.target.value }))}
                  error={fieldErrors.firstName}
                  placeholder="Ex. Yasmine"
                />
                <Input
                  label="Nom *"
                  name="lastName"
                  value={form.lastName}
                  onChange={(e) => setForm((p) => ({ ...p, lastName: e.target.value }))}
                  error={fieldErrors.lastName}
                  placeholder="Ex. Benali"
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  label="Adresse email professionnelle *"
                  type="email"
                  name="email"
                  value={form.email}
                  onChange={(e) => setForm((p) => ({ ...p, email: e.target.value }))}
                  error={fieldErrors.email}
                  placeholder="contact@entreprise.ma"
                />
                <Input
                  label="Téléphone (+212)"
                  name="phone"
                  value={form.phone}
                  onChange={(e) => setForm((p) => ({ ...p, phone: e.target.value }))}
                  error={fieldErrors.phone}
                  placeholder="+212 6 61 23 45 67"
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <Input
                  label="Entreprise / Organisation"
                  name="company"
                  value={form.company}
                  onChange={(e) => setForm((p) => ({ ...p, company: e.target.value }))}
                  placeholder="Ex. Atlas Retail SARL"
                />
                <Select
                  label="Ville"
                  name="city"
                  value={form.city}
                  onChange={(e) => setForm((p) => ({ ...p, city: e.target.value }))}
                >
                  {CITIES.map((c) => (
                    <option key={c} value={c}>
                      {c}
                    </option>
                  ))}
                </Select>
              </div>

              <div>
                <label className="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">
                  Votre besoin
                </label>
                <textarea
                  rows={3}
                  value={form.notes}
                  onChange={(e) => setForm((p) => ({ ...p, notes: e.target.value }))}
                  placeholder="Nombre de commerciaux, volume mensuel de leads ou objectif..."
                  className="w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-surface)] px-3.5 py-2.5 text-sm text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-indigo-500"
                />
              </div>

              <div>
                <label className="flex items-start gap-2.5 text-xs text-[var(--text-secondary)] cursor-pointer">
                  <input
                    type="checkbox"
                    checked={form.consentCndp}
                    onChange={(e) => setForm((p) => ({ ...p, consentCndp: e.target.checked }))}
                    className="mt-0.5 rounded border-[var(--border-strong)] text-indigo-600 focus:ring-indigo-500"
                  />
                  <span>
                    J’accepte que mes informations soient traitées par AtlasCRM uniquement pour
                    répondre à ma demande commerciale, conformément à la{' '}
                    <strong className="text-[var(--text-primary)]">loi 09-08 (CNDP)</strong>. *
                  </span>
                </label>
                {fieldErrors.consentCndp ? (
                  <p className="mt-1 text-xs text-rose-600 dark:text-rose-400">
                    {fieldErrors.consentCndp}
                  </p>
                ) : null}
              </div>

              <div className="pt-2 flex items-center justify-end">
                <Button type="submit" loading={submitting} size="lg">
                  Envoyer ma demande
                </Button>
              </div>
            </form>
          )}
        </section>
      </main>
    </div>
  );
}
