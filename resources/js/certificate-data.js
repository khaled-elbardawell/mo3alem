export const STUDENT_VARIABLE = "{{student_name}}";
export const MAX_RECIPIENTS = 2000;
export const MAX_EXPORT_RECIPIENTS = 200;

export function parseRecipients(text) {
  const names = String(text).split(/\r?\n/).map((name) => name.trim()).filter(Boolean);
  if (names.length > MAX_RECIPIENTS) throw new Error(`يمكن إضافة ${MAX_RECIPIENTS} اسم كحد أقصى.`);
  if (names.some((name) => [...name].length > 150)) throw new Error("اسم الطالب يجب ألا يتجاوز 150 حرفًا.");
  return names;
}

export function resolveStudentText(text, name) {
  return String(text).split(STUDENT_VARIABLE).join(name || "اسم الطالب/ـة");
}

export function certificateFilename(name, index, extension) {
  const safe = String(name).normalize("NFC").replace(/[<>:"/\\|?*\u0000-\u001f\u007f\u202a-\u202e\u2066-\u2069]/g, " ").replace(/\s+/g, " ").trim().replace(/[. ]+$/g, "").slice(0, 90) || "شهادة";
  return `${String(index + 1).padStart(3, "0")}-${safe}.${extension}`;
}

export function wrapCertificateText(context, text, width) {
  return text.split("\n").flatMap((paragraph) => {
    const words = paragraph.split(/\s+/).filter(Boolean);
    const lines = [];
    let line = "";
    for (const word of words) {
      if (context.measureText(word).width > width) {
        if (line) lines.push(line);
        line = "";
        for (const character of word) {
          if (line && context.measureText(line + character).width > width) {
            lines.push(line);
            line = "";
          }
          line += character;
        }
      } else if (line && context.measureText(`${line} ${word}`).width > width) {
        lines.push(line);
        line = word;
      } else {
        line = line ? `${line} ${word}` : word;
      }
    }
    lines.push(line);
    return lines;
  });
}

export function certificateTextLayout(context, element, name) {
  const text = resolveStudentText(element.text, name);
  let size = Number(element.font_size);
  let lines;
  do {
    context.font = `${element.font_weight} ${size}px "${element.font_family}"`;
    lines = wrapCertificateText(context, text, Math.max(1, element.width - 16));
    if (!element.text.includes(STUDENT_VARIABLE) || lines.length * size * 1.25 <= element.height - 8 || size <= 8) break;
    size -= 1;
  } while (true);
  return { text, size, lines, fits: lines.length * size * 1.25 <= element.height - 8 };
}
