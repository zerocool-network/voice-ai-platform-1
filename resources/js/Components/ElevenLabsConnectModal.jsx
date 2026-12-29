import { Dialog, DialogTitle, DialogDescription, DialogBody, DialogActions } from '@/Components/catalyst/dialog';
import { Button } from '@/Components/catalyst/button';
import { Field, Label, ErrorMessage } from '@/Components/catalyst/fieldset';
import { Input } from '@/Components/catalyst/input';
import { useState } from 'react';
import { Eye, EyeOff, Loader2 } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';

export default function ElevenLabsConnectModal({ open, onClose, onConnected, reconnect = false }) {
    const { t } = useTranslation();
    const [apiKey, setApiKey] = useState('');
    const [showKey, setShowKey] = useState(false);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);

    async function handleConnect() {
        if (apiKey.trim().length < 20) {
            setError(t('ui.elevenlabs_enter_key'));
            return;
        }

        setLoading(true);
        setError('');
        try {
            const res = await fetch('/settings/elevenlabs/connect', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ api_key: apiKey }),
            });
            const data = await res.json();
            if (data.success) {
                onConnected(data.account);
                onClose();
                setApiKey('');
            } else {
                setError(data.error || t('ui.elevenlabs_connect_failed_generic'));
            }
        } catch {
            setError(t('ui.elevenlabs_network_error'));
        } finally {
            setLoading(false);
        }
    }

    return (
        <Dialog open={open} onClose={onClose} size="lg">
            <DialogTitle>{reconnect ? t('ui.elevenlabs_update_title') : t('ui.elevenlabs_connect_title')}</DialogTitle>
            <DialogDescription>{t('ui.elevenlabs_connect_desc')}</DialogDescription>
            <DialogBody>
                <Field>
                    <Label>{t('ui.elevenlabs_api_key')}</Label>
                    <div className="relative">
                        <Input
                            type={showKey ? 'text' : 'password'}
                            value={apiKey}
                            onChange={(e) => setApiKey(e.target.value)}
                            placeholder={t('ui.elevenlabs_placeholder')}
                            className="pr-10"
                        />
                        <button
                            type="button"
                            onClick={() => setShowKey(!showKey)}
                            className="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400"
                            aria-label={t('ui.elevenlabs_api_key')}
                        >
                            {showKey ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
                        </button>
                    </div>
                    {error && <ErrorMessage>{error}</ErrorMessage>}
                </Field>
            </DialogBody>
            <DialogActions>
                <Button outline onClick={onClose}>{t('ui.cancel')}</Button>
                <Button onClick={handleConnect} disabled={loading || apiKey.length < 20}>
                    {loading ? <Loader2 className="size-4 animate-spin" /> : t('ui.elevenlabs_test_connect')}
                </Button>
            </DialogActions>
        </Dialog>
    );
}
