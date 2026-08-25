import { Checkbox, CheckboxField } from '@/Components/catalyst/checkbox';
import { Description, ErrorMessage, Field, Label } from '@/Components/catalyst/fieldset';
import { Input } from '@/Components/catalyst/input';
import { Select } from '@/Components/catalyst/select';
import { Textarea } from '@/Components/catalyst/textarea';
import { useTranslation } from '@/hooks/useTranslation';
import RichTextEditor, { isRichTextProperty } from './RichTextEditor';

export default function PropertyEditor({ name, label, type = 'string', value, onChange, options = [], error = null }) {
    const { t } = useTranslation();
    const fieldType = (type || 'string').toLowerCase();
    const displayLabel = label || name;
    const showInternalName = Boolean(label && label !== name);
    const invalid = error ? true : undefined;

    if (fieldType === 'bool' || fieldType === 'boolean' || fieldType === 'checkbox') {
        return (
            <div className="space-y-2">
                <CheckboxField>
                    <Checkbox checked={Boolean(value)} onChange={(checked) => onChange(name, checked)} />
                    <Label>{displayLabel}</Label>
                    {showInternalName && <Description>{name}</Description>}
                </CheckboxField>
                {error && <ErrorMessage>{error}</ErrorMessage>}
            </div>
        );
    }

    if ((fieldType === 'enumeration' || fieldType === 'select') && options.length > 0) {
        return (
            <Field>
                <Label>{displayLabel}</Label>
                {showInternalName && <Description>{name}</Description>}
                <Select value={value ?? ''} onChange={(e) => onChange(name, e.target.value)} invalid={invalid}>
                    <option value="">—</option>
                    {options.map((opt) => (
                        <option key={opt.value || opt} value={opt.value || opt}>{opt.label || opt.value || opt}</option>
                    ))}
                </Select>
                {error && <ErrorMessage>{error}</ErrorMessage>}
            </Field>
        );
    }

    if (isRichTextProperty(name, fieldType)) {
        return (
            <Field>
                <Label>{displayLabel}</Label>
                {showInternalName && <Description>{name}</Description>}
                <RichTextEditor
                    value={value ?? ''}
                    onChange={(html) => onChange(name, html)}
                    placeholder={t('hubspot.rich_text_placeholder')}
                    invalid={Boolean(error)}
                />
                {error && <ErrorMessage>{error}</ErrorMessage>}
            </Field>
        );
    }

    if (fieldType === 'textarea') {
        return (
            <Field>
                <Label>{displayLabel}</Label>
                {showInternalName && <Description>{name}</Description>}
                <Textarea rows={4} value={value ?? ''} onChange={(e) => onChange(name, e.target.value)} invalid={invalid} />
                {error && <ErrorMessage>{error}</ErrorMessage>}
            </Field>
        );
    }

    const inputType = fieldType === 'number'
        ? 'number'
        : fieldType === 'datetime' || fieldType === 'date'
            ? (fieldType === 'date' ? 'date' : 'datetime-local')
            : fieldType === 'email'
                ? 'email'
                : fieldType === 'phone' || fieldType === 'phonenumber'
                    ? 'tel'
                    : 'text';

    return (
        <Field>
            <Label>{displayLabel}</Label>
            {showInternalName && <Description>{name}</Description>}
            <Input
                type={inputType}
                value={value ?? ''}
                onChange={(e) => onChange(name, e.target.value)}
                invalid={invalid}
            />
            {error && <ErrorMessage>{error}</ErrorMessage>}
        </Field>
    );
}
