<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\benchmarks\phpbench;

use Generator;
use PhpBench\Attributes\{Assert, BeforeMethods, Iterations, ParamProviders, Revs, Warmup};
use uiawesome\html\purifier\benchmarks\support\Corpus;
use uiawesome\html\purifier\Purifier;

use function array_diff;

/**
 * Measures the wall time of {@see Purifier} for every document of the shared corpus.
 *
 * Documents that take about a millisecond or more run with fewer revolutions, so that each iteration takes a
 * comparable time. Every revolution purifies its own copy of the document from {@see Corpus::unchecked()}, so the time
 * includes one copy of the bytes, the same in every run. The assertions compare a run with a stored baseline (`--ref`)
 * and pass when there is none.
 *
 * {@see Corpus} for the documents, the stage each one stresses and the outcome each one must have.
 */
#[Assert('mode(variant.time.avg) <= mode(baseline.time.avg) +/- 20%')]
#[Assert('mode(variant.mem.peak) <= mode(baseline.mem.peak) +/- 10%')]
#[BeforeMethods('prepare')]
#[Iterations(5)]
#[Warmup(1)]
final class PurifierBench
{
    /**
     * Documents that take about a millisecond or more per call.
     */
    private const array LARGE = [
        'article',
        'discarded-markup',
        'guarded-markup',
        'inline-styles',
        'links',
        'long-article',
        'repeated-styles',
        'table',
        'widget-labels',
    ];

    /**
     * Document that {@see prepare()} built.
     */
    private string $html = '';
    /**
     * Name of the document that {@see prepare()} built.
     */
    private string $name = '';
    /**
     * Purifier under measurement, built in {@see prepare()} so that its construction stays out of the measured region.
     */
    private Purifier $purifier;

    /**
     * Creates the benchmark with a purifier that {@see prepare()} replaces for each case.
     */
    public function __construct()
    {
        $this->purifier = new Purifier();
    }

    /**
     * Purifies a document that takes about a millisecond or more per call.
     */
    #[ParamProviders('provideLargeDocuments')]
    #[Revs(10)]
    public function benchPurifyLarge(): void
    {
        Corpus::purify($this->purifier, $this->name, Corpus::unchecked($this->html));
    }

    /**
     * Purifies a document that takes well under a millisecond per call.
     */
    #[ParamProviders('provideSmallDocuments')]
    #[Revs(100)]
    public function benchPurifySmall(): void
    {
        Corpus::purify($this->purifier, $this->name, Corpus::unchecked($this->html));
    }

    /**
     * Builds the document and its purifier outside the measured region and checks that it takes the intended branch.
     *
     * @param array{document: string} $params Parameter set of the subject.
     */
    public function prepare(array $params): void
    {
        $this->name = $params['document'];

        $this->html = Corpus::document($this->name);
        $this->purifier = Corpus::purifier($this->name);

        Corpus::verify($this->name, $this->html);
    }

    /**
     * Provides the documents listed in {@see LARGE}, keyed by name.
     *
     * @phpstan-return Generator<string, array{document: string}>
     */
    public function provideLargeDocuments(): Generator
    {
        foreach (self::LARGE as $name) {
            yield $name => ['document' => $name];
        }
    }

    /**
     * Provides every document that {@see LARGE} does not list, keyed by name.
     *
     * @phpstan-return Generator<string, array{document: string}>
     */
    public function provideSmallDocuments(): Generator
    {
        foreach (array_diff(Corpus::documentNames(), self::LARGE) as $name) {
            yield $name => ['document' => $name];
        }
    }
}
