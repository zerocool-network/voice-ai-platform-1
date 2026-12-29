import { useEffect, useState, useRef, useCallback } from 'react';
import { Head } from '@inertiajs/react';
import { login, register } from '@/routes';
import { Button } from '@/Components/catalyst/button';
import { Badge } from '@/Components/catalyst/badge';
import LanguageSwitcher from '@/Components/LanguageSwitcher';
import { useTranslation } from '@/hooks/useTranslation';
import {
  GitBranch, Mic, Radio, MessageCircle, FileText, BarChart3,
  Check, ArrowRight, Menu, X, Rocket, Eye, Layers, Building2,
  Store, Shield, Zap, Globe, Cpu, ChevronDown,
} from 'lucide-react';
import { motion, AnimatePresence } from 'motion/react';

const containerVariants = {
  hidden: {},
  visible: { transition: { staggerChildren: 0.1 } },
};

const itemVariants = {
  hidden: { opacity: 0, y: 40 },
  visible: { opacity: 1, y: 0, transition: { duration: 0.6, ease: [0.25, 0.1, 0.25, 1] } },
};

const fadeUp = {
  hidden: { opacity: 0, y: 60 },
  visible: { opacity: 1, y: 0, transition: { duration: 0.7, ease: [0.25, 0.1, 0.25, 1] } },
};

const scaleIn = {
  hidden: { opacity: 0, scale: 0.9 },
  visible: { opacity: 1, scale: 1, transition: { duration: 0.5, ease: [0.25, 0.1, 0.25, 1] } },
};

function Waveform() {
  return (
    <svg className="absolute inset-0 h-full w-full opacity-[0.03]" viewBox="0 0 1200 400" preserveAspectRatio="none">
      <defs>
        <linearGradient id="wave-grad" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0%" stopColor="#4f46e5" />
          <stop offset="50%" stopColor="#7c3aed" />
          <stop offset="100%" stopColor="#4f46e5" />
        </linearGradient>
      </defs>
      {[1, 2, 3, 4, 5].map((i) => (
        <motion.path
          key={i}
          d={`M0,200 Q${1200 / 12 * i * 2},${100 + i * 20} ${1200},200`}
          fill="none"
          stroke="url(#wave-grad)"
          strokeWidth={1.5 - i * 0.2}
          initial={{ pathLength: 0, opacity: 0 }}
          animate={{ pathLength: 1, opacity: 0.15 + i * 0.04 }}
          transition={{ duration: 3, delay: i * 0.4, ease: 'easeInOut' }}
        />
      ))}
    </svg>
  );
}

function GlowCard({ children, className = '' }) {
  return (
    <div className={`group relative rounded-2xl border border-white/10 bg-white/[0.03] p-8 backdrop-blur-xl transition hover:border-white/20 hover:bg-white/[0.06] ${className}`}>
      <div className="absolute inset-0 -z-10 rounded-2xl bg-[radial-gradient(circle_at_30%_0%,oklch(0.511_0.262_276.966/0.06),transparent_70%)] opacity-0 transition duration-500 group-hover:opacity-100" />
      {children}
    </div>
  );
}

const NAV_ITEMS = [
  { id: 'platform', labelKey: 'ui.welcome_nav_platform' },
  { id: 'how-it-works', labelKey: 'ui.welcome_nav_how' },
  { id: 'features', labelKey: 'ui.welcome_nav_features' },
  { id: 'pricing', labelKey: 'ui.welcome_nav_pricing' },
  { id: 'faq', labelKey: 'ui.welcome_nav_faq' },
];

function SectionHeading({ label, title, subtitle }) {
  return (
    <motion.div className="mx-auto max-w-2xl text-center" variants={itemVariants}>
      <Badge color="indigo">{label}</Badge>
      <h2 className="mt-4 font-display text-3xl font-bold leading-tight tracking-tight text-white sm:text-4xl">{title}</h2>
      {subtitle && <p className="mt-4 text-zinc-400">{subtitle}</p>}
    </motion.div>
  );
}

