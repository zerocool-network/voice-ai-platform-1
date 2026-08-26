import { ShieldAlert, ShieldBan } from 'lucide-react';
import { Checkbox, CheckboxField } from '@/Components/catalyst/checkbox';
import { Label, Description } from '@/Components/catalyst/fieldset';
import { useTranslation } from '@/hooks/useTranslation';

const CATEGORIES = ['harassment', 'profanity', 'sexual', 'violence', 'self_harm', 'medical_and_legal'];

export default function GuardrailsEditor({ value, onChange }) {
    const { t } = useTranslation();
    const v = value || {};
    const content = v.content || {};

    function toggleTop(key, checked) {
        onChange({ ...v, [key]: checked });
    }

    function toggleCategory(category, patch) {
        onChange({
            ...v,
            content: {
                ...content,
                [category]: { ...(content[category] || { enabled: false, threshold: 0.3 }), ...patch },
            },
        });
    }

    return (
        <div className="space-y-4">
            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                <div className="rounded-xl border border-rose-200 bg-rose-50/50 px-3 py-2.5">
                    <CheckboxField>
                        <Checkbox checked={!!v.focus} onChange={(checked) => toggleTop('focus', checked)} color="rose" />
                        <Label className="flex items-center gap-1.5">
                            <ShieldAlert className="size-3.5 text-rose-500" />
                            {t('ui.agents_guardrail_focus')}
                        </Label>
                        <Description>{t('ui.agents_guardrail_focus_desc')}</Description>
                    </CheckboxField>
                </div>
                <div className="rounded-xl border border-rose-200 bg-rose-50/50 px-3 py-2.5">
                    <CheckboxField>
                        <Checkbox checked={!!v.prompt_injection} onChange={(checked) => toggleTop('prompt_injection', checked)} color="rose" />
                        <Label className="flex items-center gap-1.5">
                            <ShieldBan className="size-3.5 text-rose-500" />
                            {t('ui.agents_guardrail_prompt_injection')}
                        </Label>
                        <Description>{t('ui.agents_guardrail_prompt_injection_desc')}</Description>
                    </CheckboxField>
                </div>
            </div>

            <div>
                <p className="mb-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                    {t('ui.agents_guardrail_content_categories')}
                </p>
                <div className="space-y-2">
                    {CATEGORIES.map((category) => {
                        const cfg = content[category] || {};
                        return (
                            <div key={category} className="flex items-center gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2">
                                <CheckboxField className="min-w-0 flex-1">
                                    <Checkbox
                                        checked={!!cfg.enabled}
                                        onChange={(checked) => toggleCategory(category, { enabled: checked })}
                                        color="rose"
                                    />
                                    <Label className="truncate capitalize">{t(`ui.agents_guardrail_category_${category}`)}</Label>
                                </CheckboxField>
                                {cfg.enabled && (
                                    <div className="flex shrink-0 items-center gap-1.5">
                                        <input
                                            type="range"
                                            min="0"
                                            max="1"
                                            step="0.05"
                                            value={cfg.threshold ?? 0.3}
                                            onChange={(e) => toggleCategory(category, { threshold: parseFloat(e.target.value) })}
                                            className="w-20 accent-rose-500"
                                        />
                                        <span className="w-8 text-right text-[11px] tabular-nums text-slate-500">{(cfg.threshold ?? 0.3).toFixed(2)}</span>
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}
