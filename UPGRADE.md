# Upgrade Guide

Each release lists first what every project has to do, then the cases that apply only to some projects. When upgrading
across several releases, apply them in order, oldest first.

## 0.2.0

### Every project (0.2.0)

1. Update the package and rename the namespace in the imports of the project, here in `src` and `tests`. Class names,
   methods and output did not change.

   ```bash
   composer require ui-awesome/html-purifier:^0.2
   find src tests -name '*.php' -exec perl -pi -e 's/uiawesome\\htmlpurifier/uiawesome\\html\\purifier/g' {} +
   ```

   | Before                     | After                       |
   | -------------------------- | --------------------------- |
   | `uiawesome\htmlpurifier\*` | `uiawesome\html\purifier\*` |

### Only if the project does one of these (0.2.0)

- **Requires `ui-awesome/svg-sanitizer` directly.** Update both packages in one command, then apply the sanitizer's
  [upgrade guide](https://github.com/ui-awesome/svg-sanitizer/blob/main/UPGRADE.md#030):

  ```bash
  composer require ui-awesome/html-purifier:^0.2 ui-awesome/svg-sanitizer:^0.3
  ```
