import { Button } from '@/Components/catalyst/button';
import { Dialog, DialogActions, DialogBody, DialogDescription, DialogTitle } from '@/Components/catalyst/dialog';
import { ErrorMessage } from '@/Components/catalyst/fieldset';
import { Text } from '@/Components/catalyst/text';
import { useTranslation } from '@/hooks/useTranslation';
import { useForm } from '@inertiajs/react';
import { useEffect, useMemo } from 'react';
import { propertyDisplayName } from './navigation';
import PropertyEditor from './PropertyEditor';
import { isRichTextProperty } from './RichTextEditor';

function buildInitialProperties(propertyDefs, objectType, record) {
    const defs = propertyDefs.length
        ? propertyDefs
        : (objectType?.default_properties || []).map((name) => ({ name }));

    const initial = {};
    defs.slice(0, 12).forEach((def) => {
        const name = def.name || def;
        initial[name] = record?.properties?.[name] ?? '';
    });

    return initial;
}

function isWideProperty(name, type) {
    return isRichTextProperty(name, type) || (type || '').toLowerCase() === 'textarea';
}

export default function ObjectFormModal({ open, onClose, objectType, mode = 'create', record = null, propertyDefs = [] }) {
    const { t } = useTranslation();
    const initial = useMemo(
        () => buildInitialProperties(propertyDefs, objectType, record),
        [propertyDefs, objectType, record],
    );

    const { data, setData, processing, post, patch, errors, reset, clearErrors } = useForm({ properties: initial });

    useEffect(() => {
        if (!open) {
            return;
        }

        setData('properties', buildInitialProperties(propertyDefs, objectType, record));
        clearErrors();
    }, [open, mode, record?.id, objectType?.slug, propertyDefs]);

    const propertyNames = Object.keys(data.properties || {});

    const onChange = (name, value) => {
        setData('properties', { ...data.properties, [name]: value });
    };

    const submit = (e) => {
        e.preventDefault();
        if (mode === 'edit' && record?.id) {
            patch(`/settings/integrations/hubspot/objects/${objectType.slug}/${record.id}`, {
                onSuccess: () => {
                    reset();
                    onClose();
                },
            });
            return;
        }

        post(`/settings/integrations/hubspot/objects/${objectType.slug}`, {
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    };

    const fieldError = (name) => errors[`properties.${name}`] || errors?.properties?.[name];

    return (
        <Dialog
            open={open}
            onClose={onClose}
            size="3xl"
            className="flex max-h-[min(92vh,56rem)] flex-col overflow-hidden !p-0"
        >
            <form onSubmit={submit} className="flex min-h-0 flex-1 flex-col">
                <div className="shrink-0 px-6 pt-6 sm:px-8 sm:pt-8">
                    <DialogTitle>
                        {mode === 'edit' ? t('hubspot.edit_record') : t('hubspot.create_record')}
                    </DialogTitle>
                    <DialogDescription>
                        {mode === 'edit' ? t('hubspot.edit_record_desc') : t('hubspot.create_record_desc')}
                    </DialogDescription>
                </div>
                <DialogBody className="mt-0 min-h-0 flex-1 overflow-y-auto overscroll-contain px-6 py-6 [scrollbar-gutter:stable] sm:px-8">
                    {propertyNames.length === 0 ? (
                        <Text>{t('hubspot.no_editable_properties')}</Text>
                    ) : (
                        <div className="grid grid-cols-1 gap-x-6 gap-y-6 sm:grid-cols-2">
                            {propertyNames.map((name) => {
                                const def = propertyDefs.find((p) => p.name === name) || { name, type: 'string' };
                                const type = def.type || 'string';
                                return (
                                    <div
                                        key={name}
                                        className={isWideProperty(name, type) ? 'sm:col-span-2' : undefined}
                                    >
                                        <PropertyEditor
                                            name={name}
                                            label={propertyDisplayName(name, t, def.label || name)}
                                            type={type}
                                            value={data.properties[name]}
                                            onChange={onChange}
                                            options={def.options || []}
                                            error={fieldError(name)}
                                        />
                                    </div>
                                );
                            })}
                        </div>
                    )}
                    {typeof errors.properties === 'string' && (
                        <ErrorMessage className="mt-4">{errors.properties}</ErrorMessage>
                    )}
                </DialogBody>
                <DialogActions className="mt-0 shrink-0 border-t border-zinc-950/10 bg-white px-6 py-4 dark:border-white/10 dark:bg-zinc-900 sm:px-8">
                    <Button plain type="button" onClick={onClose}>{t('hubspot.cancel')}</Button>
                    <Button type="submit" disabled={processing || propertyNames.length === 0}>
                        {processing ? t('hubspot.saving') : t('hubspot.save')}
                    </Button>
                </DialogActions>
            </form>
        </Dialog>
    );
}
