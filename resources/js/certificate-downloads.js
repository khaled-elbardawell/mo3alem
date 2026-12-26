const encoder = new TextEncoder();
const bytes = (value) => encoder.encode(value);

const crcTable = Uint32Array.from({ length: 256 }, (_, index) => {
  let value = index;
  for (let bit = 0; bit < 8; bit++) value = value & 1 ? 0xedb88320 ^ (value >>> 1) : value >>> 1;
  return value >>> 0;
});

export function crc32(data) {
  let crc = 0xffffffff;
  for (const value of data) crc = crcTable[(crc ^ value) & 0xff] ^ (crc >>> 8);
  return (crc ^ 0xffffffff) >>> 0;
}

// PNG and JPEG are already compressed. ZIP STORE avoids recompressing every image.
export class CertificateZip {
  constructor(maximumBytes = 250 * 1024 * 1024) {
    this.parts = [];
    this.directory = [];
    this.offset = 0;
    this.maximumBytes = maximumBytes;
  }

  async add(filename, blob) {
    if (this.offset + blob.size > this.maximumBytes) throw new Error("حجم الدفعة كبير لهذا الجهاز. حدد عددًا أقل من الطلاب وأعد التصدير.");
    const name = bytes(filename);
    const checksum = crc32(new Uint8Array(await blob.arrayBuffer()));
    const header = new Uint8Array(30 + name.length);
    const local = new DataView(header.buffer);
    local.setUint32(0, 0x04034b50, true);
    local.setUint16(4, 20, true);
    local.setUint16(6, 0x0800, true);
    local.setUint16(12, 33, true);
    local.setUint32(14, checksum, true);
    local.setUint32(18, blob.size, true);
    local.setUint32(22, blob.size, true);
    local.setUint16(26, name.length, true);
    header.set(name, 30);
    const central = new Uint8Array(46 + name.length);
    const entry = new DataView(central.buffer);
    entry.setUint32(0, 0x02014b50, true);
    entry.setUint16(4, 20, true);
    central.set(header.subarray(4, 30), 6);
    entry.setUint32(42, this.offset, true);
    central.set(name, 46);
    this.parts.push(header, blob);
    this.directory.push(central);
    this.offset += header.length + blob.size;
  }

  finish() {
    const end = new Uint8Array(22);
    const view = new DataView(end.buffer);
    view.setUint32(0, 0x06054b50, true);
    view.setUint16(8, this.directory.length, true);
    view.setUint16(10, this.directory.length, true);
    view.setUint32(12, this.directory.reduce((sum, entry) => sum + entry.length, 0), true);
    view.setUint32(16, this.offset, true);
    return new Blob([...this.parts, ...this.directory, end], { type: "application/zip" });
  }
}

// One raster page keeps Arabic shaping and custom fonts identical to the preview.
export function certificatePdf(jpeg, width, height) {
  const landscape = width >= height;
  const pageWidth = landscape ? 841.89 : 595.28;
  const pageHeight = landscape ? 595.28 : 841.89;
  const scale = Math.min(pageWidth / width, pageHeight / height);
  const drawWidth = width * scale;
  const drawHeight = height * scale;
  const content = bytes(`q\n${drawWidth.toFixed(4)} 0 0 ${drawHeight.toFixed(4)} ${((pageWidth - drawWidth) / 2).toFixed(4)} ${((pageHeight - drawHeight) / 2).toFixed(4)} cm\n/Certificate Do\nQ\n`);
  const objects = [
    [bytes("<< /Type /Catalog /Pages 2 0 R >>")],
    [bytes("<< /Type /Pages /Kids [3 0 R] /Count 1 >>")],
    [bytes(`<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${pageWidth} ${pageHeight}] /Resources << /XObject << /Certificate 4 0 R >> >> /Contents 5 0 R >>`)],
    [bytes(`<< /Type /XObject /Subtype /Image /Width ${width} /Height ${height} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ${jpeg.size} >>\nstream\n`), jpeg, bytes("\nendstream")],
    [bytes(`<< /Length ${content.length} >>\nstream\n`), content, bytes("endstream")]
  ];
  const parts = [bytes("%PDF-1.4\n%certificate\n")];
  let position = parts[0].length;
  const offsets = [0];
  objects.forEach((object, index) => {
    offsets.push(position);
    const chunks = [bytes(`${index + 1} 0 obj\n`), ...object, bytes("\nendobj\n")];
    parts.push(...chunks);
    position += chunks.reduce((sum, chunk) => sum + (chunk.size ?? chunk.length), 0);
  });
  const xref = offsets.map((offset, index) => `${String(offset).padStart(10, "0")} ${index ? "00000 n" : "65535 f"} \n`).join("");
  parts.push(bytes(`xref\n0 6\n${xref}trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n${position}\n%%EOF\n`));
  return new Blob(parts, { type: "application/pdf" });
}

export function encodeCertificateCanvas(canvas, type = "image/png") {
  return new Promise((resolve, reject) => canvas.toBlob((blob) => blob ? resolve(blob) : reject(new Error("تعذر تجهيز ملف الشهادة. حاول مجددًا.")), type, 0.97));
}
