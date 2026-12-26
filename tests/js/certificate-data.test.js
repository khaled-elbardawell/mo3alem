import assert from "node:assert/strict";
import { test } from "node:test";
import { STUDENT_VARIABLE, parseRecipients, resolveStudentText, certificateFilename, certificateTextLayout } from "../../resources/js/certificate-data.js";
import { CertificateZip, certificatePdf, crc32 } from "../../resources/js/certificate-downloads.js";

test("certificate names preserve duplicate students and reject invalid batches", () => {
  assert.deepEqual(parseRecipients(" سارة \r\n\nمحمد\nسارة "), ["سارة", "محمد", "سارة"]);
  assert.throws(() => parseRecipients("أ".repeat(151)), /150/);
  assert.throws(() => parseRecipients(Array(2001).fill("سارة").join("\n")), /2000/);
  assert.equal(parseRecipients(Array(2000).fill("سارة").join("\n")).length, 2000);
});

test("student substitution preserves the reusable template and literal special characters", () => {
  const template = `تهنئة ${STUDENT_VARIABLE}\n${STUDENT_VARIABLE}`;
  assert.equal(resolveStudentText(template, "سارة $& <ب>"), "تهنئة سارة $& <ب>\nسارة $& <ب>");
  assert.equal(template, `تهنئة ${STUDENT_VARIABLE}\n${STUDENT_VARIABLE}`);
  assert.equal(resolveStudentText("نص ثابت", "سارة"), "نص ثابت");
});

test("download names remain unique safe Arabic filenames", () => {
  assert.equal(certificateFilename("سارة", 0, "pdf"), "001-سارة.pdf");
  assert.equal(certificateFilename("سارة", 1, "pdf"), "002-سارة.pdf");
  assert.equal(certificateFilename("../../سارة: علي\u202e", 5, "png").includes("/"), false);
  assert.equal(certificateFilename("", 0, "png"), "001-شهادة.png");
});

test("long dynamic names fit by shrinking without changing configured typography", () => {
  const context = { font: "", measureText(text) { return { width: [...text].length * parseFloat(this.font.split(" ")[1]) * .55 }; } };
  const element = { text: STUDENT_VARIABLE, width: 180, height: 50, font_size: 54, font_weight: 700, font_family: "RB" };
  const layout = certificateTextLayout(context, element, "سارة أحمد عبد الرحمن الطويل");
  assert.equal(layout.fits, true);
  assert.ok(layout.size < 54);
  assert.equal(element.font_size, 54);
  assert.equal(layout.lines.join(" "), "سارة أحمد عبد الرحمن الطويل");
  const impossible = certificateTextLayout(context, { ...element, width: 25, height: 20 }, "اسمطويلجدا".repeat(30));
  assert.equal(impossible.fits, false);
});

test("ZIP stores distinct UTF8 filenames, correct CRC and a central directory", async () => {
  assert.equal(crc32(new TextEncoder().encode("123456789")), 0xcbf43926);
  const archive = new CertificateZip();
  await archive.add("001-سارة.pdf", new Blob(["first certificate"]));
  await archive.add("002-سارة.pdf", new Blob(["second certificate"]));
  const result = archive.finish();
  assert.equal(result.type, "application/zip");
  const buffer = Buffer.from(await result.arrayBuffer());
  assert.equal(buffer.readUInt32LE(0), 0x04034b50);
  assert.equal(buffer.readUInt16LE(6), 0x0800);
  const end = buffer.length - 22;
  assert.equal(buffer.readUInt32LE(end), 0x06054b50);
  assert.equal(buffer.readUInt16LE(end + 10), 2);
  let position = buffer.readUInt32LE(end + 16);
  for (const [index, value] of ["first certificate", "second certificate"].entries()) {
    assert.equal(buffer.readUInt32LE(position), 0x02014b50);
    const localOffset = buffer.readUInt32LE(position + 42);
    const nameLength = buffer.readUInt16LE(position + 28);
    const name = buffer.subarray(position + 46, position + 46 + nameLength).toString();
    assert.equal(name, `00${index + 1}-سارة.pdf`);
    const data = buffer.subarray(localOffset + 30 + nameLength, localOffset + 30 + nameLength + buffer.readUInt32LE(position + 24));
    assert.equal(data.toString(), value);
    assert.equal(crc32(data), buffer.readUInt32LE(position + 16));
    position += 46 + nameLength;
  }
  assert.equal(position, end);
});

test("ZIP rejects oversized exports before accumulating another file", async () => {
  const archive = new CertificateZip(4);
  await assert.rejects(archive.add("test.png", new Blob(["12345"])), /حجم الدفعة/);
  assert.equal(archive.parts.length, 0);
});

test("PDF uses A4 orientation and valid byte offsets around the JPEG stream", async () => {
  const jpeg = new Blob([new Uint8Array([0xff, 0xd8, 0x00, 0x80, 0xff, 0xd9])]);
  for (const [width, height, box] of [[3508, 2480, "841.89 595.28"], [2480, 3508, "595.28 841.89"]]) {
    const pdf = certificatePdf(jpeg, width, height);
    assert.equal(pdf.type, "application/pdf");
    const buffer = Buffer.from(await pdf.arrayBuffer());
    const source = buffer.toString("latin1");
    assert.ok(source.startsWith("%PDF-1.4"));
    assert.ok(source.includes(`/MediaBox [0 0 ${box}]`));
    assert.ok(source.includes(`/Width ${width} /Height ${height}`));
    const xrefOffset = Number(source.match(/startxref\n(\d+)/)[1]);
    assert.equal(source.slice(xrefOffset, xrefOffset + 4), "xref");
    const entries = source.slice(xrefOffset).split("\n").slice(3, 8);
    entries.forEach((entry, index) => assert.equal(source.slice(Number(entry.slice(0, 10)), Number(entry.slice(0, 10)) + 7), `${index + 1} 0 obj`));
    assert.ok(buffer.includes(Buffer.from(await jpeg.arrayBuffer())));
  }
});
