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
 
namespace Tobento\App\MachineTranslator\Boot;

use Psr\Container\ContainerInterface;
use Tobento\App\Boot;
use Tobento\App\Boot\Config;
use Tobento\App\MachineTranslator\LazyMachineTranslators;
use Tobento\App\Migration\Boot\Migration;
use Tobento\Service\MachineTranslator\MachineTranslatorInterface;
use Tobento\Service\MachineTranslator\MachineTranslatorsInterface;

class MachineTranslator extends Boot
{
    public const INFO = [
        'boot' => [
            'loading of the machine-translator.php configuration',
            'binding of all service-machine-translator interfaces',
        ],
    ];

    public const BOOT = [
        Config::class,
        Migration::class,
        \Tobento\App\Http\Boot\Http::class,
    ];

    /**
     * Boot application services.
     *
     * @param Migration $migration
     * @param Config $config
     * @return void
     */
    public function boot(Migration $migration, Config $config): void
    {
        // Install migration
        $migration->install(\Tobento\App\MachineTranslator\Migration\MachineTranslator::class);
        
        // Load config
        $config = $config->load('machine-translator.php');
        
        // Lazy translators
        $this->app->set(
            MachineTranslatorsInterface::class,
            static function(ContainerInterface $container) use ($config): MachineTranslatorsInterface {
                return new LazyMachineTranslators(
                    container: $container,
                    translators: $config['translators'] ?? [],
                );
            }
        );
        
        // Default translator
        $this->app->set(
            MachineTranslatorInterface::class,
            static function (MachineTranslatorsInterface $translators): MachineTranslatorInterface {
                return $translators->get(name: $translators->names()[0] ?? 'null');
            }
        );
        
        // Features:
        foreach($config['features'] ?? [] as $feature) {
            if (is_string($feature)) {
                $feature = $this->app->make($feature);
            }
            
            $this->app->boot($feature);
        }
    }
}