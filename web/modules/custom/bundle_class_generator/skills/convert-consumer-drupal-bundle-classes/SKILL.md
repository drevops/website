---
name: convert-consumer-drupal-bundle-classes
description: Use when a Drupal site needs bundle classes generated, refreshed after an upstream or site field change, or converted from hand-written classes - on "generate bundle classes", "regenerate ct_entity", "refresh bundle classes after the CivicTheme upgrade", "convert bundle classes", "check field coverage". Drives the bundle_class_generator Drush commands and makes the judgment calls on how fields group into concept interfaces; the commands make none.
---

# Convert bundle classes

Decide how fields group into concept interfaces, then let `bundle_class_generator` write the code. This skill makes the judgment calls. The Drush commands render, validate, merge and report, and decide nothing. Read `docs/bundle-classes.md` first: it holds the manifest format, the merge states, the workflows and the validation errors.

Every Bash call is 1 simple command. Run Drush through `ahoy drush`. Paths inside the container start with `/app`. Scratch files go under `/app/.artifacts/tmp/bcg/`.

## Inputs

- Modules: the layer modules, such as `ct_entity,do_entity`. Each layer module holds a `bundle_class_generator.manifest.yml` in its root. The plan lives in its `plan` section, and the generator owns every other key.
- Workflow: how the project treats generated code, as `docs/bundle-classes.md` describes. Use the project's documented choice. When it has none, ask the human in Phase 3.
  - Generate and consume: run every `bcg:generate` with `--modified=fail`.
  - Scaffold and own: run every `bcg:generate` with `--missing=keep-deleted`.
- Mode, detected in Phase 1:
  - `new`: the target module holds no generated code yet.
  - `refresh`: a manifest exists and fields, the plan or the templates changed.
  - `convert`: hand-written bundle classes still claim bundles.

## Phase 1: Discover (3 agents in parallel)

Before Phase 1, copy every existing manifest to `/app/.artifacts/tmp/bcg/original/<module>.manifest.yml`, and record in `/app/.artifacts/tmp/bcg/original/created.txt` each manifest the skill creates. The copies hold any edits the developer had not committed.

Spawn these agents in 1 message. Each writes its result to `/app/.artifacts/tmp/bcg/`.

1. **Registry agent.** Runs `ahoy drush bcg:fields --groups --format=json` for the site, and `ahoy drush bcg:fields --source=dir --dir=<source_dir> --groups --format=json` for each layer whose plan reads a directory. Writes `registry-<module>.json`.
2. **Code agent.** Runs `ahoy drush bcg:coverage --format=json`, `ahoy drush bcg:diagram --methods` and `ahoy drush bcg:status --format=json`. Writes `coverage.json`, `diagram.txt` and `status.json`. Lists every class that claims a bundle and that no manifest's `files` section records, and every `modified`, `conflict` and `custom` member.
3. **Plan agent.** Copies the `plan` section of each existing manifest to `current-<module>.plan.yml`. For a module with bundle classes and no manifest, it runs `ahoy drush bcg:export <module>` with `--source-dir`, `--entity-types`, `--exclude` and `--manual` as the code requires. For a new module, it writes a manifest that holds only `format: 1` and a `plan` section.

Detect the mode from the code agent's result.

## Phase 2: Plan (1 agent, strongest model)

Give 1 agent the registries, the coverage, the diagram, the status and the current plans. It edits the `plan` section of each manifest in place by these rules, and leaves the other keys alone:

- A field more than 1 bundle carries belongs to a concept. A field 1 bundle carries becomes a plain method.
- Fields that always sit on the same bundles and mean 1 thing share a concept, such as the banner's type, theme, background, featured image and blend mode.
- A concept spans entity types only when the storage types and targets match. A location that is a paragraph reference on nodes and text on paragraphs is 2 concepts, or 2 plain methods.
- Concept names are nouns, never bundle names. Interfaces are `<Concept>FieldInterface`.
- A method that would replace a core entity method gets another name, such as `SummaryText`, because `Paragraph::getSummary()` exists.
- A field belongs to the lowest layer whose source ships it. A site bundle cloned from an upstream bundle composes the upstream concepts instead of copying them.
- Logic that is not a plain getter or setter goes into a hand-written trait listed under the bundle's single `<entity_type>.<bundle>` key, such as `bundles: { node.project: { traits: [ProjectStatusLabelTrait] } }`, never into generated code.
- A field that needs no accessor goes into the layer's `exclude` list.
- In `refresh` mode, change only what the fields force. Keep every existing concept and method name.

The agent runs `ahoy drush bcg:validate` and fixes every error. It returns a plan diff against the copies in `/app/.artifacts/tmp/bcg/original/`, with the whole plan of each manifest listed in `created.txt` shown as an addition, and the judgment calls: names, borderline groupings and fields it couldn't place.

## Phase 3: Approve (the human)

Show the human:

- the changes, from `ahoy drush bcg:generate --dry-run --diff` with the workflow's option;
- every `conflict` and `modified` member from `ahoy drush bcg:status`, and what the workflow's option does with it;
- the plan diff;
- the judgment calls, as 1 `AskUserQuestion` call with up to 4 questions, including the workflow when the project documents none.

Apply the answers, validate again and repeat until the human approves. Only the `plan` sections change before approval. On rejection, copy each manifest back from `/app/.artifacts/tmp/bcg/original/`, and delete only the manifests listed in `created.txt`.

## Phase 4: Generate

In `convert` mode, the target module must be a new module that holds no hand-written bundle classes. Generating into a module that still holds them merges into their files before Phase 5 can read them. Create the module with its info file and a manifest whose plan sets `registration: fill_in` first, and stop if a plan targets a module that holds hand-written classes.

1. Run `ahoy drush bcg:generate` with the workflow's option. On an upgrade the human approved, add `--modified=overwrite`.
2. For a target module that is not installed yet, run `ahoy drush pm:install -y <module>`, then `ahoy drush cex -y`. Its fill-in hook registers nothing until the module is installed.
3. Run `ahoy drush cr`.
4. Run `ahoy drush bcg:generate --check` with the workflow's option, and confirm it reports every file current.

## Phase 5: Migrate (convert mode only, 1 agent per entity type, in parallel)

Run `ahoy drush bcg:migration <module> --format=json` and split the result by entity type. Each agent, for its entity type:

1. Moves logic with no generated replacement into the feature module that uses it, or into a hand-written trait when it reads only the entity's own fields.
2. Rewrites call sites to the generated accessors and the concept interfaces.
3. Adds each new hand-written trait to the plan, runs `ahoy drush bcg:generate` with the workflow's option and `ahoy drush cr`, and confirms the generated class exposes every method the old class's callers use.
4. Removes the old class's registration, 1 bundle at a time, so the generated class takes over.
5. Runs the project's lint and unit tests on the files it touched. It stops and reports instead of guessing when a method's meaning is unclear.

## Phase 6: Verify (1 agent)

- `ahoy drush bcg:validate` passes.
- `ahoy drush bcg:coverage --check --site-modules=<site modules> --show=uncovered` passes.
- `ahoy drush bcg:generate --check` with the workflow's option passes.
- The project's lint, unit and kernel tests pass.
- Key pages render the same as before. Compare the main content of a sample of nodes per bundle.

## Phase 7: Report

Report the plan diff, the files generated, the members kept by the workflow's option, the coverage per module and per bundle, any bundles not yet cut over and the judgment calls the human made. Delete `/app/.artifacts/tmp/bcg/`.
