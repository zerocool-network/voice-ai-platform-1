import { useState, useEffect, useCallback } from 'react';
import { AlertTriangle, Plus, X, Settings2, Info } from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';

const FIELDS = {
  say: [
    { key: 'text', labelKey: 'ui.field_text', type: 'textarea', placeholderKey: 'ui.placeholder_say' },
  ],
  ask: [
    { key: 'prompt', labelKey: 'ui.field_prompt', type: 'textarea', placeholderKey: 'ui.placeholder_ask' },
    {
      key: 'inputType', labelKey: 'ui.field_input_type', type: 'select',
      options: [
        { value: 'speech', labelKey: 'ui.option_speech' },
        { value: 'dtmf', labelKey: 'ui.option_dtmf' },
      ],
    },
    { key: 'variable', labelKey: 'ui.field_save_to_variable', type: 'input', placeholder: '$input' },
    { key: 'timeoutSec', labelKey: 'ui.field_timeout', type: 'input', placeholder: '10' },
    { key: 'num_digits', labelKey: 'ui.field_num_digits', type: 'input', placeholder: '1' },
    { key: 'options', labelKey: 'ui.field_digit_options', type: 'digitOptions' },
  ],
  gather: [
    { key: 'prompt', labelKey: 'ui.field_prompt', type: 'textarea', placeholderKey: 'ui.placeholder_gather' },
    { key: 'num_digits', labelKey: 'ui.field_num_digits', type: 'input', placeholder: '1' },
    { key: 'timeoutSec', labelKey: 'ui.field_timeout', type: 'input', placeholder: '10' },
    { key: 'options', labelKey: 'ui.field_digit_options', type: 'digitOptions' },
  ],
  llm: [
    { key: 'systemPrompt', labelKey: 'ui.field_system_prompt', type: 'textarea', placeholderKey: 'ui.placeholder_llm_system' },
    { key: 'userPromptTemplate', labelKey: 'ui.field_user_prompt_template', type: 'textarea', placeholderKey: 'ui.placeholder_llm_user' },
    {
      key: 'model', labelKey: 'ui.field_model', type: 'select',
      options: [
        { value: 'gpt-4o', label: 'GPT-4o' },
        { value: 'gpt-4o-mini', label: 'GPT-4o Mini' },
        { value: 'claude-3-haiku', label: 'Claude 3 Haiku' },
      ],
    },
  ],
  condition: [
    {
      key: 'branches', labelKey: 'ui.field_branches', type: 'branches',
    },
    { key: 'elseNext', labelKey: 'ui.field_else_next', type: 'input', placeholderKey: 'ui.placeholder_node_id' },
  ],
  goto: [
    { key: 'target', labelKey: 'ui.field_target_step', type: 'input', placeholderKey: 'ui.placeholder_node_id' },
  ],
  transfer: [
    {
      key: 'destination', labelKey: 'ui.field_type', type: 'select',
      options: [
        { value: 'number', labelKey: 'ui.option_phone_number' },
        { value: 'queue', labelKey: 'ui.option_queue' },
        { value: 'sip', labelKey: 'ui.option_sip_uri' },
      ],
    },
    { key: 'value', labelKey: 'ui.field_destination', type: 'input', placeholderKey: 'ui.placeholder_transfer' },
  ],
  webhook: [
    { key: 'url', labelKey: 'ui.url', type: 'input', placeholderKey: 'ui.placeholder_webhook' },
    {
      key: 'method', labelKey: 'ui.field_method', type: 'select',
      options: [
        { value: 'POST', label: 'POST' },
        { value: 'GET', label: 'GET' },
        { value: 'PUT', label: 'PUT' },
        { value: 'DELETE', label: 'DELETE' },
      ],
    },
    { key: 'body', labelKey: 'ui.field_body_json', type: 'textarea', placeholder: '{"key": "{{variable}}"}' },
    { key: 'variable', labelKey: 'ui.field_save_response', type: 'input', placeholder: 'response_data' },
    { key: 'headers', labelKey: 'ui.field_headers', type: 'headers' },
    {
      key: 'auth_type', labelKey: 'ui.field_auth_type', type: 'select',
      options: [
        { value: '', labelKey: 'ui.option_no_auth' },
        { value: 'bearer', labelKey: 'ui.option_bearer_token' },
        { value: 'basic', labelKey: 'ui.option_basic_auth' },
      ],
    },
    { key: 'bearer_token', labelKey: 'ui.field_bearer_token', type: 'input', placeholderKey: 'ui.placeholder_bearer_token', section: 'advanced' },
    { key: 'basic_username', labelKey: 'ui.field_basic_username', type: 'input', placeholderKey: 'ui.placeholder_basic_username', section: 'advanced' },
    { key: 'basic_password', labelKey: 'ui.field_basic_password', type: 'input', placeholderKey: 'ui.placeholder_basic_password', section: 'advanced' },
  ],
  mcp_tool: [
    { key: 'server', labelKey: 'ui.field_mcp_server', type: 'input', placeholderKey: 'ui.placeholder_mcp_server' },
    { key: 'tool', labelKey: 'ui.field_tool_name', type: 'input', placeholderKey: 'ui.placeholder_tool_name' },
    { key: 'parameters', labelKey: 'ui.field_parameters_json', type: 'textarea', placeholderKey: 'ui.placeholder_parameters_json' },
    { key: 'variable', labelKey: 'ui.field_save_result', type: 'input', placeholderKey: 'ui.placeholder_save_result' },
  ],
  n8n_trigger: [
    { key: 'workflow_id', labelKey: 'ui.field_workflow_id', type: 'input', placeholderKey: 'ui.placeholder_workflow_id' },
    { key: 'webhook_url', labelKey: 'ui.url', type: 'input', placeholderKey: 'ui.placeholder_webhook_url' },
  ],
  hubspot: [
    {
      key: 'action', labelKey: 'ui.field_hubspot_action', type: 'select',
      options: [
        { value: 'sync_call', labelKey: 'ui.hubspot_action_sync_call' },
        { value: 'create_contact', labelKey: 'ui.hubspot_action_create_contact' },
        { value: 'create_company', labelKey: 'ui.hubspot_action_create_company' },
        { value: 'create_deal', labelKey: 'ui.hubspot_action_create_deal' },
        { value: 'create_ticket', labelKey: 'ui.hubspot_action_create_ticket' },
        { value: 'create_lead', labelKey: 'ui.hubspot_action_create_lead' },
        { value: 'create_note', labelKey: 'ui.hubspot_action_create_note' },
        { value: 'create_task', labelKey: 'ui.hubspot_action_create_task' },
        { value: 'log_call', labelKey: 'ui.hubspot_action_log_call' },
        { value: 'timeline_event', labelKey: 'ui.hubspot_action_timeline_event' },
        { value: 'app_event', labelKey: 'ui.hubspot_action_app_event' },
        { value: 'associate_records', labelKey: 'ui.hubspot_action_associate_records' },
      ],
    },
    { key: 'object_type', labelKey: 'hubspot.object_type', type: 'input', placeholderKey: 'ui.placeholder_object_type' },
    { key: 'properties_json', labelKey: 'ui.field_properties_json', type: 'textarea', placeholderKey: 'ui.placeholder_properties_json' },
  ],
  knowledge: [
    { key: 'query', labelKey: 'ui.field_query', type: 'textarea', placeholderKey: 'ui.placeholder_knowledge_query' },
    { key: 'topK', labelKey: 'ui.field_top_k', type: 'input', placeholderKey: 'ui.placeholder_top_k' },
    {
      key: 'retrievalType', labelKey: 'ui.field_retrieval_type', type: 'select',
      options: [
        { value: 'semantic', labelKey: 'ui.option_semantic' },
        { value: 'summary', labelKey: 'ui.option_summary' },
      ],
    },
    {
      key: 'resourceType', labelKey: 'ui.field_filter_by_type', type: 'select',
      options: [
        { value: '', labelKey: 'ui.option_all_types' },
        { value: 'pdf', label: 'PDF' },
        { value: 'image', labelKey: 'ui.option_image' },
        { value: 'csv', label: 'CSV' },
        { value: 'text', labelKey: 'ui.option_text' },
      ],
    },
    { key: 'systemPrompt', labelKey: 'ui.field_system_prompt_optional', type: 'textarea', placeholderKey: 'ui.placeholder_system_prompt_optional' },
  ],
  hangup: [],
  voice_agent: [
    { key: 'agent_id', labelKey: 'ui.field_agent_id', type: 'agentSelect' },
    { key: 'welcome_greeting', labelKey: 'ui.field_welcome_greeting', type: 'textarea', placeholderKey: 'ui.placeholder_welcome_greeting' },
    { key: 'system_prompt', labelKey: 'ui.field_system_prompt', type: 'textarea', placeholderKey: 'ui.placeholder_system_prompt' },
    { key: 'voice', labelKey: 'ui.field_voice', type: 'input', placeholderKey: 'ui.placeholder_voice_id' },
    {
      key: 'tts_provider', labelKey: 'ui.field_tts_provider', type: 'select',
      options: [
        { value: 'ElevenLabs', label: 'ElevenLabs' },
        { value: 'Google', label: 'Google' },
        { value: 'Amazon', label: 'Amazon' },
      ],
    },
    { key: 'intelligence_service', labelKey: 'ui.field_intelligence_service', type: 'input', placeholderKey: 'ui.placeholder_intelligence_sid' },
  ],
};

