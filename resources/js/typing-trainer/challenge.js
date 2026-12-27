import { advanceCharacters, canStartCourse, secondsLabel, formatLocalDate, typingRequest } from "./challenge-state.js";
const root=document.querySelector("[data-typing-play]");
if (root) {
  const el=name=>root.querySelector("[data-"+name+"]");
  let state=JSON.parse(el("play-initial").textContent), offset=Date.parse(state.server_now)-Date.now();
  let raw="", position=0, keystrokes=0, mistake="", displayedValue="", busy=false, muted=false, audioContext;
  try { muted=localStorage.getItem("mo3alem.typing-trainer.sound.v1")==="muted"; } catch {}
  const key=()=>`mo3alem.typing-course.${root.dataset.room}.${state.attempt?.id}`;
  const now=()=>Date.now()+offset;
  const error=message=>{el("play-error").textContent=message;el("play-error").hidden=!message;};
  const courseSteps=Array.from(root.querySelectorAll("[data-course-step]"));
  el("play-index").open=window.matchMedia("(min-width: 1024px)").matches;
  root.querySelectorAll("[data-play-show-index]").forEach(button=>button.addEventListener("click",()=>{
    el("play-index").open=true;
    el("play-index").scrollIntoView({block:"start",behavior:"smooth"});
    el("play-index-heading").focus({preventScroll:true});
  }));
  root.querySelectorAll("[data-play-help]").forEach(button=>button.addEventListener("click",()=>{
    el("help-context").textContent=state.attempt?.passage.title || "دليل البداية";
    el("help-timer").hidden=!state.attempt;
    el("play-help-dialog").showModal();
  }));
  el("play-help-close").addEventListener("click",()=>el("play-help-dialog").close());
  el("play-help-dialog").addEventListener("close",()=>{
    if (state.attempt && !el("play-capture").disabled) el("play-capture").focus({preventScroll:true});
  });
  function renderCourseIndex() {
    const participant=state.participant;
    const completed=new Set(participant?.completed_indices || []);
    const nextIndex=courseSteps.findIndex(step=>!completed.has(Number(step.dataset.courseStep)));
    el("index-count").textContent=`${participant?.completed || 0} / ${state.total}`;
    el("index-progress").value=participant?.completed || 0;
    el("index-description").textContent=participant?.finished?"كل خطوة هنا إنجاز. أكملت المسار كاملًا!":state.status==="closed"?"انتهى التحدّي؛ هذا تقدّمك المحفوظ.":"الفقرات بالترتيب؛ أكمل الحالية لتنتقل إلى التالية.";
    courseSteps.forEach(step=>{
      const index=Number(step.dataset.courseStep);
      const status=completed.has(index)?"completed":state.attempt?.passage_index===index?"current":participant && index===nextIndex && canStartCourse(state,now())?"next":"upcoming";
      step.dataset.status=status;
      if (status==="current") step.setAttribute("aria-current","step");
      else step.removeAttribute("aria-current");
      step.querySelector("[data-step-number]").textContent=status==="completed"?"✓":index+1;
      step.querySelector("[data-step-status]").textContent={completed:"مكتملة",current:"أنت هنا",next:"الخطوة التالية",upcoming:state.status==="closed"?"غير مكتملة":"لم تبدأ بعد"}[status];
    });
  }
  function sound(wrong) {
    if (muted) return;
    try {
      audioContext ??= new (window.AudioContext || window.webkitAudioContext)();
      const oscillator=audioContext.createOscillator(), gain=audioContext.createGain();
      oscillator.frequency.value=wrong?180:640;gain.gain.value=.025;
      oscillator.connect(gain);gain.connect(audioContext.destination);
      oscillator.start();gain.gain.exponentialRampToValueAtTime(.001,audioContext.currentTime+.04);oscillator.stop(audioContext.currentTime+.05);
    } catch {}
  }
  function setSound() {
    const button=el("play-sound");button.setAttribute("aria-pressed",String(muted));
    button.setAttribute("aria-label",muted?"تشغيل الصوت":"كتم الصوت");
    button.querySelector("i").className=muted?"fa-solid fa-volume-xmark":"fa-solid fa-volume-high";
  }
  el("play-sound").addEventListener("click",()=>{
    muted=!muted;setSound();try {localStorage.setItem("mo3alem.typing-trainer.sound.v1",muted?"muted":"enabled");}catch{}
  });
  function stats() {
    const attempt=state.attempt;
    if (!attempt) return;
    el("play-time").textContent=secondsLabel((now()-Date.parse(attempt.starts_at))/1000);
    el("play-accuracy").textContent=(keystrokes?Math.round(100*position/keystrokes):100)+"%";
    el("play-progress").textContent=Math.round(100*position/Array.from(attempt.passage.text).length)+"%";
    el("play-errors").textContent=keystrokes-position;
    if (state.closes_at && now()>=Date.parse(state.closes_at)) {
      el("play-capture").disabled=true;
      error("انتهى وقت التحدّي. النتائج التي حفظتها سابقًا باقية.");
    }
  }
  function showWriting() {
    if (!state.attempt) return;
    const capture=el("play-capture");
    displayedValue=Array.from(state.attempt.passage.text).slice(0,position).join("")+mistake;
    capture.value=displayedValue;
    capture.setAttribute("aria-invalid",String(Boolean(mistake)));
    capture.setSelectionRange(displayedValue.length,displayedValue.length);
    capture.style.height="48px";
    capture.style.height=Math.min(160,Math.max(48,capture.scrollHeight+2))+"px";
    capture.scrollTop=capture.scrollHeight;
  }
  function paint() {
    if (!state.attempt) return;
    const fragment=document.createDocumentFragment();
    Array.from(state.attempt.passage.text).forEach((character,index)=>{
      const span=document.createElement("span");span.textContent=character;span.className=index<position?"done":index===position?"current":"";
      fragment.append(span);
    });
    const text=el("play-text");text.replaceChildren(fragment);
    const current=text.querySelector(".current");
    if (current) text.scrollTop=Math.max(0,current.offsetTop-text.offsetTop-text.clientHeight/2);
    showWriting();stats();
  }
  function render() {
    const participant=state.participant, attempt=state.attempt;
    el("play-name").textContent=participant?.name || "تحدّي الطباعة";
    el("play-join").hidden=Boolean(participant);
    el("play-practice").hidden=!attempt;
    el("play-summary").hidden=!participant || Boolean(attempt);
    renderCourseIndex();
    el("play-dates").textContent=(state.opens_at?"يبدأ "+formatLocalDate(state.opens_at):"متاح فورًا")+" · "+(state.closes_at?"ينتهي "+formatLocalDate(state.closes_at):"مفتوح دون موعد انتهاء")+" ("+Intl.DateTimeFormat().resolvedOptions().timeZone+")";
    if (!participant) return;
    if (attempt) {
      raw="";try { raw=localStorage.getItem(key()) || ""; }catch{}
      ({position,keystrokes,mistake}=advanceCharacters(attempt.passage.text,0,0,raw));
      el("passage-title").textContent=(attempt.passage_index+1)+". "+attempt.passage.title;
      el("play-course-progress").textContent=participant.completed+" / "+state.total;
      el("play-capture").disabled=busy || !canStartCourse(state,now()) || position===Array.from(attempt.passage.text).length;
      el("play-save").hidden=position!==Array.from(attempt.passage.text).length;
      paint();
      if (!el("play-capture").disabled) el("play-capture").focus({preventScroll:true});
    } else {
      el("summary-title").textContent=participant.finished?"أحسنت، أكملت المسار!":state.status==="closed"?"انتهى التحدّي":participant.completed?"تم حفظ نتيجتك":"أهلًا "+participant.name;
      el("summary-text").textContent=`${participant.name}، أكملت ${participant.completed} من ${state.total} فقرة.`;
      el("play-summary").classList.toggle("is-finished",participant.finished);
      el("summary-badge").textContent=participant.finished?"اكتمل المسار · 100%":state.status==="closed"?"نتائجك المحفوظة":"خطوة جديدة في مسارك";
      el("summary-encouragement").textContent=participant.finished?"كل حرف كتبته خطوة للأمام. افتخر بتقدّمك!":state.status==="closed"?"يمكنك مواصلة تطوير مهارتك في التدريب الفردي.":participant.completed?"أحسنت! خذ نفسًا واستعد للفقرة التالية.":"ابدأ بهدوء، واجعل الدقة هدفك الأول.";
      el("summary-stats").hidden=!participant.completed;
      el("summary-accuracy").textContent=participant.accuracy===null?"—":`${participant.accuracy}%`;
      el("summary-speed").textContent=participant.wpm;
      el("summary-time").textContent=secondsLabel(participant.elapsed_ms/1000);
      el("summary-fourth-label").textContent=participant.rank?"ترتيبك الحالي":"الفقرات المكتملة";
      el("summary-fourth").textContent=participant.rank?`#${participant.rank}`:`${participant.completed} / ${state.total}`;
      el("summary-note").textContent=participant.completed?"ملخّص جميع الفقرات المكتملة. وقت الاستراحة بين الفقرات غير محسوب."+(participant.rank?" قد يتغيّر ترتيبك مع إكمال زملائك.":""):"يمكنك مراجعة المساعدة والفهرس قبل بدء الفقرة.";
      el("play-next").hidden=participant.finished || state.status==="closed";
      el("play-next").disabled=!canStartCourse(state,now());
      el("play-next").textContent=participant.completed?"متابعة المسار":"ابدأ الفقرة الأولى";
    }
  }
  async function request(url,data,finishedKey=null) {
    if (busy) return;
    busy=true;error("");
    root.querySelectorAll("button[type=submit], [data-play-next], [data-play-save]").forEach(b=>b.disabled=true);
    el("play-capture").disabled=true;
    try {
      const next=await typingRequest(url,data);
      if (finishedKey) {try {localStorage.removeItem(finishedKey);}catch{}}
      state=next;offset=Date.parse(next.server_now)-Date.now();
      busy=false;render();
      if (!state.attempt) el("summary-title").focus();
    } catch (err) {
      busy=false;error(navigator.onLine?err.message:"لا يوجد اتصال. احتفظنا بكتابتك على هذا الجهاز؛ اتصل ثم اضغط حفظ النتيجة مجددًا.");
      if (state.attempt && position===Array.from(state.attempt.passage.text).length) el("play-save").hidden=false;
    } finally {
      root.querySelectorAll("button[type=submit], [data-play-save]").forEach(b=>b.disabled=false);
      el("play-next").disabled=!canStartCourse(state,now());
      if (state.attempt) el("play-capture").disabled=!canStartCourse(state,now()) || position===Array.from(state.attempt.passage.text).length;
    }
  }
  function save() { if (state.attempt) return request(state.attempt.complete_url,{characters:raw},key()); }
  function type(characters) {
    if (busy || !state.attempt || el("play-capture").disabled) return;
    const text=state.attempt.passage.text, before=position;
    if (raw.length+characters.length>100000) {error("وصلت إلى حد الكتابة لهذه الفقرة.");return;}
    raw+=characters;
    ({position,keystrokes,mistake}=advanceCharacters(text,position,keystrokes,characters));
    try {localStorage.setItem(key(),raw);}catch{}
    sound(position===before);paint();
    if (position===Array.from(text).length) {el("play-capture").disabled=true;save();}
  }
  el("play-join-form").addEventListener("submit",event=>{
    event.preventDefault();request(root.dataset.joinUrl,Object.fromEntries(new FormData(event.currentTarget)));
  });
  el("play-next").addEventListener("click",()=>request(root.dataset.startUrl,{}));
  el("play-save").addEventListener("click",save);
  el("play-text").addEventListener("click",()=>el("play-capture").focus({preventScroll:true}));
  el("play-capture").addEventListener("keydown",event=>{
    if (event.isComposing || event.ctrlKey || event.metaKey || event.altKey) return;
    if (event.key.length===1 || event.key==="Enter") {event.preventDefault();type(event.key==="Enter"?"\n":event.key);}
    if (event.key==="Backspace" || event.key==="Delete") {event.preventDefault();mistake="";showWriting();}
  });
  function nativeInput(event) {
    if (event.isComposing) return;
    const value=event.target.value;
    let start=0, end=value.length, previousEnd=displayedValue.length;
    while (start<end && start<previousEnd && value[start]===displayedValue[start]) start++;
    while (end>start && previousEnd>start && value[end-1]===displayedValue[previousEnd-1]) {end--;previousEnd--;}
    const inserted=value.slice(start,end);
    if (inserted) type(inserted);
    else if (value!==displayedValue) {mistake="";showWriting();}
  }
  el("play-capture").addEventListener("input",nativeInput);
  el("play-capture").addEventListener("compositionend",nativeInput);
  ["paste","drop"].forEach(name=>el("play-capture").addEventListener(name,event=>event.preventDefault()));
  setSound();render();root.dataset.playReady="true";
  // Local clock only. Network requests occur exclusively on user actions and passage completion.
  setInterval(()=>{stats();if (!state.attempt) el("play-next").disabled=!canStartCourse(state,now());},1000);
}
