import { useEffect, useState } from 'react';
import { Dialog, DialogTitle, DialogDescription, DialogActions } from '@/Components/catalyst/dialog';
import { Button } from '@/Components/catalyst/button';
import { SESSION_EXPIRED_EVENT } from '@/lib/sessionExpiry';
import { useTranslation } from '@/hooks/useTranslation';

export default function SessionExpiredDialog() {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);

    useEffect(() => {
        const handleExpired = () => setOpen(true);

        window.addEventListener(SESSION_EXPIRED_EVENT, handleExpired);

        return () => {
            window.removeEventListener(SESSION_EXPIRED_EVENT, handleExpired);
        };
    }, []);

    return (
        <Dialog open={open} onClose={() => setOpen(false)} size="sm">
            <DialogTitle>{t('ui.session_expired_title')}</DialogTitle>
            <DialogDescription>
                {t('ui.session_expired_body')}
            </DialogDescription>
            <DialogActions>
                <Button outline onClick={() => setOpen(false)}>
                    {t('ui.session_expired_dismiss')}
                </Button>
                <Button onClick={() => window.location.reload()}>
                    {t('ui.session_expired_reload')}
                </Button>
            </DialogActions>
        </Dialog>
    );
}