const fieldClass = (error) =>
  `w-full rounded-lg border bg-slate-800/60 px-3 py-2 text-[13px] text-slate-100 placeholder:text-slate-500 focus:border-indigo-500 focus:outline-hidden focus:ring-2 focus:ring-indigo-500/20 ${
    error ? 'border-red-500/40' : 'border-slate-700'
  }`;

const EMPTY_AGENTS = [];

export default function PropertiesPanel({ node, onUpdate, nodes, validationErrors, agents = EMPTY_AGENTS }) {
  const { t } = useTranslation();
  const [localData, setLocalData] = useState({});
  const [activeTab, setActiveTab] = useState('config');

  useEffect(() => {
    if (node) {
      setLocalData({ ...node.data });
      setActiveTab('config');
    }
  }, [node?.id]);

  const handleChange = useCallback((key, value) => {
    setLocalData((prev) => ({ ...prev, [key]: value }));
  }, []);

  const handleBlur = useCallback(() => {
    if (node && localData) {
      onUpdate(node.id, localData);
    }
  }, [node, localData, onUpdate]);

  if (!node) {
    return (
      <div className="flex h-full w-full flex-col items-center justify-center rounded-2xl border border-slate-700/60 bg-slate-900/80 p-10 text-center shadow-elevated backdrop-blur-xl">
        <div className="mb-4 flex size-12 items-center justify-center rounded-full border border-slate-700 bg-slate-800 shadow-sm">
          <Settings2 className="size-5 text-slate-500" />
        </div>
        <p className="text-sm font-medium text-slate-300">{t('ui.select_node')}</p>
        <p className="mt-1.5 text-xs text-slate-500">{t('ui.click_to_edit')}</p>
      </div>
    );
  }

  const fields = FIELDS[node.type] || [];
  const nodeErrors = validationErrors?.[node.id] || [];
  const hasAdvanced = fields.some((f) => f.section === 'advanced');

  const getFieldError = (fieldKey) => {
    return nodeErrors.find((e) => e.field === fieldKey)?.message;
  };

  const translateOption = (opt) => (opt.labelKey ? t(opt.labelKey) : opt.label);
  const fieldPlaceholder = (field) => (field.placeholderKey ? t(field.placeholderKey) : field.placeholder);

  return (
    <div className="flex h-full w-full flex-col overflow-hidden rounded-2xl border border-slate-700/60 bg-slate-900/80 shadow-elevated backdrop-blur-xl">
      <div className="border-b border-slate-800 px-5 py-4">
        <div className="flex items-center gap-2.5">
          <p className="text-sm font-semibold capitalize text-slate-100">{t(`ui.node_${node.type}`)}</p>
          {nodeErrors.length > 0 && (
            <AlertTriangle className="size-3.5 shrink-0 text-amber-500" />
          )}
        </div>
        <p className="mt-1 text-[11px] text-slate-500">ID: {node.id}</p>
        {node.type === 'voice_agent' && (
          <p className="mt-2 text-[11px] leading-relaxed text-slate-400">{t('ui.voice_agent_terminal')}</p>
        )}

        {nodeErrors.length > 0 && (
          <div className="mt-3 rounded-lg border border-red-500/30 bg-red-500/10 p-2.5">
            {nodeErrors.map((e, i) => (
              <p key={e.field || i} className="text-[11px] leading-relaxed text-red-300">
                {e.message}
              </p>
            ))}
          </div>
        )}
      </div>

      <div className="flex border-b border-slate-800">
        <button
          type="button"
          onClick={() => setActiveTab('config')}
          className={`flex flex-1 items-center justify-center gap-1.5 py-2.5 text-[11px] font-semibold transition-colors ${
            activeTab === 'config'
              ? 'border-b-2 border-indigo-500 text-indigo-400'
              : 'text-slate-500 hover:text-slate-300'
          }`}
        >
          <Settings2 className="size-3.5" />
          {t('ui.config')}
        </button>
        {hasAdvanced && (
          <button
            type="button"
            onClick={() => setActiveTab('advanced')}
            className={`flex flex-1 items-center justify-center gap-1.5 py-2.5 text-[11px] font-semibold transition-colors ${
              activeTab === 'advanced'
                ? 'border-b-2 border-indigo-500 text-indigo-400'
                : 'text-slate-500 hover:text-slate-300'
            }`}
          >
            <Info className="size-3.5" />
            {t('ui.advanced')}
          </button>
        )}
      </div>

      <div className="flex-1 overflow-y-auto p-5">
        <div className="space-y-4">
          {fields.filter((field) => {
            if (activeTab === 'config' && field.section === 'advanced') return false;
            if (activeTab === 'advanced' && field.section !== 'advanced') return false;
            if (field.key === 'bearer_token') return localData.auth_type === 'bearer';
            if (field.key === 'basic_username' || field.key === 'basic_password') return localData.auth_type === 'basic';
            return true;
          }).map((field) => {
            const error = getFieldError(field.key);
            const fieldLabel = field.labelKey ? t(field.labelKey) : field.label;

            if (field.type === 'branches') {
              return (
                <div key={field.key}>
                  <BranchesEditor
                    branches={localData.branches || []}
                    nodes={nodes}
                    onChange={(b) => {
                      handleChange('branches', b);
                      setTimeout(handleBlur, 0);
                    }}
                  />
                  {error && <p className="mt-1 text-[10px] text-red-400">{error}</p>}
                </div>
              );
            }

            if (field.type === 'digitOptions') {
              return (
                <div key={field.key}>
                  <DigitOptionsEditor
                    options={localData.options || {}}
                    nodes={nodes}
                    onChange={(o) => {
                      handleChange('options', o);
                      setTimeout(handleBlur, 0);
                    }}
                  />
                  {error && <p className="mt-1 text-[10px] text-red-400">{error}</p>}
                </div>
              );
            }

            if (field.type === 'headers') {
              return (
                <div key={field.key}>
                  <HeadersEditor
                    headers={localData.headers || []}
                    onChange={(h) => {
                      handleChange('headers', h);
                      setTimeout(handleBlur, 0);
                    }}
                  />
                  {error && <p className="mt-1 text-[10px] text-red-400">{error}</p>}
                </div>
              );
            }

            if (field.type === 'select') {
              return (
                <div key={field.key}>
                  <label className="mb-1.5 block text-xs font-semibold text-slate-400">{fieldLabel}</label>
                  <select
                    value={localData[field.key] || ''}
                    onChange={(e) => handleChange(field.key, e.target.value)}
                    onBlur={handleBlur}
                    className={fieldClass(error)}
                  >
                    {field.options.map((opt) => (
                      <option key={opt.value} value={opt.value}>{translateOption(opt)}</option>
                    ))}
                  </select>
                  {error && <p className="mt-1 text-[10px] text-red-400">{error}</p>}
                </div>
              );
            }

            if (field.type === 'textarea') {
              return (
                <div key={field.key}>
                  <label className="mb-1.5 block text-xs font-semibold text-slate-400">{fieldLabel}</label>
                  <textarea
                    value={localData[field.key] || ''}
                    onChange={(e) => handleChange(field.key, e.target.value)}
                    onBlur={handleBlur}
                    rows={3}
                    placeholder={fieldPlaceholder(field)}
                    className={fieldClass(error)}
                  />
                  {error && <p className="mt-1 text-[10px] text-red-400">{error}</p>}
                </div>
              );
            }

            if (field.type === 'agentSelect') {
              return (
                <div key={field.key}>
                  <label htmlFor={`field-${field.key}`} className="mb-1.5 block text-xs font-semibold text-slate-400">{fieldLabel}</label>
                  {agents.length > 0 ? (
                    <select
                      id={`field-${field.key}`}
                      value={localData[field.key] || ''}
                      onChange={(e) => handleChange(field.key, e.target.value)}
                      onBlur={handleBlur}
                      className={fieldClass(error)}
                    >
                      <option value="">{t('ui.field_agent_select')}</option>
                      {agents.map((agent) => (
                        <option key={agent.id} value={agent.id}>{agent.name}</option>
                      ))}
                    </select>
                  ) : (
                    <input
                      id={`field-${field.key}`}
                      value={localData[field.key] || ''}
                      onChange={(e) => handleChange(field.key, e.target.value)}
                      onBlur={handleBlur}
                      placeholder={t('ui.placeholder_agent_id')}
                      className={fieldClass(error)}
                    />
                  )}
                  {error && <p className="mt-1 text-[10px] text-red-400">{error}</p>}
                </div>
              );
            }

            return (
              <div key={field.key}>
                <label className="mb-1.5 block text-xs font-semibold text-slate-400">{fieldLabel}</label>
                <input
                  value={localData[field.key] || ''}
                  onChange={(e) => handleChange(field.key, e.target.value)}
                  onBlur={handleBlur}
                  placeholder={fieldPlaceholder(field)}
                  className={fieldClass(error)}
                />
                {error && <p className="mt-1 text-[10px] text-red-400">{error}</p>}
              </div>
            );
          })}
          {fields.filter((f) => activeTab === 'config' && !f.section).length === 0 && activeTab === 'config' && (
            <p className="py-6 text-center text-xs text-slate-500">{t('ui.no_config_fields')}</p>
          )}
          {hasAdvanced && activeTab === 'advanced' && fields.filter((f) => f.section === 'advanced').length === 0 && (
            <p className="py-6 text-center text-xs text-slate-500">{t('ui.no_advanced_fields')}</p>
          )}
        </div>
      </div>
    </div>
  );
}

