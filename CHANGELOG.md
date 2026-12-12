# Changelog

All notable changes to this project will be documented in this file.

## [2.1.1](https://github.com/killmails/oauth2-eve/compare/v2.1.0...v2.1.1) - 2026-12-12

### Fixed

- Move back to GitHub for Composer compatibility ([a585947](https://github.com/killmails/oauth2-eve/commit/a585947f99b0b2868530227aff90aaf353962c93))

## [2.1.0](https://github.com/killmails/oauth2-eve/compare/v2.0.2...v2.1.0) - 2026-12-12

### Added

- Verify the issuer, audience and expiry of the access token ([11216d8](https://github.com/killmails/oauth2-eve/commit/11216d81f5052165f491d2fcf435b5a2119ff895))
- Add getScopes() to the resource owner ([5b30958](https://github.com/killmails/oauth2-eve/commit/5b30958b38a1421234fcac8c649253ddb92933e1))

### Fixed

- Throw IdentityProviderException when the SSO or ESI returns an error ([0e45fcc](https://github.com/killmails/oauth2-eve/commit/0e45fcc321bfa8e9edbefbe5c592486e80a0e3f5))
- Return empty values for missing claims instead of failing ([886c306](https://github.com/killmails/oauth2-eve/commit/886c30634cf16ff983deb5fb0e30e762b9ddc9d9))

### Changed

- *(deps)* Update dependencies and move Pest to require-dev ([bda9b40](https://github.com/killmails/oauth2-eve/commit/bda9b40650467fcc5f9c575aed2698ad15166b77))
- Add PHPStan and ship the configs as *.dist ([ec581d0](https://github.com/killmails/oauth2-eve/commit/ec581d046da1029a255ccd2d6db6f38d0cf2baae))
- Add a git-cliff config for the changelog ([ae3109e](https://github.com/killmails/oauth2-eve/commit/ae3109eec916cdf871cd9437eb6d12d84fc16e35))
- Split the composer test scripts and add release scripts ([f9ca031](https://github.com/killmails/oauth2-eve/commit/f9ca031d118996f0406c11ceb143843f4a30bb5f))

### Documentation

- Add docblocks to the provider and resource owner methods ([ecd29e0](https://github.com/killmails/oauth2-eve/commit/ecd29e081ab73a8dd82b0257ffe6acea7bf9cff4))
- Update README.md ([8d22a82](https://github.com/killmails/oauth2-eve/commit/8d22a82ea98db1fd87e3311ef865394aa1b5eaa3))

## [2.0.1](https://github.com/killmails/oauth2-eve/compare/v2.0.0...v2.0.1) - 2024-03-04

### Fixed

- Scope separator to <space> ([1ec343b](https://github.com/killmails/oauth2-eve/commit/1ec343befed78b6121194806475e811b077e7db3))

## 2.0.0 - 2024-02-15