export default function Welcome({ canLogin, canRegister }) {
  const { t } = useTranslation();
  const [mobileOpen, setMobileOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [openFaq, setOpenFaq] = useState(null);

  const platformCards = [
    { icon: Layers, title: t('ui.welcome_saas_title'), text: t('ui.welcome_saas_text'), tags: [t('ui.welcome_saas_tag_api'), t('ui.welcome_saas_tag_widget'), t('ui.welcome_saas_tag_usage'), t('ui.welcome_saas_tag_tenant')] },
    { icon: Building2, title: t('ui.welcome_enterprise_title'), text: t('ui.welcome_enterprise_text'), tags: [t('ui.welcome_enterprise_tag_wl'), t('ui.welcome_enterprise_tag_domain'), t('ui.welcome_enterprise_tag_sla'), t('ui.welcome_enterprise_tag_soc')] },
    { icon: Store, title: t('ui.welcome_smb_title'), text: t('ui.welcome_smb_text'), tags: [t('ui.welcome_smb_tag_setup'), t('ui.welcome_smb_tag_templates'), t('ui.welcome_smb_tag_pay'), t('ui.welcome_smb_tag_email')] },
  ];

  const steps = [
    { icon: GitBranch, title: t('ui.welcome_step_build_title'), text: t('ui.welcome_step_build_text') },
    { icon: Rocket, title: t('ui.welcome_step_deploy_title'), text: t('ui.welcome_step_deploy_text') },
    { icon: Eye, title: t('ui.welcome_step_monitor_title'), text: t('ui.welcome_step_monitor_text') },
  ];

  const features = [
    { icon: GitBranch, title: t('ui.welcome_feat_builder_title'), text: t('ui.welcome_feat_builder_text') },
    { icon: Mic, title: t('ui.welcome_feat_voice_title'), text: t('ui.welcome_feat_voice_text') },
    { icon: Radio, title: t('ui.welcome_feat_monitor_title'), text: t('ui.welcome_feat_monitor_text') },
    { icon: MessageCircle, title: t('ui.welcome_feat_sms_title'), text: t('ui.welcome_feat_sms_text') },
    { icon: FileText, title: t('ui.welcome_feat_kb_title'), text: t('ui.welcome_feat_kb_text') },
    { icon: BarChart3, title: t('ui.welcome_feat_analytics_title'), text: t('ui.welcome_feat_analytics_text') },
  ];

  const tiers = [
    { name: t('ui.welcome_tier_free'), price: '$0.08', unit: '/min', features: [t('ui.welcome_free_f1'), t('ui.welcome_free_f2'), t('ui.welcome_free_f3'), t('ui.welcome_free_f4'), t('ui.welcome_free_f5')], cta: t('ui.welcome_free_cta'), highlighted: false },
    { name: t('ui.welcome_tier_pro'), price: '$0.05', unit: '/min', features: [t('ui.welcome_pro_f1'), t('ui.welcome_pro_f2'), t('ui.welcome_pro_f3'), t('ui.welcome_pro_f4'), t('ui.welcome_pro_f5'), t('ui.welcome_pro_f6')], cta: t('ui.welcome_pro_cta'), highlighted: true },
    { name: t('ui.welcome_tier_enterprise'), price: t('ui.welcome_tier_custom'), unit: '', features: [t('ui.welcome_ent_f1'), t('ui.welcome_ent_f2'), t('ui.welcome_ent_f3'), t('ui.welcome_ent_f4'), t('ui.welcome_ent_f5'), t('ui.welcome_ent_f6')], cta: t('ui.welcome_ent_cta'), highlighted: false },
  ];

  const faqs = [
    { q: t('ui.welcome_faq1_q'), a: t('ui.welcome_faq1_a') },
    { q: t('ui.welcome_faq2_q'), a: t('ui.welcome_faq2_a') },
    { q: t('ui.welcome_faq3_q'), a: t('ui.welcome_faq3_a') },
    { q: t('ui.welcome_faq4_q'), a: t('ui.welcome_faq4_a') },
    { q: t('ui.welcome_faq5_q'), a: t('ui.welcome_faq5_a') },
    { q: t('ui.welcome_faq6_q'), a: t('ui.welcome_faq6_a') },
  ];

  const stats = [
    { icon: Zap, value: '99.9%', label: t('ui.welcome_stat_uptime') },
    { icon: Globe, value: '30+', label: t('ui.welcome_stat_countries') },
    { icon: Shield, value: 'SOC 2', label: t('ui.welcome_stat_soc') },
    { icon: Cpu, value: '<300ms', label: t('ui.welcome_stat_latency') },
  ];

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 60);
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  const scrollTo = useCallback((id) => {
    setMobileOpen(false);
    if (id) {
      document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' });
    }
  }, []);

  return (
    <div className="bg-zinc-950 font-sans text-zinc-100 antialiased selection:bg-indigo-500/30">
      <Head title={t('ui.welcome_head')} />
      <Waveform />

      <nav className={`fixed inset-x-0 top-0 z-50 transition-all duration-500 ${scrolled ? 'border-b border-white/10 bg-zinc-950/80 shadow-lg shadow-black/20 backdrop-blur-2xl' : 'border-transparent bg-transparent'}`}>
        <div className="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
          <motion.a
            href="/"
            className="font-display text-2xl font-bold tracking-tight"
            initial={{ opacity: 0, x: -20 }}
            animate={{ opacity: 1, x: 0 }}
            transition={{ duration: 0.5 }}
          >
            <span className="bg-gradient-to-r from-indigo-400 via-violet-400 to-indigo-400 bg-clip-text text-transparent">Zero</span>
            <span className="text-white">Voice</span>
          </motion.a>

          <motion.div
            className="hidden items-center gap-8 lg:flex"
            initial={{ opacity: 0, y: -10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.5, delay: 0.1 }}
          >
            {NAV_ITEMS.map((item) => (
              <button
                key={item.id}
                onClick={() => scrollTo(item.id)}
                className="text-sm text-zinc-400 transition hover:text-white"
              >
                {t(item.labelKey)}
              </button>
            ))}
            <LanguageSwitcher variant="dark" />
            {canLogin && (
              <Button href={login().url} plain className="text-sm text-zinc-400 hover:text-white">
                {t('ui.welcome_login')}
              </Button>
            )}
            {canRegister && (
              <Button href={register().url} color="dark">
                {t('ui.welcome_start_building')}
              </Button>
            )}
          </motion.div>

          <div className="flex items-center gap-2 lg:hidden">
            <LanguageSwitcher variant="dark" />
            <button onClick={() => setMobileOpen(!mobileOpen)} className="p-2">
              {mobileOpen ? <X className="h-6 w-6 text-zinc-400" /> : <Menu className="h-6 w-6 text-zinc-400" />}
            </button>
          </div>
        </div>

        <AnimatePresence>
          {mobileOpen && (
            <motion.div
              initial={{ opacity: 0, height: 0 }}
              animate={{ opacity: 1, height: 'auto' }}
              exit={{ opacity: 0, height: 0 }}
              className="overflow-hidden border-t border-white/10 bg-zinc-950/95 backdrop-blur-xl"
            >
              <div className="flex flex-col gap-3 px-4 pb-6 pt-4">
                {NAV_ITEMS.map((item) => (
                  <button
                    key={item.id}
                    onClick={() => scrollTo(item.id)}
                    className="text-left text-sm text-zinc-400"
                  >
                    {t(item.labelKey)}
                  </button>
                ))}
                {canLogin && (
                  <Button href={login().url} plain className="justify-start text-sm text-zinc-400">
                    {t('ui.welcome_login')}
                  </Button>
                )}
                {canRegister && (
                  <Button href={register().url} color="dark" className="justify-center">
                    {t('ui.welcome_start_building')}
                  </Button>
                )}
              </div>
            </motion.div>
          )}
        </AnimatePresence>
      </nav>

      <motion.section
        className="relative overflow-hidden pt-36 pb-28 sm:pt-44 sm:pb-36"
        variants={containerVariants}
        initial="hidden"
        animate="visible"
      >
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,oklch(0.511_0.262_276.966/0.07),transparent_70%)]" />
        <div className="absolute inset-0 bg-[radial-gradient(circle_at_30%_80%,oklch(0.647_0.217_24.74/0.04),transparent_50%)]" />

        <div className="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <motion.div className="mx-auto max-w-4xl text-center" variants={containerVariants}>
            <motion.div variants={itemVariants}>
              <span className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.03] px-4 py-1.5 text-xs font-medium text-zinc-400 shadow-lg shadow-black/10 backdrop-blur-sm">
                <span className="flex items-center gap-1">
                  <span className="inline-flex h-2 w-2">
                    <span className="absolute inline-flex h-2 w-2 animate-ping rounded-full bg-indigo-400 opacity-75" />
                    <span className="relative inline-flex h-2 w-2 rounded-full bg-indigo-500" />
                  </span>
                  {t('ui.welcome_eyebrow')}
                </span>
              </span>
            </motion.div>

            <motion.h1
              className="mt-6 font-display text-5xl font-bold leading-tight tracking-tight sm:text-6xl lg:text-7xl"
              variants={itemVariants}
            >
              <span className="bg-gradient-to-b from-white via-white to-zinc-400 bg-clip-text text-transparent">
                {t('ui.welcome_hero_lead')}
              </span>
              <br />
              <span className="bg-gradient-to-r from-indigo-400 via-violet-400 to-fuchsia-400 bg-clip-text text-transparent">
                {t('ui.welcome_hero_accent')}
              </span>
            </motion.h1>

            <motion.p
              className="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-zinc-400"
              variants={itemVariants}
            >
              {t('ui.welcome_hero_body')}
            </motion.p>

            <motion.div
              className="mt-10 flex flex-wrap justify-center gap-4"
              variants={itemVariants}
            >
              {canRegister && (
                <Button href={register().url} color="dark">
                  {t('ui.welcome_start_free')} <ArrowRight className="ml-2 size-4" />
                </Button>
              )}
              <Button href="#pricing" outline>
                {t('ui.welcome_view_pricing')}
              </Button>
            </motion.div>

            <motion.p
              className="mt-6 text-xs text-zinc-500"
              variants={itemVariants}
            >
              {t('ui.welcome_no_card')}
            </motion.p>

            <motion.div
              className="mt-16 grid grid-cols-2 gap-6 sm:grid-cols-4"
              variants={itemVariants}
            >
              {stats.map((s) => (
                <div key={s.label} className="text-center">
                  <div className="mx-auto flex size-10 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-400">
                    <s.icon className="size-5" />
                  </div>
                  <div className="mt-2 font-display text-2xl font-bold text-white">{s.value}</div>
                  <div className="text-xs text-zinc-500">{s.label}</div>
                </div>
              ))}
            </motion.div>
          </motion.div>
        </div>
      </motion.section>

      <motion.section
        id="platform"
        className="relative border-t border-white/5 py-24 sm:py-32"
        initial="hidden"
        whileInView="visible"
        viewport={{ once: true, margin: '-100px' }}
        variants={containerVariants}
      >
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_bottom,oklch(0.511_0.262_276.966/0.04),transparent_70%)]" />
        <div className="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <SectionHeading
            label={t('ui.welcome_platform_label')}
            title={t('ui.welcome_platform_title')}
            subtitle={t('ui.welcome_platform_subtitle')}
          />
          <motion.div className="mt-16 grid gap-6 lg:grid-cols-3" variants={containerVariants}>
            {platformCards.map((p) => (
              <motion.div key={p.title} variants={fadeUp}>
                <GlowCard>
                  <div className="flex size-12 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-400">
                    <p.icon className="size-6" />
                  </div>
                  <h3 className="mt-5 text-lg font-semibold text-white">{p.title}</h3>
                  <p className="mt-2 text-sm leading-relaxed text-zinc-400">{p.text}</p>
                  <div className="mt-6 flex flex-wrap gap-2">
                    {p.tags.map((tag) => (
                      <span
                        key={tag}
                        className="rounded-full border border-white/10 bg-white/[0.03] px-2.5 py-0.5 text-xs text-zinc-500"
                      >
                        {tag}
                      </span>
                    ))}
                  </div>
                </GlowCard>
              </motion.div>
            ))}
          </motion.div>
        </div>
      </motion.section>

      <motion.section
        id="how-it-works"
        className="relative border-t border-white/5 py-24 sm:py-32"
        initial="hidden"
        whileInView="visible"
        viewport={{ once: true, margin: '-100px' }}
        variants={containerVariants}
      >
        <div className="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <SectionHeading
            label={t('ui.welcome_how_label')}
            title={t('ui.welcome_how_title')}
            subtitle={t('ui.welcome_how_subtitle')}
          />
          <motion.div className="mt-16 grid gap-8 sm:grid-cols-3" variants={containerVariants}>
            {steps.map((s, i) => (
              <motion.div key={s.title} className="relative text-center" variants={fadeUp}>
                {i < steps.length - 1 && (
                  <div className="absolute left-[calc(50%+3rem)] top-8 hidden h-px w-[calc(100%-7rem)] bg-gradient-to-r from-indigo-500/50 to-transparent lg:block" />
                )}
                <div className="mx-auto flex size-16 items-center justify-center rounded-2xl border border-indigo-500/20 bg-indigo-500/10 text-indigo-400 shadow-lg shadow-indigo-500/5">
                  <s.icon className="size-7" />
                </div>
                <div className="mt-4 inline-flex h-6 w-6 items-center justify-center rounded-full bg-indigo-500/20 text-xs font-semibold text-indigo-300">
                  {i + 1}
                </div>
                <h3 className="mt-3 text-lg font-semibold text-white">{s.title}</h3>
                <p className="mt-2 text-sm leading-relaxed text-zinc-400">{s.text}</p>
              </motion.div>
            ))}
          </motion.div>
        </div>
      </motion.section>

      <motion.section
        id="features"
        className="relative border-t border-white/5 py-24 sm:py-32"
        initial="hidden"
        whileInView="visible"
        viewport={{ once: true, margin: '-100px' }}
        variants={containerVariants}
      >
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,oklch(0.511_0.262_276.966/0.03),transparent_70%)]" />
        <div className="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <SectionHeading
            label={t('ui.welcome_features_label')}
            title={t('ui.welcome_features_title')}
            subtitle={t('ui.welcome_features_subtitle')}
          />
          <motion.div className="mt-16 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" variants={containerVariants}>
            {features.map((f) => (
              <motion.div key={f.title} variants={scaleIn}>
                <GlowCard className="h-full">
                  <div className="flex size-10 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-400 transition group-hover:bg-indigo-500/20">
                    <f.icon className="size-5" />
                  </div>
                  <h3 className="mt-4 text-base font-semibold text-white">{f.title}</h3>
                  <p className="mt-2 text-sm leading-relaxed text-zinc-400">{f.text}</p>
                  <div className="mt-4 flex items-center gap-1 text-xs font-medium text-indigo-400 opacity-0 transition group-hover:opacity-100">
                    {t('ui.welcome_learn_more')} <ArrowRight className="size-3" />
                  </div>
                </GlowCard>
              </motion.div>
            ))}
          </motion.div>
        </div>
      </motion.section>

      <motion.section
        id="pricing"
        className="relative border-t border-white/5 py-24 sm:py-32"
        initial="hidden"
        whileInView="visible"
        viewport={{ once: true, margin: '-100px' }}
        variants={containerVariants}
      >
        <div className="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <SectionHeading
            label={t('ui.welcome_pricing_label')}
            title={t('ui.welcome_pricing_title')}
            subtitle={t('ui.welcome_pricing_subtitle')}
          />
          <motion.div className="mt-16 grid gap-8 lg:grid-cols-3" variants={containerVariants}>
            {tiers.map((tier) => (
              <motion.div key={tier.name} variants={fadeUp}>
                <div
                  className={`relative rounded-2xl border p-8 backdrop-blur-sm ${
                    tier.highlighted
                      ? 'border-indigo-500/40 bg-indigo-500/[0.04] shadow-xl shadow-indigo-500/10'
                      : 'border-white/10 bg-white/[0.02]'
                  }`}
                >
                  {tier.highlighted && (
                    <>
                      <div className="absolute -inset-px -z-10 rounded-2xl bg-gradient-to-b from-indigo-500/20 via-transparent to-transparent opacity-50" />
                      <span className="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-4 py-1 text-xs font-semibold text-white shadow-lg shadow-indigo-500/25">
                        {t('ui.welcome_tier_popular')}
                      </span>
                    </>
                  )}
                  <h3 className="text-lg font-semibold text-white">{tier.name}</h3>
                  <div className="mt-4">
                    <span className="font-display text-4xl font-bold tracking-tight text-white">
                      {tier.price}
                    </span>
                    {tier.unit && <span className="ml-1 text-sm text-zinc-500">{tier.unit}</span>}
                  </div>
                  <p className="mt-1 text-xs text-zinc-500">{t('ui.welcome_tier_includes')}</p>
                  <ul className="mt-8 space-y-3">
                    {tier.features.map((f) => (
                      <li key={f} className="flex items-center gap-3 text-sm text-zinc-400">
                        <Check className="size-4 shrink-0 text-indigo-400" />
                        {f}
                      </li>
                    ))}
                  </ul>
                  <Button
                    href={canRegister && tier.highlighted ? register().url : '#contact'}
                    color={tier.highlighted ? 'dark' : 'outline'}
                    className="mt-8 w-full"
                  >
                    {tier.cta}
                  </Button>
                </div>
              </motion.div>
            ))}
          </motion.div>
        </div>
      </motion.section>

      <motion.section
        id="faq"
        className="relative border-t border-white/5 py-24 sm:py-32"
        initial="hidden"
        whileInView="visible"
        viewport={{ once: true, margin: '-100px' }}
        variants={containerVariants}
      >
        <div className="relative mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
          <motion.div className="text-center" variants={itemVariants}>
            <Badge color="indigo">{t('ui.welcome_nav_faq')}</Badge>
            <h2 className="mt-4 font-display text-3xl font-bold leading-tight tracking-tight text-white sm:text-4xl">
              {t('ui.welcome_faq_title')}
            </h2>
          </motion.div>
          <motion.div className="mt-12 space-y-3" variants={containerVariants}>
            {faqs.map((faq) => (
              <motion.div key={faq.q} variants={itemVariants}>
                <button
                  onClick={() => setOpenFaq(openFaq === faq.q ? null : faq.q)}
                  className={`w-full rounded-xl border p-6 text-left backdrop-blur-sm transition ${
                    openFaq === faq.q
                      ? 'border-indigo-500/30 bg-indigo-500/[0.03]'
                      : 'border-white/10 bg-white/[0.02] hover:border-white/20'
                  }`}
                >
                  <div className="flex items-center justify-between gap-4">
                    <span className="text-base font-semibold text-white">{faq.q}</span>
                    <ChevronDown
                      className={`size-5 shrink-0 text-zinc-500 transition duration-300 ${
                        openFaq === faq.q ? 'rotate-180 text-indigo-400' : ''
                      }`}
                    />
                  </div>
                  <AnimatePresence>
                    {openFaq === faq.q && (
                      <motion.p
                        initial={{ height: 0, opacity: 0 }}
                        animate={{ height: 'auto', opacity: 1 }}
                        exit={{ height: 0, opacity: 0 }}
                        className="mt-4 overflow-hidden text-sm leading-relaxed text-zinc-400"
                      >
                        {faq.a}
                      </motion.p>
                    )}
                  </AnimatePresence>
                </button>
              </motion.div>
            ))}
          </motion.div>
        </div>
      </motion.section>

      <motion.section
        className="relative overflow-hidden py-24 sm:py-32"
        initial="hidden"
        whileInView="visible"
        viewport={{ once: true }}
        variants={containerVariants}
      >
        <div className="absolute inset-0 bg-gradient-to-b from-zinc-950 via-indigo-950/20 to-zinc-950" />
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,oklch(0.511_0.262_276.966/0.06),transparent_70%)]" />
        <div className="relative mx-auto max-w-3xl px-4 text-center sm:px-6 lg:px-8">
          <motion.h2
            className="font-display text-4xl font-bold leading-tight tracking-tight text-white sm:text-5xl"
            variants={itemVariants}
          >
            {t('ui.welcome_cta_lead')}{' '}
            <span className="bg-gradient-to-r from-indigo-400 to-violet-400 bg-clip-text text-transparent">
              {t('ui.welcome_cta_accent')}
            </span>
            ?
          </motion.h2>
          <motion.p className="mt-4 text-zinc-400" variants={itemVariants}>
            {t('ui.welcome_cta_body')}
          </motion.p>
          <motion.div className="mt-10 flex flex-wrap justify-center gap-4" variants={itemVariants}>
            {canRegister && (
              <Button href={register().url} color="dark">
                {t('ui.welcome_get_started')} <ArrowRight className="ml-2 size-4" />
              </Button>
            )}
            <a
              href="#pricing"
              className="inline-flex items-center gap-2 rounded-lg border border-white/10 bg-white/[0.03] px-6 py-3 text-sm font-semibold text-zinc-300 shadow-lg backdrop-blur-sm transition hover:border-white/20 hover:text-white"
            >
              {t('ui.welcome_view_pricing_lower')}
            </a>
          </motion.div>
        </div>
      </motion.section>

      <footer className="relative border-t border-white/5 py-12">
        <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-6 px-4 sm:flex-row sm:px-6 lg:px-8">
          <a href="/" className="font-display text-xl font-bold tracking-tight">
            <span className="bg-gradient-to-r from-indigo-400 via-violet-400 to-indigo-400 bg-clip-text text-transparent">Zero</span>
            <span className="text-white">Voice</span>
          </a>
          <div className="flex flex-wrap justify-center gap-6 text-sm text-zinc-500">
            {NAV_ITEMS.map((item) => (
              <button
                key={item.id}
                onClick={() => scrollTo(item.id)}
                className="transition hover:text-zinc-300"
              >
                {t(item.labelKey)}
              </button>
            ))}
            {canLogin && (
              <a href={login().url} className="transition hover:text-zinc-300">
                {t('ui.welcome_login')}
              </a>
            )}
          </div>
          <p className="text-sm text-zinc-600">&copy; {new Date().getFullYear()} ZeroVoice. {t('ui.welcome_rights')}</p>
        </div>
      </footer>
    </div>
  );
}
