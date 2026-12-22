# SECURITY POLICY

## Supported Versions

Security fixes are not backported to older **minor** versions. They are either released as a patch to the latest minor version branch, or included in a new minor version.

When a new **major** version is released (`1.0`, `2.0`, etc), the previous one (`0.19.x`) will receive bug fixes for *at least* 3 months and security updates for 6 months after that new release comes out.

(This policy may change in the future and exceptions may be made on a case-by-case basis.)

## Reporting a Vulnerability

If you discover a security vulnerability within this package, please [open a private security advisory on GitHub](https://github.com/thephpleague/commonmark/security/advisories/new).

All security vulnerabilities will be promptly addressed. Please do not disclose security-related issues publicly until a fix has been announced.

## What Not to Report

Some behavior looks like a vulnerability but is already known and documented. CommonMark compliance and backward compatibility mean that several protections are **off by default** in 2.x, so applications that handle untrusted input must follow our [security documentation](https://commonmark.thephpleague.com/2.x/security/). We plan to [change these defaults in 3.0](https://github.com/thephpleague/commonmark/issues/1137).

Please do not open security advisories for:

- **Slow rendering, high memory use, or crashes from deeply-nested blocks** (like `> > > > ...` or `- - - - ...`) when `max_nesting_level` isn't set. We recommend setting it to `100` for untrusted input. The underlying rendering cost is tracked in [#1172](https://github.com/thephpleague/commonmark/issues/1172).
- **Slow parsing or rendering from large numbers of emphasis delimiters** (like `*` or `_`) when `max_delimiters_per_line` isn't set.
- **XSS through raw HTML or unsafe links** (like `javascript:`) when `html_input` is left at `allow` or `allow_unsafe_links` is left at `true`.
- **Large output from repeated table of contents placeholders** when `table_of_contents/max_placeholder_entries` isn't set.
- **Embeds that follow redirects or fetch oEmbed endpoints on other hosts.** `allowed_domains` only checks the URL in the Markdown; see [Restricting outbound requests](https://commonmark.thephpleague.com/2.x/extensions/embed/#restricting-outbound-requests).
- **Slow regular expressions that require raising PHP's limits**, such as `pcre.backtrack_limit`, above their defaults.

The insecure default itself is not a vulnerability, but **a way around one of these protections is**. If you can still cause the problem with the relevant options set as we recommend, please report it privately. If you aren't sure, report it privately too.

Before submitting, please test against the latest release and check our [published advisories](https://github.com/thephpleague/commonmark/security/advisories?state=published) for duplicates.
