import HubSpotConsoleLayout from '@/Components/HubSpot/HubSpotConsoleLayout';
import ObjectDetailDrawer from '@/Components/HubSpot/ObjectDetailDrawer';
import { useTranslation } from '@/hooks/useTranslation';
import { Head } from '@inertiajs/react';

export default function ObjectShow(props) {
    const { t } = useTranslation();
    const objectType = props.object_type;

    return (
        <>
            <Head title={`${t(objectType?.label_key || 'hubspot.record')} ${props.record?.id || ''}`} />
            <HubSpotConsoleLayout integration={props.integration} nav={props.nav}>
                <ObjectDetailDrawer
                    integration={props.integration}
                    objectType={objectType}
                    record={props.record}
                    associations={props.associations}
                    apiMeta={props.api_meta}
                />
            </HubSpotConsoleLayout>
        </>
    );
}
