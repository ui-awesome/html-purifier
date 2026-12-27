<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests\e2e\support;

use RuntimeException;

use function explode;
use function file_get_contents;
use function file_put_contents;
use function in_array;
use function is_dir;
use function is_file;
use function mkdir;
use function preg_match_all;
use function trim;

/**
 * Collects the samples of the OWASP XSS Filter Evasion Cheat Sheet, to use as input of the end-to-end tests.
 *
 * The sheet is downloaded once into a directory outside the package and read as data: nothing of it is copied into the
 * repository. It is pinned to a commit, so every run reads the same inputs.
 *
 * @see https://cheatsheetseries.owasp.org/cheatsheets/XSS_Filter_Evasion_Cheat_Sheet.html
 */
final class Corpus
{
    /**
     * OWASP XSS Filter Evasion Cheat Sheet at a fixed commit.
     */
    private const string URL = 'https://raw.githubusercontent.com/OWASP/CheatSheetSeries/'
        . '42d06a39ba97e864003ce95a70291562a17765f9/cheatsheets/XSS_Filter_Evasion_Cheat_Sheet.md';

    /**
     * Returns the distinct samples of the sheet, downloading it when the directory does not hold it yet.
     *
     * Every code block is an input, and so is each of its lines.
     *
     * @param string $directory Directory that keeps the downloaded sheet between runs.
     *
     * @throws RuntimeException If the sheet cannot be downloaded, stored or read.
     *
     * @return array Distinct samples.
     *
     * @phpstan-return list<string>
     */
    public static function inputs(string $directory): array
    {
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new RuntimeException(
                "Directory '{$directory}' cannot be created.",
            );
        }

        $path = "{$directory}/owasp-evasion.md";

        if (!is_file($path)) {
            $download = @file_get_contents(self::URL);

            if ($download === false || $download === '') {
                throw new RuntimeException(
                    'The OWASP sheet cannot be downloaded.',
                );
            }

            if (file_put_contents($path, $download) === false) {
                throw new RuntimeException(
                    "The file '{$path}' cannot be written.",
                );
            }
        }

        $sheet = file_get_contents($path);

        if ($sheet === false) {
            throw new RuntimeException(
                "The file '{$path}' cannot be read.",
            );
        }

        $inputs = [];

        preg_match_all('/```[a-z]*\n(.*?)```/s', $sheet, $matches);

        foreach ($matches[1] as $block) {
            foreach ([$block, ...explode("\n", $block)] as $sample) {
                $sample = trim($sample, "\n");

                if (trim($sample) !== '' && !in_array($sample, $inputs, true)) {
                    $inputs[] = $sample;
                }
            }
        }

        return $inputs;
    }
}
