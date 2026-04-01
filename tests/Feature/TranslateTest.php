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
use Tobento\App\MachineTranslator\Feature\Translate;
use Tobento\Service\MachineTranslator\MachineTranslatorInterface;
use Tobento\Service\MachineTranslator\MachineTranslatorsInterface;
use Tobento\Service\Support\Str;

class TranslateTest extends \Tobento\App\Testing\TestCase
{
    use \Tobento\App\Testing\Addon\LanguagesAddon;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\MachineTranslator\Boot\MachineTranslator::class);
        return $app;
    }

    public function testTranslateFailsWithoutPermission()
    {
        $http = $this->fakeHttp();
        $http->request(
            method: 'POST',
            uri: '/machine-translate',
            body: ['text' => 'Hello', 'locale' => 'de']
        );
        
        $http->response()
            ->assertStatus(403)
            ->assertBodyContains('You don\'t have a required "machine-translate" permission.');
    }
    
    public function testFailsWhenTextAndTextsMissing()
    {
        $this->fakeConfig()->with('machine-translator.features', [
            new Translate(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(
            method: 'POST',
            uri: '/machine-translate',
            body: ['locale' => 'de']
        );

        $http->response()
            ->assertStatus(422)
            ->assertJson([
                'message' => Str::esc('Missing "text or texts"'),
            ]);
    }
    
    public function testFailsWhenTextIsNotString()
    {
        $this->fakeConfig()->with('machine-translator.features', [
            new Translate(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(
            method: 'POST',
            uri: '/machine-translate',
            body: ['text' => ['not-a-string'], 'locale' => 'de']
        );

        $http->response()
            ->assertStatus(422)
            ->assertJson([
                'message' => Str::esc('Invalid "text"'),
            ]);
    }
    
    public function testFailsWhenTextIsEmpty()
    {
        $this->fakeConfig()->with('machine-translator.features', [
            new Translate(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(
            method: 'POST',
            uri: '/machine-translate',
            body: ['text' => '', 'locale' => 'de']
        );

        $http->response()
            ->assertStatus(422)
            ->assertJson([
                'message' => Str::esc('Invalid "text"'),
            ]);
    }
    
    public function testFailsWhenLocaleMissing()
    {
        $this->fakeConfig()->with('machine-translator.features', [
            new Translate(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(
            method: 'POST',
            uri: '/machine-translate',
            body: ['text' => 'Hello']
        );

        $http->response()
            ->assertStatus(422)
            ->assertJson([
                'message' => Str::esc('Missing "locale"'),
            ]);
    }
    
    public function testFailsWhenTranslatorUnknown()
    {
        $this->fakeConfig()->with('machine-translator.features', [
            new Translate(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(
            method: 'POST',
            uri: '/machine-translate',
            body: [
                'text' => 'Hello',
                'locale' => 'de',
                'translator' => 'does-not-exist',
            ]
        );

        $http->response()
            ->assertStatus(422)
            ->assertJson([
                'message' => Str::esc('Unknown translator "does-not-exist"'),
            ]);
    }
    
    public function testFailsWhenTextsContainInvalidEntry()
    {
        $this->fakeConfig()->with('machine-translator.features', [
            new Translate(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(
            method: 'POST',
            uri: '/machine-translate',
            body: [
                'texts' => ['a' => '', 'b' => 'World'],
                'locale' => 'de',
            ]
        );

        $http->response()
            ->assertStatus(422)
            ->assertJson([
                'message' => Str::esc('Invalid "texts[a]"'),
            ]);
    }
    
    public function testTranslateSingleSuccess()
    {
        $this->fakeConfig()->with('machine-translator.features', [
            new Translate(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(
            method: 'POST',
            uri: '/machine-translate',
            body: ['text' => 'Hello', 'locale' => 'de']
        );

        $http->response()
            ->assertStatus(200)
            ->assertJson([
                'translated' => 'Hello',
                'locale' => 'de',
                'text' => 'Hello',
            ]);
    }

    public function testTranslateManySuccess()
    {
        $this->fakeConfig()->with('machine-translator.features', [
            new Translate(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(
            method: 'POST',
            uri: '/machine-translate',
            body: [
                'texts' => ['a' => 'Hello', 'b' => 'World'],
                'locale' => 'de',
            ]
        );

        $http->response()
            ->assertStatus(200)
            ->assertJson([
                'translated' => ['a' => 'Hello', 'b' => 'World'],
                'locale' => 'de',
                'texts' => ['a' => 'Hello', 'b' => 'World'],
            ]);
    }
    
    public function testLocalized()
    {
        $this->fakeConfig()->with('machine-translator.features', [
            new Translate(withAcl: false),
        ]);

        $http = $this->fakeHttp();
        $http->request(
            method: 'POST',
            uri: 'de/machine-translate',
            body: [
                'texts' => ['a' => '', 'b' => 'World'],
                'locale' => 'de',
            ],
        );
        
        $this->withLanguages('en', 'de');
        
        $http->response()
            ->assertStatus(422)
            ->assertJson([
                'message' => Str::esc('Ungültig "texts[a]"'),
            ]);
    }
}