function HeadersEditor({ headers, onChange }) {
  const { t } = useTranslation();

  const addHeader = () => {
    onChange([...headers, { name: '', value: '' }]);
  };

  const removeHeader = (i) => {
    onChange(headers.filter((_, idx) => idx !== i));
  };

  const updateHeader = (i, field, value) => {
    const updated = headers.map((h, idx) => (idx === i ? { ...h, [field]: value } : h));
    onChange(updated);
  };

  return (
    <div>
      <div className="mb-2 flex items-center justify-between">
        <label className="text-xs font-semibold text-slate-400">{t('ui.field_headers')}</label>
        <button type="button" onClick={addHeader} className="rounded-lg bg-slate-800 px-2 py-1 text-[11px] font-medium text-slate-300 hover:bg-slate-700">
          <Plus className="size-3.5" />
        </button>
      </div>
      <div className="space-y-2">
        {headers.map((h, i) => (
          <div key={i} className="flex items-center gap-1.5">
            <input
              value={h.name || ''}
              onChange={(e) => updateHeader(i, 'name', e.target.value)}
              placeholder={t('ui.field_name')}
              className="w-24 rounded-lg border border-slate-700 bg-slate-800/60 px-2 py-1.5 text-[11px] text-slate-200 focus:border-indigo-500 focus:outline-hidden"
            />
            <input
              value={h.value || ''}
              onChange={(e) => updateHeader(i, 'value', e.target.value)}
              placeholder={t('ui.field_value')}
              className="flex-1 rounded-lg border border-slate-700 bg-slate-800/60 px-2 py-1.5 text-[11px] text-slate-200 focus:border-indigo-500 focus:outline-hidden"
            />
            <button type="button" onClick={() => removeHeader(i)} className="shrink-0 p-0.5 text-red-400 transition-colors hover:text-red-500">
              <X className="size-3.5" />
            </button>
          </div>
        ))}
      </div>
    </div>
  );
}

