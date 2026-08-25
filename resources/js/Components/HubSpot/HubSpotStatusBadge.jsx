import { Badge } from '@/Components/catalyst/badge';
import { useTranslation } from '@/hooks/useTranslation';

export default function HubSpotStatusBadge({ connected, status, authSource }) {
    const { t } = useTranslation();
    const color = connected ? 'emerald' : status === 'error' ? 'red' : 'zinc';
    const statusLabel = status === 'error'
        ? t('hubspot.status_error')
        : connected
            ? t('hubspot.status_connected')
            : t('hubspot.status_disconnected');

    return (
        <span className="inline-flex items-center gap-2">
            <Badge color={color}>{statusLabel}</Badge>
            {authSource && (
                <Badge color="zinc">{t('hubspot.auth_source')}: {authSource}</Badge>
            )}
        </span>
    );
}
