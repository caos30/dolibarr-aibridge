<a id="sec-1-09"></a>

## Monitor usage: API calls

> **Scope**: API calls tab (admin/calls.php); `llx_aibridge_calls` table per entity.

Every call any module makes to an AI provider is logged here: your meter and your audit
in a single table.

[CAPTURA: img/calls_en.png — API calls tab with records]

- **Who and from where**: date, **user** and **consumer module** of each call.
- **What and how much**: provider, model, input/output **tokens**, and duration in ms
  (calls over 30 seconds are highlighted in yellow).
- **How it ended**: the **Finish reason** column — ended normally (`stop`), the answer
  got **truncated** by the output budget (`length` / `max_tokens`, highlighted to spot it
  at a glance) or the model asked to run a tool (`tool_calls`).

Columns are sortable: in two clicks you know which user or module is consuming the most
tokens, and whether answers are arriving truncated.

### Purge older records

The log grows with usage and you govern it with a single operation: **"Purge older
records"** lets you pick the period to keep (last week … last 12 months), asks for
confirmation, deletes what is older and **sets it as the automatic retention** ("Current
automatic retention: N days"). From then on the cleanup keeps itself going without cron
jobs: from time to time, as a call gets logged, the expired records get purged.