function DigitOptionsEditor({ options, nodes, onChange }) {
  const { t } = useTranslation();
  const entries = Object.entries(options || {});

  const addOption = () => onChange({ ...options, '': '' });

  const renameDigit = (oldDigit, newDigit) => {
    const updated = { ...options };
    const value = updated[oldDigit];
    delete updated[oldDigit];
    updated[newDigit] = value;
    onChange(updated);
  };

  const updateTarget = (digit, target) => onChange({ ...options, [digit]: target });

  const removeOption = (digit) => {
    const updated = { ...options };
    delete updated[digit];
    onChange(updated);
  };

  return (
    <div>
      <div className="mb-2 flex items-center justify-between">
        <label className="text-xs font-semibold text-slate-400">{t('ui.field_digit_options')}</label>
        <button type="button" onClick={addOption} className="rounded-lg bg-indigo-500/15 px-2.5 py-1 text-[11px] font-semibold text-indigo-300 transition-colors hover:bg-indigo-500/25">
          <Plus className="size-3.5" />
        </button>
      </div>
      <div className="space-y-2">
        {entries.map(([digit, target], i) => (
          <div key={i} className="flex items-center gap-1.5">
            <input
              value={digit}
              onChange={(e) => renameDigit(digit, e.target.value.slice(0, 1))}
              placeholder={t('ui.field_digit')}
              maxLength={1}
              className="w-10 rounded-lg border border-slate-700 bg-slate-800/60 px-2 py-1.5 text-center text-[11px] text-slate-200 focus:border-indigo-500 focus:outline-hidden"
            />
            <select
              value={target || ''}
              onChange={(e) => updateTarget(digit, e.target.value)}
              className="flex-1 rounded-lg border border-slate-700 bg-slate-800/60 px-2 py-1.5 text-[11px] text-slate-200 focus:border-indigo-500 focus:outline-hidden"
            >
              <option value="">—</option>
              {(nodes || []).map((n) => (
                <option key={n.id} value={n.id}>{n.id}</option>
              ))}
            </select>
            <button type="button" onClick={() => removeOption(digit)} className="shrink-0 p-0.5 text-red-400 transition-colors hover:text-red-500">
              <X className="size-3.5" />
            </button>
          </div>
        ))}
      </div>
    </div>
  );
}

