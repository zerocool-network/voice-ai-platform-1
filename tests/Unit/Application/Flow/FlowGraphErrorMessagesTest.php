<?php

namespace Tests\Unit\Application\Flow;

use App\Application\Flow\Services\FlowGraphErrorMessages;
use App\Domain\Flow\Services\FlowGraphValidator;
use App\Domain\Flow\ValueObjects\FlowConfig;
use InvalidArgumentException;
use Tests\TestCase;

class FlowGraphErrorMessagesTest extends TestCase
{
    public function test_missing_successor_is_translated_to_spanish(): void
    {
        app()->setLocale('es');

        $config = FlowConfig::fromArray([
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'say', 'config' => ['text' => 'Hi'], 'next' => 'missing'],
                'hangup' => ['id' => 'hangup', 'type' => 'hangup', 'config' => []],
            ],
        ]);

        $errors = (new FlowGraphErrorMessages)->translate((new FlowGraphValidator)->validate($config));

        $this->assertNotSame([], $errors);
        $this->assertSame(
            trans('ui.graph_error_successor_missing', ['target' => 'missing'], 'es'),
            $errors[0]['message'],
        );
        $this->assertNotSame(
            trans('ui.graph_error_successor_missing', ['target' => 'missing'], 'en'),
            $errors[0]['message'],
        );
    }

    public function test_missing_terminal_is_translated_to_german(): void
    {
        app()->setLocale('de');

        $config = FlowConfig::fromArray([
            'start_step' => 's1',
            'steps' => [
                's1' => ['id' => 's1', 'type' => 'say', 'config' => ['text' => 'Hi'], 'next' => null],
            ],
        ]);

        $errors = (new FlowGraphErrorMessages)->translate((new FlowGraphValidator)->validate($config));

        $this->assertSame(
            trans('ui.graph_error_missing_terminal', [], 'de'),
            $errors[0]['message'],
        );
    }

    public function test_flow_config_exception_is_translated(): void
    {
        app()->setLocale('fr');

        $message = (new FlowGraphErrorMessages)->fromConfigException(
            new InvalidArgumentException("Start step 'ghost' not found in steps"),
        );

        $this->assertSame(
            trans('ui.graph_error_start_missing', ['step' => 'ghost'], 'fr'),
            $message,
        );
    }
}
