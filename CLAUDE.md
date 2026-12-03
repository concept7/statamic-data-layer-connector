# Package instructions

## Changelog

- Every release gets an entry in `CHANGELOG.md`. Write it in the same pull request as the version's last change, or in its own commit on `main` before tagging. Never tag a version that has no entry.
- The Statamic Marketplace shows this file as the release notes. Keep its format: `## vX.Y.Z - YYYY-MM-DD`, newest on top, then `### What's new`, `### What's improved` or `### What's fixed`, with one bullet per change.
- Write for the site builder who installs the addon: what changes for them, not which files or commits changed. Leave out internal changes (CI, tests, refactors) unless they change behaviour.
- Follow semantic versioning: a fix is a patch, a new option or feature a minor, a breaking change a major.
