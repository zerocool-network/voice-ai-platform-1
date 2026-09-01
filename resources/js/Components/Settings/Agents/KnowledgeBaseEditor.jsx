import { useEffect, useState } from 'react';
import axios from 'axios';
import { BookOpen, FileText, Link2, Loader2, Plus, Type } from 'lucide-react';
import { Input } from '@/Components/catalyst/input';
import { Button } from '@/Components/catalyst/button';
import { Textarea } from '@/Components/catalyst/textarea';
import { Checkbox, CheckboxField } from '@/Components/catalyst/checkbox';
import { Label } from '@/Components/catalyst/fieldset';
import { useTranslation } from '@/hooks/useTranslation';
import { knowledgeBaseIndex, knowledgeBaseStoreFile, knowledgeBaseStoreUrl, knowledgeBaseStoreText } from '@/actions/App/Http/Controllers/Web/ElevenLabsAgentController';

const TYPE_ICONS = { file: FileText, url: Link2, text: Type };

export default function KnowledgeBaseEditor({ value, ragEnabled, onChange, onRagChange }) {
    const { t } = useTranslation();
    const selected = value || [];
    const [documents, setDocuments] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [urlInput, setUrlInput] = useState('');
    const [textInput, setTextInput] = useState('');
    const [adding, setAdding] = useState(false);

    useEffect(() => {
        let cancelled = false;
        axios.get(knowledgeBaseIndex().url)
            .then(({ data }) => { if (!cancelled) setDocuments(data.documents || []); })
            .catch((e) => { if (!cancelled) setError(e.response?.data?.message || e.message); })
            .finally(() => { if (!cancelled) setLoading(false); });
        return () => { cancelled = true; };
    }, []);

    function isSelected(id) {
        return selected.some((doc) => doc.id === id);
    }

    function toggle(doc, checked) {
        if (checked) {
            onChange([...selected, { id: doc.id, name: doc.name, type: doc.type }]);
        } else {
            onChange(selected.filter((d) => d.id !== doc.id));
        }
    }

    function addDocument(created, type) {
        const doc = { id: created.id, name: created.name, type };
        setDocuments((prev) => [doc, ...prev]);
        onChange([...selected, { id: doc.id, name: doc.name, type: doc.type }]);
    }

    async function submitUrl() {
        if (!urlInput.trim()) return;
        setAdding(true);
        setError(null);
        try {
            const { data } = await axios.post(knowledgeBaseStoreUrl().url, { url: urlInput.trim() });
            addDocument(data, 'url');
            setUrlInput('');
        } catch (e) {
            setError(e.response?.data?.message || e.message);
        } finally {
            setAdding(false);
        }
    }

    async function submitText() {
        if (!textInput.trim()) return;
        setAdding(true);
        setError(null);
        try {
            const { data } = await axios.post(knowledgeBaseStoreText().url, { text: textInput.trim() });
            addDocument(data, 'text');
            setTextInput('');
        } catch (e) {
            setError(e.response?.data?.message || e.message);
        } finally {
            setAdding(false);
        }
    }

    async function submitFile(e) {
        const file = e.target.files?.[0];
        if (!file) return;
        setAdding(true);
        setError(null);
        const form = new FormData();
        form.append('file', file);
        try {
            const { data } = await axios.post(knowledgeBaseStoreFile().url, form);
            addDocument(data, 'file');
        } catch (err) {
            setError(err.response?.data?.message || err.message);
        } finally {
            setAdding(false);
            e.target.value = '';
        }
    }

    return (
        <div className="space-y-4">
            {error && (
                <p className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-600">{error}</p>
            )}

            <div className="rounded-xl border border-amber-200/70 bg-amber-50/40 p-3">
                {loading ? (
                    <div className="flex items-center gap-2 py-2 text-xs text-amber-600">
                        <Loader2 className="size-3.5 animate-spin" /> {t('ui.agents_kb_loading')}
                    </div>
                ) : documents.length === 0 ? (
                    <p className="px-1 py-2 text-xs text-amber-600/70">{t('ui.agents_kb_empty')}</p>
                ) : (
                    <div className="max-h-48 space-y-1 overflow-y-auto">
                        {documents.map((doc) => {
                            const Icon = TYPE_ICONS[doc.type] || BookOpen;
                            return (
                                <div key={doc.id} className="flex items-center gap-2 rounded-lg bg-white/70 px-2 py-1.5">
                                    <CheckboxField className="min-w-0 flex-1">
                                        <Checkbox checked={isSelected(doc.id)} onChange={(checked) => toggle(doc, checked)} color="amber" />
                                        <Label className="flex min-w-0 items-center gap-1.5 truncate">
                                            <Icon className="size-3 shrink-0 text-amber-500" />
                                            <span className="truncate">{doc.name}</span>
                                        </Label>
                                    </CheckboxField>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>

            <div className="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_auto]">
                <Input value={urlInput} onChange={(e) => setUrlInput(e.target.value)} placeholder="https://docs.example.com/guide" disabled={adding} />
                <Button outline type="button" onClick={submitUrl} disabled={adding || !urlInput.trim()}>
                    <Plus className="size-3.5" /> {t('ui.agents_kb_add_url')}
                </Button>
            </div>

            <div className="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_auto]">
                <Textarea value={textInput} onChange={(e) => setTextInput(e.target.value)} rows={2} placeholder={t('ui.agents_kb_text_placeholder')} disabled={adding} />
                <Button outline type="button" onClick={submitText} disabled={adding || !textInput.trim()} className="self-start">
                    <Plus className="size-3.5" /> {t('ui.agents_kb_add_text')}
                </Button>
            </div>

            <label className="flex w-fit cursor-pointer items-center gap-2 text-xs font-medium text-amber-700 hover:text-amber-800">
                <Plus className="size-3.5" /> {t('ui.agents_kb_add_file')}
                <input type="file" className="hidden" onChange={submitFile} disabled={adding} />
            </label>

            <CheckboxField>
                <Checkbox checked={!!ragEnabled} onChange={onRagChange} color="amber" />
                <Label>{t('ui.agents_kb_rag_enabled')}</Label>
            </CheckboxField>
        </div>
    );
}
