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

## Architecture Overview

### Core Components

**Converters**: Main entry points using Facade pattern
- `CommonMarkConverter` - Preconfigured with `CommonMarkCoreExtension`
- `GithubFlavoredMarkdownConverter` - Includes GFM extensions bundle
- `MarkdownConverter` - Base class orchestrating `MarkdownParser` + `HtmlRenderer`
- Pattern: Factory with default configurations + Facade for complex pipeline

**Environment System**: Service container and registry
- `Environment` - Central registry managing parsers/renderers with priorities
- Implements PSR-14 event dispatcher for pre/post processing hooks
- Uses lazy initialization - extensions registered on first use
- Pattern: Registry + Builder + Dependency Injection

**Parser Architecture**: Two-phase recursive descent parsing
- **Block Phase**: `MarkdownParser` processes line-by-line with active parser stack
  - `BlockStartParserInterface` - Strategy pattern for block detection
  - State machine with continuation tracking and reference processing
  - Security: NUL character replacement, configurable nesting limits
- **Inline Phase**: `InlineParserEngine` with regex pre-compilation
  - `InlineParserInterface` - Strategy with regex-based matching
  - Position-based parser coordination with delimiter processing
  - Adjacent text merging optimization

**AST (Abstract Syntax Tree)**: Composite pattern with doubly-linked structure
- `Node` base class with tree navigation/manipulation methods
- `AbstractBlock`/`AbstractInline` - Template method pattern for element types
- `Document` - Root node with reference map storage
- Uses `Dflydev\DotAccessData\Data` for flexible metadata storage
- Supports multiple traversal: iterator, walker, query system

**Rendering**: Visitor pattern with strategy delegation
- `HtmlRenderer` - Traverses AST, delegates to node-specific renderers
- `NodeRendererInterface` - Strategy pattern for extensible rendering
- Hierarchical renderer lookup supporting inheritance
- Pre/post-render events with configurable block separators

**Extension System**: Plugin pattern with composite support
- `ExtensionInterface` - Simple contract for environment configuration
- `CommonMarkCoreExtension` - Complete spec implementation with priorities
- `GithubFlavoredMarkdownExtension` - Composite bundling multiple GFM features
- Performance: Optimized parser ordering and lazy registration

### Key Directories

**`src/Extension/`**: All built-in extensions
- `CommonMark/` - Core CommonMark specification features
- `GithubFlavoredMarkdownExtension.php` - GFM bundle extension
- Individual feature extensions: `Table/`, `Strikethrough/`, `TaskList/`, etc.

**`src/Parser/`**: Parsing logic
- `Block/` - Block-level parsing components
- `Inline/` - Inline parsing components
- `MarkdownParser.php` - Main parsing coordinator

**`src/Node/`**: AST node definitions
- `Block/` and `Inline/` - Base classes and core nodes only (`Document`, `Paragraph`, `Text`, `Newline`)
- Headings, lists, emphasis, links, etc. are in `src/Extension/CommonMark/Node/`; other extensions keep their own nodes

**`src/Renderer/`**: Output rendering
- `Block/` and `Inline/` - Renderers for the core nodes; the rest are in `src/Extension/CommonMark/Renderer/` and the other extensions
- `HtmlRenderer.php` - Main HTML output renderer

## AST (Abstract Syntax Tree) Manipulation

The library uses a doubly-linked AST where all elements (including the root `Document`) extend from the `Node` class:

### AST Traversal Methods

- **Iterator**: `$node->iterator()` - Fastest for complete tree traversal
- **Walker**: `$node->walker()` - Full control with enter/leave events, use `resumeAt()` for safe modifications
- **Query**: `(new Query())->where()->findAll($node)` - Easy but memory-intensive, creates snapshots
- **Manual**: `$node->next()`, `$node->parent()`, `$node->children()` - Best for direct relationships

### AST Modification

- **Adding**: `appendChild()`, `prependChild()`, `insertAfter()`, `insertBefore()`
- **Removing**: `detach()`, `replaceWith()`, `detachChildren()`, `replaceChildren()`
- **Data**: `$node->data->set('custom/info', $value)`, `$node->data->set('attributes/class', 'css-class')`

## Extension Development

### Creating Extensions
1. Implement `ExtensionInterface` with `register(EnvironmentBuilderInterface $environment)` method
2. Register components with priorities: `addInlineParser()`, `addBlockStartParser()`, `addRenderer()`
3. Follow existing extension patterns in `src/Extension/`

### Key Interfaces
- **Block Parsers**: `BlockStartParserInterface` - implement `tryStart()` to detect a block; `BlockContinueParserInterface` - implement `tryContinue()` to handle its following lines
- **Inline Parsers**: `InlineParserInterface` - implement `getMatchDefinition()` and `parse()`
- **Delimiter Processors**: `DelimiterProcessorInterface` - for emphasis-style wrapping syntax
- **Renderers**: `NodeRendererInterface` - implement `render()`, use `HtmlElement` for safety
- **Events**: PSR-14 events like `DocumentParsedEvent` for AST manipulation
- **Configuration**: `ConfigurableExtensionInterface` with `league/config` validation

### Cursor Usage & Parsing
- `Cursor` class: dual ASCII/UTF-8 paths, character caching, position state management
- Key methods: `peek()`, `match()`, `saveState()`/`restoreState()`, `advanceBy()`

## Testing Strategy

### Test Categories & Commands
- **Unit Tests** (`tests/unit/`) - Component testing, mirrors source structure
- **Functional Tests** (`tests/functional/`) - End-to-end with `.md`/`.html` pairs
- **Pathological Tests** (`tests/pathological/`) - Security/DoS prevention
- **Extension Tests** (`tests/functional/Extension/`) - Per-extension testing

### Running Tests
- `composer test` - Full test suite
- `composer phpunit` - PHPUnit tests only
- `composer pathological` - Security/performance tests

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
- PHPUnit data providers must use the `#[DataProvider]` attribute, not only the annotation.

## Security Configuration (CRITICAL for Untrusted Input)

When handling untrusted user input, certain security settings are essential to prevent XSS, DoS, and other attacks. These particular ones should be checked where necessary:

### HTML Input Security (`html_input`)

**Implementation**: `HtmlFilter::filter()` in `HtmlBlockRenderer` and `HtmlInlineRenderer`
**Default**: `'allow'` (unsafe for untrusted input)
**Attack Vector**: XSS through raw HTML injection

**Options**:
- `HtmlFilter::STRIP` returns empty string
- `HtmlFilter::ESCAPE` uses `htmlspecialchars($html, ENT_NOQUOTES)`
- `HtmlFilter::ALLOW` returns raw HTML unchanged

### Unsafe Links Protection (`allow_unsafe_links`)

**Implementation**: `RegexHelper::isLinkPotentiallyUnsafe()` in `LinkRenderer` and `ImageRenderer`
**Default**: `true` (allows unsafe links)
**Attack Vector**: XSS through malicious protocols (javascript:, vbscript:, file:, data:)
