# Upgrade Guide

## 0.2.0

The namespace has one lowercase segment for each word of the package name. Class names, methods and output did not
change.

| Before                     | After                       |
| -------------------------- | --------------------------- |
| `uiawesome\htmlpurifier\*` | `uiawesome\html\purifier\*` |

Update the package and the imports of the project, here in `src` and `tests`:

```bash
composer require ui-awesome/html-purifier:^0.2
find src tests -name '*.php' -exec perl -pi -e 's/uiawesome\\htmlpurifier/uiawesome\\html\\purifier/g' {} +
```

The package requires `ui-awesome/svg-sanitizer` `^0.3`, whose namespace changed to `uiawesome\svg\sanitizer`. Its
[upgrade guide](https://github.com/ui-awesome/svg-sanitizer/blob/main/UPGRADE.md) has the command for projects that use
it directly.
