# Release Notes

## [Unreleased](https://github.com/dashworthy/foundry/compare/0.1.1...0.x)


## [0.1.1](https://github.com/dashworthy/foundry/compare/0.1.0...0.1.1) - 2026-12-23

### Added

- `Dashworthy\Foundry\Data\ProvidesData`, a contract for a form request that builds the one `Data` an action or query takes. Its `toData()` takes no arguments, so a controller hands the result straight on: `PublishPost::run($request->toData())`. ([#13](https://github.com/dashworthy/foundry/pull/13))
- `Action::assertsWithinTransaction()`. Override it to return `true`, and `execute()` runs the preconditions inside the action's transaction, just before `handle()`. A precondition that reads rows with `lockForUpdate()` then holds them until `handle()` commits. It returns `false` by default, so existing actions are unchanged. ([#15](https://github.com/dashworthy/foundry/pull/15))

### Fixed

- `withoutTransaction()` and `withoutPreconditions()` now last for one call. A reused instance, such as a container singleton, no longer carries either opt-out into its next call. Code that relied on the opt-out carrying over must call it again before each call. ([#15](https://github.com/dashworthy/foundry/pull/15))

## [0.1.0](https://github.com/dashworthy/foundry/releases/tag/0.1.0) - 2026-09-04

Initial pre-release.
