# league/commonmark

[English](README.md) | 简体中文

[![Latest Version](https://img.shields.io/packagist/v/league/commonmark.svg?style=flat-square)](https://packagist.org/packages/league/commonmark)
[![Total Downloads](https://img.shields.io/packagist/dt/league/commonmark.svg?style=flat-square)](https://packagist.org/packages/league/commonmark)
[![Software License](https://img.shields.io/badge/License-BSD--3-brightgreen.svg?style=flat-square)](LICENSE)
[![Build Status](https://img.shields.io/github/actions/workflow/status/thephpleague/commonmark/tests.yml?branch=main&style=flat-square)](https://github.com/thephpleague/commonmark/actions?query=workflow%3ATests+branch%3Amain)
[![Coverage Status](https://img.shields.io/scrutinizer/coverage/g/thephpleague/commonmark.svg?style=flat-square)](https://scrutinizer-ci.com/g/thephpleague/commonmark/code-structure)
[![Quality Score](https://img.shields.io/scrutinizer/g/thephpleague/commonmark.svg?style=flat-square)](https://scrutinizer-ci.com/g/thephpleague/commonmark)
[![Psalm Type Coverage](https://shepherd.dev/github/thephpleague/commonmark/coverage.svg)](https://shepherd.dev/github/thephpleague/commonmark)
[![CII Best Practices](https://bestpractices.coreinfrastructure.org/projects/126/badge)](https://bestpractices.coreinfrastructure.org/projects/126)
[![Sponsor development of this project](https://img.shields.io/badge/sponsor%20this%20package-%E2%9D%A4-ff69b4.svg?style=flat-square)](https://www.colinodell.com/sponsor)

![league/commonmark](commonmark-banner.png)

**league/commonmark** 是一个高度可扩展的 PHP Markdown 解析器，由 [Colin O'Dell][@colinodell] 创建，支持完整的 [CommonMark] 规范和 [GitHub-Flavored Markdown]。它基于 [John MacFarlane] \([@jgm]\) 编写的 [CommonMark JS 参考实现][commonmark.js]。

## 📦 安装与基本用法

本项目要求 PHP 7.4 或更高版本，并启用 `mbstring` 扩展。通过 [Composer] 安装只需运行：

``` bash
$ composer require league/commonmark
```

`CommonMarkConverter` 类提供了一个将 CommonMark 转换为 HTML 的简单封装：

```php
use League\CommonMark\CommonMarkConverter;

$converter = new CommonMarkConverter([
    'html_input' => 'strip',
    'allow_unsafe_links' => false,
]);

echo $converter->convert('# Hello World!');

// <h1>Hello World!</h1>
```

或者，如果你需要 GitHub-Flavored Markdown，请改用 `GithubFlavoredMarkdownConverter` 类：

```php
use League\CommonMark\GithubFlavoredMarkdownConverter;

$converter = new GithubFlavoredMarkdownConverter([
    'html_input' => 'strip',
    'allow_unsafe_links' => false,
]);

echo $converter->convert('# Hello World!');

// <h1>Hello World!</h1>
```

请注意，本库仅支持 UTF-8 和 ASCII 编码。如果你的 Markdown 使用其他编码，请先转换为 UTF-8 再交给本库处理。

> [!CAUTION]
> 如果你要解析来自用户的不受信任输入，请按上面的示例设置 `html_input` 和 `allow_unsafe_links` 选项。详情参见 <https://commonmark.thephpleague.com/security/>。如果你确实选择允许不受信任用户的原始 HTML 输入，请考虑使用类似 [HTML Purifier](https://github.com/ezyang/htmlpurifier) 的库来做额外的 HTML 过滤。

## 📓 文档

关于高级用法、配置和自定义的完整文档见 [commonmark.thephpleague.com][docs]。

## ⏫ 升级

关于如何升级到本库较新版本的信息见 <https://commonmark.thephpleague.com/releases>。

## 💻 GitHub-Flavored Markdown

前面展示的 `GithubFlavoredMarkdownConverter` 是 `CommonMarkConverter` 的直接替代品，它额外提供了 GFM 规范中的功能：

 - 自动链接（Autolinks）
 - 禁止的原始 HTML
 - 删除线
 - 表格
 - 任务列表

如果不想全部启用、只想使用部分 GFM 功能，详见[扩展文档](https://commonmark.thephpleague.com/customization/extensions/)。

## 🗃️ 相关包

### 集成

- [CakePHP 3](https://github.com/gourmet/common-mark)
- [Drupal](https://www.drupal.org/project/markdown)
- [Laravel 4+](https://github.com/GrahamCampbell/Laravel-Markdown)
- [Nette and Latte](https://github.com/nks-hub/nette-markdown)
- [Sculpin](https://github.com/bcremer/sculpin-commonmark-bundle)
- [Symfony 2 & 3](https://github.com/webuni/commonmark-bundle)
- [Symfony 4](https://github.com/avensome/commonmark-bundle)
- [Twig Markdown extension](https://github.com/twigphp/markdown-extension)
- [Twig filter and tag](https://github.com/aptoma/twig-markdown)
- [Laravel CommonMark Blog](https://github.com/spekulatius/laravel-commonmark-blog)

### 内置扩展

参见[扩展文档](https://commonmark.thephpleague.com/extensions/overview)，获取本库内置扩展的完整列表。

### 社区扩展

自定义的解析器/渲染器可以打包成扩展来扩展 CommonMark。下面列出一些你可能会感兴趣的：

 - [Emoji 扩展](https://github.com/ElGigi/CommonMarkEmoji) —— 支持 GitHub 标签的 UTF-8 emoji 扩展。
 - [Sup Sub 扩展](https://github.com/OWS/commonmark-sup-sub-extensions) —— 添加上标和下标支持（`<sup>` 和 `<sub>` HTML 标签）。
 - [YouTube iframe 扩展](https://github.com/zoonru/commonmark-ext-youtube-iframe) —— 把 YouTube 链接替换为 iframe。
 - [懒加载图片扩展](https://github.com/simonvomeyser/commonmark-ext-lazy-image) —— 添加多种图片懒加载选项。
 - [Marker 扩展](https://github.com/noah1400/commonmark-marker-extension) —— 添加高亮文本支持（`<mark>` HTML 标签）。
 - [Pygments 高亮扩展](https://github.com/DanielEScherzer/commonmark-ext-pygments-highlighter) —— 使用 Pygments 库为代码添加高亮。
 - [LatexRenderer 扩展](https://github.com/samwilson/commonmark-latex) —— 把 Markdown 渲染为 LaTeX。
 - [Phactorial 数学扩展](https://github.com/One-Learning-Community/phactorial/tree/main/packages/commonmark) —— 在服务端把用 GitHub 语法书写的数学公式渲染为 SVG 或 MathML，无需 JavaScript。

其他扩展可以在 [Packagist 的 `commonmark-extension` 包类型](https://packagist.org/packages/league/commonmark?type=commonmark-extension)下找到。

如果你自己编写了扩展，欢迎提交 PR 把它加入这个列表！

### 其他

看看大家还用 `league/commonmark` 做了哪些很酷的事：<https://packagist.org/packages/league/commonmark/dependents>

## 🏷️ 版本管理

本库严格遵循 [SemVer](http://semver.org/)。次版本和补丁版本不应引入破坏性的代码变更；不过它们可能改变解析 Markdown 后生成的 AST 或 HTML 输出（因为 bug 修复、规范变更等原因）。因此，你得到的 HTML 可能略有不同，但基于本库构建的自定义代码仍应能正常工作。

任何标记为 `@internal` 的类或方法都不供本库之外使用，且随时可能发生破坏性变更，请避免使用它们。

## 🛠️ 维护与支持

当发布新的**次版本**（例如 `2.0` -> `2.1`）时，上一个版本（`2.0`）将继续获得安全更新和关键 bug 修复，*至少* 3 个月。

当发布新的**主版本**（例如 `1.6` -> `2.0`）时，上一个版本（`1.6`）在新版本发布后将继续获得关键 bug 修复，*至少* 3 个月，并继续获得安全更新 6 个月。

（该策略未来可能调整，并可能视具体情况有例外。）

## 👷‍♀️ 贡献

报告安全漏洞请参阅我们的[安全策略](.github/SECURITY.md)。

如果你发现的是规范本身的 bug，请报告给 [CommonMark] 项目。由此产生的修复最终也会在本项目中实现。

我们**欢迎**为本库做贡献，尤其是以下类型的贡献：

 * 在不影响我们遵循 [CommonMark 规范] 的前提下提升易用性或灵活性
 * 与[参考实现][commonmark.js]中的修复保持一致
 * 优化性能
 * 修复遵循 [CommonMark 规范] 方面的问题

应尽可能避免对核心解析逻辑做大重构，以便我们能轻松跟进[参考实现][commonmark.js]的更新。话虽如此，只要改动偏离参考规范不太远，或者受到其他流行 CommonMark 实现的青睐，我们也一定会予以考虑。

更多细节请参阅 [CONTRIBUTING](https://github.com/thephpleague/commonmark/blob/main/.github/CONTRIBUTING.md)。

## 🧪 测试

``` bash
$ composer test
```

这还会针对受支持的最新规范对 league/commonmark 进行测试。

## 🚀 性能基准测试

你可以运行自带的基准测试工具，把 **league/commonmark** 的性能与其他流行解析器进行对比：

``` bash
$ ./tests/benchmark/benchmark.php
```

## 👥 致谢

本代码最初基于 [CommonMark JS 参考实现][commonmark.js]，该实现由 [John MacFarlane] 编写、维护并持有版权。没有他的工作，这个项目根本不会存在。

同时衷心感谢所有出色的贡献者：

<a href="https://github.com/thephpleague/commonmark/graphs/contributors">
  <img src="https://contrib.rocks/image?repo=thephpleague/commonmark" />
</a>

### 赞助商

我们也衷心感谢以下赞助商对本项目持续开发的支持：

 - [Blackfire](https://www.blackfire.io/)：提供开源 Profiler 订阅
 - [JetBrains](https://www.jetbrains.com/)：提供免费的 [PhpStorm](https://www.jetbrains.com/phpstorm/) 许可证
 - [Anthropic](https://www.anthropic.com/)：通过其[开源计划](https://claude.com/contact-sales/claude-for-oss)提供免费的 Claude Max 使用权限

有兴趣赞助本项目吗？访问 <https://www.colinodell.com/sponsor> 查看各种支持方式。

## 📄 许可证

**league/commonmark** 采用 BSD-3 许可证。详情见 [`LICENSE`](LICENSE) 文件。

## 🏛️ 治理

本项目主要由 [Colin O'Dell][@colinodell] 维护。[PHP League] 领导团队的成员偶尔会协助处理部分事务。

## 🗺️ 谁在使用它？

本项目的使用者包括 [Drupal](https://www.drupal.org/project/markdown)、[Laravel 框架](https://laravel.com/)、[Cachet](https://cachethq.io/)、[Firefly III](https://firefly-iii.org/)、[Neos](https://www.neos.io/)、[Daux.io](https://daux.io/)，以及[更多](https://packagist.org/packages/league/commonmark/dependents)！

[CommonMark]: http://commonmark.org/
[CommonMark spec]: http://spec.commonmark.org/
[commonmark.js]: https://github.com/jgm/commonmark.js
[GitHub-Flavored Markdown]: https://github.github.com/gfm/
[John MacFarlane]: http://johnmacfarlane.net
[docs]: https://commonmark.thephpleague.com/
[docs-examples]: https://commonmark.thephpleague.com/customization/overview/#examples
[docs-example-twitter]: https://commonmark.thephpleague.com/customization/inline-parsing#example-1---twitter-handles
[docs-example-smilies]: https://commonmark.thephpleague.com/customization/inline-parsing#example-2---emoticons
[All Contributors]: https://github.com/thephpleague/commonmark/contributors
[@colinodell]: https://www.twitter.com/colinodell
[@jgm]: https://github.com/jgm
[jgm/stmd]: https://github.com/jgm/stmd
[Composer]: https://getcomposer.org/
[PHP League]: https://thephpleague.com
[CommonMark 规范]: http://spec.commonmark.org/
