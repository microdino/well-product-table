# Full WordPress Coding Standards check

Reviewed Well Product Table 1.0.0 on 2026-11-29 with PHP 8.4.1, PHP_CodeSniffer 3.13.6, and WPCS 3.4.1. The complete `WordPress` ruleset ran without command-line exclusions and honored existing source annotations. The eight packaged PHP files matched the working tree byte for byte. The first-party source scan also included the smoke tests.

Release ZIP SHA-256 `a460fe68addbe99e947cc6e2e5c447c3e32c63209b770e69a1689f787f7a7487`.

## Results

| Scope | Errors | Warnings | Auto-fixable | Manual review |
|---|---:|---:|---:|---:|
| Release ZIP PHP | 4,826 | 249 | 5,009 | 66 |
| First-party PHP with tests | 5,729 | 306 | 5,834 | 201 |

Both scans failed. The largest groups in the release are spaces used for indentation (2,400), missing spacing inside function calls (1,112), and short array syntax (168). PHP syntax checks and smoke tests passed.

## Release findings by file

| File | Errors | Warnings | Auto-fixable |
|---|---:|---:|---:|
| `includes/class-shortcode.php` | 3,046 | 151 | 3,166 |
| `includes/class-post-type.php` | 632 | 33 | 656 |
| `includes/class-cart-settings.php` | 541 | 31 | 561 |
| `includes/class-init.php` | 372 | 30 | 396 |
| `uninstall.php` | 108 | 4 | 107 |
| `includes/class-options.php` | 87 | 0 | 86 |
| `templates/archive-product-table.php` | 23 | 0 | 21 |
| `well-product-table.php` | 17 | 0 | 16 |

## Security and database diagnostics

The package scan emitted 12 security-rule matches and three database-rule warnings. The observations below reflect code inspection.

| Location | Diagnostic and proposed retest |
|---|---|
| `includes/class-init.php:219` | The activation redirect accesses form data. WordPress authorizes the activation hook and the callback checks `activate_plugins`. Make that boundary explicit in the input check or targeted annotation. Retest individual and bulk activation. |
| `includes/class-shortcode.php:167,194,202,210,226` | The request method and four cart arrays trigger input rules. Cart mutation runs after nonce verification and sanitizes values downstream. Retest the supported cart inputs after making array validation and normalization explicit at the read boundary. |
| `includes/class-shortcode.php:1082–1085` | WPCS cannot infer key existence from enumeration of GET keys. Add explicit key validation before the existing sanitizers and retest archive and shortcode filters. |
| `includes/class-shortcode.php:618` | The dropdown helper escapes option values and text individually. Review the completed HTML output boundary or move the existing explanatory annotation onto the argument WPCS reports. Retest selected and nested options. |
| `includes/class-shortcode.php:1284` | Product filtering requires a taxonomy query. Profile it with representative catalog sizes and test the query cache. |
| `uninstall.php:28` | An opted-in uninstall uses a prepared query to find plugin transients. Review WordPress API alternatives and verify plugin-only cleanup in a disposable site. |

## All release sniff counts

