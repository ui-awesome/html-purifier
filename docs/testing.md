# Testing

This package provides a consistent set of [Composer](https://getcomposer.org/) scripts for local validation.

Tool references:

- [Actionlint](https://github.com/rhysd/actionlint) for GitHub Actions workflow linting.
- [Chrome](https://www.google.com/chrome/) in headless mode for the end-to-end tests.
- [Codespell](https://github.com/codespell-project/codespell) for spelling checks.
- [Composer Require Checker](https://github.com/maglnet/ComposerRequireChecker) for dependency definition checks.
- [Easy Coding Standard (ECS)](https://github.com/easy-coding-standard/easy-coding-standard) for coding standards.
- [EditorConfig Checker](https://github.com/editorconfig-checker/editorconfig-checker) for EditorConfig compliance.
- [Gitleaks](https://github.com/gitleaks/gitleaks) for secret scanning.
- [Infection](https://infection.github.io/) for mutation testing.
- [Markdownlint-cli2](https://github.com/DavidAnson/markdownlint-cli2) for Markdown linting.
- [PHPBench](https://github.com/phpbench/phpbench) for wall-time benchmarks.
- [PHPStan](https://phpstan.org/) for static analysis.
- [PHPUnit](https://phpunit.de/) for unit tests.
- [Prettier](https://prettier.io/) for Markdown and YAML formatting checks.
- [Rector](https://github.com/rectorphp/rector) for automated refactoring.
- [Tally](https://github.com/phpstan/tally) for instruction-count benchmarks.
- [Yamllint](https://github.com/adrienverge/yamllint) for YAML linting.
- [Zizmor](https://github.com/zizmorcore/zizmor) for GitHub Actions security audits.

## Automated refactoring (Rector)

Run Rector to apply automated code refactoring. This command modifies files.

```bash
composer rector
```

Preview the refactoring without modifying files.

```bash
composer rector-check
```

## Benchmarks (Tally and PHPBench)

Both suites run `Purifier::purify()` and `Purifier::purifyDocument()` on the same deterministic corpus, defined once in
`benchmarks/support/Corpus.php`: a short comment, an article and a long article, a table, paragraphs with distinct and
with repeated inline styles, paragraphs with links and images, an editor export made mostly of discarded markup, plain
text, a whole document with a style sheet, markup that the parser guard refuses, a short comment with unsafe content
that needs a second pass, and the short fragments of a page of widgets, purified one by one. Each case checks once,
outside the measured code, that its document still produces the exact markup its branch must produce.

Every measured call purifies its own copy of the document, because PHP marks a string that passed a UTF-8 check and a
call that received the same string again would skip that check. Tally makes the copy while counting is paused; PHPBench
times it, which adds the same small cost to every run.

Tally (`benchmarks/tally`, `tally.php`) counts instructions, estimated cycles and memory under Valgrind, so its numbers
do not depend on the load of the machine. It needs Linux on x86_64 or aarch64 with the `posix` extension.

```bash
composer tally
```

PHPBench (`benchmarks/phpbench`, `phpbench.json`) measures wall time. Identical code can differ by several percent
between runs, so its comparison only reveals large regressions.

```bash
composer phpbench
```

Both configurations enable OPcache in shared memory, disable JIT and turn off an OPcache file cache configured in the
local `php.ini`, so local runs follow the same rules as CI. Results stay in the ignored `runtime/` directory.

### Comparing a change with its base

Store a baseline on the base commit, then switch to the change and compare. The PHPBench comparison fails with exit code
2 when the mode time grows by more than 20 % or the peak memory by more than 10 %.

```bash
composer phpbench-baseline
# Switch to the change.
composer phpbench-compare
```

Tally compares counts with expected numbers written into the benchmarks. Keep the results of the base commit, write them
as the expected numbers on the change, and count again; the run fails when a case does more work than the tolerance
allows: 2 % instructions, 5 % cycles and 5 % memory.

```bash
composer tally-baseline
# Switch to the change.
vendor/bin/tally accept runtime/tally/baseline
composer tally
```

`tally accept` adds `#[Expected]` and `#[ExpectedFor]` attributes to the benchmark files. Discard those edits after
comparing: the repository commits no expected numbers, because counts depend on the PHP build, its settings and the
system libraries, and do not transfer from one machine to another.

### Benchmarks in CI

The `benchmark` workflow runs both suites on every push and pull request through the shared `tally.yml` and
`phpbench.yml` workflows. Each job measures the base commit, the first parent, and then the head commit on the same
`ubuntu-24.04` runner, both with the benchmarks of the head commit. Tally fails the job on a regression; PHPBench
publishes its comparison in the job summary and only warns.

## Coding standards (ECS)

ECS uses PER Coding Style and the PHP 8.4 rules from `php-forge/coding-standard`. StyleCI uses the `recommended` preset
with project overrides.

Check coding standards without modifying files.

```bash
composer ecs-check
```

Apply coding standard fixes. Review the changes before keeping them.

```bash
composer ecs
```

## Dependency definition check

Verify that runtime dependencies are correctly declared in `composer.json`.

CI installs Composer Require Checker as a tool. Its parser requirement can conflict with the other development tools, so
the package does not require it; install it once to run the check locally:

```bash
composer global require maglnet/composer-require-checker
composer check-dependencies
```

## End-to-end tests (OWASP samples and Chrome)

The `e2e` test suite purifies every sample of the
[OWASP XSS Filter Evasion Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/XSS_Filter_Evasion_Cheat_Sheet.html)
as a fragment and as a document, with the default policy and with every feature enabled. It checks that no output keeps
a script carrier, that a second pass with the same policy changes nothing, and that headless Chrome runs no script when
it loads the outputs. An unsanitized control proves on every run that a script would be detected.

```bash
composer e2e
```

The suite is not part of `composer tests`. It needs network access on its first run, to download the sheet at a pinned
commit into the ignored `runtime/e2e` directory, and Chrome or Chromium on `PATH`. Set `CHROME_BIN` to use another
binary. The command fails when Chrome is missing instead of skipping the browser check.

## Mutation testing (Infection)

Run mutation testing.

```bash
composer mutation
```

Run mutation testing with PHPStan static analysis enabled.

```bash
composer mutation-static
```

Thresholds, thread count and memory options live in `infection.json5`. CI enforces the same thresholds.

## Repository quality checks

CI runs actionlint, codespell, EditorConfig Checker, markdownlint-cli2, Prettier and yamllint through the shared
[yii2-framework/actions](https://github.com/yii2-framework/actions) quality workflow. The repository's formatting rules
stay in `.editorconfig`.

Make actionlint and ShellCheck available on `PATH` to lint workflows locally.

```bash
composer actionlint
```

## Static analysis (PHPStan)

Run static analysis.

```bash
composer static
```

## Unit tests (PHPUnit)

Run the full test suite.

```bash
composer tests
```

## Workflow security checks

CI runs zizmor and Gitleaks through the shared security workflow. Gitleaks uses its default rules. The Gitleaks scan
requires `GITLEAKS_LICENSE` in the workflow.

Make zizmor available on `PATH` to audit the workflows locally with the same pedantic persona.

```bash
composer zizmor
```

Zizmor needs GitHub API access for its online audits. Use the offline flag to run without API access.

```bash
composer zizmor -- --offline
```

Report hosted CI execution and its PHP/OS matrix separately from these local commands. Keep generated reports in ignored
`internal/`.

## Passing extra arguments

Composer scripts support forwarding additional arguments using `--`.

Run PHPUnit with code coverage report generation.

```bash
composer tests -- --coverage-html internal/coverage
```

Run PHPStan with a different memory limit.

```bash
composer static -- --memory-limit=512M
```

[Back to documentation](../README.md#documentation)
