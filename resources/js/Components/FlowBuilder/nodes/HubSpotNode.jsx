import { memo } from 'react';
import { Building2 } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

const ACTION_KEYS = {
  sync_call: 'ui.hubspot_action_sync_call',
  create_contact: 'ui.hubspot_action_create_contact',
  create_company: 'ui.hubspot_action_create_company',
  create_deal: 'ui.hubspot_action_create_deal',
  create_ticket: 'ui.hubspot_action_create_ticket',
  create_lead: 'ui.hubspot_action_create_lead',
  create_note: 'ui.hubspot_action_create_note',
  create_task: 'ui.hubspot_action_create_task',
  log_call: 'ui.hubspot_action_log_call',
  timeline_event: 'ui.hubspot_action_timeline_event',
  app_event: 'ui.hubspot_action_app_event',
  associate_records: 'ui.hubspot_action_associate_records',
};

function HubSpotNode({ id, data, selected }) {
  const { t } = useTranslation();
  const action = data.action || 'sync_call';

  return (
    <NodeShell id={id} accent="orange" icon={<Building2 className="size-3.5" />} titleKey="ui.node_hubspot" invalid={data._valid === false} selected={selected}>
      <span className="text-xs text-zinc-600 truncate dark:text-zinc-400">{t(ACTION_KEYS[action] || 'ui.hubspot_action_sync_call')}</span>
    </NodeShell>
  );
}

export default memo(HubSpotNode);
