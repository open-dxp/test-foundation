# Changelog

## 1.2.22
- [BUGFIX] `Browser::actingAs()` logs the user in when the application has already started a session

## 1.2.21
- [BUGFIX] `Browser::actingAs()` and `Browser::playwrightActingAs()` log the user in like a backend login. Preview and edit mode see the user

## 1.2.20
- [BUGFIX] Playwright tests load the assets of the bundles again. The browser did not get them since the assets are symlinked
- [BUGFIX] Tests use the mock session storage of Symfony instead of native PHP sessions

## 1.2.19
- [CHORE] Allow Pest 5 up to 5.3. Pest 5.4 requires `symfony/process` 8.2, which does not run with Symfony 7.4
- [BUGFIX] Bundle assets in the test app are symlinked, so asset changes show without a rebuild

## 1.2.18
- [ENHANCEMENT] Support PHP 8.6

## 1.2.17
- [BUGFIX] Test containers keep extensions and compiler passes from `build()` in a project kernel
- [BUGFIX] `analyse` accepts custom YAML tags such as `!tagged_iterator` in `config/`

## 1.2.16
- [ENHANCEMENT] The bundle test app has a front controller, so a web server can serve it with the test kernel

## 1.2.15
- [ENHANCEMENT] A test environment replaces the access rules of the test application through the parameter `opendxp_test.access_control`. See [Another configuration](README.md#another-configuration)

## 1.2.14
- [BUGFIX] A test case that overrides `request()` runs its tests in that request instead of the default one
- [ENHANCEMENT] `analyse` runs each PHPStan configuration in `extra.opendxp-test.phpstan`. See [Static analysis](README.md#static-analysis)
- [ENHANCEMENT] A dataset fetches services through `Container`, before the first test boots the application. See [Services](README.md#services)
- [ENHANCEMENT] `LoadFixtures` loads Foundry stories once per run, before the first test. See [Load stories once](README.md#load-stories-once)

## 1.2.13
- [ENHANCEMENT] A service tagged `opendxp.test_api` is public in every test application, wherever its package lies. A package tags the services of its test API with it

## 1.2.12
- [CHORE] The taint analysis of a bundle no longer reports the kernel class of `BootKernelTrait`. The class comes from `KERNEL_CLASS` in phpunit.xml

## 1.2.11
- [BUGFIX] `Admin::actingAs()` also sets the user of the `UserLoader`. A second call in one test no longer leaves the first user in it

## 1.2.10
- [CHORE] Check dependencies, code and commits for security issues
- [CHORE] Require playwright-php 1.5.1. A `waitForURL()` no longer holds back the responses the page waits for

## 1.2.9
- [BUGFIX] `opendxp-test install` runs the migrations of a bundle without an installer
- [BUGFIX] A request through `Container::testClient()` is the main request, so OpenDXP reads its locale

## 1.2.8
- [NEW FEATURE] `Concurrency::run()` tests race conditions with closures in parallel processes. See [Concurrency](README.md#concurrency)
- [NEW FEATURE] `WithoutRollbackTestCase` restores a database snapshot instead of rolling back. See [Tests without rollback](README.md#tests-without-rollback)
- [NEW FEATURE] `opendxp-test install` runs the application's own migrations. See [Set up a project](README.md#set-up-a-project)
- [BUGFIX] `Admin::actingAs()` grants the roles of the user

## 1.2.7
- [NEW FEATURE] `InstallDefinitions` installs the definitions OpenDXP ships for tests when the parameter `opendxp-definitions` is `true`

## 1.2.6
- [BUGFIX] The first test of an environment reads the system configuration of that environment

## 1.2.5
- [BUGFIX] `opendxp-test install` keeps the definitions of the data object classes, field collections and object bricks of a project

## 1.2.4
- [BUGFIX] `opendxp-test install` shows why the installer of a bundle failed

## 1.2.3
- [ENHANCEMENT] The test skill lists the rules for writing and reviewing tests

## 1.2.2
- [BUGFIX] The pages of a project render through its own default controller instead of the controller of the foundation

## 1.2.1
- [CHORE] Use docs.opendxp.io URIs
- [ENHANCEMENT] Ship the test skill through Mate

## 1.2.0
- [ENHANCEMENT] Share the kernel boot of PHPUnit extensions and rework the README [#4](https://github.com/open-dxp/test-foundation/pull/4)

## 1.1.2
- [CHORE] Move test page markup into Twig templates [#3](https://github.com/open-dxp/test-foundation/pull/3)

## 1.1.1
- [BUGFIX] Read a form the server rejects [#2](https://github.com/open-dxp/test-foundation/pull/2)

## 1.1.0
- [NEW FEATURE] `Page` finds what a person sees on a page: texts, fields by their label, buttons and regions, in the kernel browser and in a real browser
- [NEW FEATURE] `extra.opendxp-test.optional` takes a version constraint for each optional package

## 1.0.1
- [CHORE] Boot Foundry through its PHPUnit extension [b8234b5](https://github.com/open-dxp/test-foundation/commit/b8234b5b1346a1e5bfdee4f7ba2f8aa1ad29f1c8)
- [CHORE] Keep the messages of a test in memory [3819049](https://github.com/open-dxp/test-foundation/commit/38190497710857281441454808631274ff47288b)
- [ENHANCEMENT] Hash passwords with the lowest cost in tests [66349f0](https://github.com/open-dxp/test-foundation/commit/66349f0c37d915bbf2925f5b99e4316d65f962e3)

## 1.0.0
- [NEW FEATURE] Initial release
