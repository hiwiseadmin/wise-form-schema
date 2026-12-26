# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

## [1.0.4] - 2026-12-26

### 新增
- `ValidationGenerator::setWarningHandler(?callable $handler)`：可接管非法字段名 / 不安全规则的告警输出，默认仍写 PHP `error_log`。

### 变更
- `JsonSchemaRenderer` 的 `enum` 统一输出字符串值，避免数字字符串键与 `type: string` 冲突。
- `HtmlRenderer` 对 `checkbox` 始终输出 `name[]`，与后端恒定 `array` 校验/过滤契约一致，无需显式 `multiple()`。
- `DataFilter` 对标量字段收到数组/对象等非标量输入时返回 `null`，不再触发 `Array to string conversion` Warning。
- `requiredIf()` / `requiredUnless()` 对未知条件操作符抛出 `SchemaException`，不再静默回退 `!=`。
- `renderable([])` 视为「按默认配置渲染」，`isRenderable()` 返回 `true`（`renderable(false)` 仍为 `false`）。

### 修复
- `AbstractField::rules()` 对字符串规则按 ThinkPHP 约定用 `|` 拆分为单条规则保存，修复 `rules('alpha_dash|between:3,20')` 这类规则被整条丢弃、前端无法映射的问题；数组形式仍逐条处理不拆分。
- `ValidationGenerator::generateFor()` 对非法字段名（含 `.` / `*`）的条件必填规则跳过并告警，不再绕过点语法字段名校验。
- `Repeater::fromArray()` 对缺失 `name` / `label` / `fields` 键做默认值处理，不再触发 undefined array key Warning；`HtmlRenderer` 对 `preg_replace()` 可能返回 `null` 的场景补充兜底。

## [1.0.3] - 2026-11-25

### Added
- Initial release

[1.0.3]: https://github.com/hiwiseadmin/wise-form-schema/releases/tag/v1.0.3

[Unreleased]: https://github.com/hiwiseadmin/wise-form-schema/compare/v1.0.4...HEAD
[1.0.4]: https://github.com/hiwiseadmin/wise-form-schema/releases/tag/v1.0.4
