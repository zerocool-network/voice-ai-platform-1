import HubSpotConsoleLayout from '@/Components/HubSpot/HubSpotConsoleLayout';
import HubSpotStatusBadge from '@/Components/HubSpot/HubSpotStatusBadge';
import ScopeGate from '@/Components/HubSpot/ScopeGate';
import { Badge } from '@/Components/catalyst/badge';
import { Button } from '@/Components/catalyst/button';
import { Text } from '@/Components/catalyst/text';
import { useTranslation } from '@/hooks/useTranslation';
import { Head, Link, router } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';

export default function Overview({
    integration,
    platform_configured,
    scopes,
    account,
    api_meta,
    object_types = [],
    nav,
    nav_stats,
    locked_modules = [],
}) {
    const { t } = useTranslation();
    const connected = integration?.is_connected;
    const granted = scopes?.granted || [];
    const required = scopes?.required || [];
    const optional = scopes?.optional || [];
    const locked = nav_stats?.locked ?? 0;
    const available = nav_stats?.available ?? 0;
    const grantedCount = nav_stats?.granted_count ?? granted.length;
    const requiredCount = nav_stats?.required_count ?? required.length;

    return (
        <>
            <Head title={t('integrations.hubspot_title')} />
            <HubSpotConsoleLayout integration={integration} nav={nav}>
                <div className="space-y-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <Text className="text-lg font-semibold">{t('hubspot.modules.overview')}</Text>
                            <Text className="text-sm text-slate-500">{t('hubspot.overview_hint')}</Text>
                        </div>
                        <div className="flex gap-2">
                            {!connected && (
                                <Button type="button" disabled={!platform_configured} onClick={() => {
                                    router.post('/settings/integrations/hubspot/connect');
                                }}>
                                    {t('integrations.connect_oauth')}
                                </Button>
                            )}
                            {connected && (
                                <>
                                    <Button type="button" outline onClick={() => router.post('/settings/integrations/hubspot/connect')}>
                                        {t('hubspot.reconnect')}
                                    </Button>
                                    <Button type="button" color="red" onClick={() => router.post('/settings/integrations/hubspot/disconnect')}>
                                        {t('integrations.disconnect')}
                                    </Button>
                                </>
                            )}
                        </div>
                    </div>

                    {!platform_configured && (
                        <Text className="rounded-lg bg-amber-50 px-3 py-2 text-amber-800">{t('integrations.platform_hubspot_missing')}</Text>
                    )}

                    {integration?.auth_source === 'hubspot_cli' && (
                        <div className="rounded-xl border-2 border-amber-400 bg-amber-50 px-5 py-4 shadow-sm ring-1 ring-amber-200">
                            <Text className="text-base font-semibold text-amber-950">{t('hubspot.cli_token_title')}</Text>
                            <Text className="mt-2 text-amber-900">{t('hubspot.cli_token_body')}</Text>
                            <Text className="mt-2 text-sm text-amber-800">{t('hubspot.cli_token_limitations')}</Text>
                            <Button className="mt-4" type="button" onClick={() => router.post('/settings/integrations/hubspot/connect')}>
                                {t('hubspot.migrate_to_oauth')}
                            </Button>
                        </div>
                    )}

                    {connected && locked > 0 && (
                        <div className="rounded-xl border border-amber-300 bg-amber-50 p-5">
                            <div className="flex items-start gap-3">
                                <ShieldAlert className="mt-0.5 size-5 shrink-0 text-amber-700" />
                                <div className="space-y-3">
                                    <Text className="font-medium text-amber-950">
                                        {t('hubspot.console_limited_title')}
                                    </Text>
                                    <Text className="text-amber-900">
                                        {t('hubspot.console_limited_body', {
                                            granted: grantedCount,
                                            required: requiredCount,
                                            available,
                                            locked,
                                        })}
                                    </Text>
                                    <Text className="text-sm text-amber-800">{t('hubspot.sandbox_scopes_explain')}</Text>
                                    <Text className="text-sm text-amber-800">{t('hubspot.console_limited_hint')}</Text>
                                    <Text className="text-sm text-amber-800">{t('hubspot.private_app_dev_hint')}</Text>
                                    {locked_modules.length > 0 && (
                                        <details className="rounded-lg border border-amber-200 bg-white/60 p-3">
                                            <summary className="cursor-pointer text-sm font-medium text-amber-950">
                                                {t('hubspot.locked_modules_label')} ({locked_modules.length})
                                            </summary>
                                            <ul className="mt-2 max-h-48 space-y-1 overflow-y-auto text-sm text-amber-900">
                                                {locked_modules.slice(0, 40).map((mod) => (
                                                    <li key={mod.key}>
                                                        <span className="font-medium">{t(mod.label_key)}</span>
                                                        <span className="text-amber-700">
                                                            {' — '}
                                                            {(mod.missing_scopes || []).join(', ')}
                                                        </span>
                                                    </li>
                                                ))}
                                            </ul>
                                        </details>
                                    )}
                                    <div className="flex flex-wrap gap-2">
                                        <Button type="button" onClick={() => router.post('/settings/integrations/hubspot/connect')}>
                                            {t('hubspot.reconnect')}
                                        </Button>
                                        {(scopes?.missing || []).length > 0 && (
                                            <Button
                                                type="button"
                                                outline
                                                onClick={async () => {
                                                    const text = (scopes.missing || []).join(' ');
                                                    try {
                                                        await navigator.clipboard.writeText(text);
                                                    } catch {
                                                        // ignore clipboard errors
                                                    }
                                                }}
                                            >
                                                {t('hubspot.copy_missing_scopes')}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}

                    <div className="grid gap-4 sm:grid-cols-3">
                        <div className="rounded-xl border border-slate-100 p-4">
                            <Text className="text-xs uppercase text-slate-400">{t('integrations.status')}</Text>
                            <div className="mt-2"><HubSpotStatusBadge connected={connected} status={integration?.status} authSource={integration?.auth_source} /></div>
                        </div>
                        <div className="rounded-xl border border-slate-100 p-4">
                            <Text className="text-xs uppercase text-slate-400">{t('hubspot.portal')}</Text>
                            <Text className="mt-2 font-medium">{integration?.portal_id || '—'}</Text>
                        </div>
                        <div className="rounded-xl border border-slate-100 p-4">
                            <Text className="text-xs uppercase text-slate-400">{t('hubspot.last_sync')}</Text>
                            <Text className="mt-2 font-medium">{integration?.last_sync_at || '—'}</Text>
                        </div>
                    </div>

                    <ScopeGate apiMeta={api_meta} authSource={integration?.auth_source} connected={connected}>
                        {account && (
                            <div className="rounded-xl border border-slate-100 p-4">
                                <Text className="mb-2 font-medium">{t('hubspot.account_health')}</Text>
                                <dl className="grid gap-2 sm:grid-cols-2 text-sm">
                                    <div><span className="text-slate-400">{t('hubspot.account_timezone')}</span> · {account.utcOffset || account.timeZone || '—'}</div>
                                    <div><span className="text-slate-400">{t('hubspot.account_currency')}</span> · {account.companyCurrency || '—'}</div>
                                    <div><span className="text-slate-400">{t('hubspot.account_ui_domain')}</span> · {account.uiDomain || '—'}</div>
                                    <div><span className="text-slate-400">{t('hubspot.account_data_hosting')}</span> · {account.dataHostingLocation || '—'}</div>
                                </dl>
                            </div>
                        )}
                    </ScopeGate>

                    <div>
                        <Text className="mb-2 font-medium">{t('hubspot.scopes_matrix')}</Text>
                        <Text className="mb-3 text-sm text-slate-500">
                            {t('hubspot.scopes_matrix_hint', { granted: grantedCount, required: requiredCount })}
                        </Text>
                        <div className="flex flex-wrap gap-2">
                            {required.map((scope) => (
                                <Badge key={scope} color={granted.includes(scope) ? 'emerald' : 'zinc'}>
                                    {scope}
                                </Badge>
                            ))}
                            {optional.map((scope) => (
                                <Badge key={`opt-${scope}`} color={granted.includes(scope) ? 'emerald' : 'zinc'}>
                                    {scope} ({t('hubspot.optional')})
                                </Badge>
                            ))}
                        </div>
                    </div>

                    <div>
                        <Text className="mb-2 font-medium">{t('hubspot.crm_catalog')}</Text>
                        {object_types.length === 0 ? (
                            <Text className="text-sm text-slate-500">{t('hubspot.crm_catalog_empty')}</Text>
                        ) : (
                            <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                {object_types.map((type) => (
                                    <Link
                                        key={type.slug}
                                        href={`/settings/integrations/hubspot/objects/${type.slug}`}
                                        className="rounded-xl border border-slate-100 px-3 py-3 text-sm transition hover:border-cyan-200 hover:bg-cyan-50/40"
                                    >
                                        <div className="font-medium text-slate-800">{t(type.label_key)}</div>
                                        <div className="text-xs text-slate-400">{type.object_type_id}</div>
                                    </Link>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link href="/settings/integrations/hubspot/voice-sync">
                            <Button outline type="button">{t('hubspot.modules.voice-sync')}</Button>
                        </Link>
                        <Link href="/settings/integrations/hubspot/modules/webhooks">
                            <Button outline type="button">{t('hubspot.modules.webhooks')}</Button>
                        </Link>
                        {granted.includes('crm.objects.contacts.read') && (
                            <Link href="/settings/integrations/hubspot/search">
                                <Button outline type="button">{t('hubspot.modules.search')}</Button>
                            </Link>
                        )}
                    </div>
                </div>
            </HubSpotConsoleLayout>
        </>
    );
}
