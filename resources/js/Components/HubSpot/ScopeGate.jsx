import { Button } from '@/Components/catalyst/button';
import { Text } from '@/Components/catalyst/text';
import { useTranslation } from '@/hooks/useTranslation';
import { router } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';

function MigrateToOauthButton({ label }) {
    return (
        <Button type="button" onClick={() => router.post('/settings/integrations/hubspot/connect')}>
            {label}
        </Button>
    );
}

function MissingScopesList({ scopes }) {
    if (!Array.isArray(scopes) || scopes.length === 0) {
        return null;
    }

    return (
        <ul className="list-inside list-disc space-y-1 font-mono text-sm text-rose-800">
            {scopes.map((scope) => (
                <li key={scope}>{scope}</li>
            ))}
        </ul>
    );
}

export default function ScopeGate({ apiMeta, authSource, children, connected }) {
    const { t } = useTranslation();
    const isCli = authSource === 'hubspot_cli';
    const missingScopes = Array.isArray(apiMeta?.missing_scopes) ? apiMeta.missing_scopes : [];

    if (!connected) {
        return (
            <div className="rounded-xl border border-amber-200 bg-amber-50 p-6">
                <div className="flex items-start gap-3">
                    <ShieldAlert className="mt-0.5 size-5 text-amber-700" />
                    <div className="space-y-3">
                        <Text className="font-medium text-amber-900">{t('hubspot.not_connected_title')}</Text>
                        <Text className="text-amber-800">{t('hubspot.not_connected_body')}</Text>
                        <MigrateToOauthButton label={t('integrations.connect_oauth')} />
                    </div>
                </div>
            </div>
        );
    }

    if (apiMeta?.missing_scope) {
        return (
            <div className="rounded-xl border border-rose-200 bg-rose-50 p-6">
                <div className="flex items-start gap-3">
                    <ShieldAlert className="mt-0.5 size-5 text-rose-700" />
                    <div className="space-y-3">
                        <Text className="font-medium text-rose-900">
                            {isCli ? t('hubspot.cli_scope_missing_title') : t('hubspot.scope_missing_title')}
                        </Text>
                        <Text className="text-rose-800">
                            {apiMeta.error || (isCli ? t('hubspot.cli_scope_missing_body') : t('hubspot.scope_missing_body'))}
                        </Text>
                        {missingScopes.length > 0 && (
                            <div className="space-y-2">
                                <Text className="text-sm font-medium text-rose-900">
                                    {t('hubspot.missing_scopes_label')}
                                </Text>
                                <MissingScopesList scopes={missingScopes} />
                                {!isCli && (
                                    <Text className="text-sm text-rose-700">{t('hubspot.scope_missing_app_hint')}</Text>
                                )}
                            </div>
                        )}
                        {isCli && (
                            <Text className="text-sm text-rose-700">{t('hubspot.cli_scope_missing_hint')}</Text>
                        )}
                        <MigrateToOauthButton
                            label={isCli ? t('hubspot.migrate_to_oauth') : t('hubspot.reconnect')}
                        />
                    </div>
                </div>
            </div>
        );
    }

    if (apiMeta?.rate_limited) {
        return (
            <div className="rounded-xl border border-amber-200 bg-amber-50 p-6">
                <Text className="font-medium text-amber-900">{t('hubspot.rate_limited_title')}</Text>
                <Text className="mt-1 text-amber-800">{apiMeta.error}</Text>
            </div>
        );
    }

    if (apiMeta && apiMeta.ok === false && apiMeta.error) {
        return (
            <div className="space-y-4">
                <div className="rounded-xl border border-red-200 bg-red-50 p-4">
                    <div className="flex items-start gap-3">
                        <ShieldAlert className="mt-0.5 size-5 shrink-0 text-red-700" />
                        <div className="space-y-3">
                            <Text className="font-medium text-red-900">{t('hubspot.api_error')}</Text>
                            <Text className="text-red-800">{apiMeta.error}</Text>
                            {isCli && (
                                <>
                                    <Text className="text-sm text-red-700">{t('hubspot.cli_api_error_hint')}</Text>
                                    <MigrateToOauthButton label={t('hubspot.migrate_to_oauth')} />
                                </>
                            )}
                        </div>
                    </div>
                </div>
                {children}
            </div>
        );
    }

    return children;
}
