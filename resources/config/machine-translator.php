<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

use Psr\Container\ContainerInterface;
use Tobento\App\MachineTranslator\Feature;
use Tobento\Service\MachineTranslator\Azure;
use Tobento\Service\MachineTranslator\DeepL;
use Tobento\Service\MachineTranslator\Google;
use Tobento\Service\MachineTranslator\MachineTranslatorInterface;
use Tobento\Service\MachineTranslator\MachineTranslatorsInterface;
use Tobento\Service\MachineTranslator\NonTranslatableStrategy;
use Tobento\Service\MachineTranslator\NullMachineTranslator;
use Tobento\Service\MachineTranslator\RotatingMachineTranslator;

return [

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    |
    | Configure the features you wish to use or remove uneeded.
    |
    | See: https://github.com/tobento-ch/app-machine-tanslator#features
    |
    */
    
    'features' => [
        new Feature\Translate(),
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Machine Translators
    |--------------------------------------------------------------------------
    |
    | Define all machine translators available to your application.
    |
    | The FIRST entry becomes the default translator.
    |
    | Each translator may be defined using:
    |   - a factory class with config
    |   - a closure for full control
    |   - a prebuilt translator instance
    |
    | see: github.com/tobento-ch/service-machine-translator#lazy-translators
    | see: github.com/tobento-ch/service-machine-translator#non-translatable-strategies    
    */

    'translators' => [

        // Azure Example
        /*'azure' => static function(Azure\MachineTranslatorFactory $factory): MachineTranslatorInterface {
            return $factory->createTranslator('azure', [
                'apiKey' => 'AZURE_TRANSLATOR_KEY',
                'region' => 'westeurope',
                'nonTranslatableStrategy' => new NonTranslatableStrategy\Placeholder(),
            ]);
        },*/
        
        // DeepL Example
        /*'deepl' => static function(DeepL\MachineTranslatorFactory $factory): MachineTranslatorInterface {
            return $factory->createTranslator('deepl', [
                'apiKey' => 'DEEPL_KEY',
                'nonTranslatableStrategy' => new NonTranslatableStrategy\Placeholder(),
            ]);
        },*/
        
        // Google Example
        /*'google' => static function(Google\MachineTranslatorFactory $factory): MachineTranslatorInterface {
            return $factory->createTranslator('google', [
                'apiKey' => 'GOOGLE_TRANSLATE_KEY',
                'nonTranslatableStrategy' => new NonTranslatableStrategy\Placeholder(),
            ]);
        },*/

        // Rotating Example
        /*'rotating' => static function (
            string $name,
            MachineTranslatorsInterface $translators,
        ): MachineTranslatorInterface {
            return new RotatingMachineTranslator(
                translators: $translators,
                name: $name,
                
                // Only use these translators (optional)
                //only: ['azure', 'google'],

                // Exclude these translators (optional)
                //except: [],

                // Fallback translator name (optional)
                fallback: 'null',
                // or:
                //fallback: null, // will throw if all fail

                // Rotation strategy
                strategy: RotatingMachineTranslator::STRATEGY_FAILOVER,
                // or:
                //strategy: RotatingMachineTranslator::STRATEGY_ROUND_ROBIN,
            );
        },*/

        // A null translator (always available)
        'null' => static fn(ContainerInterface $c) => $c->get(NullMachineTranslator::class),
    ],

];