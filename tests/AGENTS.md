# Testing Guide

- `tests/unit/` mirrors the structure of `src/`.
- `tests/functional/` converts whole documents. Each extension has its own folder in `tests/functional/Extension/`.
- `tests/pathological/` guards against denial of service, including past CVEs. Each case runs in its own process with a time and memory limit.

Data providers need both the `@dataProvider` annotation (for PHPUnit 9) and the `#[DataProvider]` attribute (for PHPUnit 12 and later).

## Data-driven tests

- `AbstractLocalDataTestCase` runs every `.md` file in a folder against the `.html` file of the same name. YAML front matter in the `.md` file sets the configuration, such as `allow_unsafe_links: false`.
- `*XmlTest.php` files compare the AST with `.xml` files in the same way.
- `AbstractSpecTestCase` runs the examples in a CommonMark-style `spec.txt`.

## Slow inputs

- Give each new case in `tests/pathological/test.php` an `expected`, and end its input with something that must still be parsed, such as a second link. Without both, a case can pass even if every link disappears, because giving up early is fast.
- Every size gets at least 5 seconds, so choose sizes that take longer than that without your fix.
- To find lost output with short inputs, convert them with `php -d pcre.jit=0 -d pcre.backtrack_limit=10000` and compare the output with the base branch.

## Extension test layout

```
tests/functional/Extension/YourExtension/
├── YourExtensionTest.php    # Main tests
├── YourExtensionXmlTest.php # AST validation
├── md/                      # .md input with matching .html expected output
└── xml/                     # .md input with matching .xml expected AST
```
