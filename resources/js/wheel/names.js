export function cleanName(value) {
  return typeof value === "string" ? value.trim().replace(/\s+/gu, " ").slice(0, 120) : "";
}

export function nameKey(value) {
  return cleanName(value).toLocaleLowerCase();
}

export function uniqueNames(inputNames, limit = Infinity) {
  if (!Array.isArray(inputNames) || limit <= 0) return [];

  const seen = new Set();
  const names = [];
  for (const value of inputNames) {
    const name = cleanName(value);
    const key = nameKey(name);
    if (!name || seen.has(key)) continue;
    seen.add(key);
    names.push(name);
    if (names.length >= limit) break;
  }
  return names;
}

export function createNamesParsingState(limit, existingNames = []) {
  return {
    names: [], currentName: "", limit,
    seen: new Set(existingNames.map(nameKey)), total: 0, duplicates: 0, excess: 0
  };
}

function acceptParsedName(state) {
  const name = cleanName(state.currentName);
  state.currentName = "";
  if (!name) return;

  state.total++;
  const key = nameKey(name);
  if (state.seen.has(key)) {
    state.duplicates++;
    return;
  }
  state.seen.add(key);
  if (state.names.length >= state.limit) {
    state.excess++;
    return;
  }
  state.names.push(name);
}

export function parseNamesChunk(text, state) {
  for (let index = 0; index < text.length; index++) {
    const character = text[index];
    if (character === "," || character === "\t" || character === "\r" || character === "\n") {
      acceptParsedName(state);
      continue;
    }
    if (state.currentName.length < 240) state.currentName += character;
  }
}

export function finishNamesParsing(state) {
  acceptParsedName(state);
}

export function parseNamesText(text, limit = Infinity, existingNames = []) {
  const state = createNamesParsingState(limit, existingNames);
  parseNamesChunk(String(text || ""), state);
  finishNamesParsing(state);
  return state;
}
