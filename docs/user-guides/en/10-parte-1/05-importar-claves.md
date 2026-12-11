<a id="sec-1-05"></a>

## Already have API keys in other modules? They arrive by themselves

> **Scope**: Providers tab → Import API keys from other modules section (admin/config.php).

If your installation already uses AI modules —Assistants, AI Writer or TicketPlus— and
they stored their own API keys, you do not need to reconfigure anything: **each module
migrates its keys to AI-Bridge on its own**, once per company and non-destructively, as
soon as it detects AI-Bridge installed (when the module is enabled or upgraded with
AI-Bridge present).

In a hurry to get them connected (for instance, if you installed AI-Bridge later)? The
**Import API keys from other modules** section, at the bottom of the **Providers** tab,
detects those keys and connects them **with one click** per row (*Import key* button),
same result and same guarantee: the source constants of those modules are **never
modified**, only read.
