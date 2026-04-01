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
 
namespace Tobento\App\MachineTranslator\Feature;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Tobento\App\AppInterface;
use Tobento\App\Boot;
use Tobento\App\Language\RouteLocalizerInterface;
use Tobento\App\Logging\LoggerTrait;
use Tobento\App\Migration\Boot\Migration;
use Tobento\Service\Acl\AclInterface;
use Tobento\Service\MachineTranslator\Exception\TranslateException;
use Tobento\Service\MachineTranslator\MachineTranslatorsInterface;
use Tobento\Service\Requester\RequesterInterface;
use Tobento\Service\Responser\ResponserInterface;
use Tobento\Service\Routing\RouterInterface;
use Tobento\Service\Support\Str;
use function Tobento\App\Translation\trans;

class Translate extends Boot
{
    use LoggerTrait;
    
    public const INFO = [
        'boot' => [
            'Translate route',
        ],
    ];
    
    public const BOOT = [
        Migration::class,
        
        // HTTP:
        \Tobento\App\Http\Boot\ErrorHandler::class,
        \Tobento\App\Http\Boot\Routing::class,
        \Tobento\App\Http\Boot\RequesterResponser::class,
        
        // I18n:
        \Tobento\App\Language\Boot\Language::class,
        \Tobento\App\Translation\Boot\Translation::class,
        
        // USER:
        \Tobento\App\User\Boot\HttpUserErrorHandler::class,
        \Tobento\App\User\Boot\Acl::class,
        \Tobento\App\User\Boot\User::class,
        
        // MISC:
        \Tobento\App\Logging\Boot\Logging::class,
    ];
    
    /**
     * Create a new instance.
     *
     * @param bool $withAcl
     */
    public function __construct(
        protected bool $withAcl = true,
        protected bool $localizeRoute = false,
    ) {}
    
    /**
     * Boot application services.
     *
     * @param Migration $migration
     * @param AppInterface $app
     * @return void
     */
    public function boot(Migration $migration, AppInterface $app): void
    {
        $migration->install(\Tobento\App\MachineTranslator\Migration\MachineTranslatorExtended::class);
        
        $acl = $app->get(AclInterface::class);
        $acl->rule('machine-translate')->description('User can machine translate.');
        
        if ($this->withAcl === false) {
            $acl->addPermissions(['machine-translate']);
        }
        
        // Routes:
        $router = $app->get(RouterInterface::class);
        
        $route = $router->post(
            uri: '{?locale}/machine-translate',
            handler: [$this, 'translate'],
        )->name('machine-translate')
         ->middleware(...$this->configureMiddlewares($app));
        
        if ($this->localizeRoute) {
            $app->get(RouteLocalizerInterface::class)->localizeRoute($route);
        }
        
        $this->configureRoutes($router, $app);
    }
    
    /**
     * Translate action
     *
     * @param RequesterInterface $requester
     * @param MachineTranslatorsInterface $translators
     * @param ResponserInterface $responser
     * @return ResponseInterface
     */
    public function translate(
        RequesterInterface $requester,
        MachineTranslatorsInterface $translators,
        ResponserInterface $responser,
    ): ResponseInterface {

        $input = $requester->input();

        $text = $input->get('text');
        $texts = $input->get('texts');
        $locale = $input->get('locale', '');
        $translatorName = $input->get('translator', '');

        // Escaping here is intentional: translations may be user‑editable and untrusted.
        // JS‑notifier is safe by design, but future changes could introduce HTML.
        
        // Validate required fields
        if ($text === null && $texts === null) {
            return $responser->json(
                ['message' => Str::esc(trans('Missing ":param"', [':param' => 'text or texts']))],
                422,
            );
        }
        
        if ($text !== null && !is_string($text)) {
            return $responser->json(
                data: ['message' => Str::esc(trans('Invalid ":param"', [':param' => 'text']))],
                code: 422,
            );
        }

        if ($texts !== null && !is_array($texts)) {
            return $responser->json(
                ['message' => Str::esc(trans('Invalid ":param"', [':param' => 'texts']))],
                422
            );
        }

        if ($locale === '') {
            return $responser->json(
                data: ['message' => Str::esc(trans('Missing ":param"', [':param' => 'locale']))],
                code: 422,
            );
        }

        if ($translatorName === '') {
            $translatorName = $translators->names()[0] ?? 'null';
        }

        if (! $translators->has($translatorName)) {
            return $responser->json(
                data: ['message' => Str::esc(trans('Unknown translator ":name"', [':name' => $translatorName]))],
                code: 422,
            );
        }

        $translator = $translators->get($translatorName);
        
        // Translate single:
        if (is_string($text)) {
            
            if ($text === '') {
                return $responser->json(
                    ['message' => Str::esc(trans('Invalid ":param"', [':param' => 'text']))],
                    422,
                );                
            }

            try {
                $translated = $translator->translate(
                    text: $text,
                    locale: $locale,
                );

                return $responser->json(
                    data: [
                        'translated' => $translated,
                        'locale' => $locale,
                        'text' => $text,
                    ],
                    code: 200,
                );
            } catch (TranslateException $e) {
                $this->getLogger()->error(
                    message: sprintf('Translating failed: %s', $e->getMessage()),
                    context: ['exception' => $e],
                );
                
                return $responser->json(
                    data: ['message' => Str::esc(trans('Translating failed'))],
                    code: 422,
                );
            }
        }
        
        // Translate many:
        if (is_array($texts)) {
            // Validate each entry
            foreach ($texts as $key => $value) {
                if (!is_string($value) || $value === '') {
                    return $responser->json(
                        ['message' => Str::esc(trans('Invalid ":param"', [':param' => 'texts['.$key.']']))],
                        422,
                    );
                }
            }
            
            try {
                $translatedList = $translator->translateMany(
                    texts: array_values($texts),
                    locale: $locale,
                );

                // Safe remap
                $keys = array_keys($texts);
                if (count($keys) === count($translatedList)) {
                    $translated = array_combine($keys, $translatedList);
                } else {
                    $translated = $translatedList;
                }

                return $responser->json(
                    data: [
                        'translated' => $translated,
                        'locale' => $locale,
                        'texts' => $texts,
                    ],
                    code: 200,
                );
            } catch (TranslateException $e) {
                $this->getLogger()->error(
                    message: sprintf('Translating failed: %s', $e->getMessage()),
                    context: ['exception' => $e],
                );
                
                return $responser->json(
                    data: ['message' => Str::esc(trans('Translating failed'))],
                    code: 422,
                );
            }
        }
        
        return $responser->json(
            ['message' => Str::esc(trans('Invalid request'))],
            422,
        );
    }
    
    /**
     * Configure middlewares for the route(s).
     *
     * @param AppInterface $app
     * @return array
     */
    protected function configureMiddlewares(AppInterface $app): array
    {
        return [
            ['can', 'permission' => 'machine-translate'],
        ];
    }
    
    /**
     * Configure routes
     *
     * @param RouterInterface $router
     * @param AppInterface $app
     * @return void
     */
    protected function configureRoutes(RouterInterface $router, AppInterface $app): void
    {
        // $router->getRoute(name: 'machine-translate')->middleware();
    }
}