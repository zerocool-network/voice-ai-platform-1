import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PageHeader from '@/Components/PageHeader';
import HubSpotStatusBadge from '@/Components/HubSpot/HubSpotStatusBadge';
import { GROUP_LABEL_KEYS } from '@/Components/HubSpot/navigation';
import { Text } from '@/Components/catalyst/text';
import { useTranslation } from '@/hooks/useTranslation';
import { Link, usePage } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { useState } from 'react';

const DEFAULT_OPEN_GROUPS = new Set(['overview', 'crm']);

function pathOnly(url) {
    return (url || '').split('?')[0];
}

function hrefMatchesPath(path, href) {
    if (path === href) {
        return true;
    }

    return path.startsWith(`${href}/`);
}

/**
 * Longest-prefix active match across all nav hrefs.
 * Overview (`/settings/integrations/hubspot`) only wins on exact path —
 * child routes prefer longer matches like `/objects/contacts`.
 */
export function resolveActiveNavHref(url, hrefs) {
    const path = pathOnly(url);
    let best = null;

    for (const href of hrefs) {
        if (!hrefMatchesPath(path, href)) {
            continue;
        }

        if (!best || href.length > best.length) {
            best = href;
        }
    }

    return best;
}

export default function HubSpotConsoleLayout({ title, subtitle, integration, nav = [], children }) {
    const { t } = useTranslation();
    const { url } = usePage();

    const allHrefs = nav.flatMap((group) => group.items.map((item) => item.href));
    const activeHref = resolveActiveNavHref(url, allHrefs);

    const activeGroupKeys = new Set();
    for (const group of nav) {
        if (group.items.some((item) => item.href === activeHref)) {
            activeGroupKeys.add(group.group);
        }
    }

    const [openGroups, setOpenGroups] = useState(() => {
        const initial = new Set(DEFAULT_OPEN_GROUPS);
        for (const key of activeGroupKeys) {
            initial.add(key);
        }
        return initial;
    });

    const isGroupOpen = (groupKey) => openGroups.has(groupKey) || activeGroupKeys.has(groupKey);

    const toggleGroup = (groupKey) => {
        setOpenGroups((prev) => {
            const next = new Set(prev);
            if (next.has(groupKey)) {
                next.delete(groupKey);
            } else {
                next.add(groupKey);
            }
            return next;
        });
    };

    return (
        <AuthenticatedLayout>
            <div className="space-y-6">
                <PageHeader
                    title={title || t('integrations.hubspot_title')}
                    subtitle={subtitle || t('hubspot.console_subtitle')}
                />

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/70 bg-white px-5 py-4 shadow-card">
                    <div className="space-y-1">
                        <Text className="font-medium">{t('integrations.status')}</Text>
                        <HubSpotStatusBadge
                            connected={integration?.is_connected}
                            status={integration?.status}
                            authSource={integration?.auth_source}
                        />
                    </div>
                    {integration?.portal_id && (
                        <Text className="text-sm text-slate-500">{t('hubspot.portal')} {integration.portal_id}</Text>
                    )}
                </div>

                <div className="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
                    <aside className="h-fit max-h-[75vh] overflow-y-auto rounded-2xl border border-slate-200/70 bg-white p-3 shadow-card">
                        <nav className="space-y-1">
                            {nav.map((group) => {
                                const open = isGroupOpen(group.group);
                                const label = t(GROUP_LABEL_KEYS[group.group] || `hubspot.groups.${group.group}`);

                                return (
                                    <div key={group.group}>
                                        <button
                                            type="button"
                                            onClick={() => toggleGroup(group.group)}
                                            aria-expanded={open}
                                            className="flex w-full items-center gap-1.5 rounded-lg px-2 py-1.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400 hover:bg-slate-50 hover:text-slate-600"
                                        >
                                            <ChevronDown
                                                className={`size-3.5 shrink-0 transition-transform duration-150 ${open ? 'rotate-0' : '-rotate-90'}`}
                                            />
                                            <span className="truncate">{label}</span>
                                        </button>
                                        {open && (
                                            <ul className="mt-0.5 space-y-0.5 pb-2">
                                                {group.items.map((item) => {
                                                    const active = item.href === activeHref;
                                                    return (
                                                        <li key={item.key}>
                                                            <Link
                                                                href={item.href}
                                                                className={`relative block rounded-lg py-1.5 pl-4 pr-2.5 text-sm transition ${
                                                                    active
                                                                        ? 'bg-cyan-50 font-medium text-cyan-700'
                                                                        : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                                                                }`}
                                                            >
                                                                {active && (
                                                                    <span className="absolute left-0.5 top-1/2 h-4 w-0.5 -translate-y-1/2 rounded-full bg-cyan-500" />
                                                                )}
                                                                {t(item.label_key)}
                                                            </Link>
                                                        </li>
                                                    );
                                                })}
                                            </ul>
                                        )}
                                    </div>
                                );
                            })}
                        </nav>
                    </aside>

                    <main className="min-w-0 rounded-2xl border border-slate-200/70 bg-white p-5 shadow-card sm:p-6">
                        {children}
                    </main>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
