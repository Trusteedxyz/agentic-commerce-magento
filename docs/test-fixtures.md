# Conformance test fixtures

Five test classes check the enforcement code against vectors shared with the Trusteed API
(`CompressedSnapshotConformanceTest`, `DegradedEnforcementConformanceTest`, `FailurePolicyConformanceTest`,
`OfflineSafetyValveConformanceTest`, `CheckoutSubmitBeforeDegradedSnapshotTest`).

This repository is public, so it keeps its own sanitised copy in `Test/fixtures/`. The tests read only that copy
(`Test/Unit/Support/ConformanceFixtures.php`), so they run the same way here and in CI. A missing fixture fails the test.

## Refreshing the copy

Never copy a file from another repository straight into `Test/fixtures/`. Sanitise it first and review the diff.
A fixture or a document in this repository must not contain:

- paths of the internal documentation of any other repository;
- decisions taken by the owner, or task, ticket or issue numbers;
- descriptions of open weaknesses or missing features of this or other products;
- store or person names, tunnel domains, tokens or any other real data.

Keep only what the vectors need: ids, inputs and expected results. Then run the whole suite: new vectors may need code
changes here. Commit the refreshed files together with any code they require. CI runs
`bin/check-public-text.sh` and fails if it finds one of the blocking patterns above. The names to forbid are not written in
this repository: the script reads them from the `PUBLIC_TEXT_FORBIDDEN` variable (a CI secret) and says so when it is not set.
