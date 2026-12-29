<?php

namespace Tests\Unit\Domain\Flow;

use App\Domain\Flow\ValueObjects\StepType;
use PHPUnit\Framework\TestCase;

class StepTypeCatalogTest extends TestCase
{
    public function test_catalog_includes_every_live_executor_type(): void
    {
        $live = ['say', 'gather', 'ask', 'llm', 'condition', 'goto', 'transfer', 'knowledge', 'webhook', 'mcp_tool', 'n8n_trigger', 'hubspot', 'hangup', 'voice_agent', 'analyze', 'memory'];

        foreach ($live as $type) {
            $this->assertNotNull(StepType::tryFrom($type), $type);
        }
    }
}
