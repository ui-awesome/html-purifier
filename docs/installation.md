# Installation

HTML Purifier is framework-independent and requires PHP 8.4 or newer with the `dom` extension.

```bash
composer require ui-awesome/html-purifier:^0.1
```

The package has no other runtime dependencies. No cache directory, frontend build, JavaScript assets, or service
configuration is required.

Load the application's Composer autoloader and call `Purifier::purify()`.

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use uiawesome\htmlpurifier\Purifier;

$html = (new Purifier())->purify('<p onclick="steal()">Hello <b>world</b></p><script>steal()</script>');

echo $html;
// <p>Hello <b>world</b></p>
```

Consult [configuration](configuration.md), [usage examples](examples.md) and [testing](testing.md) for the next steps.

[Back to documentation](../README.md#documentation)
