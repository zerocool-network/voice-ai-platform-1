<?php

namespace App\Domain\Flow\ValueObjects;

enum StepType: string
{
    case Say = 'say';
    case Gather = 'gather';
    case Ask = 'ask';
    case Llm = 'llm';
    case Condition = 'condition';
    case Goto = 'goto';
    case McpTool = 'mcp_tool';
    case Transfer = 'transfer';
    case Knowledge = 'knowledge';
    case Webhook = 'webhook';
    case N8nTrigger = 'n8n_trigger';
    case Hubspot = 'hubspot';
    case Hangup = 'hangup';
    case VoiceAgent = 'voice_agent';
    case Analyze = 'analyze';
    case Memory = 'memory';
}
