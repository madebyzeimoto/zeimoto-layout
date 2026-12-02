// ==========================================================
// Tests :: Layout Panel
// ==========================================================
//
// Checks the public Panel registration, separator row and anchor contracts.
//
// ==========================================================

import assert from "node:assert/strict"
import { readFileSync } from "node:fs"
import test from "node:test"
import { runInNewContext } from "node:vm"

const source = readFileSync(new URL("../index.js", import.meta.url), "utf8")

test("registers the custom layout field", () => {
  assert.match(source, /panel\.plugin\("zeimoto\/layout"/)
  assert.match(source, /"zeimoto-layout": Field/)
})

test("creates blockless separator rows", () => {
  assert.match(source, /rowtype: "separator", separatorsize: "base"/)
  assert.match(source, /columns: \[\]/)
})

test("duplicating a content row clears only the copy's anchor", () => {
  let layouts
  runInNewContext(source, {
    panel: { plugin: (_, extension) => (layouts = extension.components["k-zeimoto-layout"]) },
  })
  const row = { id: "row", attrs: { anchor: "overview", width: "wide" }, columns: [] }

  let duplicatedIndex
  let duplicatedRow
  const context = {
    duplicate(index, copy) {
      duplicatedIndex = index
      duplicatedRow = copy
    },
  }
  layouts.methods.duplicateContent.call(context, 0, row)

  assert.equal(duplicatedIndex, 0)
  assert.equal(duplicatedRow.attrs.anchor, "")
  assert.equal(duplicatedRow.attrs.width, "wide")
  assert.equal(duplicatedRow.columns, row.columns)
  assert.equal(row.attrs.anchor, "overview")
})

test("lists anchors shared by more than one content row", () => {
  let layouts
  runInNewContext(source, {
    panel: { plugin: (_, extension) => (layouts = extension.components["k-zeimoto-layout"]) },
  })
  const context = {
    isSeparator: layouts.methods.isSeparator,
    rows: [
      { attrs: { anchor: "overview" } },
      { attrs: { anchor: " overview " } },
      { attrs: { anchor: "details" } },
      { attrs: { anchor: "" } },
      { attrs: {} },
      { attrs: { rowtype: "separator", anchor: "details" } },
      { attrs: { rowType: "separator", anchor: "details" } },
    ],
  }

  assert.deepEqual([...layouts.computed.duplicateAnchors.call(context)], ["overview"])
})

test("content settings hide row fields and keep field objects intact", () => {
  let layouts
  runInNewContext(source, {
    panel: { plugin: (_, extension) => (layouts = extension.components["k-zeimoto-layout"]) },
  })
  const help = { html: "<p>Help</p>" }
  const anchor = { type: "text", help }
  const settings = layouts.computed.contentSettings.call({
    settings: { tabs: { main: { fields: { rowtype: {}, separatorsize: {}, anchor } } } },
  })

  assert.deepEqual(Object.keys(settings.tabs.main.fields), ["anchor"])
  assert.equal(settings.tabs.main.fields.anchor, anchor)
  assert.equal(settings.tabs.main.fields.anchor.help, help)
})

test("separator settings offer the sizes supplied by the field", () => {
  let layouts
  runInNewContext(source, {
    panel: { plugin: (_, extension) => (layouts = extension.components["k-zeimoto-layout"]) },
  })
  const settings = layouts.computed.separatorSettings.call({
    $t: (key) => key,
    separatorSizes: ["small", "large"],
  })

  assert.deepEqual(
    settings.tabs.separator.fields.separatorsize.options.map((option) => option.value),
    ["small", "large"]
  )
})

test("separator rows are written with lowercase attrs, including legacy rows", () => {
  let layouts
  runInNewContext(source, {
    panel: { plugin: (_, extension) => (layouts = extension.components["k-zeimoto-layout"]) },
  })
  const context = {
    $helper: { uuid: () => "new" },
    isSeparator: layouts.methods.isSeparator,
    nextIndex: 0,
    rows: [{ id: "legacy", attrs: { rowType: "separator", separatorSize: "large" }, columns: [] }],
    save() {},
  }

  layouts.methods.addSeparator.call(context)
  assert.deepEqual({ ...context.rows[0].attrs }, { rowtype: "separator", separatorsize: "base" })

  layouts.methods.updateAttrs.call(context, 1, {})
  assert.deepEqual({ ...context.rows[1].attrs }, { rowtype: "separator", separatorsize: "large" })

  layouts.methods.updateAttrs.call(context, 1, { separatorsize: "small", separatorSize: "large" })
  assert.deepEqual({ ...context.rows[1].attrs }, { rowtype: "separator", separatorsize: "small" })
})

test("lists reserved anchors used by content rows", () => {
  let layouts
  runInNewContext(source, {
    panel: { plugin: (_, extension) => (layouts = extension.components["k-zeimoto-layout"]) },
  })
  const context = {
    isSeparator: layouts.methods.isSeparator,
    reservedAnchors: ["swup", "mds-faqs-title", "mds-consent-config"],
    rows: [
      { attrs: { anchor: " swup " } },
      { attrs: { anchor: "overview" } },
      { attrs: { rowtype: "separator", anchor: "mds-faqs-title" } },
    ],
  }

  assert.deepEqual([...layouts.computed.reservedAnchorsInUse.call(context)], ["swup"])
})
