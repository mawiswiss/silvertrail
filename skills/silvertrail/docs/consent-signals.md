# Consent signals

This copy of Silvertrail's docs holds only what applies to HTML. The other platforms have their own, listed in https://silvertrail.marcwieland.name/llms.txt.

Silvertrail passes every choice on to the tools that need it, and it listens to the one signal browsers send by themselves.

## Google Consent Mode

A service lists the Consent Mode types it grants under `google`, for example `analytics_storage`. The types are `ad_storage`, `ad_user_data`, `ad_personalization`, `analytics_storage`, `functionality_storage`, `personalization_storage` and `security_storage`.

As soon as one service lists a type, Silvertrail sets the default first in `<head>`: everything denied except `security_storage`, with `wait_for_update` at 500 milliseconds and ad data redaction on. A returning visitor's stored choice follows in the same script, before any tag loads. After every new decision, Silvertrail sends an update. A type is granted when the visitor agreed to any service that lists it.

Google tags stay blocked until consent. Set `google`'s `mode` to `advanced` in [the config](services.md#the-whole-config) to load them before consent, so they send cookieless pings. `url_passthrough` in the same place passes ad click IDs in links while ad cookies are denied.

## Global Privacy Control

[Global Privacy Control](https://globalprivacycontrol.org/) is a signal that a browser or an extension sends to every site, asking it not to sell or share the visitor's data. Silvertrail reads it as "only essential". A browser that sends it gets no banner and nothing that needs consent loads. The `silvertrail:change` event and the records name the source `gpc`.

The signal names no services, so the visitor can still allow more. The preferences say that the browser sends the signal, and what the visitor allows there, or with "Always allow" on an embed, is kept for later visits. A choice made before the signal was turned on no longer counts while it is on, so a visitor who once accepted everything gets only essential again. Silvertrail tells the two apart because the cookie marks every choice made under the signal with `"g": 1`. When the visitor turns the signal off, their last choice stays.

The same rule holds wherever Silvertrail reads the cookie: in the browser and in the Consent Mode update in `<head>`.

`npx @mawiswiss/silvertrail init` writes `.well-known/gpc.json` with `{"gpc": true, "lastUpdate": "…"}`, dated the day it ran. Tools that look for the file learn from it that the site honours the signal, so keep it in the site's root.

Set `gpc` to `false` to ask these visitors like everyone else, and delete the file.

The [implementation guide](https://globalprivacycontrol.org/implementation) and the [W3C specification](https://w3c.github.io/gpc/) describe the signal in full.
