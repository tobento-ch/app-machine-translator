<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);

namespace Tobento\App\MachineTranslator\Test\Feature;

use Tobento\App\AppInterface;
use Tobento\Service\Event\EventsInterface;
use Tobento\Service\MachineTranslator\Adapter\EventMachineTranslator;
use Tobento\Service\MachineTranslator\Event;
use Tobento\Service\MachineTranslator\MachineTranslatorInterface;
use Tobento\Service\MachineTranslator\MachineTranslatorsInterface;

class MachineTranslatorBootTest extends \Tobento\App\Testing\TestCase
{
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\MachineTranslator\Boot\MachineTranslator::class);
        $app->boot(\Tobento\App\Event\Boot\Event::class);
        return $app;
    }

    public function testInterfacesAreAvailable()
    {
        $app = $this->bootingApp();

        $this->assertInstanceOf(MachineTranslatorInterface::class, $app->get(MachineTranslatorInterface::class));
        $this->assertInstanceOf(MachineTranslatorsInterface::class, $app->get(MachineTranslatorsInterface::class));
    }
    
    public function testDefaultTranslatorAreAvailable()
    {
        $app = $this->bootingApp();
        $translators = $app->get(MachineTranslatorsInterface::class);
        
        $this->assertTrue($translators->has('null'));
    }
    
    public function testTranslatorsAreAdapted()
    {
        $app = $this->bootingApp();
        $translators = $app->get(MachineTranslatorsInterface::class);
        
        $this->assertInstanceOf(EventMachineTranslator::class, $translators->get('null'));
    }
    
    public function testTranslatingText()
    {
        $app = $this->bootingApp();
        $translator = $app->get(MachineTranslatorInterface::class);
        
        $this->assertSame('Welcome', $translator->translate('Welcome', 'de'));
    }
    
    public function testEventsAreDispatched()
    {
        $app = $this->bootingApp();
        $events = $app->get(EventsInterface::class);
        
        $captured = [];
        $events->listen(function(Event\TranslationSuccess $event) use (&$captured) {
            $captured[] = $event;
        });
        
        $translator = $app->get(MachineTranslatorInterface::class);
        $this->assertSame('Welcome', $translator->translate('Welcome', 'de'));
        
        $event = $captured[0];

        $this->assertSame(['Welcome'], $event->texts());
        $this->assertSame(['Welcome'], $event->translated());
        $this->assertSame('de', $event->locale());
        $this->assertSame('null', $event->translator()->name());
    }
}