<?php

namespace Tests\Unit\Services;

use Tests\TestCase;

class ConversationMemoryServiceConfigTest extends TestCase
{
    public function test_twilio_config_defines_conversation_memory_store_id_key(): void
    {
        $this->assertTrue(array_key_exists('conversation_memory_store_id', config('twilio')));
    }
}
