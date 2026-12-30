# Benchmark

On 30 December 2026 we compared version `0.2.0` of the purifier with version `0.1.0` on one desktop. The results
describe these inputs on this machine. They are not a comparison with other libraries.

## Results

All 13 cases of the suite ran in both versions and returned the same output. `0.2.0` renames the namespace, requires the
SVG sanitizer `0.3.0` that also has a new namespace, and changes nothing else under `src/`. No case executes more
instructions than in `0.1.0`: the differences are between -0.1% and 0.0%. The `tally` job fails a pull request that goes
more than 2% above its base.

Instructions are counted by [Tally](https://github.com/phpstan/tally) under Valgrind. The same code gives the same count
in every run, so a difference of a fraction of one percent is real. Time is the mode of ten iterations in
[PHPBench](https://github.com/phpbench/phpbench), in **microseconds** for the whole case. Its relative standard
deviation was between 0.9% and 3.3% in these runs, and the times of this unchanged code differ by up to 1.5%, so a time
difference below about 3% is noise. Memory is the peak heap that Tally reports.

| Case               | Inputs | Instr. before | Instr. after | Instr. | µs before | µs after |  Time | Memory |
| ------------------ | -----: | ------------: | -----------: | -----: | --------: | -------: | ----: | -----: |
| `article`          |      1 |       5.879 M |      5.879 M |  +0.0% |     765.1 |    770.0 | +0.6% |  +0.0% |
| `comment`          |      1 |       546.8 K |      546.8 K |  +0.0% |      87.8 |     87.3 | -0.5% |  +0.0% |
| `discarded-markup` |      1 |      19.290 M |     19.290 M |  +0.0% |   2,070.1 |  2,045.2 | -1.2% |  +0.0% |
| `document`         |      1 |       6.837 M |      6.838 M |  +0.0% |     975.4 |    961.0 | -1.5% |  +0.0% |
| `guarded-markup`   |      1 |     153.800 M |    153.800 M |  +0.0% |  14,841.1 | 14,862.5 | +0.1% |  +0.0% |
| `inline-styles`    |      1 |      35.900 M |     35.880 M |  -0.1% |   4,486.0 |  4,529.3 | +1.0% |  +0.0% |
| `links`            |      1 |      37.370 M |     37.360 M |  -0.0% |   4,924.7 |  4,864.7 | -1.2% |  +0.0% |
| `long-article`     |      1 |      46.710 M |     46.710 M |  +0.0% |   5,692.3 |  5,744.6 | +0.9% |  +0.0% |
| `plain-text`       |      1 |       523.3 K |      523.3 K |  +0.0% |      36.2 |     36.2 | -0.1% |  +0.0% |
| `repeated-styles`  |      1 |       5.709 M |      5.709 M |  +0.0% |     638.8 |    636.8 | -0.3% |  +0.0% |
| `table`            |      1 |      20.170 M |     20.170 M |  +0.0% |   2,172.9 |  2,195.9 | +1.1% |  +0.0% |
| `unsafe-comment`   |      1 |       1.255 M |      1.255 M |  +0.0% |     195.5 |    192.6 | -1.5% |  +0.0% |
| `widget-labels`    |     60 |       3.784 M |      3.784 M |  +0.0% |     549.1 |    544.9 | -0.8% |  +0.0% |

## What the cases do

Every case purifies markup built from literals, without randomness or the clock. The "Inputs" column is the number of
strings purified in the case; one call purifies one string. Every call gets its own copy of the markup, so it pays for
the UTF-8 check as a new input does.

- `comment`, `article` and `long-article` are text with headings, lists, links, images and code: 398 bytes, 5 KiB and 38
  KiB.
- `document` is a whole document with a style sheet, purified with `Purifier::purifyDocument()`. The other cases call
  `Purifier::purify()`.
- `table` has 150 rows, and `links` has 120 paragraphs with links and images.
- `inline-styles` has 120 paragraphs with different `style` attributes, and `repeated-styles` the same number with equal
  ones.
- `discarded-markup` is an editor export that is mostly discarded, and `unsafe-comment` needs a second pass.
- `guarded-markup` is refused before the parser and returned as escaped text. `plain-text` has no markup.
- `widget-labels` purifies the 60 short fragments of a page of widgets, one by one.

The [testing guide](testing.md#benchmarks-tally-and-phpbench) describes the suite and how to run it.

## Software

| Component | Version                                                            |
| --------- | ------------------------------------------------------------------ |
| PHP       | `8.6.0` (CLI, NTS), OPcache enabled in shared memory, JIT disabled |
| PCRE      | `10.44`, with its JIT                                              |
| Tally     | `1.0.2`                                                            |
| PHPBench  | `1.7.1`                                                            |
| Kernel    | Linux `7.3`                                                        |
| CPU       | AMD Ryzen 5 5600X, 6 cores                                         |

Both tools use the configuration of the repository (`tally.php`, `phpbench.json`).

## How the versions were compared

The `0.2.0` numbers come from a copy of the working tree of the release, with the working tree of the SVG sanitizer
`0.3.0`. For `0.1.0` we took the `src/` directory of the tag, with the `src/` directory of the SVG sanitizer `0.2.0`
that it requires, both without changes. The benchmark files are the same ones in the old namespace, and the Composer
autoloader of that copy maps the old namespaces. The other dependencies are the same. The suite checks the exact output
of every case before it measures, in both versions, and we also compared the outputs of both versions.

```bash
vendor/bin/tally run
vendor/bin/phpbench run --report=aggregate --iterations=10
```

The benchmark class declares five iterations; we ran ten, each after one warm-up, with 100 revolutions for the small
cases and 10 for the large ones. Tally ran once for each version: its counts do not vary between runs.

Both copies are in directories whose paths have the same length, because the location of the code alone can change the
time of a case by several percent.

## Measurement limits

- One machine and one PHP version. Instruction counts depend on the PHP build, so other builds give other absolute
  numbers; the differences between the two versions are what carries over.
- The purifier is measured alone and with its default policy or the policy of the case. A page also reads the content
  from storage and may keep the purified result, which avoids this work.
- Memory is the heap of PHP. Memory that the DOM extension allocates outside it is not in the table.
- JIT was disabled, as in the CI jobs. With JIT enabled the numbers would differ.
- Instruction counts do not see cache misses or branch prediction. Tally's cycle estimate does in part, and it is in the
  job summary of every pull request, not in this table.

[Back to documentation](../README.md#documentation)
