<?php

namespace Tests\Feature\ElevenLabs;

use Tests\TestCase;

class RegisterCallFixtureTest extends TestCase
{
    public function test_register_call_fixture_is_sanitized_twiml(): void
    {
        $path = base_path('tests/fixtures/elevenlabs/register-call.twiml.xml');

        $this->assertFileExists($path);

        $xml = (string) file_get_contents($path);

        $this->assertNotSame('', trim($xml));
        $this->assertStringNotContainsString('xi-api-key', strtolower($xml));
        $this->assertStringNotContainsString('sk_', $xml);
        $this->assertDoesNotMatchRegularExpression('/\+\d{8,}/', $xml);
        $this->assertStringNotContainsString('conv_1501mb0rvjqzenjv6agksjv8th4z', $xml);

        $document = new \DOMDocument;
        $this->assertTrue($document->loadXML($xml));
        $this->assertSame('Response', $document->documentElement?->tagName);
        $this->assertGreaterThan(0, $document->getElementsByTagName('Connect')->length);
        $this->assertGreaterThan(0, $document->getElementsByTagName('Stream')->length);
    }
}
