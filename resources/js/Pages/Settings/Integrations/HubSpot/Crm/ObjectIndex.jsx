import HubSpotConsoleLayout from '@/Components/HubSpot/HubSpotConsoleLayout';
import ObjectIndexPage from '@/Components/HubSpot/ObjectIndexPage';
import { useTranslation } from '@/hooks/useTranslation';
import { Head } from '@inertiajs/react';

export default function ObjectIndex(props) {
    const { t } = useTranslation();
    const objectType = props.object_type;

    return (
        <>
            <Head title={t(objectType?.label_key || 'hubspot.record')} />
            <HubSpotConsoleLayout integration={props.integration} nav={props.nav}>
                <ObjectIndexPage
                    integration={props.integration}
                    objectType={objectType}
                    records={props.records}
                    properties={props.properties}
                    apiMeta={props.api_meta}
                    filters={props.filters}
                />
            </HubSpotConsoleLayout>
        </>
    );
}
