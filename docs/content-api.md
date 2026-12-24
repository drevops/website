# Content authoring API

This site exposes a JSON:API write surface so an external agent (for example a local AI assistant) can create CivicTheme pages - including their components and images - over HTTP, authenticated with an API key. No SSH or drush access is required.

This document is the authoring contract: it describes the endpoints, the content model, and the exact request shapes a client must send. It is intended to be read by both humans and the AI client that calls the API.

## Governance model (read this first)

A page the API creates is **never published in the request that creates it**. It lands as a draft for a human to review.

That guarantee covers creation, not the whole lifecycle. The service account holds every transition of the editorial workflow, so a client updating a node it created earlier - or one an editor authored - may move it to any state the workflow allows, including published. Treat the draft-first rule as a safeguard against an agent publishing in one shot, not as a guarantee that only humans ever publish.

- **Nodes** of every content type are always created as **draft**. The server forces this: even if a request asks for `published`, the node is coerced to `draft`.
- **Images** (`civictheme_image` media) are created **published** - they are assets, invisible until referenced by a published page. The server forces this too, so a client never has to set media moderation state.

So the workflow is: the agent creates a draft page with published images, an editor reviews the draft, and when they publish the page it renders immediately because the images are already live.

## Authentication

Send the API key in the `api-key` request header on every request:

```text
api-key: <key>
```

Every JSON:API request needs the `use content authoring api` permission, reads included. A request without the key gets a `403`.

The key belongs to a dedicated service account (`do_content_api_service`) that fully manages content. It may create, edit and delete `blog`, `civictheme_alert`, `civictheme_event`, `civictheme_page` and `project` nodes regardless of who authored them, move them through every state of the editorial workflow, and read unpublished content and pending revisions. It may also view, revert and delete past revisions of those 5 content types. It can create, edit or delete another content type only after the role grants that bundle explicitly. Reading isn't limited this way: the account can read published and unpublished nodes of every content type.

The account can't set a node's `uid`, `created`, `promote`, `sticky` or `status`, so omit those attributes from every request. A request that sends one gets a `403`. The server records the service account as the author, and `moderation_state` sets the published status.

Its media access is narrower than its node access: it can create images and the supported components, and read unpublished media, but cannot edit or delete media authored by anyone else.

Treat the key as an administrative credential. It carries enough access to remove published pages, so store it in a secret manager, issue a separate key per environment, and revoke it at `/user/<uid>/key-auth` the moment a client no longer needs it.

Retrieve (or regenerate) the key as an administrator at `/user/<uid>/key-auth` for the service account, or have a developer read it from the account. Always send it over HTTPS. On deployed environments the `shield` module may sit in front of the site; the API path must be allow-listed there or the client must also supply the Shield credentials.

## Setup (administrators)

The feature ships as configuration, so it is enabled by a normal deployment:

1. Importing configuration enables `jsonapi` (with writes allowed), `key_auth`, `subrequests`, and the `do_content_api` module, and creates the `do_content_api` service role.
1. The `do_content_api_service` account holds the `do_content_api` role. The account is content, so each environment gets it with the production database.
1. Retrieve the key at `/user/<uid>/key-auth` and give it to the client.

No keys are committed to the repository; each environment issues its own.

## Endpoints

- **JSON:API base**: `/jsonapi`. Each resource is at `/jsonapi/<entity-type>/<bundle>`, e.g. `/jsonapi/node/civictheme_page`. Use `Content-Type: application/vnd.api+json` and `Accept: application/vnd.api+json`.
- **Subrequests**: `/subrequests?_format=json`. Send one blueprint that creates several entities in a single round-trip (the recommended way to build a page). Use `Content-Type: application/json`.
- **File upload**: `POST /jsonapi/media/civictheme_image/field_c_m_image` with the raw bytes. This is a binary request and cannot be embedded in a blueprint, so upload files first, then reference them.

## Content model

A page is a `civictheme_page` node whose `field_c_n_components` is an **ordered list of paragraphs** (the components). Components reference paragraphs through `entity_reference_revisions`, so every component reference must carry **both** the paragraph id and its `target_revision_id` (see the worked example). Images are never attached directly: the chain is always **component -> media (`civictheme_image`) -> file**, and alt text is mandatory.

### Page fields (`node--civictheme_page`)

| Field | Type | Notes |
| --- | --- | --- |
| `title` | attribute (string) | Required. |
| `moderation_state` | attribute | Forced to `draft` on create; honoured on update. |
| `field_c_n_components` | relationship (paragraphs) | Ordered list of component paragraphs. |
| `field_c_n_summary` | attribute (string) | Optional teaser/summary. |

### Other content types

`blog`, `project`, `civictheme_event` and `civictheme_alert` are creatable at `/jsonapi/node/<bundle>` with the same authentication, draft policy and component model. Each carries its own fields on top of the shared ones above, and a bundle's required fields are enforced by entity validation: a request missing one comes back `422` naming the field, which is the quickest way to discover them. `project`, for example, requires `field_do_n_status` and `field_do_n_year`.

### Supported components (v1)

Every component takes `field_c_p_theme` (`light` | `dark`) and `field_c_p_vertical_spacing` (`none` | `top` | `bottom` | `both`). Rich-text fields use `{ "value": "<p>...</p>", "format": "civictheme_rich_text" }`.