function BranchesEditor({ branches, nodes, onChange }) {
  const { t } = useTranslation();

  const addBranch = () => {
    onChange([...branches, { label: `${t('ui.field_branch')} ${branches.length + 1}`, expression: '', next: null }]);
  };

  const removeBranch = (i) => {
    onChange(branches.filter((_, idx) => idx !== i));
  };

  const updateBranch = (i, field, value) => {
    const updated = branches.map((b, idx) => (idx === i ? { ...b, [field]: value } : b));
    onChange(updated);
  };

  return (
    <div>
      <div className="mb-2 flex items-center justify-between">
        <label className="text-xs font-semibold text-slate-400">{t('ui.field_branches')}</label>
        <button type="button" onClick={addBranch} className="rounded-lg bg-indigo-500/15 px-2.5 py-1 text-[11px] font-semibold text-indigo-300 transition-colors hover:bg-indigo-500/25">
          + {t('ui.field_add')}
        </button>
      </div>
      <div className="space-y-2.5">
        {branches.map((b, i) => (
          <div key={`${b.label || 'branch'}-${i}`} className="rounded-lg border border-slate-700 bg-slate-800/40 p-2.5">
            <div className="mb-2 flex items-center justify-between">
              <input
                value={b.label || ''}
                onChange={(e) => updateBranch(i, 'label', e.target.value)}
                placeholder={t('ui.field_label')}
                className="w-24 rounded-lg border border-slate-700 bg-slate-800/60 px-2 py-1.5 text-[11px] font-semibold text-slate-200 focus:border-indigo-500 focus:outline-hidden"
              />
              <button type="button" onClick={() => removeBranch(i)} className="text-[11px] text-red-400 transition-colors hover:text-red-500">&times;</button>
            </div>
            <input
              value={b.expression || ''}
              onChange={(e) => updateBranch(i, 'expression', e.target.value)}
              placeholder={t('ui.placeholder_condition_expr')}
              className="w-full rounded-lg border border-slate-700 bg-slate-800/60 px-2 py-1.5 text-[11px] text-slate-300 focus:border-indigo-500 focus:outline-hidden"
            />
          </div>
        ))}
      </div>
    </div>
  );
}
