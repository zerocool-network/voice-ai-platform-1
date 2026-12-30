import { memo } from 'react';
import { PhoneForwarded } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

function TransferNode({ id, data, selected }) {
  const { t } = useTranslation();

  return (
    <NodeShell id={id} accent="rose" icon={<PhoneForwarded className="size-3.5" />} titleKey="ui.node_transfer" invalid={data._valid === false} selected={selected} minWidth="min-w-44" hideSource>
      <p className="text-xs text-zinc-600 truncate dark:text-zinc-400">
        {data.value || t('ui.node_empty_destination')}
      </p>
      <span className="inline-flex items-center rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-medium text-rose-600 dark:bg-rose-950/30 dark:text-rose-400">
        {data.destination === 'queue' ? t('ui.option_queue') : data.destination === 'sip' ? t('ui.option_sip_uri') : t('ui.option_phone_number')}
      </span>
    </NodeShell>
  );
}

export default memo(TransferNode);
