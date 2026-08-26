import { Plus, Trash2, Wrench } from 'lucide-react';
import { Input } from '@/Components/catalyst/input';
import { Select } from '@/Components/catalyst/select';
import { Button } from '@/Components/catalyst/button';
import { Checkbox, CheckboxField } from '@/Components/catalyst/checkbox';
import { Label } from '@/Components/catalyst/fieldset';
import { useTranslation } from '@/hooks/useTranslation';

const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];
const PARAM_TYPES = ['string', 'number', 'integer', 'boolean'];

function emptyTool() {
    return { name: '', description: '', method: 'POST', url: '', params: [] };
}

function emptyParam() {
    return { name: '', type: 'string', description: '', required: false };
}

export default function WebhookToolsEditor({ tools, onChange }) {
    const { t } = useTranslation();
    const list = tools || [];

    function updateTool(i, patch) {
        onChange(list.map((tool, idx) => (idx === i ? { ...tool, ...patch } : tool)));
    }

    function addTool() {
        onChange([...list, emptyTool()]);
    }

    function removeTool(i) {
        onChange(list.filter((_, idx) => idx !== i));
    }

    function addParam(i) {
        updateTool(i, { params: [...(list[i].params || []), emptyParam()] });
    }

    function updateParam(i, pIdx, patch) {
        const params = (list[i].params || []).map((p, idx) => (idx === pIdx ? { ...p, ...patch } : p));
        updateTool(i, { params });
    }

    function removeParam(i, pIdx) {
        updateTool(i, { params: (list[i].params || []).filter((_, idx) => idx !== pIdx) });
    }

    return (
        <div className="space-y-3">
            {list.length === 0 && (
                <p className="rounded-lg border border-dashed border-slate-200 bg-slate-50/60 px-3 py-3 text-xs text-slate-400">
                    {t('ui.agents_tools_empty')}
                </p>
            )}

            {list.map((tool, i) => (
                <div key={i} className="rounded-xl border border-purple-200/70 bg-purple-50/40 p-3">
                    <div className="flex items-start gap-2">
                        <span className="mt-1.5 flex size-5 shrink-0 items-center justify-center rounded-md bg-purple-500 text-white">
                            <Wrench className="size-3" />
                        </span>
                        <div className="grid flex-1 grid-cols-1 gap-2 sm:grid-cols-[1fr_110px]">
                            <Input
                                value={tool.name}
                                onChange={(e) => updateTool(i, { name: e.target.value })}
                                placeholder={t('ui.agents_tool_name_placeholder')}
                            />
                            <Select value={tool.method} onChange={(e) => updateTool(i, { method: e.target.value })}>
                                {METHODS.map((m) => (
                                    <option key={m} value={m}>{m}</option>
                                ))}
                            </Select>
                        </div>
                        <button
                            type="button"
                            onClick={() => removeTool(i)}
                            className="mt-1 shrink-0 rounded-md p-1 text-red-400 transition-colors hover:bg-red-50 hover:text-red-600"
                        >
                            <Trash2 className="size-3.5" />
                        </button>
                    </div>

                    <div className="mt-2 space-y-2 pl-7">
                        <Input
                            value={tool.description}
                            onChange={(e) => updateTool(i, { description: e.target.value })}
                            placeholder={t('ui.agents_tool_description_placeholder')}
                        />
                        <Input
                            value={tool.url}
                            onChange={(e) => updateTool(i, { url: e.target.value })}
                            placeholder="https://api.example.com/endpoint"
                        />

                        {(tool.params || []).length > 0 && (
                            <div className="space-y-1.5 rounded-lg border border-purple-200/60 bg-white/70 p-2">
                                {tool.params.map((p, pIdx) => (
                                    <div key={pIdx} className="flex items-center gap-1.5">
                                        <Input
                                            value={p.name}
                                            onChange={(e) => updateParam(i, pIdx, { name: e.target.value })}
                                            placeholder={t('ui.agents_param_name')}
                                            className="flex-1"
                                        />
                                        <Select
                                            value={p.type}
                                            onChange={(e) => updateParam(i, pIdx, { type: e.target.value })}
                                            className="w-28"
                                        >
                                            {PARAM_TYPES.map((pt) => (
                                                <option key={pt} value={pt}>{pt}</option>
                                            ))}
                                        </Select>
                                        <CheckboxField className="shrink-0">
                                            <Checkbox
                                                checked={!!p.required}
                                                onChange={(checked) => updateParam(i, pIdx, { required: checked })}
                                                color="purple"
                                            />
                                        </CheckboxField>
                                        <button
                                            type="button"
                                            onClick={() => removeParam(i, pIdx)}
                                            className="shrink-0 p-0.5 text-red-400 hover:text-red-600"
                                        >
                                            <Trash2 className="size-3.5" />
                                        </button>
                                    </div>
                                ))}
                            </div>
                        )}

                        <button
                            type="button"
                            onClick={() => addParam(i)}
                            className="flex items-center gap-1 text-[11px] font-medium text-purple-600 hover:text-purple-700"
                        >
                            <Plus className="size-3" /> {t('ui.agents_add_param')}
                        </button>
                    </div>
                </div>
            ))}

            <Button outline type="button" onClick={addTool} className="w-full justify-center">
                <Plus className="size-3.5" /> {t('ui.agents_add_tool')}
            </Button>
        </div>
    );
}
