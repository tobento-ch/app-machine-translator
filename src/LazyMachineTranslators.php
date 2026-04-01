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

namespace Tobento\App\MachineTranslator;

use Tobento\Service\MachineTranslator\Adapter;
use Tobento\Service\MachineTranslator\Exception\MachineTranslatorNotFoundException;
use Tobento\Service\MachineTranslator\LazyMachineTranslators as ServiceLazyMachineTranslators;
use Tobento\Service\MachineTranslator\MachineTranslatorInterface;

/**
 * Wraps resolved machine translators with the event adapter.
 * Ensures all translators dispatch translation events.
 */
class LazyMachineTranslators extends ServiceLazyMachineTranslators
{
    /**
     * Returns the machine translator registered under the given name.
     *
     * @param string $name The translator name.
     * @return MachineTranslatorInterface
     * @throws MachineTranslatorNotFoundException If no translator is registered with the given name.
     */
    public function get(string $name): MachineTranslatorInterface
    {
        $translator = parent::get($name);

        return $this->createdTranslators[$name] = $this->autowire->resolve(
            Adapter\EventMachineTranslator::class,
            ['translator' => $translator]
        );
    }
}