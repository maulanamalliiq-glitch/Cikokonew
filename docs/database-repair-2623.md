# Database repair 2623 — review and staging only

## Safety gate
Do not import a full production dump into the public repository or CI. Keep production backups offline and access-controlled. Never replace the existing database with a clean installation. The supplied export has a legacy unindexed token table; its old IDs are not unique. Do not add a primary key directly to those IDs.

## Read-only audit
The CLI helper lives outside public_html. Run it on a trusted local/staging server with PHP 8.4 and pdo_mysql. Set CIKOKO_DB_DSN, CIKOKO_DB_USER and CIKOKO_DB_PASSWORD privately in the process environment; never commit values or enter them in chat. Run:

```sh
php scripts/db_repair_2623.php
```

The report lists table names, index/auto-increment presence and counts only. It does not print token hashes, user records or credentials. An id column without auto-increment is not automatically an error (some tables have natural or composite keys).

## Token repair candidate
First pass the synthetic MariaDB integration test. Restore a protected backup into a disposable staging database, run the read-only audit, then test the repair there. Verify all existing accounts, expiry, authentication and sign-in/out behavior. Review any other deployed code that references token IDs. The repair only applies to the exact legacy layout with zero-only IDs, unique valid token hashes, no existing indexes, foreign keys or triggers. Healthy tables are no-ops; other layouts are blocked.

After a restore-tested backup and approval for scheduled maintenance, stop **all** writers (web/API, cron jobs and queues). Only then run on the intended database:

```sh
php scripts/db_repair_2623.php --apply-tokens --maintenance-confirmed
```

This uses one additive InnoDB ALTER, renaming old id to legacy_id and adding a new auto-increment primary key, unique token_hash, user and expiry indexes. It keeps token contents, expiration, and old IDs. MariaDB DDL commits implicitly; do not assume transaction rollback. The script checks row count and target schema after ALTER; an error requires review before reopening traffic. No automatic production deployment.

## Other findings / release blockers
- RT/RW signer schema in deployed export uses officer_id, officer_role, signature_file and stamp_file. The repository route expects user_id, signature_name and stamp_name, plus created_at.
- RT/RW letter table in deployed export uses applicant_id, applicant_address and assigned officer IDs; the repository route expects user_id and approval/snapshot columns. This may be a different generation of the API. Do not add guessed columns or rewrite the existing data. Compare the actual deployed route and all dependent callers before designing any migration.
- Review missing keys on RT/RW officer audit, FKDM, PPSU, news comments, archive details and other tables individually. ID duplicates and existing foreign references need separate preflights. Backup tables may intentionally lack indexes.
- The uploaded website and mobile API archives have not been verified against GitHub. Do not deploy the branch wholesale.
- APK/AAB build version and source provenance must be reconciled with the current Play Store release before release 2623.

## RT/RW pre-deployment gate
Run `php scripts/db_repair_2623.php --require-rt-rw-compatible` against a private staging database. Exit 3 means the checked RT/RW column/key contract is incompatible; do not deploy the repository RT/RW route. This command performs no DDL and cannot be combined with repair flags. Exit 0 only means columns and keys are ready, not that historical signatures or authorization semantics are verified. The legacy history records contain decision, signature/stamp/content hashes and seal HMAC; do not reconstruct these from current signer profiles. Review the production API implementation and private file storage before migration.

Secondary repairs are individually opt-in with `--apply-table=TABLE --maintenance-confirmed` after staging verification and a restore-tested backup. Only the four allowlisted tables are supported. FKDM, PPSU and comments must be empty; officer audit requires zero-only IDs and preserves their original values. The read-only report includes each candidate's eligibility. No production data or SQL dump is committed.
