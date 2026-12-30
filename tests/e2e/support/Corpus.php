<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\tests\e2e\support;

use RuntimeException;

use function curl_error;
use function curl_exec;
use function curl_init;
use function curl_setopt_array;
use function error_get_last;
use function explode;
use function file_get_contents;
use function file_put_contents;
use function function_exists;
use function in_array;
use function is_dir;
use function is_file;
use function is_string;
use function mkdir;
use function preg_match_all;
use function trim;

use const CURLOPT_CONNECTTIMEOUT;
use const CURLOPT_FAILONERROR;
use const CURLOPT_FOLLOWLOCATION;
use const CURLOPT_RETURNTRANSFER;
use const CURLOPT_TIMEOUT;
use const CURLOPT_USERAGENT;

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

        if (!is_file($path) && file_put_contents($path, self::download()) === false) {
            throw new RuntimeException("The file '{$path}' cannot be written.");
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

    /**
     * Downloads the sheet with the cURL extension, or with the HTTP stream wrapper when it is not loaded.
     *
     * @throws RuntimeException If the download fails, with the reason that the transport reports.
     */
    private static function download(): string
    {
        $handle = function_exists('curl_init') ? curl_init(self::URL) : false;

        if ($handle !== false) {
            curl_setopt_array(
                $handle,
                [
                    CURLOPT_CONNECTTIMEOUT => 15,
                    CURLOPT_FAILONERROR => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 60,
                    CURLOPT_USERAGENT => 'html-purifier-e2e',
                ],
            );

            $content = curl_exec($handle);
            $reason = curl_error($handle);
        } else {
            $content = @file_get_contents(self::URL);
            $reason = error_get_last()['message'] ?? 'unknown error';
        }

        if (!is_string($content) || $content === '') {
            throw new RuntimeException("The OWASP sheet cannot be downloaded: {$reason}");
        }

        return $content;
    }
}
