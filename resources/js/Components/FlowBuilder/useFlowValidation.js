import { useMemo } from 'react';
import { useTranslation } from '@/hooks/useTranslation';

const TERMINAL_TYPES = new Set(['hangup', 'transfer', 'voice_agent']);

function addSuccessor(adjacency, source, target) {
  if (!target) return;
  if (!adjacency[source]) adjacency[source] = [];
  if (!adjacency[source].includes(target)) {
    adjacency[source].push(target);
  }
}

export default function useFlowValidation(nodes, edges, startStepId) {
  const { t } = useTranslation();
  return useMemo(() => {
    const nodeIds = new Set(nodes.map((n) => n.id));

    const adjacency = {};
    for (const edge of edges) {
      addSuccessor(adjacency, edge.source, edge.target);
    }

    for (const node of nodes) {
      const data = node.data || {};
      if (node.type === 'goto') {
        addSuccessor(adjacency, node.id, data.target);
      }
      if (node.type === 'condition') {
        for (const branch of data.branches || []) {
          addSuccessor(adjacency, node.id, branch?.next);
        }
        addSuccessor(adjacency, node.id, data.elseNext);
      }
      if ((node.type === 'ask' || node.type === 'gather') && data.options) {
        Object.values(data.options).forEach((target) => addSuccessor(adjacency, node.id, target));
      }
    }

    const startNode = startStepId && nodeIds.has(startStepId) ? startStepId : null;
    const reachable = new Set();
    if (startNode) {
      const queue = [startNode];
      while (queue.length > 0) {
        const current = queue.shift();
        if (reachable.has(current)) continue;
        reachable.add(current);
        for (const next of adjacency[current] || []) {
          if (!reachable.has(next)) queue.push(next);
        }
      }
    }

    const hasTerminal = nodes.some((n) => TERMINAL_TYPES.has(n.type));
    const hasReachableTerminal = nodes.some((n) => TERMINAL_TYPES.has(n.type) && reachable.has(n.id));

    const errors = {};

    for (const node of nodes) {
      const nodeErrors = [];
      const data = node.data || {};

      switch (node.type) {
        case 'say':
          if (!data.text || data.text.trim() === '') {
            nodeErrors.push({ field: 'text', message: t('ui.flow_error_text_required') });
          }
          break;
        case 'webhook':
          if (!data.url || !data.url.trim().match(/^https?:\/\//)) {
            nodeErrors.push({ field: 'url', message: t('ui.flow_error_url_invalid') });
          }
          break;
        case 'mcp_tool':
          if (!data.server || data.server.trim() === '') {
            nodeErrors.push({ field: 'server', message: t('ui.flow_error_server_required') });
          }
          if (!data.tool || data.tool.trim() === '') {
            nodeErrors.push({ field: 'tool', message: t('ui.flow_error_tool_required') });
          }
          break;
        case 'n8n_trigger':
          if (!data.workflow_id || data.workflow_id.trim() === '') {
            nodeErrors.push({ field: 'workflow_id', message: t('ui.flow_error_workflow_required') });
          }
          break;
        case 'hubspot':
          break;
        case 'llm':
          if (!data.systemPrompt || data.systemPrompt.trim() === '') {
            nodeErrors.push({ field: 'systemPrompt', message: t('ui.flow_error_system_prompt_required') });
          }
          break;
        case 'goto':
          if (!data.target || !nodeIds.has(data.target)) {
            nodeErrors.push({ field: 'target', message: t('ui.flow_error_goto_target') });
          }
          break;
        case 'voice_agent':
          if (!data.agent_id || String(data.agent_id).trim() === '') {
            nodeErrors.push({ field: 'agent_id', message: t('ui.flow_error_agent_id_required') });
          }
          break;
        case 'condition': {
          const branches = data.branches || [];
          branches.forEach((b, i) => {
            const branchErrors = [];
            if (!b.label || b.label.trim() === '') {
              branchErrors.push(t('ui.flow_error_label_required'));
            }
            if (!b.expression || b.expression.trim() === '') {
              branchErrors.push(t('ui.flow_error_expression_required'));
            }
            if (branchErrors.length > 0) {
              nodeErrors.push({ field: `branches[${i}]`, message: t('ui.flow_error_branch', { index: i + 1, errors: branchErrors.join(', ') }) });
            }
          });
          break;
        }
        default:
          break;
      }

      if (nodeErrors.length > 0) {
        errors[node.id] = nodeErrors;
      }
    }

    const globalErrors = [];
    if (nodes.length > 0 && !startNode) {
      globalErrors.push(t('ui.flow_error_missing_start'));
    }
    if (nodes.length > 0 && !hasTerminal) {
      globalErrors.push(t('ui.flow_error_no_terminal'));
    } else if (nodes.length > 0 && !hasReachableTerminal) {
      globalErrors.push(t('ui.flow_error_terminal_unreachable'));
    }

    const totalErrors = Object.values(errors).reduce((sum, e) => sum + e.length, 0);
    const errorCount = totalErrors + globalErrors.length;

    return { errors, globalErrors, errorCount };
  }, [nodes, edges, startStepId, t]);
}
