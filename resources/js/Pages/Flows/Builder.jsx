import { useState, useCallback, useRef, useEffect } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Phone, Play } from 'lucide-react';
import { motion, AnimatePresence } from 'motion/react';
import axios from 'axios';
import { toast } from 'sonner';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PageHeader from '@/Components/PageHeader';
import FlowBuilderComponent from '@/Components/FlowBuilder';
import FlowCommentPanel from '@/Components/FlowCommentPanel';
import FlowVersionPanel from '@/Components/FlowVersionPanel';
import { Text } from '@/Components/catalyst/text';
import { Button } from '@/Components/catalyst/button';
import { Badge } from '@/Components/catalyst/badge';
import { Input } from '@/Components/catalyst/input';
import { Select } from '@/Components/catalyst/select';
import { Alert, AlertTitle, AlertDescription, AlertActions, AlertBody } from '@/Components/catalyst/alert';
import { update } from '@/actions/App/Http/Controllers/Web/FlowController';
import { useTranslation } from '@/hooks/useTranslation';

const TAB_KEYS = ['builder', 'comments', 'history'];

export default function Builder({ flow, languages = {}, speechVoices = {} }) {
  const { t } = useTranslation();
  const [config, setConfig] = useState(flow.config);
  const [language, setLanguage] = useState(flow.language ?? 'en-US');
  const [saving, setSaving] = useState(false);
  const [testing, setTesting] = useState(false);
  const [testPhone, setTestPhone] = useState('');
  const [showTestModal, setShowTestModal] = useState(false);
  const [simulating, setSimulating] = useState(false);
  const [simulateResults, setSimulateResults] = useState(null);
  const [dirty, setDirty] = useState(false);
  const [activeTab, setActiveTab] = useState('builder');
  const dirtyRef = useRef(false);
  const builderRef = useRef(null);
  const [validation, setValidation] = useState({ globalErrors: [], errorCount: 0, errors: {} });

  const speechVoice = speechVoices[language] ?? 'Polly.Joanna';

  useEffect(() => {
    const handler = (e) => {
      if (dirtyRef.current) {
        e.preventDefault();
        e.returnValue = '';
      }
    };
    window.addEventListener('beforeunload', handler);
    return () => window.removeEventListener('beforeunload', handler);
  }, []);

  const handleConfigChange = useCallback((newConfig) => {
    setConfig(newConfig);
  }, []);

  const handleDirty = useCallback(() => {
    dirtyRef.current = true;
    setDirty(true);
  }, []);

  const persistFlow = useCallback((onSuccess, onError) => {
    const synced = builderRef.current?.syncToConfig();
    const nextConfig = synced ?? config;
    setConfig(nextConfig);
    setSaving(true);

    router.patch(update({ flow: flow.id }).url, {
      name: flow.name,
      description: flow.description,
      phone_number: flow.phone_number,
      language,
      is_active: flow.is_active,
      config: JSON.stringify(nextConfig),
    }, {
      onSuccess: () => {
        dirtyRef.current = false;
        setDirty(false);
        onSuccess?.();
      },
      onError: () => {
        toast.error(t('ui.flow_save_failed') || 'Failed to save flow');
        onError?.();
      },
      onFinish: () => setSaving(false),
      preserveScroll: true,
    });
  }, [flow, config, language, t]);

  const handleSave = useCallback(() => {
    if (validation.errorCount > 0) {
      toast.error(t('ui.flow_error_save_blocked', { count: validation.errorCount }));
      return;
    }
    persistFlow(() => toast.success(t('ui.flow_saved') || 'Flow saved'));
  }, [persistFlow, t, validation.errorCount]);

  const handleTestFlow = useCallback(() => {
    if (!testPhone || testPhone.trim() === '') {
      toast.error('Please enter a phone number');
      return;
    }

    const runTest = async () => {
      setTesting(true);
      try {
        await axios.post(`/flows/${flow.id}/test`, {
          phone_number: testPhone,
        });
        toast.success('Test call initiated');
        setShowTestModal(false);
        setTestPhone('');
      } catch (err) {
        toast.error(err.response?.data?.error || 'Failed to initiate test call');
      } finally {
        setTesting(false);
      }
    };

    if (dirtyRef.current) {
      setTesting(true);
      toast.message(t('ui.test_flow_saving_first') || 'Saving changes before test call…');
      persistFlow(
        () => {
          toast.success(t('ui.flow_saved') || 'Flow saved');
          runTest();
        },
        () => setTesting(false),
      );
      return;
    }

    runTest();
  }, [flow.id, testPhone, persistFlow, t]);

  const handleSimulate = useCallback(async () => {
    setSimulating(true);
    try {
      const res = await axios.get(`/flows/${flow.id}/simulate`);
      setSimulateResults(res.data);
    } catch {
      toast.error('Simulation failed');
    } finally {
      setSimulating(false);
    }
  }, [flow.id]);

  return (
    <AuthenticatedLayout>
      <Head title={`${t('ui.flow_builder')} — ${flow.name}`} />

      <PageHeader
        eyebrow={t('ui.flow_builder')}
        title={flow.name}
        subtitle={
          <span className="inline-flex items-center gap-2">
            <Link href="/flows" className="inline-flex items-center gap-1 text-slate-500 transition hover:text-slate-800">
              <ArrowLeft className="size-3.5" />
              {t('navigation.flows') || 'Flows'}
            </Link>
            <span className="text-slate-300">·</span>
            <span className="rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-medium text-slate-500">
              v{flow.version}
            </span>
          </span>
        }
        actions={
          activeTab === 'builder' ? (
            <div className="flex flex-wrap items-center gap-2">
              {dirty && (
                <span className="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-medium text-amber-700">
                  <span className="size-1.5 rounded-full bg-amber-500" />
                  {t('ui.unsaved')}
                </span>
              )}
              {validation.errorCount > 0 && (
                <span
                  title={t('ui.flow_error_save_blocked', { count: validation.errorCount })}
                  className="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-medium text-red-700"
                >
                  <span className="size-1.5 rounded-full bg-red-500" />
                  {t('ui.flow_errors')}: {validation.errorCount}
                </span>
              )}
              <Select
                aria-label={t('ui.flow_language')}
                value={language}
                onChange={(e) => {
                  setLanguage(e.target.value);
                  dirtyRef.current = true;
                  setDirty(true);
                }}
                className="min-w-[10rem]"
              >
                {Object.entries(languages).map(([code, label]) => (
                  <option key={code} value={code}>{label}</option>
                ))}
              </Select>
              <Button outline color="zinc" onClick={() => setShowTestModal(true)}>
                <Phone className="size-4" />
                {t('ui.test_flow')}
              </Button>
              <Button outline color="zinc" onClick={handleSimulate} disabled={simulating}>
                <Play className="size-4" />
                {simulating ? t('ui.simulating') : t('ui.simulate')}
              </Button>
              <Button
                color="indigo"
                onClick={handleSave}
                disabled={saving || validation.errorCount > 0}
                title={validation.errorCount > 0 ? t('ui.flow_error_save_blocked', { count: validation.errorCount }) : undefined}
              >
                {saving ? t('ui.saving') : t('ui.save_flow')}
              </Button>
            </div>
          ) : null
        }
      />

      {validation.errorCount > 0 && (
        <div className="mt-5 rounded-xl border border-red-200 bg-red-50 p-3 text-sm dark:border-red-800/50 dark:bg-red-900/20">
          <div className="flex items-center gap-2 font-semibold text-red-800 dark:text-red-300">
            <span className="size-2 rounded-full bg-red-500" />
            {t('ui.flow_errors')} ({validation.errorCount})
          </div>
          <ul className="mt-2 list-inside list-disc space-y-1 text-red-700 dark:text-red-300">
            {validation.globalErrors.map((message, i) => (
              <li key={i}>{message}</li>
            ))}
          </ul>
          <p className="mt-2 text-xs text-red-600 dark:text-red-400">
            {t('ui.flow_error_save_blocked', { count: validation.errorCount })}
          </p>
        </div>
      )}

      <div className="mt-6 flex h-[calc(100vh-11rem)] min-h-[32rem] flex-col">
        <div className={`flex min-h-0 flex-1 flex-col overflow-hidden rounded-2xl border shadow-elevated ${
          activeTab === 'builder' ? 'border-slate-800 bg-slate-950' : 'border-slate-200/80 bg-white'
        }`}>
          <div className={`flex shrink-0 items-center justify-between gap-3 border-b px-4 py-2.5 ${
            activeTab === 'builder' ? 'border-slate-800 bg-slate-900' : 'border-slate-100 bg-white'
          }`}>
            <div className="inline-flex items-center gap-1 rounded-xl p-1 ${activeTab === 'builder' ? 'bg-slate-800/70' : 'bg-slate-100/80'}">
              {TAB_KEYS.map((key) => (
                <button
                  key={key}
                  type="button"
                  onClick={() => setActiveTab(key)}
                  className={`rounded-lg px-4 py-1.5 text-sm font-medium transition ${
                    activeTab === key
                      ? activeTab === 'builder'
                        ? 'bg-slate-950 text-white shadow-sm ring-1 ring-slate-700'
                        : 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200'
                      : activeTab === 'builder'
                        ? 'text-slate-400 hover:text-slate-200'
                        : 'text-slate-500 hover:text-slate-700'
                  }`}
                >
                  {t(`ui.${key}`)}
                </button>
              ))}
            </div>

            {activeTab === 'builder' && (
              <div className="flex items-center gap-2 text-[11px] font-medium text-slate-400">
                <span className="inline-flex items-center gap-1.5">
                  <span className={`size-1.5 rounded-full ${dirty ? 'bg-amber-400' : validation.errorCount > 0 ? 'bg-red-400' : 'bg-emerald-400'}`} />
                  {dirty ? t('ui.unsaved') : validation.errorCount > 0 ? t('ui.flow_errors') : t('ui.flow_ready')}
                </span>
                <span className="text-slate-600">·</span>
                <span>v{flow.version}</span>
              </div>
            )}
          </div>

          <div className="min-h-0 flex-1 overflow-hidden">
          <AnimatePresence mode="wait">
            {activeTab === 'builder' && (
              <motion.div
                key="builder"
                initial={{ opacity: 0, y: 4 }}
                animate={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0, y: -4 }}
                transition={{ duration: 0.15 }}
                className="h-full"
              >
                <FlowBuilderComponent
                  ref={builderRef}
                  config={config}
                  onConfigChange={handleConfigChange}
                  onDirty={handleDirty}
                  onSave={handleSave}
                  onValidation={setValidation}
                />
              </motion.div>
            )}

            {activeTab === 'comments' && (
              <motion.div
                key="comments"
                initial={{ opacity: 0, y: 4 }}
                animate={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0, y: -4 }}
                transition={{ duration: 0.15 }}
                className="h-full"
              >
                <FlowCommentPanel flowId={flow.id} />
              </motion.div>
            )}

            {activeTab === 'history' && (
              <motion.div
                key="history"
                initial={{ opacity: 0, y: 4 }}
                animate={{ opacity: 1, y: 0 }}
                exit={{ opacity: 0, y: -4 }}
                transition={{ duration: 0.15 }}
                className="h-full"
              >
                <FlowVersionPanel flowId={flow.id} />
              </motion.div>
            )}
          </AnimatePresence>
          </div>
        </div>
      </div>

      <AnimatePresence>
        {showTestModal && (
          <Alert open={showTestModal} onClose={() => setShowTestModal(false)}>
            <motion.div
              initial={{ scale: 0.95, opacity: 0 }}
              animate={{ scale: 1, opacity: 1 }}
              exit={{ scale: 0.95, opacity: 0 }}
            >
              <AlertTitle>{t('ui.test_flow_modal_title', { name: flow.name })}</AlertTitle>
              <AlertDescription>
                {t('ui.test_flow_modal_desc')}
              </AlertDescription>
              <AlertBody>
                <Text className="mb-3 text-sm text-slate-600">
                  {t('ui.test_flow_will_speak', { language, voice: speechVoice })
                    || `Will speak: ${language} · ${speechVoice}`}
                </Text>
                <Input
                  type="tel"
                  placeholder="+1 (555) 123-4567"
                  value={testPhone}
                  onChange={(e) => setTestPhone(e.target.value)}
                />
              </AlertBody>
              <AlertActions>
                <Button plain onClick={() => setShowTestModal(false)}>{t('common.cancel')}</Button>
                <Button onClick={handleTestFlow} disabled={testing}>
                  {testing ? t('ui.calling') : t('ui.call_now')}
                </Button>
              </AlertActions>
            </motion.div>
          </Alert>
        )}
      </AnimatePresence>

      <AnimatePresence>
        {simulateResults && (
          <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
            <motion.div
              initial={{ scale: 0.95, opacity: 0 }}
              animate={{ scale: 1, opacity: 1 }}
              exit={{ scale: 0.95, opacity: 0 }}
              className="max-h-[80vh] w-full max-w-lg overflow-auto rounded-xl bg-white p-6 shadow-xl dark:bg-zinc-900"
            >
            <h3 className="text-lg font-semibold">{t('ui.simulation_results')}</h3>
            <Text className="mt-1">{t('ui.simulation_steps_simulated', { count: simulateResults.steps_count })}</Text>
            <div className="mt-4 space-y-2">
              {simulateResults.results.map((r, i) => (
                <div key={i} className={`rounded-lg border p-3 ${
                  r.status === 'error' ? 'border-red-200 bg-red-50 dark:border-red-800/50 dark:bg-red-900/20' :
                  'border-zinc-200 dark:border-zinc-800'
                }`}>
                  <div className="flex items-center gap-2">
                    <span className="rounded bg-zinc-100 px-1.5 py-0.5 text-xs font-mono text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                      {r.step_id}
                    </span>
                    <Badge color={r.status === 'error' ? 'red' : 'zinc'}>{r.type}</Badge>
                  </div>
                  <p className="mt-1 text-sm">{r.output}</p>
                  {r.error && <p className="mt-0.5 text-xs text-red-600">{r.error}</p>}
                </div>
              ))}
            </div>
            <div className="mt-6 flex justify-end">
              <Button onClick={() => setSimulateResults(null)}>{t('ui.close')}</Button>
            </div>
            </motion.div>
          </div>
        )}
      </AnimatePresence>

    </AuthenticatedLayout>
  );
}
