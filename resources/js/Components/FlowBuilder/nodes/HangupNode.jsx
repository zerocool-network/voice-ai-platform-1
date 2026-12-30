import { memo } from 'react';
import { PhoneOff } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import NodeShell from './NodeShell';

function HangupNode({ id, data, selected }) {
  const { t } = useTranslation();

  return (
    <NodeShell id={id} accent="red" icon={<PhoneOff className="size-3.5" />} titleKey="ui.node_hangup" invalid={data._valid === false} selected={selected} minWidth="min-w-36" hideSource>
      <p className="text-xs text-zinc-400 italic">{t('ui.node_hangup_hint')}</p>
    </NodeShell>
  );
}

export default memo(HangupNode);
