# Frontend CSS Guide

How we write CSS for the user-facing site (`resources/views/frontend`, `public/frontend`).
The admin panel (`public/admin`) is separate and is not covered here.

---

## 1. The one rule that answers "should each module have its own CSS?"

> **Share the component. Let each module turn its knobs. Never copy-paste a component's CSS into a module.**

The like / comment / share bar on a post, a blog, an event and a group is the **same component**.
It gets written **once**. When the client says "make the share button on blogs green", we do **not**
fork the CSS. We change one variable in the blog module:

```css
/* components/action-bar.css: written once, used everywhere */
.action-btn {
  --action-btn-color: var(--theme-text-muted);
  --action-btn-hover-bg: var(--theme-surface-secondary);
  --action-btn-radius: 10px;

  color: var(--action-btn-color);
  border-radius: var(--action-btn-radius);
  /* ...rest of the styles... */
}
.action-btn:hover { background: var(--action-btn-hover-bg); }
```

```css
/* modules/blog.css: only the blog changes */
.blog-card .action-btn--share {
  --action-btn-color: var(--theme-success);
}
```

Why not just give each module its own copy?

| Copy per module                                  | One component + knobs                              |
|--------------------------------------------------|----------------------------------------------------|
| A fix (bug, accessibility, dark mode) is needed 6 times, and someone always misses one | Fix once, every module gets it |
| After 1 year: 6 buttons that *almost* match       | Same look by default, deliberate differences only  |
| CSS file grows with every module                 | New module = tens of lines, not hundreds           |
| "Change one only" is easy                        | "Change one only" is **also** easy (one variable)  |

The copy-paste approach only wins on the *first* request. It loses on every request after it.

### When IS it a new component?

Ask two questions:

1. **Same job?** (both are "react to this content")
2. **Same structure?** (icon + label + count, in a row)

- Both yes → **same component**, use a variable or a modifier (`--compact`, `--share`).
- Structure is different (e.g. an event's "Going / Interested" RSVP control with a dropdown and a
  counter list) → **new component** (`rsvp-control`), even if it looks similar.
- **Rule of three**: if a piece of UI exists in one module only, it can live in that module's file.
  The second time it appears, move it into `components/`.

---

## 2. File structure

Today everything lives in one 3,400-line `public/frontend/css/style.css`. With 15+ modules coming,
that file will become unmaintainable. Target layout:

```
resources/css/frontend/
├── main.css                  ← only @layer order + @imports, nothing else
├── settings/
│   └── tokens.css            ← :root and [data-bs-theme="dark"] variables (already exists at the top of style.css)
├── base/
│   ├── fonts.css             ← @font-face
│   └── base.css              ← body, links, headings, focus ring
├── layout/
│   ├── app-shell.css         ← .app-main, page grid
│   ├── header.css
│   └── sidebars.css
├── components/               ← reusable, module-agnostic: knows nothing about "blog" or "event"
│   ├── button.css            ← .btn-app, .icon-button
│   ├── card.css              ← .app-card
│   ├── avatar.css
│   ├── action-bar.css        ← like / comment / share row
│   ├── reactions.css         ← reaction picker, badges, stack
│   ├── comment-thread.css    ← comments, replies, edit form: used by post, blog, event, group…
│   ├── media-grid.css        ← 1/2/3/4+ image grid
│   ├── dropdown.css
│   ├── modal.css
│   ├── form-field.css
│   ├── tabs.css
│   ├── badge.css
│   ├── empty-state.css
│   └── skeleton.css          ← loading placeholders
├── modules/                  ← one file per feature; only layout + knob-turning
│   ├── auth.css
│   ├── feed.css
│   ├── post.css
│   ├── stories.css
│   ├── chat.css
│   ├── blog.css
│   ├── event.css
│   ├── group.css
│   ├── page.css
│   └── profile.css
└── utilities/
    └── utilities.css         ← .is-hidden, .visually-hidden, .text-truncate-2 …
```

**Adding a new module (e.g. "Courses") = one new file in `modules/` + one `@import` line.**

### `main.css`

