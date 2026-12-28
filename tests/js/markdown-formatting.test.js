import assert from "node:assert/strict";
import { test } from "node:test";
import { formatMarkdownSelection } from "../../resources/js/common/markdown-formatting.js";

function apply(value, start, end, action) {
  const edit = formatMarkdownSelection(value, start, end, action);
  return { ...edit, value: value.slice(0, edit.replaceStart) + edit.text + value.slice(edit.replaceEnd) };
}

test("formatting selected Arabic text preserves the surrounding paragraph", () => {
  const result = apply("بيانات الحساب مهمة", 7, 13, "bold");
  assert.equal(result.value, "بيانات **الحساب** مهمة");
  assert.equal(result.value.slice(result.selectionStart, result.selectionEnd), "الحساب");
});

test("heading formatting replaces an existing heading marker", () => {
  assert.equal(apply("### عنوان\nفقرة", 5, 8, "heading").value, "## عنوان\nفقرة");
});

test("numbered lists format each selected line and preserve unselected lines", () => {
  assert.equal(apply("مقدمة\nالاسم\nالبريد\nخاتمة", 6, 19, "numbered").value,
    "مقدمة\n1. الاسم\n2. البريد\nخاتمة");
});

test("selection ending at the next line does not format that next line", () => {
  assert.equal(apply("one\ntwo\nthree", 0, 4, "bullet").value, "- one\ntwo\nthree");
});

test("a heading on the first empty line preserves the following paragraph", () => {
  assert.equal(apply("\nفقرة", 0, 0, "heading").value, "## عنوان القسم\nفقرة");
});

test("link formatting selects the destination for editing", () => {
  const result = apply("تواصل معنا", 0, 10, "link");
  assert.equal(result.value, "[تواصل معنا](https://example.com)");
  assert.equal(result.value.slice(result.selectionStart, result.selectionEnd), "https://example.com");
});

test("inline formatting at the caret inserts editable placeholder text", () => {
  const result = apply("", 0, 0, "italic");
  assert.equal(result.value, "*نص مائل*");
  assert.equal(result.value.slice(result.selectionStart, result.selectionEnd), "نص مائل");
});

test("unsupported formatting commands do not produce an edit", () => {
  assert.equal(formatMarkdownSelection("نص", 0, 2, "unsupported"), null);
});
