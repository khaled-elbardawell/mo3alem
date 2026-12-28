export function formatMarkdownSelection(value, start, end, action) {
  let replaceStart = start;
  let replaceEnd = end;
  let text;
  let selectionStart;
  let selectionEnd;

  if (["heading", "bullet", "numbered"].includes(action)) {
    replaceStart = start === 0 ? 0 : value.lastIndexOf("\n", start - 1) + 1;
    const selectedEnd = end > start && value[end - 1] === "\n" ? end - 1 : end;
    const nextBreak = value.indexOf("\n", selectedEnd);
    replaceEnd = nextBreak === -1 ? value.length : nextBreak;
    const lines = value.slice(replaceStart, replaceEnd).split("\n");
    text = lines.map((line, index) => {
      if (action === "heading") return `## ${line.replace(/^#{1,6}\s+/, "") || "عنوان القسم"}`;
      const item = line.replace(/^\s*(?:[-*+]|\d+[.)])\s+/, "") || "عنصر القائمة";
      return action === "numbered" ? `${index + 1}. ${item}` : `- ${item}`;
    }).join("\n");
    selectionStart = replaceStart;
    selectionEnd = replaceStart + text.length;
  } else if (action === "link") {
    const label = value.slice(start, end) || "نص الرابط";
    const url = "https://example.com";
    text = `[${label}](${url})`;
    selectionStart = start + label.length + 3;
    selectionEnd = selectionStart + url.length;
  } else if (["bold", "italic"].includes(action)) {
    const marker = action === "bold" ? "**" : "*";
    const selected = value.slice(start, end) || (action === "bold" ? "نص عريض" : "نص مائل");
    text = `${marker}${selected}${marker}`;
    selectionStart = start + marker.length;
    selectionEnd = selectionStart + selected.length;
  } else {
    return null;
  }

  return { replaceStart, replaceEnd, text, selectionStart, selectionEnd };
}
