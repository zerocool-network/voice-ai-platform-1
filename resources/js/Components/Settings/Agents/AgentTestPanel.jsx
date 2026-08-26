import { useState, useCallback, useEffect, useRef } from 'react';
import axios from 'axios';
import { ConversationProvider, useConversation } from '@elevenlabs/react';
import { Mic, PhoneOff, Loader2, AlertCircle } from 'lucide-react';
import { Button } from '@/Components/catalyst/button';
import { useTranslation } from '@/hooks/useTranslation';
import { signedUrl } from '@/actions/App/Http/Controllers/Web/ElevenLabsAgentController';

function TestSession({ signedUrl: wsUrl }) {
    const { t } = useTranslation();
    const [messages, setMessages] = useState([]);
    const started = useRef(false);

    const conversation = useConversation({
        onMessage: ({ message, role }) => setMessages((prev) => [...prev, { message, role }]),
        onError: (message) => setMessages((prev) => [...prev, { message: `Error: ${message}`, role: 'ai' }]),
    });

    useEffect(() => {
        if (started.current) return;
        started.current = true;
        conversation.startSession({ signedUrl: wsUrl });
    }, [conversation, wsUrl]);

    const connected = conversation.status === 'connected';
    const connecting = conversation.status === 'connecting';

    return (
        <div className="rounded-xl border border-cyan-200 bg-cyan-50/40 p-3">
            <div className="flex items-center justify-between gap-2">
                <div className="flex items-center gap-2">
                    <span className={`size-2 rounded-full ${connected ? 'bg-emerald-500' : connecting ? 'bg-amber-400' : 'bg-slate-300'}`} />
                    <span className="text-xs font-medium text-slate-600">
                        {connected ? t('ui.agents_test_connected') : connecting ? t('ui.agents_test_connecting') : t('ui.agents_test_idle')}
                        {connected && conversation.isSpeaking ? ` — ${t('ui.agents_test_speaking')}` : ''}
                    </span>
                </div>
                {connected && (
                    <Button color="red" outline onClick={() => conversation.endSession()}>
                        <PhoneOff className="size-3.5" /> {t('ui.agents_test_end')}
                    </Button>
                )}
            </div>

            {messages.length > 0 && (
                <div className="mt-3 max-h-40 space-y-1.5 overflow-y-auto rounded-lg bg-white/70 p-2.5 text-xs">
                    {messages.map((m, i) => (
                        <p key={i} className={m.role === 'user' ? 'text-slate-700' : 'text-cyan-700'}>
                            <span className="font-semibold">{m.role === 'user' ? t('ui.agents_test_you') : t('ui.agents_test_agent')}:</span> {m.message}
                        </p>
                    ))}
                </div>
            )}
        </div>
    );
}

export default function AgentTestPanel({ agentId }) {
    const { t } = useTranslation();
    const [connecting, setConnecting] = useState(false);
    const [error, setError] = useState(null);
    const [wsUrl, setWsUrl] = useState(null);

    const start = useCallback(async () => {
        setError(null);
        setConnecting(true);
        try {
            const { data } = await axios.post(signedUrl({ agent: agentId }).url);
            if (!data.signed_url) {
                throw new Error(t('ui.agents_test_no_signed_url'));
            }
            setWsUrl(data.signed_url);
        } catch (e) {
            setError(e.response?.data?.message || e.message);
        } finally {
            setConnecting(false);
        }
    }, [agentId, t]);

    if (!wsUrl) {
        return (
            <div className="rounded-xl border border-dashed border-cyan-300 bg-cyan-50/30 p-4 text-center">
                <Button outline onClick={start} disabled={connecting}>
                    {connecting ? <Loader2 className="size-3.5 animate-spin" /> : <Mic className="size-3.5" />}
                    {connecting ? t('ui.agents_test_connecting') : t('ui.agents_test_start')}
                </Button>
                {error && (
                    <p className="mt-2 flex items-center justify-center gap-1 text-xs text-red-500">
                        <AlertCircle className="size-3.5" /> {error}
                    </p>
                )}
            </div>
        );
    }

    return (
        <ConversationProvider>
            <TestSession signedUrl={wsUrl} />
        </ConversationProvider>
    );
}
