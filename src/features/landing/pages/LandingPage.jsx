import { useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import { MotionConfig } from 'framer-motion';
import { getCurrentLanguage, isRtlLanguage } from '../../../shared/i18n/index.js';
import { AppPreviewShowcase } from '../components/AppPreviewShowcase.jsx';
import { LandingHero } from '../components/LandingHero.jsx';
import { LandingNavbar } from '../components/LandingNavbar.jsx';
import {
  AudienceSection,
  CtaSection,
  FaqSection,
  FeaturesSection,
  LandingFooter,
  PipelineStagesSection,
  ProblemsSection,
  TeamSection,
} from '../components/LandingSections.jsx';

export function LandingPage() {
  const { t, i18n } = useTranslation();
  const currentLang = getCurrentLanguage();
  const isRtl = isRtlLanguage(currentLang);
  const pageTitle = t('landing.meta.title');
  const pageDescription = t('landing.meta.description');

  useEffect(() => {
    const previousTitle = document.title;
    const metaDesc = document.querySelector('meta[name="description"]');
    const previousDescription = metaDesc?.getAttribute('content') ?? null;

    document.title = pageTitle;
    if (metaDesc) {
      metaDesc.setAttribute('content', pageDescription);
    }

    return () => {
      document.title = previousTitle;
      if (metaDesc && previousDescription !== null) {
        metaDesc.setAttribute('content', previousDescription);
      }
    };
  }, [pageTitle, pageDescription, i18n.language]);

  return (
    <MotionConfig reducedMotion="user">
      <div
        dir={isRtl ? 'rtl' : 'ltr'}
        lang={currentLang}
        className={`min-h-screen bg-[var(--bg-canvas)] text-[var(--text-primary)] ${
          isRtl ? '' : "font-['Inter',var(--font-sans)]"
        }`}
      >
        <LandingNavbar />

        <main id="landing-main">
          <LandingHero />
          <ProblemsSection />
          <FeaturesSection />
          <PipelineStagesSection />
          <AppPreviewShowcase />
          <AudienceSection />
          <FaqSection />
          <CtaSection />
          <TeamSection />
        </main>

        <LandingFooter />
      </div>
    </MotionConfig>
  );
}
