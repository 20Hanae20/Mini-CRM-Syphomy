import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ThemeProvider } from '../../app/providers/ThemeProvider.jsx';
import i18n, { LANGUAGE_STORAGE_KEY, resolveInitialLanguage } from '../../shared/i18n/index.js';
import { getMockDb, resetMockDb, saveMockDb } from '../../shared/mocks/crmStore.js';
import { ASSIGNMENT_MODES, STAGE_IDS } from '../../shared/theme/tokens.js';
import { mockListLeads } from '../leads/mocks/leadsMock.js';
import { notificationsService } from '../notifications/index.js';
import { resetPublicFormRateLimit } from './mocks/publicFormMock.js';
import { PublicContactPage } from './pages/PublicContactPage.jsx';
import { publicFormService } from './services/publicFormService.js';

vi.mock('../../shared/three/ThreeCanvasShell.jsx', () => ({
  ThreeCanvasShell: ({ fallback }) => fallback || null,
}));

function renderContactPage() {
  return render(
    <ThemeProvider>
      <MemoryRouter initialEntries={['/contact']}>
        <PublicContactPage />
      </MemoryRouter>
    </ThemeProvider>,
  );
}

describe('Page publique /contact multilingue (FR / AR / EN) et parcours complet', () => {
  beforeEach(async () => {
    localStorage.clear();
    resetMockDb();
    resetPublicFormRateLimit();
    vi.restoreAllMocks();
    await i18n.changeLanguage('fr');
  });

  it('FR par défaut : affiche les textes simples sans jargon CRM, le lien Connexion équipe, la liste Ville et l’ordre mobile', () => {
    renderContactPage();

    expect(document.documentElement.getAttribute('lang')).toBe('fr');
    expect(document.documentElement.getAttribute('dir')).toBe('ltr');
    expect(screen.getByRole('button', { name: 'FR' })).toHaveAttribute('aria-pressed', 'true');

    expect(screen.getByRole('heading', { level: 1, name: 'Parlez-nous de votre besoin' })).toBeInTheDocument();
    expect(screen.getByText('Décrivez en quelques mots ce que vous recherchez')).toBeInTheDocument();

    const teamLink = screen.getByRole('link', { name: 'Connexion équipe' });
    expect(teamLink).toHaveAttribute('href', '/login');
    expect(screen.queryByText(/Espace client/i)).not.toBeInTheDocument();
    expect(screen.queryByText(/GMT\+1/i)).not.toBeInTheDocument();
    expect(screen.queryByText(/Web-to-Lead/i)).not.toBeInTheDocument();

    const citySelect = screen.getByLabelText(/Ville/i);
    expect(citySelect).toHaveValue('');
    expect(screen.getByRole('option', { name: 'Choisir une ville' })).toBeInTheDocument();
    expect(screen.getByRole('option', { name: 'Autre' })).toBeInTheDocument();

    const formSection = screen.getByRole('button', { name: /Envoyer ma demande/i }).closest('section');
    expect(formSection.className).toContain('order-1');
    expect(formSection.className).toContain('lg:order-2');
  });

  it('AR : passe en dir="rtl", lang="ar", mémorise le choix, garde email/téléphone LTR et conserve les valeurs API', async () => {
    const submitSpy = vi.spyOn(publicFormService, 'submitLead');
    renderContactPage();

    fireEvent.click(screen.getByRole('button', { name: 'AR' }));

    await waitFor(() => {
      expect(document.documentElement.getAttribute('dir')).toBe('rtl');
      expect(document.documentElement.getAttribute('lang')).toBe('ar');
    });
    expect(JSON.parse(localStorage.getItem(LANGUAGE_STORAGE_KEY))).toBe('ar');
    expect(resolveInitialLanguage()).toBe('ar');

    expect(screen.getByRole('heading', { level: 1, name: 'حدثنا عن احتياجك' })).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'دخول الفريق' })).toHaveAttribute('href', '/login');
    expect(screen.getByText('صف في بضع كلمات ما تبحث عنه')).toBeInTheDocument();
    expect(screen.getByText('حماية المعطيات الشخصية')).toBeInTheDocument();

    const emailInput = screen.getByLabelText(/البريد الإلكتروني \*/i);
    const phoneInput = screen.getByLabelText(/رقم الهاتف/i);
    expect(emailInput).toHaveAttribute('dir', 'ltr');
    expect(phoneInput).toHaveAttribute('dir', 'ltr');

    // Erreurs de validation en arabe
    fireEvent.click(screen.getByRole('button', { name: 'إرسال الطلب' }));
    expect(screen.getByText('يرجى إدخال الاسم الشخصي.')).toBeInTheDocument();
    expect(screen.getByText('موافقتك ضرورية لإرسال هذا الطلب.')).toBeInTheDocument();

    // Remplit le formulaire en arabe et sélectionne الرباط (value API = 'Rabat')
    fireEvent.change(screen.getByLabelText(/الاسم الشخصي \*/i), { target: { value: 'سلمى' } });
    fireEvent.change(screen.getByLabelText(/الاسم العائلي \*/i), { target: { value: 'الإدريسي' } });
    fireEvent.change(emailInput, { target: { value: 'salma.ar@entreprise.ma' } });
    fireEvent.change(phoneInput, { target: { value: '06 61 55 44 33' } });
    fireEvent.change(screen.getByLabelText(/المدينة/i), { target: { value: 'Rabat' } });
    fireEvent.change(screen.getByLabelText(/احتياجك/i), { target: { value: 'نحتاج إلى متابعة الطلبات' } });
    fireEvent.click(screen.getByRole('checkbox'));
    fireEvent.click(screen.getByRole('button', { name: 'إرسال الطلب' }));

    await waitFor(() =>
      expect(
        screen.getByRole('heading', { name: 'شكراً لك، تم إرسال طلبك بنجاح' }),
      ).toBeInTheDocument(),
    );
    expect(screen.getByRole('button', { name: 'إرسال طلب آخر' })).toBeInTheDocument();
    expect(submitSpy).toHaveBeenCalledWith(
      expect.objectContaining({
        city: 'Rabat',
      }),
    );

    const db = getMockDb();
    const createdLead = db.leads.find((l) => l.email === 'salma.ar@entreprise.ma');
    expect(createdLead.city).toBe('Rabat');
    expect(createdLead.source).toBe('Site web');
    expect(createdLead.phone).toBe('+212661554433');
  });

  it('EN : passe en lang="en", dir="ltr", traduit les erreurs et la confirmation, et conserve les valeurs API', async () => {
    renderContactPage();

    fireEvent.click(screen.getByRole('button', { name: 'EN' }));

    await waitFor(() => {
      expect(document.documentElement.getAttribute('dir')).toBe('ltr');
      expect(document.documentElement.getAttribute('lang')).toBe('en');
    });
    expect(JSON.parse(localStorage.getItem(LANGUAGE_STORAGE_KEY))).toBe('en');

    expect(screen.getByRole('heading', { level: 1, name: 'Tell us about your need' })).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Team login' })).toHaveAttribute('href', '/login');
    expect(screen.getByText('Describe in a few words what you are looking for')).toBeInTheDocument();
    expect(screen.getByText('personal data protection')).toBeInTheDocument();

    // Erreurs de validation en anglais
    fireEvent.click(screen.getByRole('button', { name: 'Send my request' }));
    expect(screen.getByText('Please enter your first name.')).toBeInTheDocument();
    expect(screen.getByText('Your consent is required to send this request.')).toBeInTheDocument();

    // Remplit le formulaire en anglais et sélectionne Tangier (value API = 'Tanger')
    fireEvent.change(screen.getByLabelText(/First name \*/i), { target: { value: 'Adam' } });
    fireEvent.change(screen.getByLabelText(/Last name \*/i), { target: { value: 'Fassi' } });
    fireEvent.change(screen.getByLabelText(/Email address \*/i), {
      target: { value: 'adam.en@company.ma' },
    });
    fireEvent.change(screen.getByLabelText(/City/i), { target: { value: 'Tanger' } });
    fireEvent.click(screen.getByRole('checkbox'));
    fireEvent.click(screen.getByRole('button', { name: 'Send my request' }));

    await waitFor(() =>
      expect(
        screen.getByRole('heading', { name: 'Thank you, your request has been sent' }),
      ).toBeInTheDocument(),
    );
    expect(screen.getByRole('button', { name: 'Send another request' })).toBeInTheDocument();

    const db = getMockDb();
    const createdLead = db.leads.find((l) => l.email === 'adam.en@company.ma');
    expect(createdLead.city).toBe('Tanger');
    expect(createdLead.source).toBe('Site web');
  });

  it('affiche les erreurs sous chaque champ obligatoire et place le focus sur le premier champ invalide', () => {
    renderContactPage();

    fireEvent.click(screen.getByRole('button', { name: /Envoyer ma demande/i }));

    expect(screen.getByText('Veuillez saisir votre prénom.')).toBeInTheDocument();
    expect(screen.getByText('Veuillez saisir votre nom.')).toBeInTheDocument();
    expect(screen.getByText('Veuillez saisir votre adresse email.')).toBeInTheDocument();
    expect(screen.getByText('Votre accord est nécessaire pour envoyer cette demande.')).toBeInTheDocument();
    expect(document.activeElement).toBe(screen.getByLabelText(/Prénom \*/i));

    fireEvent.change(screen.getByLabelText(/Prénom \*/i), { target: { value: 'Nawal' } });
    fireEvent.change(screen.getByLabelText(/^Nom \*/i), { target: { value: 'Kabbaj' } });
    fireEvent.change(screen.getByLabelText(/Adresse email \*/i), { target: { value: 'invalide' } });
    fireEvent.click(screen.getByRole('button', { name: /Envoyer ma demande/i }));

    expect(screen.getByText('Veuillez saisir une adresse email valide.')).toBeInTheDocument();
    expect(document.activeElement).toBe(screen.getByLabelText(/Adresse email \*/i));
  });

  it('désactive le bouton pendant l’envoi et conserve toute la saisie en cas d’échec', async () => {
    let rejectPromise;
    vi.spyOn(publicFormService, 'submitLead').mockImplementationOnce(
      () =>
        new Promise((_, reject) => {
          rejectPromise = reject;
        }),
    );

    renderContactPage();

    fireEvent.change(screen.getByLabelText(/Prénom \*/i), { target: { value: 'Karim' } });
    fireEvent.change(screen.getByLabelText(/^Nom \*/i), { target: { value: 'Bensaid' } });
    fireEvent.change(screen.getByLabelText(/Adresse email \*/i), {
      target: { value: 'karim@atlas.ma' },
    });
    fireEvent.change(screen.getByLabelText(/Votre besoin/i), {
      target: { value: 'Besoin d’un devis pour 15 personnes' },
    });
    fireEvent.click(screen.getByRole('checkbox'));

    const submitBtn = screen.getByRole('button', { name: /Envoyer ma demande/i });
    fireEvent.click(submitBtn);

    expect(submitBtn).toBeDisabled();

    rejectPromise(new Error('Network Error'));

    const alert = await screen.findByRole('alert');
    expect(alert).toHaveTextContent('Impossible d’envoyer votre demande pour le moment.');
    expect(screen.getByLabelText(/Prénom \*/i)).toHaveValue('Karim');
    expect(screen.getByLabelText(/Adresse email \*/i)).toHaveValue('karim@atlas.ma');
    expect(screen.getByLabelText(/Votre besoin/i)).toHaveValue('Besoin d’un devis pour 15 personnes');
    expect(screen.getByRole('button', { name: /Envoyer ma demande/i })).not.toBeDisabled();
  });

  it('parcours complet : envoi public, lead visible chez le commercial assigné, notification reçue et note ajoutée si contact connu', async () => {
    renderContactPage();

    fireEvent.change(screen.getByLabelText(/Prénom \*/i), { target: { value: 'Leila' } });
    fireEvent.change(screen.getByLabelText(/^Nom \*/i), { target: { value: 'Bennani' } });
    fireEvent.change(screen.getByLabelText(/Adresse email \*/i), {
      target: { value: 'leila.bennani@societe.ma' },
    });
    fireEvent.change(screen.getByLabelText(/Téléphone/i), {
      target: { value: '06 61 23 45 67' },
    });
    fireEvent.change(screen.getByLabelText(/Ville/i), { target: { value: 'Rabat' } });
    fireEvent.change(screen.getByLabelText(/Votre besoin/i), {
      target: { value: 'Accompagnement pour notre équipe de Casablanca et Rabat' },
    });
    fireEvent.click(screen.getByRole('checkbox'));
    fireEvent.click(screen.getByRole('button', { name: /Envoyer ma demande/i }));

    await waitFor(() =>
      expect(
        screen.getByRole('heading', { name: 'Merci, votre demande a bien été envoyée' }),
      ).toBeInTheDocument(),
    );

    const db = getMockDb();
    const createdLead = db.leads.find((l) => l.email === 'leila.bennani@societe.ma');
    expect(createdLead).toBeTruthy();
    expect(createdLead.stageId).toBe(STAGE_IDS.NOUVEAU);
    expect(createdLead.source).toBe('Site web');
    expect(createdLead.phone).toBe('+212661234567');
    expect(createdLead.notes).toBe('Accompagnement pour notre équipe de Casablanca et Rabat');
    expect(createdLead.consentAt).toBeTruthy();
    expect(createdLead.estimatedAmount).toBeNull();
    expect(createdLead.assigneeId).toBeTruthy();

    const assignedCommercial = db.users.find((u) => u.id === createdLead.assigneeId);
    const commercialLeads = await mockListLeads({ search: 'leila.bennani@societe.ma' }, assignedCommercial);
    expect(commercialLeads.items.some((l) => l.id === createdLead.id)).toBe(true);

    const notifications = await notificationsService.list(assignedCommercial.id);
    const notif = notifications.find((n) => n.leadId === createdLead.id);
    expect(notif).toBeTruthy();
    expect(notif.read).toBe(false);

    fireEvent.click(screen.getByRole('button', { name: 'Envoyer une autre demande' }));
    expect(screen.getByLabelText(/Ville/i)).toHaveValue('');

    fireEvent.change(screen.getByLabelText(/Prénom \*/i), { target: { value: 'Leila' } });
    fireEvent.change(screen.getByLabelText(/^Nom \*/i), { target: { value: 'Bennani' } });
    fireEvent.change(screen.getByLabelText(/Adresse email \*/i), {
      target: { value: 'leila.bennani@societe.ma' },
    });
    fireEvent.change(screen.getByLabelText(/Votre besoin/i), {
      target: { value: 'Précision complémentaire sur les délais' },
    });
    fireEvent.click(screen.getByRole('checkbox'));
    fireEvent.click(screen.getByRole('button', { name: /Envoyer ma demande/i }));

    await waitFor(() =>
      expect(
        screen.getByRole('heading', { name: 'Merci, votre demande a bien été envoyée' }),
      ).toBeInTheDocument(),
    );

    const dbAfter = getMockDb();
    const matchingLeads = dbAfter.leads.filter((l) => l.email === 'leila.bennani@societe.ma');
    expect(matchingLeads).toHaveLength(1);
    expect(matchingLeads[0].notes).toContain('Accompagnement pour notre équipe de Casablanca et Rabat');
    expect(matchingLeads[0].notes).toContain('Précision complémentaire sur les délais');
  });

  it('respecte le mode d’assignation MANUAL', async () => {
    const db = getMockDb();
    db.settings.assignmentMode = ASSIGNMENT_MODES.MANUAL;
    saveMockDb(db);

    await publicFormService.submitLead({
      firstName: 'Omar',
      lastName: 'Tahiri',
      email: 'omar.manual@entreprise.ma',
      consentCndp: true,
    });

    const afterManual = getMockDb();
    const manualLead = afterManual.leads.find((l) => l.email === 'omar.manual@entreprise.ma');
    expect(manualLead.assigneeId).toBeNull();
  });
});
