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

namespace Tobento\App\MachineTranslator\Migration;

use Tobento\Service\Dir\DirsInterface;
use Tobento\Service\Migration\Action\DirCopy;
use Tobento\Service\Migration\Action\DirDelete;
use Tobento\Service\Migration\Action\FilesCopy;
use Tobento\Service\Migration\Action\FilesDelete;
use Tobento\Service\Migration\Actions;
use Tobento\Service\Migration\ActionsInterface;
use Tobento\Service\Migration\MigrationInterface;

class MachineTranslatorExtended implements MigrationInterface
{
    protected array $transFiles;
    
    /**
     * Create a new instance.
     *
     * @param DirsInterface $dirs
     */
    public function __construct(
        protected DirsInterface $dirs,
    ) {
        $resources = realpath(__DIR__.'/../../').'/resources/';
        
        $this->transFiles = [
            $this->dirs->get('trans').'en/' => [
                $resources.'trans/en/en-machine-translator.json',
            ],
            $this->dirs->get('trans').'de/' => [
                $resources.'trans/de/de-machine-translator.json',
            ],
        ];
    }
    
    /**
     * Return a description of the migration.
     *
     * @return string
     */
    public function description(): string
    {
        return 'Machine Translator assets and translation files';
    }
        
    /**
     * Return the actions to be processed on install.
     *
     * @return ActionsInterface
     */
    public function install(): ActionsInterface
    {
        $resources = realpath(__DIR__.'/../../').'/resources/';
        
        return new Actions(
            new FilesCopy(
                files: $this->transFiles,
                type: 'trans',
                description: 'Machine Translator translation files.',
            ),
            new DirCopy(
                dir: $resources.'assets/machine-translator/',
                destDir: $this->dirs->get('public').'assets/machine-translator/',
                name: 'Machine Translator assets',
                type: 'assets',
                description: 'Machine Translator assets.',
            ),
            new DirCopy(
                dir: $this->dirs->get('vendor').'tobento/js-notifier/src/',
                destDir: $this->dirs->get('public').'assets/js-notifier/',
                name: 'JS Notifier assets',
                type: 'assets',
                description: 'JS Notifier assets.',
            ),
        );
    }

    /**
     * Return the actions to be processed on uninstall.
     *
     * @return ActionsInterface
     */
    public function uninstall(): ActionsInterface
    {
        return new Actions(
            new FilesDelete(
                files: $this->transFiles,
                type: 'trans',
                description: 'Machine Translator translation files.',
            ),
            new DirDelete(
                dir: $this->dirs->get('public').'assets/machine-translator/',
                name: 'Machine Translator assets',
                type: 'assets',
                description: 'Machine Translator assets.',
            ),
        );
    }
}