import { formatLocalDate } from "./challenge-state.js";
const zone=Intl.DateTimeFormat().resolvedOptions().timeZone;
document.querySelectorAll("[data-local-time]").forEach(el=>{ el.textContent=formatLocalDate(el.dataset.localTime)+" ("+zone+")"; });
document.querySelector("[data-timezone]")?.append("المواعيد بتوقيت جهازك: "+zone);
const form=document.querySelector("[data-typing-create]");
if (form) {
  const language=form.querySelector("[data-course-language]");
  language.addEventListener("change",()=>form.querySelectorAll("[data-course-preview]").forEach(el=>{el.hidden=el.dataset.coursePreview!==language.value;}));
  form.querySelectorAll("[data-local-date]").forEach(input=>{
    if (input.dataset.value) {
      const date=new Date(input.dataset.value);
      if (!Number.isNaN(date.valueOf())) input.value=new Date(date.valueOf()-date.getTimezoneOffset()*60000).toISOString().slice(0,16);
    }
  });
  form.addEventListener("submit",()=>{
    form.querySelectorAll("[data-local-date]").forEach(input=>{
      form.elements[input.dataset.localDate].value=input.value ? new Date(input.value).toISOString() : "";
    });
  });
}
document.querySelector("[data-copy-link]")?.addEventListener("click",async(event)=>{
  const input=document.querySelector("[data-share-link]");
  try { await navigator.clipboard.writeText(input.value); event.currentTarget.textContent="تم نسخ الرابط"; }
  catch { input.focus(); input.select(); }
});
document.querySelector("[data-print-cards]")?.addEventListener("click",()=>window.print());
document.querySelector("[data-entry-form]")?.addEventListener("submit",event=>{
  event.preventDefault();
  const root=document.querySelector("[data-typing-entry]");
  location.href=root.dataset.playTemplate.replace("ROOMCODE",event.currentTarget.elements.room.value.trim().toUpperCase());
});
