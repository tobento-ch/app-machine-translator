# App Machine Translator

Application-level integration for machine translation, built on top of the [Machine Translator Service](https://github.com/tobento-ch/service-machine-translator).

## Table of Contents

- [Getting Started](#getting-started)
    - [Requirements](#requirements)
- [Documentation](#documentation)
    - [App](#app)
    - [Machine Translator Boot](#machine-translator-boot)
        - [Machine Translator Config](#machine-translator-config)
    - [Basic Usage](#basic-usage)
    - [Features](#features)
        - [Translate Feature](#translate-feature)
    - [JavaScript Translator](#javascript-translator)
    - [Learn More](#learn-more)
        - [Events For Translators](#events-for-translators)
- [Credits](#credits)
___

# Getting Started

Add the latest version of the app machine-translator project running this command.

```
composer require tobento/app-machine-translator
```

## Requirements

- PHP 8.4 or greater

# Documentation

## App

Check out the [**App Skeleton**](https://github.com/tobento-ch/app-skeleton) if you are using the skeleton.

You may also check out the [**App**](https://github.com/tobento-ch/app) to learn more about the app in general.

## Machine Translator Boot

The `MachineTranslator` boot integrates the Tobento [Machine Translator Service](https://github.com/tobento-ch/service-machine-translator) into your application.

It provides:

* loading of the `machine-translator.php` configuration  
* binding of all service-machine-translator interfaces  
* installing the machine-translator migration  
* registering configured translation features  
* setting up lazy machine translators and the default translator

```php
use Tobento\App\AppFactory;
use Tobento\Service\MachineTranslator\MachineTranslatorInterface;
use Tobento\Service\MachineTranslator\MachineTranslatorsInterface;

// Create the app
$app = new AppFactory()->createApp();

// Add directories:
$app->dirs()
    ->dir(realpath(__DIR__.'/../'), 'root')
    ->dir(realpath(__DIR__.'/../app/'), 'app')
    ->dir($app->dir('app').'config', 'config', group: 'config')
    ->dir($app->dir('root').'public', 'public')
    ->dir($app->dir('root').'vendor', 'vendor');

// Booting:
$app->boot(\Tobento\App\MachineTranslator\Boot\MachineTranslator::class);
$app->booting();

// Implemented interfaces
$machineTranslator = $app->get(MachineTranslatorInterface::class);
$machineTranslators = $app->get(MachineTranslatorsInterface::class);

// Run the app
$app->run();
```

### Machine Translator Config

The configuration for the machine translator is located in the `app/config/machine-translator.php` file at the default [**App Skeleton**](https://github.com/tobento-ch/app-skeleton) config location.

Here you can define the [Machine Translators](https://github.com/tobento-ch/service-machine-translator#translator) available to your application, as well as enable optional [Translation Features](#features).

### Basic Usage

If you're new to working with machine translators in Tobento, start with the  
[Basic Usage section of the Machine Translator Service](https://github.com/tobento-ch/service-machine-translator#basic-usage).  
It explains how to create and use translators, how translation results are structured, and provides the foundation for how App-Machine-Translator builds on top of the underlying service.

## Features

### Translate Feature

The **Translate** feature provides an HTTP endpoint for performing machine translations directly from your application.  
It is designed for any workflow that requires on-demand machine translation through a simple HTTP API, such as backend services, admin tools, automation scripts, or JavaScript integrations.

This feature offers:

- a POST `/machine-translate` endpoint (optionally localized per locale)
- support for translating **one** or **many** texts in a single request
- automatic validation of input fields
- automatic selection of the default translator if none is specified
- ACL-protected access (`machine-translate` permission)
- structured JSON responses for both success and error cases
- logging of translation failures via the `LoggerTrait`
- optional route localization using the `RouteLocalizerInterface`

The feature installs an extended migration to support translation logging and tracking.

#### Config

Enable the feature in your [machine-translator.php config](#machine-translator-config):

```php
'features' => [
    new \Tobento\App\MachineTranslator\Feature\Translate(
        withAcl: false, // WARNING: Disables permission checks. Only use in development.
        localizeRoute: true, // Localize the route per locale
    ),
],
```

> [!WARNING]  
> **Security Warning:**  
> Disabling ACL (`withAcl: false`) removes all permission checks for the translation endpoint.  
> This should only be used during development or in trusted internal environments.

**ACL Permissions**

This feature defines the following ACL permission:

- `machine-translate` - User can perform machine translations.

If you are using the [App Backend](https://github.com/tobento-ch/app-backend), you can assign these permissions to roles or users in the backend interface.

#### Request Format

You may send either:

- a single text:  
  `text: string`

or

- multiple texts:  
  `texts: array<string>`

Additional fields:

- `locale` - the target locale (required)
- `translator` - the translator name (optional; defaults to the first configured translator)

#### Example Request (single)

```json
POST /machine-translate
{
    "text": "Hello world",
    "locale": "de"
}
```

Example Success Response

```json
{
    "translated": "Hallo Welt",
    "locale": "de",
    "text": "Hello world"
}
```

#### Example Request (many)

```json
POST /machine-translate
{
    "texts": {
        "title": "Hello",
        "body": "How are you?"
    },
    "locale": "fr"
}
```

Example Success Response

```json
{
    "translated": {
        "title": "Bonjour",
        "body": "Comment allez-vous?"
    },
    "locale": "fr",
    "texts": {
        "title": "Hello",
        "body": "How are you?"
    }
}
```

For programmatic usage from JavaScript (e.g., admin tools, automation, UI helpers), see the [JavaScript Translator](#javascript-translator).

#### Logging

The [App Logging Boot](https://github.com/tobento-ch/app-logging#logging-boot) is enabled by default, so no additional setup is required to log machine translation activity.

In the ```app/config/logging.php``` file you may define the logger to be used, otherwise the default logger will be used:

```php
'aliases' => [
    // Log translation failures using the "daily" logger:
    \Tobento\App\MachineTranslator\Feature\Translate::class => 'daily',
    
    // Or disable logging entirely:
    \Tobento\App\MachineTranslator\Feature\Translate::class => 'null',
],
```

## JavaScript Translator

The **JavaScript Translator** provides a lightweight client for performing machine translations from JavaScript.  
It is intended for use in admin interfaces, tooling, automation, or any environment where translations need to be requested from the browser or another JS runtime.

This module communicates with the [Translate Feature](#translate-feature) endpoint and offers a simple API for translating one or many texts.

### Example

The following example demonstrates how to use the JavaScript Translator together with [App View](https://github.com/tobento-ch/app-view).  
Make sure App View is installed and its boot is enabled before using this example.

```php
$app->boot(\Tobento\App\View\Boot\View::class);
$app->boot(\Tobento\App\View\Boot\Form::class);
```

This setup allows you to attach translation behavior to any element using `data-machine-translator` attributes.  
When clicked, the element triggers a request to the [Translate Feature](#translate-feature) endpoint and writes the translated text into the target field.

**Example View**

```php
<?php
use Tobento\Service\Tag\Attributes;

$mta = new Attributes([
    'class' => 'button',

    'data-machine-translator' => [
        // The translation endpoint (Translate Feature route):
        'url' => (string)$view->routeUrl('machine-translate'),

        // Use the first matching field inside the nearest [data-field] container:
        'from_first' => '[data-field]',

        // Explicit source field(s) (optional):
        //'from' => 'text.en', // or 'text[en]' - same result
        //'from' => ['text.en', 'text.fr'],

        // Select source using a CSS selector (optional):
        // Useful for row-scoped translation in tables (app-translation-web)
        //'from_selector' => '[data-entity-id="123"] [data-field="message"]',

        // Override target locale (optional):
        //'locale' => 'de', // otherwise inferred from last segment of "to"

        // Target field is set individually on each button below:
        //'to' => 'text.de',

        // Select target using a CSS selector (optional):
        // Useful when the target is not a simple input[name="..."]
        //'to_selector' => '[data-entity-id="123"] textarea[name="translation"]',

        // Select a specific translator (optional):
        //'translator' => 'deepl', // or 'google', 'openai', etc.

        // Optional messages:
        'empty_message' => 'No text found to translate from.',
        'target_not_empty_message' => 'Target already contains text.',
    ],
]);

$form = $view->form();
?>
<!DOCTYPE html>
<html lang="<?= $view->esc($view->get('htmlLang', 'en')) ?>">
	
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        
        <title>Demo View</title>
        
        <?= $view->render('inc/head') ?>
        <?= $view->assets()->render() ?>
        
        <?php
        //$view->asset('css/basis.css'); // added in 'inc/head'
        //$view->asset('css/app.css'); // added in 'inc/head'
        $view->asset('assets/machine-translator/translator.js')->attr('type', 'module');
        $view->asset('assets/js-notifier/notifier.css');
        ?>
    </head>
    
    <body<?= $view->tagAttributes('body')->add('class', 'page')->render() ?>>

        <?= $view->render('inc/header') ?>
        <?= $view->render('inc/nav') ?>

        <main class="page-main">

            <?= $view->render('inc.breadcrumb') ?>
            <?= $view->render('inc.messages') ?>

            <h1 class="text-xl">Demo View</h1>
            
            <?php $form = $view->form(); ?>
            <?= $form->form() ?>
            
            <div class="field" data-field="text">
                <span<?= $mta->add('data-machine-translator', ['to' => 'text.de']) ?>>Translate</span>
                <?= $form->input(
                    type: 'text',
                    name: 'text.de',
                ) ?>
                
                <span<?= $mta->add('data-machine-translator', ['to' => 'text.fr']) ?>>Translate</span>
                <?= $form->input(
                    type: 'text',
                    name: 'text.fr',
                ) ?>
                
                <span<?= $mta->add('data-machine-translator', ['to' => 'text.en']) ?>>Translate</span>
                <?= $form->input(
                    type: 'text',
                    name: 'text.en',
                ) ?>
            </div>

            <?= $form->button('Submit') ?>
            <?= $form->close() ?>

        </main>

        <?= $view->render('inc/footer') ?>
    </body>
</html>
```

### How It Works

The JavaScript Translator activates on any element containing a `data-machine-translator` attribute.  
When the element is clicked, the following steps occur:

1. **Resolve the source text**  
   The translator determines which field(s) to read from using one of the following:

   - `from_selector` - select the source using a CSS selector  
     *(useful for row-scoped translation in tables, app-translation-web)*

   - `from_first` - find the first non‑empty field inside the nearest `[data-field]` container

   - `from` - explicit source field name (e.g., `text.en`)

   - `from` (array) - fallback list of field names (first non-empty wins)

2. **Determine the target field**  
   The translator determines where to write the translated text using:

   - `to_selector` - select the target using a CSS selector  
     *(useful for js-editor, row-scoped translation, or custom layouts)*

   - `to` - explicit target field name (e.g., `text.de`)

   If no `locale` is provided, the locale is inferred from the last segment of the target name  
   (e.g., `text.de` to `de`).

3. **Select the translator (optional)**  
   If a translator value is provided (e.g., `"deepl"`), it is included in the request.  
   If omitted, the system automatically uses the first available translator.

4. **Send a request to the Translate Feature endpoint**  
   A POST request is sent to the configured `url` (usually the `/machine-translate` route).

5. **Write the translated text into the target field**  
   The response from the server is inserted into the field defined by `to` or `to_selector`.  
   js-editor fields are also supported via their `data-editor-id`.

6. **Display user feedback via js-notifier**  
   The translator uses **js-notifier** to show:
   - success messages  
   - validation warnings (e.g., empty source field)  
   - server errors (e.g., translation failed)

   **Smart overwrite protection:**  
   Translation is only blocked if the target contains *different* text.  
   If the target contains the *same* text as the source (common after imports), translation proceeds normally.

This provides a smooth, interactive translation workflow without requiring custom JavaScript.

#### JS-Editor Support

The JavaScript Translator also supports [js-editor](https://github.com/tobento-ch/js-editor) fields.
If the target field is managed by js-editor, the translated text is automatically written into the editor's content area using its `data-editor-id` attribute.

This allows translation buttons to work seamlessly with rich-text editors in the same way they do with standard `<input>` and `<textarea>` fields.

### Integration with App CRUD

When using [App CRUD](https://github.com/tobento-ch/app-crud), the JavaScript Translator integrates through the CRUD field system.  
Fields that support machine translation automatically render the appropriate `data-machine-translator` attributes, and the JavaScript Translator activates on these attributes without requiring any manual JavaScript setup.

This means:

- translation buttons are added automatically for supported fields  
- inline-table fields can also use machine translation  
- js-editor fields receive translated content correctly  
- custom translator providers can be configured per field  

The behavior is fully driven by the field configuration in App CRUD, while the JavaScript Translator handles the client-side interaction.

For details on configuring translation in CRUD fields, see the [**Machine Translator Field documentation**](https://github.com/tobento-ch/app-crud#machine-translator) in App CRUD.

## Learn More

### Events For Translators

The [Machine Translator Boot](#machine-translator-boot) adapts each created translator to dispatch the events defined by the [Event Machine Translator Adapter](https://github.com/tobento-ch/service-machine-translator#event-machine-translator-adapter).

To enable event dispatching, install  
[App Event](https://github.com/tobento-ch/app-event) and boot it:

```php
$app->boot(\Tobento\App\Event\Boot\Event::class);
```

Once booted, the translator will trigger the events described in the
[Machine Translator Adapter Events](https://github.com/tobento-ch/service-machine-translator?tab=readme-ov-file#event-machine-translator-adapter).

For listening to events, see the
[Add Listeners](https://github.com/tobento-ch/app-event#add-listeners) section.

# Credits

- [Tobias Strub](https://www.tobento.ch)
- [All Contributors](../../contributors)