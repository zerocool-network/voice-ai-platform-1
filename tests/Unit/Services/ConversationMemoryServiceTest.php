<?php

namespace Tests\Unit\Services;

use App\Services\ConversationMemoryService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConversationMemoryServiceTest extends TestCase
{
    public function test_search_profile_caches_by_phone_number(): void
    {
        $calls = 0;
        Http::fake(function (Request $request) use (&$calls) {
            $calls++;

            return Http::response(['profiles' => [['id' => 'profile-1', 'traits' => ['name' => 'Ana']]]], 200);
        });

        $service = new ConversationMemoryService;

        $first = $service->searchProfile('+15551234567', 'store-1', 'ACxxx', 'token');
        $second = $service->searchProfile('+15551234567', 'store-1', 'ACxxx', 'token');

        $this->assertNotNull($first);
        $this->assertSame('profile-1', $first['id']);
        $this->assertSame(1, $calls, 'Second search must hit the cache');
    }
}
