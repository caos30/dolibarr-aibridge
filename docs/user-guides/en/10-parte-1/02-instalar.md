<a id="sec-1-02"></a>

## Install the module

> **Scope**: module list + external installer (before the module's tabs exist).

1. Download the ZIP of the latest version from the official
   [GitHub Releases](https://github.com/caos30/dolibarr-aibridge/releases/latest) page.
2. In Dolibarr go to **Home → Setup → Modules/applications** and upload the ZIP from the
   *Deploy an external module* tab. Upload the file as is: Dolibarr only accepts ZIPs
   whose name matches `module_aibridge-X.Y.Z.zip` — if you rename it (for example to
   `aibridge-latest.zip`) it will be rejected.
3. Back in the module list, search for **AI-Bridge** and enable it.
4. Click its **Configure** button: AI-Bridge's tabs open up (*Providers*, *Tester*,
   *API calls*, *Changelog* and *Default models*). Everything is managed from here.

Next step: [connect your first provider](#sec-1-03).
