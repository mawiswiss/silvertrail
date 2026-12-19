# Records

This copy of Silvertrail's docs holds only what applies to HTML. The other platforms have their own, listed in https://silvertrail.marcwieland.name/llms.txt.

Records keep a trace of each decision without knowing who made it. They are off by default, and a site can keep them in its own system instead.

## What is stored

An HTML page has no server of its own to keep records. The script posts each decision to the `record` URL of the config as JSON:

```json
{ "i": "9f86d081884c7d659a2feaa0c55ad015", "n": 3, "c": ["google-analytics", "youtube"], "source": "banner" }
```

`i` is a random consent ID of 32 hex characters, kept in the visitor's cookie, and `''` while `records` is off. `n` is the revision, `c` lists the services the visitor agreed to, without the essential ones, and `source` is where the choice was made: `banner`, `embed`, `gpc`, `hook` or `agent`. The endpoint adds the time.

Silvertrail stores no IP address and no browser details, and the script sends none. The data comes from the browser and is not verified, because cached pages carry no nonce and anyone may post to the endpoint.

Keeping, pruning and exporting the records is up to that endpoint.

## Keep records elsewhere

The `record` URL is that system already.
