import { Button } from '@/Components/catalyst/button';
import { Dialog, DialogActions, DialogDescription, DialogTitle } from '@/Components/catalyst/dialog';
import { useTranslation } from '@/hooks/useTranslation';

export default function ConfirmDialog({ open, onClose, onConfirm, title, description, confirming = false }) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onClose={onClose} size="sm">
            <DialogTitle>{title}</DialogTitle>
            <DialogDescription>{description}</DialogDescription>
            <DialogActions>
                <Button plain type="button" onClick={onClose} disabled={confirming}>
                    {t('hubspot.cancel')}
                </Button>
                <Button color="red" type="button" disabled={confirming} onClick={onConfirm}>
                    {confirming ? t('hubspot.confirming') : t('hubspot.confirm')}
                </Button>
            </DialogActions>
        </Dialog>
    );
}
