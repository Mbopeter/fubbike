import assert from "node:assert/strict";
import test from "node:test";
import { cn, formatGbp } from "../../src/lib/format.ts";

test("cn merges truthy class names cleanly and ignores falsy values", () => {
  assert.equal(cn("px-4", false, undefined, null, "py-2", "font-bold"), "px-4 py-2 font-bold");
});

test("formatGbp formats string decimals and numbers to UK GBP currency", () => {
  assert.equal(formatGbp("729.00"), "£729.00");
  assert.equal(formatGbp(14.99), "£14.99");
  assert.equal(formatGbp("0"), "£0.00");
  assert.equal(formatGbp("invalid-input"), "£0.00");
});