| Sniff | Errors | Warnings | Auto-fixable |
|---|---:|---:|---:|
| `Generic.WhiteSpace.DisallowSpaceIndent.SpacesUsed` | 2,400 | 0 | 2,400 |
| `PEAR.Functions.FunctionCallSignature.SpaceAfterOpenBracket` | 556 | 0 | 556 |
| `PEAR.Functions.FunctionCallSignature.SpaceBeforeCloseBracket` | 556 | 0 | 556 |
| `Universal.Arrays.DisallowShortArraySyntax.Found` | 168 | 0 | 168 |
| `WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned` | 0 | 158 | 158 |
| `WordPress.WhiteSpace.ControlStructureSpacing.NoSpaceAfterOpenParenthesis` | 140 | 0 | 140 |
| `WordPress.WhiteSpace.ControlStructureSpacing.NoSpaceBeforeCloseParenthesis` | 140 | 0 | 140 |
| `WordPress.Arrays.ArrayKeySpacingRestrictions.NoSpacesAroundArrayKeys` | 89 | 0 | 89 |
| `WordPress.WhiteSpace.OperatorSpacing.NoSpaceAfter` | 86 | 0 | 86 |
| `Generic.WhiteSpace.ScopeIndent.Incorrect` | 80 | 0 | 80 |
| `NormalizedArrays.Arrays.ArrayBraceSpacing.SpaceAfterArrayOpenerSingleLine` | 78 | 0 | 78 |
| `NormalizedArrays.Arrays.ArrayBraceSpacing.SpaceBeforeArrayCloserSingleLine` | 78 | 0 | 78 |
| `Generic.Formatting.MultipleStatementAlignment.NotSameWarning` | 0 | 72 | 72 |
| `Squiz.PHP.EmbeddedPhp.ContentAfterOpen` | 39 | 0 | 39 |
| `Squiz.PHP.EmbeddedPhp.ContentBeforeEnd` | 37 | 0 | 37 |
| `Squiz.PHP.EmbeddedPhp.ContentBeforeOpen` | 31 | 0 | 31 |
| `WordPress.WhiteSpace.OperatorSpacing.NoSpaceBefore` | 31 | 0 | 31 |
| `Squiz.Functions.FunctionDeclarationArgumentSpacing.SpacingAfterOpen` | 28 | 0 | 28 |
| `Squiz.Functions.FunctionDeclarationArgumentSpacing.SpacingBeforeClose` | 28 | 0 | 28 |
| `Generic.WhiteSpace.ArbitraryParenthesesSpacing.SpaceAfterOpen` | 23 | 0 | 23 |
| `Generic.WhiteSpace.ArbitraryParenthesesSpacing.SpaceBeforeClose` | 23 | 0 | 23 |
| `PEAR.Functions.FunctionCallSignature.Indent` | 22 | 0 | 22 |
| `PEAR.Functions.FunctionCallSignature.CloseBracketLine` | 20 | 0 | 20 |
| `PEAR.Functions.FunctionCallSignature.ContentAfterOpenBracket` | 20 | 0 | 20 |
| `Squiz.Commenting.FunctionComment.MissingParamTag` | 16 | 0 | 0 |
| `WordPress.WhiteSpace.ControlStructureSpacing.NoSpaceBetweenStructureColon` | 16 | 0 | 16 |
| `Squiz.ControlStructures.ControlSignature.SpaceAfterCloseParenthesis` | 15 | 0 | 15 |
| `Generic.WhiteSpace.ScopeIndent.IncorrectExact` | 14 | 0 | 14 |
| `PEAR.Functions.FunctionCallSignature.MultipleArguments` | 14 | 0 | 14 |
| `Universal.WhiteSpace.PrecisionAlignment.Found` | 0 | 12 | 12 |
| `Squiz.ControlStructures.ControlSignature.NewlineAfterOpenBrace` | 10 | 0 | 10 |
| `WordPress.WP.I18n.MissingTranslatorsComment` | 9 | 0 | 0 |
| `WordPress.WhiteSpace.CastStructureSpacing.NoSpaceBeforeOpenParenthesis` | 6 | 0 | 6 |
| `Squiz.Commenting.FileComment.SpacingAfterComment` | 5 | 0 | 0 |
| `Squiz.Commenting.FunctionComment.Missing` | 5 | 0 | 0 |
| `WordPress.Security.ValidatedSanitizedInput.InputNotSanitized` | 5 | 0 | 0 |
| `Squiz.PHP.EmbeddedPhp.ContentAfterEnd` | 4 | 0 | 4 |
| `WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound` | 4 | 0 | 4 |
| `PEAR.Functions.FunctionCallSignature.OpeningIndent` | 3 | 0 | 3 |
| `Squiz.Commenting.FileComment.MissingPackageTag` | 3 | 0 | 0 |
| `Squiz.Commenting.FunctionComment.SpacingAfterParamType` | 3 | 0 | 3 |
| `Universal.Operators.DisallowShortTernary.Found` | 3 | 0 | 0 |
| `WordPress.Security.ValidatedSanitizedInput.InputNotValidated` | 3 | 0 | 0 |
| `Universal.Operators.StrictComparisons.LooseNotEqual` | 0 | 2 | 2 |
| `WordPress.Files.FileName.InvalidClassFileName` | 2 | 0 | 0 |
| `WordPress.PHP.YodaConditions.NotYoda` | 2 | 0 | 0 |
| `WordPress.Security.NonceVerification.Missing` | 2 | 0 | 0 |
| `Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed` | 0 | 1 | 0 |
| `Generic.Commenting.DocComment.SpacingBeforeTags` | 1 | 0 | 1 |
| `Squiz.Commenting.ClassComment.Missing` | 1 | 0 | 0 |
| `Squiz.Commenting.FunctionCommentThrowTag.Missing` | 1 | 0 | 0 |
| `Squiz.Commenting.InlineComment.InvalidEndChar` | 1 | 0 | 0 |
| `Squiz.Commenting.VariableComment.Missing` | 1 | 0 | 0 |
| `Squiz.ControlStructures.ControlSignature.SpaceAfterKeyword` | 1 | 0 | 1 |
| `Squiz.Functions.MultiLineFunctionDeclaration.OneParamPerLine` | 1 | 0 | 1 |
| `Universal.NamingConventions.NoReservedKeywordParameterNames.parentFound` | 0 | 1 | 0 |
| `WordPress.DB.DirectDatabaseQuery.DirectQuery` | 0 | 1 | 0 |
| `WordPress.DB.DirectDatabaseQuery.NoCaching` | 0 | 1 | 0 |
| `WordPress.DB.SlowDBQuery.slow_db_query_tax_query` | 0 | 1 | 0 |
| `WordPress.Security.EscapeOutput.OutputNotEscaped` | 1 | 0 | 0 |
| `WordPress.Security.ValidatedSanitizedInput.MissingUnslash` | 1 | 0 | 0 |

## Remediation and raw output

Apply the automatic formatting separately so mixed PHP/HTML changes are reviewable. Then address the remaining input, output, query, translation, and documentation findings and run PHPCS again on the rebuilt ZIP.

- [Complete first-party source diagnostics](/tmp/prta-wpcs.tHLztb/source.json)
- [Complete packaged PHP diagnostics](/tmp/prta-wpcs.tHLztb/package.json)
- [WPCS rulesets](https://github.com/WordPress/WordPress-Coding-Standards#rulesets) · [WordPress Plugin Review Team guidance](https://developer.wordpress.org/plugins/wordpress-org/common-issues/)

```sh
phpcs --standard=WordPress --extensions=php -s well-product-table.php uninstall.php includes templates tests
phpcs --standard=WordPress --extensions=php -s /path/to/extracted/well-product-table
```
