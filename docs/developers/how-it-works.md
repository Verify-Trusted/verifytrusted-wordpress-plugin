# How it works

## Finding a company

VerifyTrusted runs one or more API servers, called nodes. Each company is held by one of them, and `https://www.verifytrusted.com/.well-known/verifytrusted-nodes.json` lists them all.

- The list is fetched weekly, and before a search if it's more than a day old. A copy ships with the plugin in case it can't be fetched
- To find a company, the plugin asks each node in turn, and stops at an exact match
- A node can also answer with another company on the same domain. That is used only when no node has an exact match
- A company is searched for again each week, and whenever its node no longer has it

Only `https` addresses under `verifytrusted.com` are accepted from the list. One bad entry refuses the whole list.

## Stored copies

Each company has one option, `verifytrusted_company_record_{hash}`, holding everything the site's blocks need. It isn't autoloaded.

- **The first view** of a new block fetches its data, for up to 5 seconds
- **After that, visitors never wait.** When a copy is older than the refresh setting, WP-Cron fetches a new one, and visitors see the old one until then
- **If WP-Cron is a day late,** the refresh runs after a page has been sent, on servers that allow that
- **A company nobody has viewed for 30 days** is deleted
- **Saving keeps other requests' changes.** Before each save the record is read again, and only what this request changed is replaced. There is no lock, so two saves at the same instant can still lose one of the changes. What was lost is fetched again later
- **A refresh that runs out of time or fails** is tried again, starting with whatever was asked for longest ago

Blocks with default options make the same request as VerifyTrusted's own script, so both show the same reviews.

## When a node can't be reached

The previous copy stays in use, however old it is. An answer that doesn't look as it should counts as a failure too. After a failure, the plugin leaves that node alone for 1 minute, then 5, 15 and 60 minutes if it keeps failing. All pages and companies share that wait.

The plugin only believes "not found" when every node has answered. A company that disappears is kept for a day, because one that is moving between nodes is briefly on neither.

## Files

| Class | Does |
|---|---|
| `Node_List` | Fetches and checks the list of nodes |
| `Api_Client` | Makes requests, and keeps time limits and waits |
| `Company_Reader` | Turns API answers into the plugin's own data |
| `Company_Store` | Searches, stores and refreshes companies |
| `Blocks` | Registers the blocks and shortcodes |
| `Review_Cards`, `Source_Totals`, `Trust_Seal`, `Markup` | Print the HTML |
| `Abilities` | [Abilities for AI agents](abilities.md) |
| `Loader_Shortcode` | `[verify_trusted_reviews]` |

There is no build step. The block editor script is plain JavaScript.
