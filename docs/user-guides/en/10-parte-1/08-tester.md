<a id="sec-1-08"></a>

## Test the connection: the Tester

> **Scope**: Tester tab (admin/tester.php).

The Tester is your test bench: it sends a real prompt and shows the answer, going through
EXACTLY the same path your modules will use (the AI-Bridge facade). If the Tester answers
well, the AI features of Assistants, TicketPlus or AI Writer will too.

[CAPTURA: img/tester_en.png — Tester tab with a test run]

- **Provider and Model**: two dependent selects (picking a provider filters the model
  list on the fly, no page reload) with usable models only. On entry it comes preloaded
  with the default model of Text generation ([Default models](#sec-1-07)).
- **System message** (optional) and **Prompt** (required): the question.
- **Max tokens** and **Temperature** (optional): remember max tokens is a size guideline,
  not a hard cut ([why](#sec-1-11)).
- **Send** shows the **Result** and the token usage of the call.

Tests are logged in [API calls](#sec-1-09) under the "**aibridge-tester**" consumer:
that way you tell your experiments apart from the real usage of the modules.

Use it after connecting a new provider, after changing the default model, or whenever a
module tells you "AI not available": it splits whether the problem is in AI-Bridge (it
fails here too) or in the consumer module (it works here).
