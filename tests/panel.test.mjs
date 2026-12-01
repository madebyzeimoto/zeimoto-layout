// ==========================================================
// Tests :: Layout Panel
// ==========================================================
//
// Checks the public Panel registration and separator row contract.
//
// ==========================================================

import assert from "node:assert/strict"
import { readFileSync } from "node:fs"
import test from "node:test"

const source = readFileSync(new URL("../index.js", import.meta.url), "utf8")

test("registers the custom layout field", () => {
  assert.match(source, /panel\.plugin\("zeimoto\/layout"/)
  assert.match(source, /"zeimoto-layout": Field/)
})

test("creates blockless separator rows", () => {
  assert.match(source, /rowType: "separator"/)
  assert.match(source, /columns: \[\]/)
})