```css
/* Order of layers = order of priority (later wins), regardless of selector specificity. */
@layer bootstrap, settings, base, layout, components, modules, utilities;

@import url("https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css") layer(bootstrap);

@import "./settings/tokens.css"      layer(settings);
@import "./base/fonts.css"           layer(base);
@import "./base/base.css"            layer(base);
@import "./layout/app-shell.css"     layer(layout);
@import "./layout/header.css"        layer(layout);
@import "./components/button.css"    layer(components);
@import "./components/action-bar.css" layer(components);
@import "./components/comment-thread.css" layer(components);
/* … */
@import "./modules/feed.css"         layer(modules);
@import "./modules/blog.css"         layer(modules);
@import "./utilities/utilities.css"  layer(utilities);
```

Putting Bootstrap in the lowest layer means **our CSS always beats Bootstrap without `!important`
or longer selectors**, and a module always beats a component.

### Build

Vite and `laravel-vite-plugin` are already in `package.json`. Use them to bundle the files above into
one minified file:

```js
// vite.config.js
input: ['resources/css/frontend/main.css', 'resources/js/app.js'],
```

```blade
{{-- layouts/frontend/main.blade.php: replaces the style.css <link> --}}
@vite('resources/css/frontend/main.css')
```

This also replaces the `?v={{ filemtime(...) }}` cache-busting: Vite hashes file names.

**Tailwind**: it is installed (`resources/css/app.css`) but the frontend layout does not load it.
Pick **one** approach. Our recommendation: we already use Bootstrap plus custom components, so
remove Tailwind from the frontend build. Two utility systems in one codebase cause class conflicts
and confuse new developers.

---

## 3. Naming

Use **BEM** for every new class: `block__element--modifier`.

```html
<div class="action-bar">
  <button class="action-btn action-btn--like is-active">
    <i class="action-btn__icon far fa-thumbs-up"></i>
    <span class="action-btn__label">Like</span>
  </button>
</div>
```

| Kind          | Pattern                    | Example                          |
|---------------|----------------------------|----------------------------------|
| Component     | `.block`                   | `.comment`                       |
| Part of it    | `.block__element`          | `.comment__bubble`               |
| Variant       | `.block--modifier`         | `.comment--reply`                |
| State (JS toggles it) | `.is-*` / `.has-*` | `.is-active`, `.is-loading`, `.has-error` |
| JS hook       | `data-*` attribute        | `data-action="like"` (never style these) |
| Module scope  | `.{module}-*`              | `.blog-card`, `.event-hero`      |

Why `__` and `--`? With today's names like `feed-post-comment-edit-input-wrap` you cannot tell where
the component ends and the element begins. `comment__edit-input` makes it obvious.

Rules:

- **Components never contain a module name.** `.comment__bubble`, not `.feed-post-comment-bubble`.
  A component named after the feed can't be reused in blogs without looking wrong.
- **JavaScript selects with `data-*`, CSS styles with classes.** A designer renaming a class must
  never break JS. (We already do this well with `data-action`. Retire `js-like-count`-style classes
  over time.)
- Elements are one level only: `.comment__reply-btn`, never `.comment__footer__reply__btn`.

---

## 4. The three levels of variables

```
Global token        →   Component variable          →   Module override
--theme-primary         --action-btn-color               .event-card { --action-btn-color: … }
(brand, dark mode)      (the knob, defaults to a token)  (one module only)
```

1. **Global tokens** (`settings/tokens.css`) are the only place a hex colour, shadow or radius value
   is written. Dark mode only redefines these. We already do this with the `--theme-*` variables.
2. **Component variables** are declared at the top of the component and default to global tokens.
   Expose a variable for anything a client is likely to ask to change: colours, radius, padding, gap,
   font size.
3. **Module overrides** only *set variables* or *add a modifier*. They don't rewrite the
   component's internals.

```css
/* ✅ good: module turns a knob */
.event-page .comment-thread { --comment-bubble-bg: var(--theme-primary-soft); }

/* ❌ bad: module reaches into the component and rewrites it */
.event-page .comment-thread .comment .comment__body > div p span { background: #e0f2fe !important; }
```

