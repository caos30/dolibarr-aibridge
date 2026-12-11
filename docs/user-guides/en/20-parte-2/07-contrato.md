<a id="sec-2-07"></a>

## The complete contract (single source)

The guide does NOT duplicate the technical contract: the single source is
[INTEGRATION.md](https://github.com/caos30/dolibarr-aibridge), at the root of the module
repository (if you have it installed, also at `htdocs/custom/aibridge/INTEGRATION.md`).
It is written for humans **and AI agents** — if your development is assisted, hand the
file to your agent as is.

What INTEGRATION.md guarantees and this guide only points at:

- **Semver on the `AIBridge` facade only**: public methods never change shape without a
  major bump; everything else is internal.
- **Never exceptions**: every call returns an array; failure is `{ok:false, error}`.
- **Every call is telemetered** with your `consumer` tag: the administrator sees cost and
  latency per module.
- **Per-company configuration** (entity) and **synchronous** calls (no streaming).
- Works the same from `htdocs/module/` and `htdocs/custom/module/`.