| Paragraph bundle | Purpose | Key fields |
| --- | --- | --- |
| `civictheme_content` | Rich-text block | `field_c_p_content` (rich text) |
| `civictheme_callout` | Callout with action | `field_c_p_title`*, `field_c_p_content`* (rich text), `field_c_p_links`* (link) |
| `civictheme_promo` | Promo with a link | `field_c_p_title`*, `field_c_p_link`* (link), `field_c_p_content` (rich text) |
| `civictheme_campaign` | Image + text + image position | `field_c_p_title`*, `field_c_p_image`* (media), `field_c_p_image_position`* (`left` \| `right`), `field_c_p_content` (rich text) |
| `civictheme_next_step` | Image call-to-action | `field_c_p_title`*, `field_c_p_image` (media), `field_c_p_link` (link) |
| `civictheme_accordion` | Accordion wrapper | `field_c_p_panels`* (-> `civictheme_accordion_panel`) |
| `civictheme_accordion_panel` | One accordion row (child of accordion, not placed directly on the page) | `field_c_p_title`*, `field_c_p_content`* (rich text) |
| `civictheme_manual_list` | Card list wrapper | `field_c_p_list_items`* (-> card paragraphs), `field_c_p_title`, `field_c_p_content` |

Fields marked `*` are required. `civictheme_accordion_panel` and the card paragraphs are children: they are created the same way and referenced from their parent's relationship (`field_c_p_panels` / `field_c_p_list_items`) with the same id + `target_revision_id` shape used for page components.

### Images (`media--civictheme_image`)

1. Upload the bytes: `POST /jsonapi/media/civictheme_image/field_c_m_image` with `Content-Type: application/octet-stream` and `Content-Disposition: file; filename="<name>.png"`. The response is a `file--file` resource - keep its `id` (uuid).
1. Create the media, referencing the file and **always supplying `alt`** (alt text is required):

```json
{
  "data": {
    "type": "media--civictheme_image",
    "attributes": { "name": "Descriptive name" },
    "relationships": {
      "field_c_m_image": {
        "data": { "type": "file--file", "id": "<file-uuid>", "meta": { "alt": "Describe the image" } }
      }
    }
  }
}
```

1. Reference the media's `id` from a component's image field (e.g. `field_c_p_image`).

## Recommended flow: one blueprint per page

After uploading any images and creating their media, send a single subrequests blueprint that creates the component paragraphs and then the page, wiring them together with response tokens. The token `{{<requestId>.body@$.<json-path>}}` is replaced with a value from an earlier sub-response. Crucially, thread each paragraph's `drupal_internal__revision_id` into the page's component relationship `meta.target_revision_id`.

Worked example - a page with a rich-text block and an image campaign component (assuming an image was already uploaded and its media created as `MEDIA_UUID`):

```json
[
  {
    "requestId": "para-text",
    "action": "create",
    "uri": "/jsonapi/paragraph/civictheme_content",
    "headers": { "Content-Type": "application/vnd.api+json", "Accept": "application/vnd.api+json" },
    "body": "{\"data\":{\"type\":\"paragraph--civictheme_content\",\"attributes\":{\"field_c_p_theme\":\"light\",\"field_c_p_vertical_spacing\":\"bottom\",\"field_c_p_content\":{\"value\":\"<p>Hello world.</p>\",\"format\":\"civictheme_rich_text\"}}}}"
  },
  {
    "requestId": "para-campaign",
    "action": "create",
    "uri": "/jsonapi/paragraph/civictheme_campaign",
    "headers": { "Content-Type": "application/vnd.api+json", "Accept": "application/vnd.api+json" },
    "body": "{\"data\":{\"type\":\"paragraph--civictheme_campaign\",\"attributes\":{\"field_c_p_title\":\"Join us\",\"field_c_p_theme\":\"light\",\"field_c_p_vertical_spacing\":\"bottom\",\"field_c_p_image_position\":\"left\"},\"relationships\":{\"field_c_p_image\":{\"data\":{\"type\":\"media--civictheme_image\",\"id\":\"MEDIA_UUID\"}}}}}"
  },
  {
    "requestId": "page",
    "waitFor": ["para-text", "para-campaign"],
    "action": "create",
    "uri": "/jsonapi/node/civictheme_page",
    "headers": { "Content-Type": "application/vnd.api+json", "Accept": "application/vnd.api+json" },
    "body": "{\"data\":{\"type\":\"node--civictheme_page\",\"attributes\":{\"title\":\"My new page\"},\"relationships\":{\"field_c_n_components\":{\"data\":[{\"type\":\"paragraph--civictheme_content\",\"id\":\"{{para-text.body@$.data.id}}\",\"meta\":{\"target_revision_id\":\"{{para-text.body@$.data.attributes.drupal_internal__revision_id}}\"}},{\"type\":\"paragraph--civictheme_campaign\",\"id\":\"{{para-campaign.body@$.data.id}}\",\"meta\":{\"target_revision_id\":\"{{para-campaign.body@$.data.attributes.drupal_internal__revision_id}}\"}}]}}}}"
  }
]
```

The response is HTTP `207` with one entry per `requestId`. Each entry has its own `status` (a `201` means that sub-entity was created) and `body`. The page's `field_c_n_components` in the response lists the linked paragraphs with their resolved `target_revision_id`.

## Gotchas

- **Revision ids are mandatory for components.** A component reference of just `{type, id}` is silently dropped - the page is created without that component. Always include `meta.target_revision_id`.
- **Order tokens correctly.** Use `drupal_internal__revision_id` from each paragraph's creation response. The numeric token is written quoted (`"target_revision_id":"{{...}}"`); the replacer strips the quotes.
- **Alt text is required** on every image.
- **Rich text needs a format**: `civictheme_rich_text`.
- **Page moderation state is ignored on create** - every page is created as `draft` regardless of the `moderation_state` sent. Updates honour the state sent.
- **Cards (`civictheme_*_card`) are not placed directly on the page** - they live inside a `civictheme_manual_list` via `field_c_p_list_items`.
