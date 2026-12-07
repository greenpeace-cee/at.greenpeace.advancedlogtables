# at.greenpeace.advancedlogtables

[![Run unit tests](https://github.com/greenpeace-cee/at.greenpeace.advancedlogtables/actions/workflows/unit-tests.yml/badge.svg)](https://github.com/greenpeace-cee/at.greenpeace.advancedlogtables/actions/workflows/unit-tests.yml)

Advanced settings for detailed logging (log tables), largely based on [nz.co.fuzion.innodbtriggers](https://github.com/eileenmcnaughton/nz.co.fuzion.innodbtriggers).

The extension is licensed under [AGPL-3.0](LICENSE.txt).

## Requirements

* PHP 8.5+
* CiviCRM 6.21+

## Installation (Web UI)

This extension has not yet been published for installation via the web UI.

## Installation (CLI, Zip)

Sysadmins and developers may download the `.zip` file for this extension and
install it with the command-line tool [cv](https://github.com/civicrm/cv).

```bash
cd <extension-dir>
cv dl at.greenpeace.advancedlogtables@https://github.com/greenpeace-cee/at.greenpeace.advancedlogtables/archive/master.zip
```

## Installation (CLI, Git)

Sysadmins and developers may clone the [Git](https://en.wikipedia.org/wiki/Git) repo for this extension and
install it with the command-line tool [cv](https://github.com/civicrm/cv).

```bash
git clone https://github.com/greenpeace-cee/at.greenpeace.advancedlogtables.git
cv en advancedlogtables
```

## Configuration

Advanced log tables ships with a default configuration based on the [nz.co.fuzion.innodbtriggers](https://github.com/eileenmcnaughton/nz.co.fuzion.innodbtriggers)
extension, enabling the InnoDB storage engine, table compression and creating
various log table indexes to speed up change log reports.

**The default configuration works well for most sites and should only be
changed if necessary and after extensive testing. You can skip this section
if you're happy with the defaults.**

The settings are on the page "Administer > System Settings > Advanced Log Tables
Settings" (`civicrm/admin/setting/advancedlogtables`). It requires the permission
"administer CiviCRM". The settings can also be changed through the API, for
example:

    cv api4 Setting.set +v advancedlogtables_storage_engine=MyISAM

| **Name**                                  | **Default**                              | **Description**                                                                                                                                                                                                                                        |
|-------------------------------------------|------------------------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `advancedlogtables_storage_engine`        | `InnoDB`                                 | MySQL storage engine for log tables. `InnoDB` is a good choice for most sites.                                                                                                                                                                         |
| `advancedlogtables_storage_engine_config` | `ROW_FORMAT=COMPRESSED KEY_BLOCK_SIZE=4` | MySQL storage engine configuration for log tables. Defaults to enabling table compression, which trades smaller disk usage for a small increase in CPU usage that is acceptable for most sites. Use `ROW_FORMAT=DYNAMIC` to disable table compression. |
| `advancedlogtables_index_contact`         | `TRUE`                                   | Whether to create indexes on all columns referencing `civicrm_contact.id`. Significantly improves the performance of change log reports.                                                                                                               |
| `advancedlogtables_index_conn_id`         | `TRUE`                                   | Whether to create indexes on connection ID columns. Significantly improves the performance of change log reports.                                                                                                                                      |
| `advancedlogtables_index_log_date`        | `TRUE`                                   | Whether to create indexes on log date columns. Significantly improves the performance of change log reports.                                                                                                                                           |
| `advancedlogtables_index_id`              | `TRUE`                                   | Whether to create indexes on ID columns. Significantly improves the performance of change log reports.                                                                                                                                                 |
| `advancedlogtables_excludetables`         | none                                     | Tables that detailed logging skips (a list of table names).                                                                                                                                                                                            |
| `advancedlogtables_negate_exclusion`      | `FALSE`                                  | Log only the tables in `advancedlogtables_excludetables` instead of skipping them.                                                                                                                                                                     |

The recommended settings are highly dependent on the size of your site as well
as your performance and durability requirements. InnoDB with the default
configuration represents a safe default with reasonable compression. The TokuDB
engine with engine configuration set to `COMPRESSION=tokudb_zlib` has been
known to work quite well for larger sites, but requires additional software to
be installed on the database server as well as configuration and tuning.

Saving a changed table selection on the settings page applies it right away if
detailed logging is on: missing log tables are created, all log tables are
brought up to date and the triggers are rebuilt. After changing the selection
through the API, do the same on the command line:

    cv ev '(new CRM_Logging_Schema())->fixSchemaDifferences();'

Rebuilding only the triggers is not enough when a table is added to logging:
writes to the table fail until its log table exists.

Note: Please test it in a test environment before running it in production!

## Usage

This extension does not automatically enable detailed logging or change the
storage engine of existing log tables. When you install the extension or change
any of its settings, and detailed logging was enabled at any point on your site,
you will need to run the `System.updatelogtables` API call to migrate existing
log tables. If you're enabling logging for the first time after installing this
extension, you may skip this step, but it is safe to run it regardless if you're
uncertain.

It is highly recommended to run `System.updatelogtables` in a test environment
with a full copy of your database initially, and to perform a database backup
before deployment. MySQL will rewrite all log tables during this operation,
which may cause performance issues or deadlocks while the process is running.

For larger sites, it is recommended to run the migration via command line to
avoid PHP timeouts in the middle of the migration:

    cv api3 System.updatelogtables

If you want to change the engine configuration (`advancedlogtables_storage_engine_config`)
after logging has already been enabled, you will need to add the
`updateChangedEngineConfig` parameter:

    cv api3 System.updatelogtables updateChangedEngineConfig=1

This compares the setting with the table options the database reports. Write
the setting the way the database reports it, otherwise every run rewrites all
log tables. For example, MariaDB reports `` `PAGE_COMPRESSED`=`ON` `` as
`` `PAGE_COMPRESSED`='ON' ``.

`System.createmissinglogentries` adds an "Initialization" entry to the log table
for every row that is missing there, for example after a manual cleanup of log
tables:

    cv api3 System.createmissinglogentries

## Development

Run the tests in a buildkit/civibuild environment:

```bash
CIVICRM_UF=UnitTests phpunit9
```

The tests switch on detailed logging in the test database.
