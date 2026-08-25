import { Button } from '@/Components/catalyst/button';
import { Field, FieldGroup, Label } from '@/Components/catalyst/fieldset';
import { Subheading } from '@/Components/catalyst/heading';
import { Input } from '@/Components/catalyst/input';
import { Select } from '@/Components/catalyst/select';
import { Text } from '@/Components/catalyst/text';
import { useTranslation } from '@/hooks/useTranslation';
import { useForm } from '@inertiajs/react';

const ASSOCIATION_TYPES = ['contacts', 'companies', 'deals', 'tickets', 'calls', 'notes', 'tasks'];

export default function AssociationPicker({ objectType, recordId, onDone }) {
    const { t } = useTranslation();
    const { data, setData, post, processing } = useForm({
        to_object_type: 'contacts',
        to_id: '',
        association_type_id: 1,
    });

    return (
        <div className="space-y-4 rounded-2xl bg-zinc-50 p-4 ring-1 ring-zinc-950/5 dark:bg-white/2.5 dark:ring-white/10">
            <div>
                <Subheading>{t('hubspot.link_association')}</Subheading>
                <Text className="mt-1">{t('hubspot.association_picker_hint')}</Text>
            </div>
            <FieldGroup>
                <Field>
                    <Label>{t('hubspot.associate_to_type')}</Label>
                    <Select value={data.to_object_type} onChange={(e) => setData('to_object_type', e.target.value)}>
                        {ASSOCIATION_TYPES.map((type) => (
                            <option key={type} value={type}>{type}</option>
                        ))}
                    </Select>
                </Field>
                <Field>
                    <Label>{t('hubspot.associate_to_id')}</Label>
                    <Input
                        value={data.to_id}
                        onChange={(e) => setData('to_id', e.target.value)}
                        placeholder={t('hubspot.associate_to_id_placeholder')}
                    />
                </Field>
            </FieldGroup>
            <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <Button
                    type="button"
                    outline
                    color="red"
                    disabled={processing || !data.to_id}
                    onClick={() => post(`/settings/integrations/hubspot/objects/${objectType}/${recordId}/dissociate`, { onSuccess: onDone })}
                >
                    {t('hubspot.unlink_association')}
                </Button>
                <Button
                    type="button"
                    disabled={processing || !data.to_id}
                    onClick={() => post(`/settings/integrations/hubspot/objects/${objectType}/${recordId}/associate`, { onSuccess: onDone })}
                >
                    {t('hubspot.link_association')}
                </Button>
            </div>
        </div>
    );
}
