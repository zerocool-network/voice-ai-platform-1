import { Button } from '@/Components/catalyst/button';
import { Plug } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';

export default function ConnectTwilioButton({ href, disabled }) {
    const { t } = useTranslation();

    return (
        <Button outline href={href} disabled={disabled}>
            <Plug className="size-4" />
            {t('ui.connect_twilio_account')}
        </Button>
    );
}
