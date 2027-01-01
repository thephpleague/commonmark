# AGENTS.md

Guidance for coding agents working in this repository.

## Project Overview

league/commonmark is a highly-extensible PHP Markdown parser that fully supports the CommonMark spec and GitHub-Flavored Markdown (GFM). It's based on the CommonMark JS reference implementation and provides a robust, extensible architecture for parsing and rendering Markdown content.

## Development Commands

### Testing
- `composer test` - Run all tests (includes linting, static analysis, unit tests, and pathological tests)
- `composer phpunit` - Run PHPUnit tests only (no coverage)
- `composer pathological` - Run pathological performance tests

### Code Quality
- `composer phpcs` - Run PHP CodeSniffer for coding standards
- `composer phpcbf` - Automatically fix coding standards issues
- `composer phpstan` - Run PHPStan static analysis
- `composer psalm` - Run Psalm static analysis with stats

Run `phpcs` and `phpcbf` on PHP 7.4, the version CI uses for them. This includes `composer test`, which runs `phpcs` first. The `php` service in docker-compose has that version: `docker compose exec php composer phpcs`

### Benchmarking
- `./tests/benchmark/benchmark.php` - Compare performance against other Markdown parsers

## Architecture

- Parsing has two phases: `MarkdownParser` builds the blocks line by line, then `InlineParserEngine` parses the text inside them.
- `src/Node/` and `src/Renderer/` hold only the base classes and the core nodes (`Document`, `Paragraph`, `Text`, `Newline`). Headings, lists, emphasis, links and the rest of the CommonMark spec are in `src/Extension/CommonMark/`. Other extensions keep their own nodes, parsers and renderers.
- Extensions are registered on first use. Adding to the `Environment` or changing its configuration after that throws an `AlreadyInitializedException`.
- If a node class has no renderer, its parent classes' renderers are used.
- `Cursor` positions count characters, not bytes. Use `getBytePosition()` for a byte offset.
- To change the tree while walking it, use `$node->walker()` with `resumeAt()`. `$node->iterator()` is faster for reading.
- Values set under `attributes/` in `$node->data` become HTML attributes in renderers that output an element.

`docs/2.x/customization/` covers the extension points, and `tests/AGENTS.md` covers the tests.

## Verification

### Before reporting a fix or PR as ready

- Get a fresh independent review of the final diff. Passing your own tests is not enough.
- For regex, delimiter or parser changes, time adversarial inputs at doubling sizes (long runs of brackets, backslashes, delimiters and nesting) to catch quadratic behaviour. Compare the output and peak memory with the base branch too. Add any slow ones to `tests/pathological/test.php`, which runs each case with PCRE's JIT on and off.
- Test the edges of the change: what comes right after and inside a match, including another parser's syntax (a mention or an email address after a URL); tabs in block quotes and lists, multibyte characters, combining marks and entities where text is measured or sliced; and nodes or option values that our own parser never creates.
- Before you document a guarantee, such as "never" or "no breaking changes", run the code to look for a counterexample.
- After fixing a slow or unsafe path, look for the same mistake in the other parsers and extensions.
- Tell the maintainer about every review finding you didn't fix, with its input. If the base branch handles that input correctly and the change wasn't meant to alter it, call it a regression, however unlikely the input is.
- State exactly what was and was not tested, including known gaps in fuzzers or generators.

### PCRE limits and quadratic code

- When a regex hits PCRE's backtrack, recursion or JIT stack limit, `preg_match()` returns `false` and `preg_replace()` returns `null`, with no warning. Check for those separately: treating them as "no match" silently drops links or text. In a repeated group, match long runs with a possessive class (`[^...]++`) if nothing after it needs those characters back.
- Some hosts turn the JIT off, and a regex that is fast with it can be quadratic without it.
- Outside regexes, quadratic work usually comes from going over the same siblings, line, paragraph or growing string again at each step, or from restarting a counter at 1.
- Limit output size as well as time, and count such a limit across the whole document, not per table or placeholder.

## Pull requests and commits

### Contributor PRs and commits

- If a maintainer has approved a change to a contributor's PR and the fork allows maintainer edits, push it directly. Do not ask the contributor for permission in the reply.
- Sign all commits, including those on local release branches, and verify signatures before handing a branch over.

## Security

Raw HTML and unsafe links are allowed by default, as the spec requires. `docs/2.x/security.md` covers the main settings for untrusted input, and extensions may have their own, such as `attributes/allow`. Code that outputs raw HTML or a URL from the input must respect `html_input` and `allow_unsafe_links`, through `HtmlFilter::filter()` and `RegexHelper::isLinkPotentiallyUnsafe()`. Attributes that users can set must go through `AttributesHelper::filterAttributes()`.