**Client asks for a global change** ("all buttons rounder") → edit the token.
**Client asks for one place** ("only on events") → module override.
**Client asks for a new kind** ("a big outlined share button on blog detail page") → modifier
`.action-btn--outline` in the component, used by the blog.

---

## 5. Writing rules (checked in review)

1. **Specificity**: one class per selector, max two (`.blog-card .action-btn`). No IDs, no tag
   selectors inside components (`.card p`), no nesting deeper than 2.
2. **No `!important`** outside `utilities/`. With `@layer` you never need it.
3. **No raw values** in components or modules: no `#hex`, no `px` shadows, no magic z-index.
   Use `var(--theme-*)`. (Example to fix: `.app-primary-button { color: #fff }` → add
   `--theme-on-primary`.) If a value is missing, add a token.
4. **Mobile first**: base styles are for phones, then `@media (min-width: 768px)` adds desktop.
   Use Bootstrap's breakpoints (576 / 768 / 992 / 1200 / 1400) so CSS and Bootstrap's grid agree.
5. **Container queries for components**: a card in the main feed and the same card in a narrow group
   sidebar should adapt to *their box*, not the screen:
   ```css
   .app-card { container-type: inline-size; }
   @container (max-width: 400px) { .action-btn__label { display: none; } }
   ```
6. **Logical properties** (`margin-inline`, `padding-block`, `inset-inline-start`) so an RTL
   language (Urdu, Arabic) later needs no rewrite.
7. **States are styled, not just colour**: every interactive component needs `:hover`,
   `:focus-visible`, `:disabled` / `[aria-disabled]`, and `.is-active`. Style
   `[aria-pressed="true"]` for toggles like Like, so screen readers and CSS stay in sync.
8. **Respect motion settings**:
   ```css
   @media (prefers-reduced-motion: reduce) { * { animation: none !important; transition: none !important; } }
   ```
   (This one lives in `utilities/` so `!important` is allowed.)
9. **One component per file.** File name = block name (`comment-thread.css` → `.comment-thread`).
10. **Delete, don't rename to "OLD".** Git keeps history. Files like `style old main.css`,
    `OLD auth.js` and `kaiadmin.min old.css` should be removed.

---

## 6. Markup must be shared too: Blade components

CSS reuse only works if the **HTML** is identical. If the blog page hand-writes its own like button
markup, it will drift. Every shared component gets a Blade component in
`resources/views/components/`:

```
resources/views/components/
├── action-bar.blade.php
├── comment-thread.blade.php
├── media-grid.blade.php
├── avatar.blade.php
└── app-card.blade.php
```

```blade
{{-- resources/views/components/action-bar.blade.php --}}
@props(['likes' => 0, 'comments' => 0, 'liked' => false, 'shareable' => true])

<div {{ $attributes->merge(['class' => 'action-bar']) }}>
    <button type="button" class="action-btn action-btn--like" data-action="like"
            aria-pressed="{{ $liked ? 'true' : 'false' }}">
        <i class="action-btn__icon far fa-thumbs-up"></i>
        <span class="action-btn__label">Like</span>
    </button>
    <button type="button" class="action-btn action-btn--comment" data-action="comment">
        <i class="action-btn__icon far fa-comment"></i>
        <span class="action-btn__label">Comment</span>
    </button>
    @if ($shareable)
        <button type="button" class="action-btn action-btn--share" data-action="share">
            <i class="action-btn__icon fas fa-share"></i>
            <span class="action-btn__label">Share</span>
        </button>
    @endif
</div>
```

Used in every module:

```blade
<x-action-bar :likes="$post->likes_count" :liked="$post->liked_by_me" />
<x-action-bar :likes="$blog->likes_count" class="blog-card__actions" />
<x-action-bar :likes="$event->likes_count" :shareable="false" />
```

The same applies to JS: `reactions.js` and `post-actions.js` should bind to `[data-action="like"]`
inside any `.action-bar`, and send the content type (`data-type="blog"`, `data-id="…"`) so one
script serves every module.

