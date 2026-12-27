export function advanceCharacters(text, position, keystrokes, characters) {
  const target = Array.from(text);
  let mistake = "";
  for (const character of Array.from(characters)) {
    if (position >= target.length) break;
    keystrokes += 1;
    if (target[position] === character) {
      position += 1;
      mistake = "";
    } else {
      mistake = character;
    }
  }
  return { position, keystrokes, mistake };
}
export function canStartCourse(state, serverNow) {
  return state.status === "published" && Boolean(state.participant) && !state.participant.finished
    && (!state.opens_at || serverNow >= Date.parse(state.opens_at))
    && (!state.closes_at || serverNow < Date.parse(state.closes_at));
}
export function secondsLabel(seconds) {
  const value = Math.max(0, Math.floor(seconds));
  return `${String(Math.floor(value / 60)).padStart(2,"0")}:${String(value % 60).padStart(2,"0")}`;
}
export function formatLocalDate(value) {
  return new Intl.DateTimeFormat("ar", { dateStyle:"medium", timeStyle:"short" }).format(new Date(value));
}
export async function typingRequest(url, body) {
  const controller=new AbortController();
  const timeout=setTimeout(()=>controller.abort(),15000);
  try {
    const response=await fetch(url,{method:"POST",credentials:"same-origin",cache:"no-store",signal:controller.signal,
      headers:{Accept:"application/json","Content-Type":"application/json","X-CSRF-TOKEN":document.querySelector('meta[name="csrf-token"]')?.content || ""},
      body:JSON.stringify(body)});
    const payload=await response.json().catch(()=>({}));
    if (!response.ok) throw new Error(Object.values(payload.errors || {}).flat()[0] || payload.message || "تعذّر الحفظ. أعد المحاولة.");
    return payload.data;
  } finally { clearTimeout(timeout); }
}
