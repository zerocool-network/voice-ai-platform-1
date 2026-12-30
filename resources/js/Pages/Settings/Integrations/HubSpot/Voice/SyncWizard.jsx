import HubSpotConsoleLayout from '@/Components/HubSpot/HubSpotConsoleLayout';
import ScopeGate from '@/Components/HubSpot/ScopeGate';
import DataTable from '@/Components/DataTable';
import { Button } from '@/Components/catalyst/button';
import { Field, Label } from '@/Components/catalyst/fieldset';
import { Checkbox } from '@/Components/catalyst/checkbox';
import { Text } from '@/Components/catalyst/text';
import { useTranslation } from '@/hooks/useTranslation';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const STEPS = ['rules', 'test'];

export default function SyncWizard({ integration, voice, recent_calls = [], api_meta, nav }) {
    const { t } = useTranslation();
    const [step, setStep] = useState(0);
    const sync = voice?.sync || {};
    const { data, setData, post, processing } = useForm({
        create_contact: sync.create_contact ?? true,
        log_call_engagement: sync.log_call_engagement ?? true,
        create_ticket_on_transfer: sync.create_ticket_on_transfer ?? false,
    });

    return (
        <>
            <Head title={t('hubspot.modules.voice-sync')} />
            <HubSpotConsoleLayout integration={integration} nav={nav}>
                <ScopeGate apiMeta={api_meta} authSource={integration?.auth_source} connected={true}>
                    <div className="space-y-6">
                        <div>
                            <Text className="text-lg font-semibold">{t('hubspot.modules.voice-sync')}</Text>
                            <Text className="text-sm text-slate-500">{t('hubspot.voice_sync_hint')}</Text>
                        </div>

                        <div className="flex flex-wrap gap-2">
                            {STEPS.map((name, idx) => (
                                <button
                                    key={name}
                                    type="button"
                                    onClick={() => setStep(idx)}
                                    className={`rounded-full px-3 py-1 text-sm transition ${step === idx ? 'bg-cyan-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'}`}
                                >
                                    {idx + 1}. {t(`hubspot.voice_step_${name}`)}
                                </button>
                            ))}
                        </div>

                        {step === 0 && (
                            <div className="space-y-3">
                                {['create_contact', 'log_call_engagement', 'create_ticket_on_transfer'].map((key) => (
                                    <Field key={key} className="flex items-center gap-2">
                                        <Checkbox checked={Boolean(data[key])} onChange={(checked) => setData(key, checked)} />
                                        <Label>{t(`hubspot.sync_${key}`)}</Label>
                                    </Field>
                                ))}
                            </div>
                        )}

                        {step === 1 && (
                            <div className="space-y-4">
                                <Text>{t('hubspot.sync_test_hint')}</Text>
                                <DataTable
                                    columns={[
                                        { id: 'id', header: t('hubspot.column_id'), cell: (r) => r.id },
                                        { id: 'from', header: t('hubspot.from'), cell: (r) => r.from_number },
                                        { id: 'status', header: t('integrations.status'), cell: (r) => r.status },
                                        {
                                            id: 'actions',
                                            header: '',
                                            cell: (r) => (
                                                <Button
                                                    type="button"
                                                    onClick={() => router.post(`/settings/integrations/hubspot/voice-sync/calls/${r.id}`)}
                                                >
                                                    {t('hubspot.sync_this_call')}
                                                </Button>
                                            ),
                                        },
                                    ]}
                                    data={recent_calls}
                                    emptyTitle={t('hubspot.empty_records')}
                                />
                            </div>
                        )}

                        <div className="flex justify-between">
                            <Button type="button" outline disabled={step === 0} onClick={() => setStep((s) => Math.max(0, s - 1))}>
                                {t('hubspot.back')}
                            </Button>
                            <div className="flex gap-2">
                                {step < STEPS.length - 1 && (
                                    <Button type="button" onClick={() => setStep((s) => Math.min(STEPS.length - 1, s + 1))}>
                                        {t('hubspot.next')}
                                    </Button>
                                )}
                                <Button
                                    type="button"
                                    disabled={processing}
                                    onClick={() => post('/settings/integrations/hubspot/voice-sync')}
                                >
                                    {t('hubspot.save')}
                                </Button>
                            </div>
                        </div>
                    </div>
                </ScopeGate>
            </HubSpotConsoleLayout>
        </>
    );
}