---

## 7. Module page anatomy

Every module page (blog list, event detail, group home…) follows the same skeleton, so layout CSS is
written once in `layout/`:

```
.app-main
 ├── .page-header          (title, cover image, primary actions)    ← layout or module
 ├── .page-tabs            (About / Posts / Members / Media)        ← components/tabs.css
 └── .page-body
      ├── .page-content    (cards, lists, feed)                     ← components + module
      └── .page-aside      (info widgets, suggestions)              ← components + module
```

A module file then usually holds only:

- its unique pieces (`.event-date-badge`, `.group-member-grid`),
- its layout tweaks (`.event-hero` height),
- variable overrides for shared components.

**Healthy size check**: a module file over ~300 lines usually means a component is hiding inside it.
Move that component to `components/`.

---

## 8. Migration plan for the current `style.css`

Do it gradually. The site must keep working after every step.

| Step | Work | Risk |
|------|------|------|
| 1 | Move Vite to serve `main.css`, which for now `@import`s the existing `style.css` unchanged. | none |
| 2 | Cut `style.css` into files by its existing prefixes: `auth-*` → `modules/auth.css`, `feed-post-*` → `modules/post.css`, `chat-widget-*` → `modules/chat.css`, `create-post-*`, `media-viewer-*`, `likes-*`, `navbar-*`, header → layout. Pure cut & paste, no renames. | low |
| 3 | Extract tokens (`:root` / dark) and `@font-face` into `settings/` and `base/`. | low |
| 4 | **Before building blog / event / group comments**: rename `.feed-post-comment-*` (≈40 classes) → `.comment__*` in `components/comment-thread.css`, wrap markup in `<x-comment-thread>`. Update JS selectors at the same time. | medium: test comments, replies, edit, delete, reactions |
| 5 | Same for `.feed-post-action(s)` → `.action-bar` / `.action-btn`, and `.feed-post-media-*` → `.media-grid`. | medium |
| 6 | Add stylelint (below) and turn on the rules. | none |

Do step 4 **before** the next module ships. Otherwise the next developer will copy
`.feed-post-comment-*` into `.blog-comment-*`, and you will have two comment systems to maintain.

---

## 9. Tooling

**stylelint** enforces most of this guide automatically:

```bash
npm i -D stylelint stylelint-config-standard
```

```json
// .stylelintrc.json
{
  "extends": "stylelint-config-standard",
  "rules": {
    "selector-max-id": 0,
    "selector-max-compound-selectors": 3,
    "selector-max-specificity": "0,3,0",
    "declaration-no-important": true,
    "color-no-hex": [true, { "severity": "warning" }],
    "selector-class-pattern": [
      "^[a-z][a-z0-9]*(-[a-z0-9]+)*(__[a-z0-9]+(-[a-z0-9]+)*)?(--[a-z0-9]+(-[a-z0-9]+)*)?$",
      { "message": "Use BEM: block__element--modifier" }
    ]
  },
  "overrides": [
    { "files": ["**/settings/*.css"], "rules": { "color-no-hex": null } },
    { "files": ["**/utilities/*.css"], "rules": { "declaration-no-important": null } }
  ]
}
```

**Living style guide**: a dev-only route (`/styleguide`, behind `app()->isLocal()`) that renders
every Blade component in every variant, in light and dark mode. Before merging a CSS change, open
it and check nothing else broke. This is the cheapest visual regression test.

---

## 10. Checklist for every new module

- [ ] Reused existing Blade components (`x-action-bar`, `x-comment-thread`, `x-media-grid`, `x-avatar`).
- [ ] New CSS file in `modules/`, imported in `main.css`.
- [ ] Module CSS only sets variables, adds modifiers, or styles module-only classes.
- [ ] No hex colours, no `!important`, no IDs, max 2 classes per selector.
- [ ] Checked in light **and** dark mode.
- [ ] Checked at 360px, 768px and 1280px widths.
- [ ] Keyboard: Tab reaches every button, focus ring is visible.
- [ ] Any UI that now appears in 2+ modules was moved into `components/`.
