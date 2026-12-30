<?php

declare(strict_types=1);

namespace uiawesome\html\purifier\benchmarks\tally;

use Tally\Attribute\{Before, DataProvider, Warmup};
use Tally\Meter;
use uiawesome\html\purifier\benchmarks\support\{Corpus, FloorTolerance};
use uiawesome\html\purifier\Purifier;

/**
 * Counts the work of {@see Purifier} for every document of the shared corpus.
 *
 * Every call purifies its own copy of the document from {@see Corpus::unchecked()}. The copy is made while the meter
 * is paused, so neither its instructions nor its memory count.
 *
 * {@see Corpus} for the documents, the stage each one stresses and the outcome each one must have.
 * {@see FloorTolerance} for the allowed difference. The shares are the ones Tally applies by default, and both floors
 * are zero, because no case is small enough to need one. A change that costs more by a technical decision is absorbed
 * here, or on the method of its case, by raising the value it moves and stating the reason next to it.
 */
#[FloorTolerance(instructions: 0.02, cycles: 0.05, memory: 0.05, cyclesAtLeast: 0, memoryAtLeast: 0)]
#[Warmup(1)]
final class PurifierBench
{
    /**
     * Document that {@see prepare()} built.
     */
    private string $html = '';
    /**
     * Name of the document that {@see prepare()} built.
     */
    private string $name = '';
    /**
     * Purifier under measurement, built in {@see prepare()} so that its construction stays out of the counted region.
     */
    private Purifier $purifier;

    /**
     * Creates the benchmark with a purifier that {@see prepare()} replaces for each case.
     *
     * @param Meter $meter Meter that pauses the count while the document is copied.
     */
    public function __construct(private readonly Meter $meter)
    {
        $this->purifier = new Purifier();
    }

    /**
     * Purifies the document of a case.
     *
     * @param string $document Name of the document that {@see prepare()} built.
     *
     * @return string Purified markup.
     */
    #[DataProvider('documents')]
    public function benchPurify(string $document): string
    {
        $this->meter->pause();

        $html = Corpus::unchecked($this->html);

        $this->meter->resume();

        return Corpus::purify($this->purifier, $this->name, $html);
    }

    /**
     * Provides the documents of the corpus, keyed by name.
     *
     * @phpstan-return iterable<string, array{string}>
     */
    public static function documents(): iterable
    {
        foreach (Corpus::documentNames() as $name) {
            yield $name => [$name];
        }
    }

    /**
     * Builds the document and its purifier outside the counted region and checks that it takes the intended branch.
     *
     * @param string $document Name of the document to build.
     */
    #[Before]
    public function prepare(string $document): void
    {
        $this->name = $document;

        $this->html = Corpus::document($document);
        $this->purifier = Corpus::purifier($document);

        Corpus::verify($document, $this->html);
    }
}
