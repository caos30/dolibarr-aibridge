<a id="sec-1-05"></a>

## Already have API keys in other modules? They arrive by themselves

> **Scope**: Providers tab → Import API keys from other modules box (admin/config.php).

If your installation already uses AI modules —Assistants, AI Writer or TicketPlus— and
they stored their own API keys, you do not need to reconfigure anything: **each module
migrates its keys to AI-Bridge on its own**, once per company and non-destructively, as
soon as it detects AI-Bridge installed (when the module is enabled or upgraded with
AI-Bridge present).

In a hurry to get them connected (for instance, if you installed AI-Bridge later)? When
any of those modules has a provider key stored whose provider is not connected here yet,
AI-Bridge shows the **"Import API keys from other modules"** box at the bottom of the
**Providers** tab: one row per key —with the key masked— and the *Import key* button that
connects it **in one click**, same result and same guarantee: the source constants of
those modules are **never modified**, only read.

[CAPTURA: img/import-keys_en.png — the "Import API keys from other modules" box]

Not seeing it on your installation? That is not a bug: the box **only shows up while
there are keys pending import**. As soon as you import them —or connect those providers
the regular way— it empties out and disappears: that is why many installations never see
it at all.
