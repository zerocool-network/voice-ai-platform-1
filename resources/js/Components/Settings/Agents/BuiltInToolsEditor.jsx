import { PhoneOff, Languages, Voicemail, PhoneForwarded } from 'lucide-react';
import { Checkbox, CheckboxField } from '@/Components/catalyst/checkbox';
import { Label, Description } from '@/Components/catalyst/fieldset';
import { Input } from '@/Components/catalyst/input';
import { useTranslation } from '@/hooks/useTranslation';

const OPTIONS = [
    { key: 'end_call', icon: PhoneOff, labelKey: 'ui.agents_builtin_end_call', descKey: 'ui.agents_builtin_end_call_desc' },
    { key: 'language_detection', icon: Languages, labelKey: 'ui.agents_builtin_language_detection', descKey: 'ui.agents_builtin_language_detection_desc' },
    { key: 'voicemail_detection', icon: Voicemail, labelKey: 'ui.agents_builtin_voicemail_detection', descKey: 'ui.agents_builtin_voicemail_detection_desc' },
    { key: 'transfer_to_number', icon: PhoneForwarded, labelKey: 'ui.agents_builtin_transfer', descKey: 'ui.agents_builtin_transfer_desc' },
];

export default function BuiltInToolsEditor({ value, onChange }) {
    const { t } = useTranslation();
    const v = value || {};

    function toggle(key, checked) {
        onChange({ ...v, [key]: checked });
    }

    return (
        <div className="space-y-3">
            {OPTIONS.map(({ key, icon: Icon, labelKey, descKey }) => (
                <div key={key} className="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
                    <CheckboxField>
                        <Checkbox checked={!!v[key]} onChange={(checked) => toggle(key, checked)} color="purple" />
                        <Label className="flex items-center gap-1.5">
                            <Icon className="size-3.5 text-purple-500" />
                            {t(labelKey)}
                        </Label>
                        <Description>{t(descKey)}</Description>
                    </CheckboxField>
                    {key === 'transfer_to_number' && v.transfer_to_number && (
                        <Input
                            className="mt-2"
                            value={v.transfer_number || ''}
                            onChange={(e) => onChange({ ...v, transfer_number: e.target.value })}
                            placeholder="+34600000000"
                        />
                    )}
                </div>
            ))}
        </div>
    );
}
