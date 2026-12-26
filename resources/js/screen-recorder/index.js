import {
  ASPECT_RATIOS,
  calculateProjectDuration,
  clipDuration,
  commitHistory,
  createCaption,
  createClip,
  createHistory,
  createOverlay,
  createProject,
  estimateExportBytes,
  exportDimensions,
  formatTime,
  linkedClipIds,
  makeId,
  moveOverlayEffect,
  normalizeProject,
  overlayEffectBounds,
  overlayEffectContainsPoint,
  parseSrt,
  redoHistory,
  resizeOverlayEffect,
  rippleDelete,
  serializeSrt,
  shouldResumePlaybackAfterScrub,
  splitLinkedClips,
  timelineSelectionTime,
  timelineTimeFromPointer,
  trimLinkedClipEdges,
  undoHistory,
  updateClip
} from "./state.js";
import {
  chooseProjectFolder,
  deleteProject,
  getSourceFile,
  getStorageEstimate,
  importSourceFile,
  initializeLocalStorage,
  listProjects,
  loadProject,
  saveProject,
  saveProjectJournal
} from "./storage.js";
import { captureCapabilities, createAudioMeter, enumerateCaptureDevices, RecordingSession } from "./capture.js";
import { connectProjectAudio, drawProjectFrame, ProjectMediaPool, syncMediaAtTime } from "./renderer.js";
import { setupRecorderIcons } from "./icons.js";

const root = document.querySelector("[data-screen-recorder]");
let exportModulePromise;

function loadExportModule() {
  exportModulePromise ||= import("./export.js");

  return exportModulePromise;
}

if (root) setupScreenRecorder(root);

async function setupScreenRecorder(app) {
  const config = JSON.parse(document.getElementById("screenRecorderConfig")?.dataset.config || "{}");
  const elements = collectElements();
  const capabilities = captureCapabilities();
  let history = createHistory(createProject());
  let mediaPool = null;
  let previewAudioContext = null;
  let selected = null;
  let currentTime = 0;
  let playing = false;
  let playbackFrame = 0;
  let previewDrawFrame = 0;
  let playbackStartedAt = 0;
  let playbackStartTime = 0;
  let saveTimer = 0;
  let journalSaveChain = Promise.resolve();
  let recordingSession = null;
  let recordingMarkers = [];
  let microphonePreviewStream = null;
  let stopMicrophoneMeter = null;
  let storageCheckInProgress = false;
  let lastStorageCheck = -Infinity;
  let exportController = null;
  let busy = false;
  let dirty = false;
  let revision = 0;
  let saveChain = Promise.resolve();
  let microphonePreviewRequest = 0;
  let libraryBusy = false;
  let toastTimer = 0;
  let storageStatus = { supported: false, usage: 0, quota: 0, persisted: false };
  let exportCapabilities = {
    webm: typeof MediaRecorder !== "undefined" && MediaRecorder.isTypeSupported("video/webm"),
    mp4: "VideoEncoder" in globalThis && "AudioEncoder" in globalThis
  };

  setupRecorderIcons(app);
  setColorSwatches();
  bindInterface();
  render();
  window.addEventListener("resize", () => {
    updatePreviewScale();
  });
  new ResizeObserver(() => requestAnimationFrame(updatePreviewScale)).observe(elements.previewViewport);

  storageStatus = await initializeLocalStorage()
    .catch(() => ({ supported: false, usage: 0, quota: 0, persisted: false }));
  renderStorageStatus();
  app.dataset.initialized = "true";

  function collectElements() {
    const byId = (id) => document.getElementById(id);

    return {
      projectTitle: byId("screenRecorderProjectTitle"), saveStatus: byId("screenRecorderSaveStatus"),
      undo: byId("screenRecorderUndoBtn"), redo: byId("screenRecorderRedoBtn"), projects: byId("screenRecorderProjectsBtn"),
      newRecording: byId("screenRecorderNewBtn"), export: byId("screenRecorderExportBtn"), addRecording: byId("screenRecorderAddRecordingBtn"),
      sourceList: byId("screenRecorderSourceList"), mediaInput: byId("screenRecorderMediaInput"), srtInput: byId("screenRecorderSrtInput"),
      exportSrt: byId("screenRecorderExportSrtBtn"), libraryTitle: byId("screenRecorderLibraryTitle"),
      canvas: byId("screenRecorderPreviewCanvas"), canvasShell: byId("screenRecorderCanvasShell"), previewViewport: byId("screenRecorderPreviewViewport"), emptyPreview: byId("screenRecorderEmptyPreview"),
      canvasSize: byId("screenRecorderCanvasSize"), previewZoom: byId("screenRecorderPreviewZoom"), fitPreview: byId("screenRecorderFitBtn"), previewFocus: byId("screenRecorderPreviewFocusBtn"),
      play: byId("screenRecorderPlayBtn"), jumpStart: byId("screenRecorderJumpStartBtn"), jumpEnd: byId("screenRecorderJumpEndBtn"), playbackTime: byId("screenRecorderPlaybackTime"),
      inspector: byId("screenRecorderInspectorContent"), trackLabels: byId("screenRecorderTrackLabels"),
      timelineScroll: byId("screenRecorderTimelineScroll"), timelineRuler: byId("screenRecorderTimelineRuler"), tracks: byId("screenRecorderTracks"),
      playhead: byId("screenRecorderPlayhead"), timelineZoom: byId("screenRecorderTimelineZoom"), split: byId("screenRecorderSplitBtn"), splitHint: byId("screenRecorderSplitHint"),
      delete: byId("screenRecorderDeleteBtn"), addMarker: byId("screenRecorderAddMarkerBtn"), snapping: byId("screenRecorderSnappingBtn"),
      setupDialog: byId("screenRecorderSetupDialog"), start: byId("screenRecorderStartBtn"),
      microphoneSelect: byId("screenRecorderMicrophoneSelect"), cameraSelect: byId("screenRecorderCameraSelect"),
      quality: byId("screenRecorderQualitySelect"), countdownSelect: byId("screenRecorderCountdownSelect"),
      microphoneEnabled: byId("screenRecorderMicrophoneEnabled"), systemAudioEnabled: byId("screenRecorderSystemAudioEnabled"),
      localFolderEnabled: byId("screenRecorderLocalFolderEnabled"), storageStatus: byId("screenRecorderStorageStatus"),
      microphoneLevel: byId("screenRecorderMicLevel"), recordingStorage: byId("screenRecorderRecordingStorage"),
      countdown: byId("screenRecorderCountdown"), floatingControls: byId("screenRecorderFloatingControls"),
      recordingTime: byId("screenRecorderRecordingTime"), pause: byId("screenRecorderPauseBtn"), mute: byId("screenRecorderMuteBtn"),
      recordingMarker: byId("screenRecorderRecordingMarkerBtn"), stop: byId("screenRecorderStopBtn"),
      projectsDialog: byId("screenRecorderProjectsDialog"), projectsList: byId("screenRecorderProjectsList"),
      exportDialog: byId("screenRecorderExportDialog"), exportFormat: byId("screenRecorderExportFormat"),
      exportQuality: byId("screenRecorderExportQuality"), exportAspect: byId("screenRecorderExportAspect"),
      exportEstimate: byId("screenRecorderExportEstimate"), exportTitle: byId("screenRecorderExportSummaryTitle"),
      exportMeta: byId("screenRecorderExportSummaryMeta"), exportProgress: byId("screenRecorderExportProgress"),
      exportProgressBar: byId("screenRecorderExportProgressBar"), exportProgressText: byId("screenRecorderExportProgressText"),
      confirmExport: byId("screenRecorderConfirmExportBtn"), cancelExport: byId("screenRecorderCancelExportBtn"),
      backgroundColor: byId("screenRecorderBackgroundColor"), audioMixer: byId("screenRecorderAudioMixer"),
      toast: byId("screenRecorderToast")
    };
  }

  function bindInterface() {
    document.getElementById("screenRecorderSaveBtn").addEventListener("click", async () => {
      if (await flushSave()) notify("تم حفظ المشروع على هذا الجهاز.");
    });
    document.getElementById("screenRecorderBlankBtn").addEventListener("click", newProject);
    document.getElementById("screenRecorderHelpBtn").addEventListener("click", () => {
      document.getElementById("screenRecorderFileMenu").open = false;
      document.getElementById("screenRecorderHelpDialog").showModal();
    });
    document.getElementById("screenRecorderFullscreenBtn").addEventListener("click", async () => {
      document.getElementById("screenRecorderFileMenu").open = false;
      try {
        if (document.fullscreenElement) await document.exitFullscreen();
        else await app.requestFullscreen();
      } catch (_) { notify("تعذر فتح ملء الشاشة في هذا المتصفح.", true); }
    });
    document.addEventListener("fullscreenchange", () => {
      document.getElementById("screenRecorderFullscreenBtn").innerHTML = document.fullscreenElement
        ? '<i class="fa-solid fa-compress"></i> <span>إنهاء ملء الشاشة</span>'
        : '<i class="fa-solid fa-expand"></i> <span>ملء الشاشة</span>';
    });
    document.getElementById("screenRecorderCloseInspectorBtn").addEventListener("click", () => {
      app.classList.add("is-inspector-collapsed");
      setMobilePanel("preview");
    });
    document.querySelectorAll("button[data-mobile-panel]").forEach((button) => button.addEventListener("click", () => setMobilePanel(button.dataset.mobilePanel)));
    document.querySelectorAll("[data-import-media]").forEach((button) => button.addEventListener("click", () => elements.mediaInput.click()));
    document.getElementById("screenRecorderAspectSelect").addEventListener("change", (event) => {
      const dimensions = exportDimensions(history.present.exportPreset.quality, event.target.value);
      updateProjectSettings({ aspectRatio: event.target.value, ...dimensions });
    });
    document.getElementById("screenRecorderFitTimelineBtn").addEventListener("click", fitTimeline);
    document.querySelectorAll("[data-open-recorder]").forEach((button) => button.addEventListener("click", openRecorder));
    elements.newRecording.addEventListener("click", openRecorder);
    elements.addRecording.addEventListener("click", openRecorder);
    elements.start.addEventListener("click", startRecording);
    elements.setupDialog.addEventListener("close", stopMicrophonePreview);
    elements.microphoneSelect.addEventListener("change", startMicrophonePreview);
    elements.microphoneEnabled.addEventListener("change", startMicrophonePreview);
    elements.stop.addEventListener("click", stopRecording);
    elements.pause.addEventListener("click", toggleRecordingPause);
    elements.mute.addEventListener("click", toggleRecordingMute);
    elements.recordingMarker.addEventListener("click", addRecordingMarker);
    elements.projectTitle.addEventListener("input", () => commit((project) => ({ ...project, title: elements.projectTitle.value })));
    elements.undo.addEventListener("click", undo);
    elements.redo.addEventListener("click", redo);
    elements.projects.addEventListener("click", openProjects);
    elements.export.addEventListener("click", openExport);
    elements.confirmExport.addEventListener("click", runExport);
    elements.cancelExport.addEventListener("click", () => exportController?.abort());
    elements.exportDialog.addEventListener("cancel", () => exportController?.abort());
    elements.exportDialog.addEventListener("close", () => exportController?.abort());
    elements.exportFormat.addEventListener("change", updateExportSummary);
    elements.exportQuality.addEventListener("change", updateExportSummary);
    elements.exportAspect.addEventListener("change", updateExportSummary);
    elements.mediaInput.addEventListener("change", importMediaFiles);
    elements.srtInput.addEventListener("change", importSrtFile);
    elements.exportSrt.addEventListener("click", downloadSrt);
    elements.play.addEventListener("click", togglePlayback);
    elements.jumpStart.addEventListener("click", () => seek(0));
    elements.jumpEnd.addEventListener("click", () => seek(history.present.duration));
    elements.split.addEventListener("click", splitSelectedClip);
    elements.delete.addEventListener("click", deleteSelectedItem);
    elements.addMarker.addEventListener("click", addTimelineMarker);
    elements.snapping.addEventListener("click", () => {
      const enabled = elements.snapping.getAttribute("aria-pressed") !== "true";
      elements.snapping.setAttribute("aria-pressed", String(enabled));
      elements.snapping.classList.toggle("is-active", enabled);
    });
    elements.timelineZoom.addEventListener("input", renderTimeline);
    elements.previewZoom.addEventListener("input", updatePreviewScale);
    elements.fitPreview.addEventListener("click", () => { elements.previewZoom.value = "100"; updatePreviewScale(); });
    elements.previewFocus.addEventListener("click", togglePreviewFocus);
    elements.canvas.addEventListener("pointerdown", beginOverlayInteraction);
    elements.canvas.addEventListener("pointermove", updateOverlayCursor);
    elements.canvas.addEventListener("pointerleave", () => {
      if (!elements.canvas.classList.contains("is-manipulating-overlay")) elements.canvas.style.cursor = "default";
    });
    elements.timelineScroll.addEventListener("pointerdown", seekFromPointer);
    elements.playhead.addEventListener("pointerdown", beginPlayheadScrub);
    elements.backgroundColor.addEventListener("input", () => updateProjectSettings({ background: elements.backgroundColor.value, padding: 48, shadow: true }));
    elements.projectTitle.addEventListener("blur", flushSave);

    document.querySelectorAll("[data-editor-tool]").forEach((button) => button.addEventListener("click", () => switchTool(button.dataset.editorTool)));
    document.querySelectorAll("[data-add-overlay]").forEach((button) => button.addEventListener("click", () => addOverlay(button.dataset.addOverlay)));
    document.querySelectorAll("[data-add-caption]").forEach((button) => button.addEventListener("click", addCaptionAtPlayhead));
    document.querySelectorAll("[data-background-color]").forEach((button) => button.addEventListener("click", () => {
      const background = button.dataset.backgroundColor;
      updateProjectSettings(background === "transparent"
        ? { background, padding: 0, shadow: false }
        : { background, padding: 48, shadow: true });
    }));
    document.querySelectorAll('[name="recording_mode"]').forEach((radio) => radio.addEventListener("change", updateModeCards));
    document.querySelector("[data-collapse-panel]")?.addEventListener("click", () => app.classList.toggle("is-library-collapsed"));
    elements.inspector.addEventListener("input", handleInspectorInput);
    elements.inspector.addEventListener("click", handleInspectorClick);
    elements.sourceList.addEventListener("click", handleSourceDoubleClick);
    elements.projectsList.addEventListener("click", async (event) => {
      if (libraryBusy) return;
      libraryBusy = true;
      elements.projectsList.inert = true;
      try { await handleProjectLibraryAction(event); }
      catch (error) { notify(error.message || "تعذر إتمام العملية. أعد المحاولة.", true); }
      finally { libraryBusy = false; elements.projectsList.inert = false; }
    });
    elements.tracks.addEventListener("click", handleTimelineSelection);
    elements.tracks.addEventListener("pointerdown", beginTimelineDrag);
    elements.trackLabels.addEventListener("click", handleTrackControl);
    document.addEventListener("keydown", handleKeyboardShortcuts);
    window.addEventListener("beforeunload", (event) => {
      if (!recordingSession && !exportController && !busy && !dirty) return;
      event.preventDefault();
      event.returnValue = "";
    });
  }

  async function openRecorder() {
    if (busy || recordingSession || exportController) return;
    stopPlayback();
    if (!capabilities.secure || !capabilities.mediaRecorder || !capabilities.userMedia || !storageStatus.supported) {
      notify("هذه الأداة تحتاج Chrome أو Edge عبر اتصال HTTPS.", true);
      return;
    }
    updateModeCards();
    elements.setupDialog.showModal();
    await populateDevices(false);
    await startMicrophonePreview();
    await populateDevices(false);
    renderStorageStatus();
  }

  async function startMicrophonePreview() {
    stopMicrophonePreview();
    const request = microphonePreviewRequest;
    if (!elements.microphoneEnabled.checked || !navigator.mediaDevices?.getUserMedia) return;

    const stream = await navigator.mediaDevices.getUserMedia({
      audio: {
        deviceId: elements.microphoneSelect.value ? { exact: elements.microphoneSelect.value } : undefined,
        echoCancellation: true,
        noiseSuppression: true
      },
      video: false
    }).catch(() => null);
    if (request !== microphonePreviewRequest || !elements.setupDialog.open) {
      stream?.getTracks().forEach((track) => track.stop());
      return;
    }
    microphonePreviewStream = stream;
    document.getElementById("screenRecorderDeviceStatus").textContent = stream
      ? "الميكروفون جاهز. تحدث للتأكد من تحرك مؤشر الصوت. صوت النظام يتطلب تفعيل مشاركة الصوت عند توفرها."
      : "لم يتوفر الميكروفون. راجع إذن المتصفح أو عطّل تسجيل الميكروفون للمتابعة بدونه.";
    if (!microphonePreviewStream) return;

    stopMicrophoneMeter = createAudioMeter(microphonePreviewStream, (level) => {
      elements.microphoneLevel.style.setProperty("--audio-level", `${Math.round(level * 100)}%`);
    });
  }

  function stopMicrophonePreview() {
    microphonePreviewRequest += 1;
    stopMicrophoneMeter?.();
    stopMicrophoneMeter = null;
    microphonePreviewStream?.getTracks().forEach((track) => track.stop());
    microphonePreviewStream = null;
    elements.microphoneLevel.style.setProperty("--audio-level", "0%");
  }

  async function populateDevices(requestPermission) {
    const devices = await enumerateCaptureDevices(requestPermission).catch(() => ({ microphones: [], cameras: [] }));
    populateSelect(elements.microphoneSelect, devices.microphones, "الميكروفون الافتراضي");
    populateSelect(elements.cameraSelect, devices.cameras, "الكاميرا الافتراضية");
  }

  async function startRecording(event) {
    event.preventDefault();
    if (recordingSession || busy) return;
    setBusy(true);
    elements.start.disabled = true;
    const mode = document.querySelector('[name="recording_mode"]:checked')?.value || "screen";
    let mirrorDirectory = null;

    try {
      if (elements.localFolderEnabled.checked) mirrorDirectory = await chooseProjectFolder(history.present.id);
      elements.setupDialog.close();
      recordingMarkers = [];
      lastStorageCheck = -Infinity;
      elements.recordingStorage.value = "جارٍ فحص المساحة…";
      recordingSession = new RecordingSession(history.present.id, {
        mode,
        quality: elements.quality.value,
        videoBitrate: config.exportPresets?.[elements.quality.value]?.videoBitrate,
        microphone: elements.microphoneEnabled.checked,
        systemAudio: elements.systemAudioEnabled.checked,
        microphoneId: elements.microphoneSelect.value,
        cameraId: elements.cameraSelect.value,
        mirrorDirectory,
        maxDurationSeconds: config.limits?.maxDurationSeconds || 3600
      }, {
        onStarted: ({ streams }) => {
          app.classList.add("is-recording");
          showLivePreview(streams);
          elements.floatingControls.hidden = false;
          elements.recordingTime.value = "00:00:00";
          notify("بدأ التسجيل. ملفاتك تُكتب محليًا على هذا الجهاز.");
        },
        onError: (error) => { notify(error.message || "تعذر استمرار التسجيل.", true); stopRecording(); },
        onTick: (seconds) => {
          elements.recordingTime.value = formatTime(seconds);
          monitorRecordingStorage(seconds);
        },
        onUnexpectedEnd: () => stopRecording(),
        onLimitReached: () => { notify("وصل التسجيل إلى الحد الأقصى: 60 دقيقة."); stopRecording(); }
      });
      await recordingSession.prepare();
      await runCountdown(Number(elements.countdownSelect.value));
      await recordingSession.startPrepared();
      await populateDevices(false);
    } catch (error) {
      await recordingSession?.abort();
      recordingSession = null;
      elements.floatingControls.hidden = true;
      app.classList.remove("is-recording");
      hideLivePreview();
      setBusy(false);
      if (error?.name !== "AbortError" && error?.name !== "NotAllowedError") notify(captureErrorMessage(error), true);
      else notify("أُلغي اختيار الشاشة أو لم يُسمح بالوصول.", true);
    } finally {
      elements.start.disabled = false;
    }
  }

  async function stopRecording() {
    if (!recordingSession) return;
    const session = recordingSession;
    elements.stop.disabled = true;
    if (session.stopping) return;

    try {
      const { duration, sources, partial } = await session.stop();
      const project = structuredClone(history.present);
      const insertionTime = project.duration;
      const recordingGroupId = makeId("clip-group");
      project.sources.push(...sources);
      sources.forEach((source) => {
        const track = project.tracks.find((item) => item.type === source.type);
        if (track) project.clips.push(createClip(source, track, insertionTime, recordingGroupId));
      });
      project.markers.push(...recordingMarkers.map((marker) => ({ ...marker, time: marker.time + insertionTime })));
      project.duration = calculateProjectDuration(project);
      history = commitHistory(history, project);
      selected = sources[0] ? { type: "clip", id: project.clips.find((clip) => clip.sourceId === sources[0].id)?.id } : null;
      currentTime = insertionTime;
      scheduleSave();
      const saved = await flushSave();
      await refreshMediaPool();
      setMobilePanel("preview");
      render();
      fitTimeline();
      notify(partial ? "حُفظت المسارات السليمة، لكن تعذر حفظ أحد مسارات التسجيل. راجع المعاينة قبل التصدير." : saved ? `اكتمل التسجيل وحُفظ محليًا (${formatTime(duration)}).` : "اكتمل التسجيل؛ تعذر حفظ بيانات المشروع. جرّب الحفظ مجددًا قبل المغادرة.", partial || !saved);
    } catch (error) {
      notify(error.message || "تعذر إنهاء التسجيل بأمان.", true);
    } finally {
      recordingSession = null;
      setBusy(false);
      hideLivePreview();
      app.classList.remove("is-recording");
      app.classList.remove("is-paused");
      elements.floatingControls.hidden = true;
      elements.stop.disabled = false;
      elements.pause.innerHTML = '<i class="fa-solid fa-pause"></i>';
      elements.pause.setAttribute("aria-label", "إيقاف مؤقت");
    }
  }

  function toggleRecordingPause() {
    if (!recordingSession) return;
    const paused = recordingSession.recorders.some(({ recorder }) => recorder.state === "paused");
    app.classList.toggle("is-paused", !paused);
    document.getElementById("screenRecorderLiveStatus").textContent = paused ? "جارٍ التسجيل" : "التسجيل متوقف مؤقتًا";
    if (paused) {
      recordingSession.resume();
      elements.pause.innerHTML = '<i class="fa-solid fa-pause"></i>';
      elements.pause.setAttribute("aria-label", "إيقاف مؤقت");
    } else {
      recordingSession.pause();
      elements.pause.innerHTML = '<i class="fa-solid fa-play"></i>';
      elements.pause.setAttribute("aria-label", "استئناف التسجيل");
    }
  }

  function toggleRecordingMute() {
    if (!recordingSession) return;
    const muted = recordingSession.toggleMicrophone();
    elements.mute.classList.toggle("is-muted", muted);
    elements.mute.setAttribute("aria-pressed", String(muted));
    elements.mute.setAttribute("aria-label", muted ? "تشغيل الميكروفون" : "كتم الميكروفون");
    elements.mute.innerHTML = `<i class="fa-solid ${muted ? "fa-microphone-slash" : "fa-microphone"}"></i>`;
  }

  function addRecordingMarker() {
    if (!recordingSession) return;
    recordingMarkers.push(recordingSession.addMarker());
    notify("أُضيفت علامة إلى التسجيل.");
  }

  async function monitorRecordingStorage(seconds) {
    if (storageCheckInProgress || seconds - lastStorageCheck < 5) return;
    storageCheckInProgress = true;
    lastStorageCheck = seconds;

    try {
      const estimate = await getStorageEstimate();
      const available = Math.max(0, estimate.quota - estimate.usage);
      elements.recordingStorage.value = `${formatBytes(available)} متاحة`;
      elements.recordingStorage.title = `المساحة المحلية المتبقية تقريبًا: ${formatBytes(available)}`;
      const safetyMargin = Math.max(250 * 1024 * 1024, estimate.quota * 0.01);
      if (estimate.quota > 0 && available <= safetyMargin && recordingSession) {
        notify("اقتربت المساحة المحلية من النفاد؛ سيُنهى التسجيل بأمان الآن.", true);
        await stopRecording();
      }
    } finally {
      storageCheckInProgress = false;
    }
  }

  async function importMediaFiles() {
    if (busy || recordingSession) return;
    const files = [...(elements.mediaInput.files || [])];
    elements.mediaInput.value = "";
    if (!files.length) return;
    setBusy(true);
    const project = structuredClone(history.present);

    for (const file of files) {
      try {
        const metadata = await readMediaMetadata(file);
        const sourceId = makeId("source");
        const stored = await importSourceFile(project.id, sourceId, file);
        const type = file.type.startsWith("image/") ? "image" : file.type.startsWith("audio/") ? "system-audio" : "media";
        const source = {
          id: sourceId, type, name: file.name, path: stored.path, mimeType: file.type,
          codec: file.type, duration: metadata.duration || (type === "image" ? 5 : 0.1),
          width: metadata.width, height: metadata.height, bytes: stored.bytes, createdAt: new Date().toISOString()
        };
        project.sources.push(source);
        const trackType = type === "system-audio" ? "system-audio" : "screen";
        const track = project.tracks.find((item) => item.type === trackType);
        project.clips.push(createClip(source, track, project.duration));
        project.duration = calculateProjectDuration(project);
      } catch (error) {
        notify(`تعذر استيراد ${file.name}: ${error.message}`, true);
      }
    }

    history = commitHistory(history, project);
    scheduleSave();
    try {
      await refreshMediaPool();
      setMobilePanel("preview");
      render();
      fitTimeline();
    } finally { setBusy(false); }
  }

  async function importSrtFile() {
    const file = elements.srtInput.files?.[0];
    elements.srtInput.value = "";
    if (!file) return;
    const captions = parseSrt(await file.text());
    if (!captions.length) return notify("لم نعثر على كابتشن صالح في الملف.", true);
    commit((project) => ({ ...project, captions: [...project.captions, ...captions] }));
    notify(`تم استيراد ${captions.length} مقطع كابتشن.`);
  }

  function downloadSrt() {
    if (!history.present.captions.length) return notify("لا يوجد كابتشن لتصديره.", true);
    downloadText(serializeSrt(history.present.captions), `${history.present.title}.srt`, "application/x-subrip;charset=utf-8");
  }

  function addOverlay(type) {
    const effect = createOverlay(type, currentTime);
    commit((project) => ({ ...project, effects: [...project.effects, effect] }));
    selected = { type: "effect", id: effect.id };
    app.classList.remove("is-inspector-collapsed");
    setMobilePanel("inspector");
    render();
  }

  function addCaptionAtPlayhead() {
    const caption = createCaption(currentTime);
    commit((project) => ({ ...project, captions: [...project.captions, caption] }));
    selected = { type: "caption", id: caption.id };
    app.classList.remove("is-inspector-collapsed");
    setMobilePanel("inspector");
    render();
  }

  function updateProjectSettings(changes) {
    commit((project) => ({ ...project, settings: { ...project.settings, ...changes } }));
  }

  function commit(transform) {
    history = commitHistory(history, transform(structuredClone(history.present)));
    scheduleSave();
    render();
  }

  function undo() {
    const next = undoHistory(history);
    if (next === history) return;
    history = next;
    selected = null;
    scheduleSave();
    render();
  }

  function redo() {
    const next = redoHistory(history);
    if (next === history) return;
    history = next;
    selected = null;
    scheduleSave();
    render();
  }

  function splitSelectedClip() {
    const clip = clipAtPlayhead(history.present, currentTime, selected?.type === "clip" ? selected.id : null);
    if (!clip) return notify("انقر داخل المقطع في المكان الذي تريد تقسيمه، ثم اضغط «تقسيم هنا».", true);
    const next = splitLinkedClips(history.present, clip.id, currentTime);
    if (next === history.present) return notify("حرّك المؤشر قليلًا بعيدًا عن بداية المقطع أو نهايته.", true);
    history = commitHistory(history, next);
    selected = { type: "clip", id: clip.id };
    app.classList.remove("is-inspector-collapsed");
    scheduleSave();
    render();
    notify(`تم تقسيم المقطع عند ${formatTime(currentTime)}.`);
  }

  function clipAtPlayhead(project, time, preferredId = null) {
    const candidates = project.clips.filter((clip) => (
      time > clip.start + 0.05 && time < clip.start + clipDuration(clip) - 0.05
    ));
    const preferred = candidates.find((clip) => clip.id === preferredId);
    if (preferred) return preferred;
    const priority = { screen: 0, camera: 1, microphone: 2, "system-audio": 3 };

    return candidates.sort((first, second) => {
      const firstType = project.sources.find((source) => source.id === first.sourceId)?.type;
      const secondType = project.sources.find((source) => source.id === second.sourceId)?.type;

      return (priority[firstType] ?? 10) - (priority[secondType] ?? 10);
    })[0] || null;
  }

  function deleteSelectedItem() {
    if (!selected) return;
    if (selected.type === "clip") history = commitHistory(history, rippleDelete(history.present, selected.id));
    else if (selected.type === "effect") commit((project) => ({ ...project, effects: project.effects.filter((effect) => effect.id !== selected.id) }));
    else if (selected.type === "caption") commit((project) => ({ ...project, captions: project.captions.filter((caption) => caption.id !== selected.id) }));
    selected = null;
    scheduleSave();
    render();
  }

  function addTimelineMarker() {
    const marker = { id: makeId("marker"), time: currentTime, label: `علامة ${history.present.markers.length + 1}` };
    commit((project) => ({ ...project, markers: [...project.markers, marker] }));
  }

  function render() {
    const project = history.present;
    app.dataset.workspaceState = project.sources.length ? "ready" : "empty";
    if (document.activeElement !== elements.projectTitle) elements.projectTitle.value = project.title;
    if (project.settings.background !== "transparent") elements.backgroundColor.value = project.settings.background;
    app.classList.toggle("has-transparent-background", project.settings.background === "transparent");
    document.querySelectorAll("[data-background-color]").forEach((button) => {
      button.setAttribute("aria-pressed", String(button.dataset.backgroundColor === project.settings.background));
    });
    elements.canvasShell.dataset.aspectRatio = project.settings.aspectRatio;
    if (elements.canvas.width !== project.settings.width) elements.canvas.width = project.settings.width;
    if (elements.canvas.height !== project.settings.height) elements.canvas.height = project.settings.height;
    document.getElementById("screenRecorderAspectSelect").value = project.settings.aspectRatio;
    elements.canvasSize.textContent = `${project.settings.width} × ${project.settings.height}`;
    elements.emptyPreview.hidden = project.duration > 0;
    elements.play.disabled = !project.duration;
    elements.export.disabled = !project.duration;
    elements.delete.disabled = !selected;
    elements.addMarker.disabled = !project.sources.length;
    elements.undo.disabled = !history.past.length;
    elements.redo.disabled = !history.future.length;
    currentTime = Math.min(currentTime, project.duration);
    updatePlaybackTime();
    renderSources();
    renderTimeline();
    renderInspector();
    renderAudioMixer();
    drawPreview();
    requestAnimationFrame(updatePreviewScale);
  }

  function renderSources() {
    if (!history.present.sources.length) {
      elements.sourceList.innerHTML = '<div class="screen-recorder-empty-list"><i class="fa-regular fa-folder-open"></i><p>ستظهر تسجيلاتك وملفاتك هنا.</p></div>';
      return;
    }

    elements.sourceList.innerHTML = history.present.sources.map((source) => `
      <button class="screen-recorder-source-item" type="button" data-source-id="${escapeHtml(source.id)}" title="إضافة نسخة إلى نهاية الخط الزمني" aria-label="إضافة ${escapeHtml(source.name)} إلى الخط الزمني">
        <span><i class="fa-solid ${sourceIcon(source.type)}"></i></span>
        <b>${escapeHtml(source.name)}</b><small>${formatTime(source.duration)} · ${formatBytes(source.bytes)} · + إضافة</small>
      </button>`).join("");
  }

  function renderTimeline() {
    const project = history.present;
    const pixelsPerSecond = timelinePixelsPerSecond();
    const width = Math.max(elements.timelineScroll.clientWidth - 2, project.duration * pixelsPerSecond + 120);
    const majorStep = project.duration > 120 ? 30 : project.duration > 40 ? 10 : 5;
    const rulerMarks = [];
    for (let second = 0; second <= Math.max(project.duration, majorStep); second += majorStep) {
      rulerMarks.push(`<span style="--timeline-x:${Math.round(second * pixelsPerSecond)}px"><b>${formatTimelineLabel(second)}</b></span>`);
    }
    elements.timelineRuler.style.width = `${width}px`;
    elements.timelineRuler.innerHTML = rulerMarks.join("");
    elements.trackLabels.innerHTML = project.tracks.map((track) => `
      <div class="screen-recorder-track-label"><i class="fa-solid ${trackIcon(track.type)}"></i><span>${escapeHtml(track.label)}</span>
        ${["microphone", "system-audio"].includes(track.type) ? `<button type="button" data-track-mute="${track.id}" aria-label="${track.muted ? "تشغيل" : "كتم"}"><i class="fa-solid ${track.muted ? "fa-volume-xmark" : "fa-volume-high"}"></i></button>` : ""}
      </div>`).join("");
    elements.tracks.style.width = `${width}px`;
    elements.tracks.innerHTML = project.tracks.map((track) => {
      const clips = project.clips.filter((clip) => clip.trackId === track.id).map((clip) => timelineClipTemplate(clip, track, pixelsPerSecond)).join("");
      const extras = track.type === "overlay"
        ? project.effects.map((effect) => timelineEffectTemplate(effect, pixelsPerSecond)).join("")
        : track.type === "captions"
          ? project.captions.map((caption) => timelineCaptionTemplate(caption, pixelsPerSecond)).join("")
          : "";
      return `<div class="screen-recorder-track-row" data-track-id="${track.id}">${clips}${extras}</div>`;
    }).join("");
    project.markers.forEach((marker) => {
      const mark = document.createElement("i");
      mark.className = "screen-recorder-timeline-marker";
      mark.style.left = `${marker.time * pixelsPerSecond}px`;
      mark.title = marker.label;
      elements.tracks.append(mark);
    });
    updatePlayhead();
  }

  function renderInspector() {
    const project = history.present;
    if (!selected) {
      elements.inspector.innerHTML = '<div class="screen-recorder-inspector-empty"><i class="fa-solid fa-arrow-pointer"></i><p>اختر مقطعًا أو عنصرًا لتعديل خصائصه.</p></div>';
      return;
    }
    if (selected.type === "clip") {
      const clip = project.clips.find((item) => item.id === selected.id);
      const source = project.sources.find((item) => item.id === clip?.sourceId);
      if (!clip) return;
      const isCamera = source?.type === "camera";
      const isVisual = !["microphone", "system-audio"].includes(source?.type);
      elements.inspector.innerHTML = `
        <div class="screen-recorder-inspector-section"><h3><i class="fa-solid ${sourceIcon(source?.type)}"></i>${escapeHtml(source?.name || "مقطع")}</h3>
          <p class="screen-recorder-trim-help"><i class="fa-solid fa-left-right"></i><span>للقص بدون فراغ: اسحب المقبض الأبيض من بداية المقطع أو نهايته، وستتحرك الأجزاء اللاحقة تلقائيًا. للتقسيم: ضع المؤشر داخل المقطع ثم اضغط المقص.</span></p>
          <div class="screen-recorder-time-fields"><label class="screen-recorder-field"><span>بداية القص</span><input data-clip-field="in" type="number" min="0" max="${Math.max(0, clip.out - 0.05)}" step="0.05" value="${clip.in.toFixed(2)}"></label><label class="screen-recorder-field"><span>نهاية القص</span><input data-clip-field="out" type="number" min="${clip.in + 0.05}" max="${Math.max(clip.in + 0.05, source?.duration || clip.out)}" step="0.05" value="${clip.out.toFixed(2)}"></label></div>
          <label class="screen-recorder-field"><span>سرعة المقطع</span><input data-clip-field="speed" type="range" min="0.25" max="2" step="0.05" value="${clip.speed}"><output>${clip.speed.toFixed(2)}×</output></label>
          <label class="screen-recorder-field"><span>مستوى الصوت</span><input data-clip-field="volume" type="range" min="0" max="2" step="0.05" value="${clip.volume}"><output>${Math.round(clip.volume * 100)}%</output></label>
          <label class="screen-recorder-check"><input data-clip-field="muted" type="checkbox" ${clip.muted ? "checked" : ""}><span>كتم هذا المقطع</span></label>
          <label class="screen-recorder-field"><span>Fade in</span><input data-clip-field="fadeIn" type="range" min="0" max="3" step="0.1" value="${clip.fadeIn}"><output>${clip.fadeIn.toFixed(1)}ث</output></label>
          <label class="screen-recorder-field"><span>Fade out</span><input data-clip-field="fadeOut" type="range" min="0" max="3" step="0.1" value="${clip.fadeOut}"><output>${clip.fadeOut.toFixed(1)}ث</output></label>
          ${isCamera ? `<label class="screen-recorder-field"><span>الحجم</span><input data-transform-field="scale" type="range" min="0.12" max="0.55" step="0.01" value="${clip.transform.scale}"></label><label class="screen-recorder-field"><span>الموضع الأفقي</span><input data-transform-field="x" type="range" min="5" max="95" value="${clip.transform.x}"></label><label class="screen-recorder-field"><span>الموضع العمودي</span><input data-transform-field="y" type="range" min="5" max="95" value="${clip.transform.y}"></label><label class="screen-recorder-field"><span>شكل الكاميرا</span><select data-transform-field="shape"><option value="circle" ${clip.transform.shape === "circle" ? "selected" : ""}>دائرة</option><option value="rectangle" ${clip.transform.shape === "rectangle" ? "selected" : ""}>مستطيل</option></select></label>` : isVisual ? `<label class="screen-recorder-field"><span>التكبير</span><input data-transform-field="scale" type="range" min="1" max="4" step="0.05" value="${clip.transform.scale}"><output>${clip.transform.scale.toFixed(2)}×</output></label><label class="screen-recorder-field"><span>الموضع الأفقي</span><input data-transform-field="x" type="range" min="0" max="100" value="${clip.transform.x}"></label><label class="screen-recorder-field"><span>الموضع العمودي</span><input data-transform-field="y" type="range" min="0" max="100" value="${clip.transform.y}"></label><label class="screen-recorder-field"><span>قص الحواف</span><input data-transform-field="crop" type="range" min="0" max="45" step="1" value="${clip.transform.crop}"><output>${clip.transform.crop}%</output></label>` : ""}
          ${isVisual ? `<button class="screen-recorder-secondary-button" type="button" data-add-keyframe><i class="fa-solid fa-diamond"></i> تثبيت Keyframe هنا <span>${clip.keyframes.length}</span></button>` : ""}
        </div>`;
    } else if (selected.type === "effect") {
      const effect = project.effects.find((item) => item.id === selected.id);
      if (!effect) return;
      elements.inspector.innerHTML = `
        <div class="screen-recorder-inspector-section"><h3><i class="fa-solid fa-wand-magic-sparkles"></i>عنصر بصري</h3>
          ${["text", "title", "callout"].includes(effect.type) ? `<label class="screen-recorder-field"><span>النص</span><textarea data-effect-field="text" rows="4">${escapeHtml(effect.text)}</textarea></label><label class="screen-recorder-field"><span>حجم الخط</span><input data-effect-field="fontSize" type="range" min="20" max="140" value="${effect.fontSize}"></label>` : ""}
          ${effect.type === "arrow" ? `<label class="screen-recorder-field"><span>اتجاه السهم</span><select data-effect-field="direction"><option value="left" ${effect.direction === "left" ? "selected" : ""}>يسار</option><option value="right" ${effect.direction === "right" ? "selected" : ""}>يمين</option><option value="up" ${effect.direction === "up" ? "selected" : ""}>أعلى</option><option value="down" ${effect.direction === "down" ? "selected" : ""}>أسفل</option></select></label>` : ""}
          ${["text", "title", "callout"].includes(effect.type) ? `<label class="screen-recorder-field"><span>لون النص</span><input data-effect-field="color" type="color" value="${effect.color}"></label>` : ""}
          ${!["text", "title"].includes(effect.type) ? `<label class="screen-recorder-field"><span>لون الخلفية أو الشكل</span><input data-effect-field="background" type="color" value="${effect.background}"></label>` : ""}
          <label class="screen-recorder-field"><span>الموضع الأفقي</span><input data-effect-field="x" type="range" min="0" max="100" value="${effect.x}"></label>
          <label class="screen-recorder-field"><span>الموضع العمودي</span><input data-effect-field="y" type="range" min="0" max="100" value="${effect.y}"></label>
          <div class="screen-recorder-time-fields"><label class="screen-recorder-field"><span>العرض %</span><input data-effect-field="width" type="number" min="4" max="100" step="0.5" value="${effect.width.toFixed(1)}"></label><label class="screen-recorder-field"><span>الارتفاع %</span><input data-effect-field="height" type="number" min="4" max="100" step="0.5" value="${effect.height.toFixed(1)}"></label></div>
          <label class="screen-recorder-field"><span>المدة</span><input data-effect-field="duration" type="number" min="0.1" max="3600" step="0.1" value="${effect.duration}"></label>
        </div>`;
    } else {
      const caption = project.captions.find((item) => item.id === selected.id);
      if (!caption) return;
      elements.inspector.innerHTML = `
        <div class="screen-recorder-inspector-section"><h3><i class="fa-solid fa-closed-captioning"></i>كابتشن</h3>
          <label class="screen-recorder-field"><span>النص</span><textarea data-caption-field="text" rows="5">${escapeHtml(caption.text)}</textarea></label>
          <div class="screen-recorder-time-fields"><label class="screen-recorder-field"><span>البداية</span><input data-caption-field="start" type="number" min="0" step="0.1" value="${caption.start.toFixed(1)}"></label><label class="screen-recorder-field"><span>النهاية</span><input data-caption-field="end" type="number" min="0.1" step="0.1" value="${caption.end.toFixed(1)}"></label></div>
          <label class="screen-recorder-field"><span>حجم الخط</span><input data-caption-style-field="fontSize" type="range" min="18" max="96" value="${caption.style.fontSize}"></label>
        </div>`;
    }
  }

  function renderAudioMixer() {
    const audioTracks = history.present.tracks.filter((track) => ["microphone", "system-audio"].includes(track.type));
    elements.audioMixer.innerHTML = audioTracks.map((track) => `
      <section><header><i class="fa-solid ${trackIcon(track.type)}"></i><strong>${escapeHtml(track.label)}</strong><button type="button" data-mixer-mute="${track.id}"><i class="fa-solid ${track.muted ? "fa-volume-xmark" : "fa-volume-high"}"></i></button></header>
        <label><span>المستوى</span><input type="range" data-mixer-volume="${track.id}" min="0" max="2" step="0.05" value="${track.volume}"><output>${Math.round(track.volume * 100)}%</output></label>
      </section>`).join("");
    elements.audioMixer.querySelectorAll("[data-mixer-mute]").forEach((button) => button.addEventListener("click", () => toggleTrackMute(button.dataset.mixerMute)));
    elements.audioMixer.querySelectorAll("[data-mixer-volume]").forEach((input) => input.addEventListener("input", () => updateTrackVolume(input.dataset.mixerVolume, Number(input.value))));
  }

  async function refreshMediaPool() {
    await previewAudioContext?.close().catch(() => {});
    previewAudioContext = null;
    mediaPool?.dispose();
    mediaPool = null;
    if (!history.present.duration) return;
    const nextMediaPool = new ProjectMediaPool(
      history.present,
      (source) => getSourceFile(history.present.id, source.path),
      schedulePreviewDraw
    );
    mediaPool = nextMediaPool;
    try { await nextMediaPool.load(); }
    catch (error) {
      mediaPool = null;
      notify(error.message || "تعذر تحميل وسائط المشروع.", true);
    }
  }

  function drawPreview() {
    if (!mediaPool) {
      const context = elements.canvas.getContext("2d", { alpha: true });
      context.clearRect(0, 0, elements.canvas.width, elements.canvas.height);
      if (history.present.settings.background !== "transparent") {
        context.fillStyle = history.present.settings.background;
        context.fillRect(0, 0, elements.canvas.width, elements.canvas.height);
      }
      return;
    }
    const syncState = syncMediaAtTime(history.present, mediaPool, currentTime, playing);
    if (syncState.visualFramePending) return;
    drawProjectFrame(elements.canvas, history.present, mediaPool, currentTime, { selectedEffectId: selected?.type === "effect" ? selected.id : null });
  }

  function schedulePreviewDraw() {
    if (playing || previewDrawFrame) return;
    previewDrawFrame = requestAnimationFrame(() => {
      previewDrawFrame = 0;
      drawPreview();
    });
  }

  function beginOverlayInteraction(event) {
    if (event.button !== 0 || !history.present.effects.length) return;
    const point = previewPointFromEvent(event);
    const activeEffects = history.present.effects
      .filter((effect) => currentTime >= effect.start && currentTime <= effect.start + effect.duration);
    const selectedEffect = selected?.type === "effect"
      ? activeEffects.find((effect) => effect.id === selected.id)
      : null;
    const handle = selectedEffect ? overlayHandleAtPoint(selectedEffect, point) : null;
    const effect = handle
      ? selectedEffect
      : [...activeEffects].reverse().find((candidate) => overlayEffectContainsPoint(candidate, point.x, point.y));

    if (!effect) {
      if (selected?.type === "effect") {
        selected = null;
        renderTimeline();
        renderInspector();
        drawPreview();
      }
      elements.canvas.style.cursor = "default";
      return;
    }

    event.preventDefault();
    event.stopPropagation();
    stopPlayback(false);
    selected = { type: "effect", id: effect.id };
    app.classList.remove("is-inspector-collapsed");
    const beforeInteraction = history;
    const originalEffect = structuredClone(effect);
    const startPoint = point;
    const startClientX = event.clientX;
    const startClientY = event.clientY;
    let moved = false;

    renderTimeline();
    renderInspector();
    drawPreview();
    elements.canvas.classList.add("is-manipulating-overlay");
    elements.canvas.style.cursor = handle ? overlayHandleCursor(handle) : "move";

    const move = (pointerEvent) => {
      const nextPoint = previewPointFromEvent(pointerEvent);
      if (!moved && Math.hypot(pointerEvent.clientX - startClientX, pointerEvent.clientY - startClientY) < 2) return;
      moved = true;
      const nextEffect = handle
        ? resizeOverlayEffect(originalEffect, handle, nextPoint.x, nextPoint.y)
        : moveOverlayEffect(originalEffect, nextPoint.x - startPoint.x, nextPoint.y - startPoint.y);
      history = {
        ...beforeInteraction,
        present: {
          ...beforeInteraction.present,
          effects: beforeInteraction.present.effects.map((item) => item.id === effect.id ? nextEffect : item)
        }
      };
      renderInspector();
      drawPreview();
    };
    const end = (pointerEvent) => {
      document.removeEventListener("pointermove", move);
      document.removeEventListener("pointerup", end);
      document.removeEventListener("pointercancel", end);
      elements.canvas.classList.remove("is-manipulating-overlay");
      if (moved) {
        history = commitHistory(beforeInteraction, normalizeProject(history.present));
        scheduleSave();
      }
      render();
      updateOverlayCursor(pointerEvent);
    };

    document.addEventListener("pointermove", move);
    document.addEventListener("pointerup", end, { once: true });
    document.addEventListener("pointercancel", end, { once: true });
  }

  function updateOverlayCursor(event) {
    if (elements.canvas.classList.contains("is-manipulating-overlay")) return;
    const point = previewPointFromEvent(event);
    const activeEffects = history.present.effects
      .filter((effect) => currentTime >= effect.start && currentTime <= effect.start + effect.duration);
    const selectedEffect = selected?.type === "effect"
      ? activeEffects.find((effect) => effect.id === selected.id)
      : null;
    const handle = selectedEffect ? overlayHandleAtPoint(selectedEffect, point) : null;
    const effect = [...activeEffects].reverse().find((candidate) => overlayEffectContainsPoint(candidate, point.x, point.y));
    elements.canvas.style.cursor = handle ? overlayHandleCursor(handle) : effect ? "move" : "default";
  }

  function previewPointFromEvent(event) {
    const rectangle = elements.canvas.getBoundingClientRect();

    return {
      x: Math.max(0, Math.min(100, (event.clientX - rectangle.left) / Math.max(1, rectangle.width) * 100)),
      y: Math.max(0, Math.min(100, (event.clientY - rectangle.top) / Math.max(1, rectangle.height) * 100))
    };
  }

  function overlayHandleAtPoint(effect, point) {
    const bounds = overlayEffectBounds(effect);
    const rectangle = elements.canvas.getBoundingClientRect();
    const radiusX = 11 / Math.max(1, rectangle.width) * 100;
    const radiusY = 11 / Math.max(1, rectangle.height) * 100;
    const handles = {
      nw: [bounds.left, bounds.top],
      n: [(bounds.left + bounds.right) / 2, bounds.top],
      ne: [bounds.right, bounds.top],
      e: [bounds.right, (bounds.top + bounds.bottom) / 2],
      se: [bounds.right, bounds.bottom],
      s: [(bounds.left + bounds.right) / 2, bounds.bottom],
      sw: [bounds.left, bounds.bottom],
      w: [bounds.left, (bounds.top + bounds.bottom) / 2]
    };

    return Object.entries(handles).find(([, [x, y]]) => (
      Math.abs(point.x - x) <= radiusX && Math.abs(point.y - y) <= radiusY
    ))?.[0] || null;
  }

  function overlayHandleCursor(handle) {
    if (["nw", "se"].includes(handle)) return "nwse-resize";
    if (["ne", "sw"].includes(handle)) return "nesw-resize";
    if (["n", "s"].includes(handle)) return "ns-resize";

    return "ew-resize";
  }

  function togglePlayback() {
    if (playing) return stopPlayback();
    if (!history.present.duration) return;
    if (mediaPool) {
      previewAudioContext ||= new AudioContext();
      connectProjectAudio(history.present, mediaPool, previewAudioContext, previewAudioContext.destination);
      previewAudioContext.resume().catch(() => notify("تعذر تشغيل الصوت في هذا المتصفح.", true));
    }
    if (currentTime >= history.present.duration) currentTime = 0;
    playing = true;
    playbackStartedAt = performance.now();
    playbackStartTime = currentTime;
    elements.play.innerHTML = '<i class="fa-solid fa-pause"></i>';
    elements.play.setAttribute("aria-label", "إيقاف مؤقت");
    playbackFrame = requestAnimationFrame(playbackTick);
  }

  function playbackTick(timestamp) {
    if (!playing) return;
    currentTime = Math.min(history.present.duration, playbackStartTime + (timestamp - playbackStartedAt) / 1000);
    updatePlaybackTime();
    updatePlayhead();
    drawPreview();
    if (currentTime >= history.present.duration) return stopPlayback();
    playbackFrame = requestAnimationFrame(playbackTick);
  }

  function stopPlayback(redraw = true) {
    playing = false;
    cancelAnimationFrame(playbackFrame);
    mediaPool?.items.forEach(({ element }) => element instanceof HTMLMediaElement && element.pause());
    elements.play.innerHTML = '<i class="fa-solid fa-play"></i>';
    elements.play.setAttribute("aria-label", "تشغيل");
    if (redraw) drawPreview();
  }

  function seek(time) {
    stopPlayback(false);
    setPlayheadTime(time);
  }

  function setPlayheadTime(time) {
    currentTime = Math.max(0, Math.min(history.present.duration, Number(time) || 0));
    updatePlaybackTime();
    updatePlayhead();
    drawPreview();
  }

  function seekFromPointer(event) {
    if (event.target.closest("[data-clip-id], [data-effect-id], [data-caption-id], .screen-recorder-playhead")) return;
    if (!event.target.closest(".screen-recorder-ruler, .screen-recorder-track-row, .screen-recorder-tracks")) return;
    beginPlayheadScrub(event, false);
  }

  function beginPlayheadScrub(event, preserveGrabOffset = true) {
    if (event.button !== 0) return;
    event.preventDefault();
    event.stopPropagation();
    const resumeAfterScrub = playing;
    stopPlayback(false);

    const rulerRectangle = elements.timelineRuler.getBoundingClientRect();
    const playheadRectangle = elements.playhead.getBoundingClientRect();
    const grabOffset = preserveGrabOffset
      ? event.clientX - (playheadRectangle.left + playheadRectangle.width / 2)
      : 0;
    const scrub = (pointerEvent) => {
      setPlayheadTime(timelineTimeFromPointer(
        pointerEvent.clientX,
        rulerRectangle.left,
        timelinePixelsPerSecond(),
        history.present.duration,
        grabOffset
      ));
    };
    const end = () => {
      elements.playhead.classList.remove("is-scrubbing");
      document.removeEventListener("pointermove", scrub);
      document.removeEventListener("pointerup", end);
      document.removeEventListener("pointercancel", end);
      if (shouldResumePlaybackAfterScrub(resumeAfterScrub, currentTime, history.present.duration)) togglePlayback();
      else drawPreview();
    };

    elements.playhead.classList.add("is-scrubbing");
    scrub(event);
    document.addEventListener("pointermove", scrub);
    document.addEventListener("pointerup", end, { once: true });
    document.addEventListener("pointercancel", end, { once: true });
  }

  function updatePlaybackTime() {
    elements.playbackTime.value = `${formatTime(currentTime)} / ${formatTime(history.present.duration)}`;
    const canSplitHere = Boolean(clipAtPlayhead(history.present, currentTime, selected?.type === "clip" ? selected.id : null));
    elements.split.disabled = !canSplitHere;
    elements.split.classList.toggle("is-ready", canSplitHere);
    elements.playhead.classList.toggle("is-split-ready", canSplitHere);
    elements.splitHint.classList.toggle("is-ready", canSplitHere);
    elements.splitHint.innerHTML = canSplitHere
      ? `<i class="fa-solid fa-check"></i><span>جاهز للتقسيم عند ${formatTime(currentTime)}</span>`
      : '<i class="fa-regular fa-hand-pointer"></i><span>انقر داخل المقطع في مكان التقسيم</span>';
    elements.split.title = canSplitHere
      ? "تقسيم التسجيل المتزامن عند المؤشر"
      : "انقر داخل المقطع في مكان التقسيم أولًا";
  }

  function updatePlayhead() {
    elements.playhead.style.left = `${currentTime * timelinePixelsPerSecond()}px`;
  }

  function handleTimelineSelection(event) {
    if (event.target.closest("[data-trim-edge]")) return;
    const target = event.target.closest("[data-clip-id], [data-effect-id], [data-caption-id]");
    if (!target) return;
    if (target.dataset.clipId) selected = { type: "clip", id: target.dataset.clipId };
    if (target.dataset.effectId) selected = { type: "effect", id: target.dataset.effectId };
    if (target.dataset.captionId) selected = { type: "caption", id: target.dataset.captionId };
    const start = Number(target.dataset.start || 0);
    const duration = target.dataset.clipId
      ? clipDuration(history.present.clips.find((clip) => clip.id === target.dataset.clipId))
      : target.dataset.effectId
        ? history.present.effects.find((effect) => effect.id === target.dataset.effectId)?.duration || 0
        : (() => {
            const caption = history.present.captions.find((item) => item.id === target.dataset.captionId);
            return caption ? caption.end - caption.start : 0;
          })();
    const rulerRectangle = elements.timelineRuler.getBoundingClientRect();
    const clickedTime = timelineTimeFromPointer(
      event.clientX,
      rulerRectangle.left,
      timelinePixelsPerSecond(),
      history.present.duration
    );
    seek(timelineSelectionTime(start, duration, clickedTime));
    app.classList.remove("is-inspector-collapsed");
    setMobilePanel("inspector");
    render();
  }

  function beginTimelineDrag(event) {
    if (event.button !== 0) return;
    const target = event.target.closest("[data-clip-id], [data-effect-id], [data-caption-id]");
    if (!target) return;
    const trimHandle = event.target.closest("[data-trim-edge]");
    if (trimHandle && target.dataset.clipId) {
      beginClipTrim(event, target.dataset.clipId, trimHandle.dataset.trimEdge);
      return;
    }
    const type = target.dataset.clipId ? "clip" : target.dataset.effectId ? "effect" : "caption";
    const id = target.dataset.clipId || target.dataset.effectId || target.dataset.captionId;
    const beforeDrag = history;
    const originalStart = Number(target.dataset.start || 0);
    const startedAtX = event.clientX;
    let moved = false;
    event.preventDefault();
    stopPlayback();
    selected = { type, id };
    app.classList.remove("is-inspector-collapsed");

    const move = (pointerEvent) => {
      const delta = (pointerEvent.clientX - startedAtX) / timelinePixelsPerSecond();
      if (!moved && Math.abs(pointerEvent.clientX - startedAtX) < 3) return;
      moved = true;
      const start = snapTimelineTime(beforeDrag.present, type, id, originalStart + delta);
      const project = moveTimelineItem(beforeDrag.present, type, id, start);
      history = { ...beforeDrag, present: normalizeProject(project) };
      renderTimeline();
      drawPreview();
    };
    const end = () => {
      document.removeEventListener("pointermove", move);
      document.removeEventListener("pointerup", end);
      document.removeEventListener("pointercancel", end);
      if (!moved) return;
      history = commitHistory(beforeDrag, history.present);
      selected = { type, id };
      scheduleSave();
      render();
    };

    document.addEventListener("pointermove", move);
    document.addEventListener("pointerup", end, { once: true });
    document.addEventListener("pointercancel", end, { once: true });
  }

  function beginClipTrim(event, clipId, edge) {
    const originalClip = history.present.clips.find((clip) => clip.id === clipId);
    if (!originalClip) return;

    const beforeTrim = history;
    const startedAtX = event.clientX;
    let moved = false;
    event.preventDefault();
    event.stopPropagation();
    stopPlayback();
    selected = { type: "clip", id: clipId };
    app.classList.remove("is-inspector-collapsed");

    const move = (pointerEvent) => {
      const delta = (pointerEvent.clientX - startedAtX) / timelinePixelsPerSecond();
      if (!moved && Math.abs(pointerEvent.clientX - startedAtX) < 2) return;
      moved = true;
      history = {
        ...beforeTrim,
        present: trimLinkedClipEdges(beforeTrim.present, clipId, edge, delta)
      };
      currentTime = Math.min(currentTime, history.present.duration);
      renderTimeline();
      renderInspector();
      updatePlaybackTime();
      drawPreview();
    };
    const end = () => {
      document.removeEventListener("pointermove", move);
      document.removeEventListener("pointerup", end);
      document.removeEventListener("pointercancel", end);
      if (!moved) return;
      history = commitHistory(beforeTrim, history.present);
      scheduleSave();
      render();
    };

    document.addEventListener("pointermove", move);
    document.addEventListener("pointerup", end, { once: true });
    document.addEventListener("pointercancel", end, { once: true });
  }

  function moveTimelineItem(project, type, id, start) {
    if (type === "clip") return updateClip(project, id, { start });
    if (type === "effect") {
      return { ...project, effects: project.effects.map((effect) => effect.id === id ? { ...effect, start } : effect) };
    }

    return { ...project, captions: project.captions.map((caption) => {
      if (caption.id !== id) return caption;
      const duration = caption.end - caption.start;

      return { ...caption, start, end: start + duration };
    }) };
  }

  function snapTimelineTime(project, type, id, rawStart) {
    const itemDuration = type === "clip"
      ? clipDuration(project.clips.find((clip) => clip.id === id))
      : type === "effect"
        ? project.effects.find((effect) => effect.id === id)?.duration || 0
        : (() => {
            const caption = project.captions.find((item) => item.id === id);
            return caption ? caption.end - caption.start : 0;
          })();
    const bounded = Math.max(0, Math.min(3600 - itemDuration, Number(rawStart) || 0));
    if (elements.snapping.getAttribute("aria-pressed") !== "true") return bounded;
    const edges = [0, currentTime, ...project.markers.map((marker) => marker.time)];
    project.clips.filter((clip) => clip.id !== id).forEach((clip) => edges.push(clip.start, clip.start + clipDuration(clip)));
    project.effects.filter((effect) => effect.id !== id).forEach((effect) => edges.push(effect.start, effect.start + effect.duration));
    project.captions.filter((caption) => caption.id !== id).forEach((caption) => edges.push(caption.start, caption.end));
    const candidates = edges.flatMap((edge) => [edge, edge - itemDuration]).filter((value) => value >= 0);
    const closest = candidates.reduce((best, value) => Math.abs(value - bounded) < Math.abs(best - bounded) ? value : best, Math.round(bounded * 10) / 10);

    return Math.abs(closest - bounded) <= 0.18 ? closest : Math.round(bounded * 10) / 10;
  }

  function handleInspectorInput(event) {
    if (!selected) return;
    const input = event.target;
    if (selected.type === "clip") {
      if (input.dataset.clipField) {
        const value = input.type === "checkbox" ? input.checked : Number(input.value);
        history = commitHistory(history, updateClip(history.present, selected.id, { [input.dataset.clipField]: value }));
      } else if (input.dataset.transformField) {
        const value = input.tagName === "SELECT" ? input.value : Number(input.value);
        history = commitHistory(history, updateClip(history.present, selected.id, { transform: { [input.dataset.transformField]: value } }));
      }
    } else if (selected.type === "effect") {
      const field = input.dataset.effectField;
      if (!field) return;
      const value = input.type === "number" || input.type === "range" ? Number(input.value) : input.value;
      history = commitHistory(history, { ...history.present, effects: history.present.effects.map((effect) => {
        if (effect.id !== selected.id) return effect;
        if (field !== "direction") return { ...effect, [field]: value };
        const wasVertical = ["up", "down"].includes(effect.direction);
        const isVertical = ["up", "down"].includes(value);

        return wasVertical === isVertical
          ? { ...effect, direction: value }
          : { ...effect, direction: value, width: effect.height, height: effect.width };
      }) });
    } else {
      const field = input.dataset.captionField;
      const styleField = input.dataset.captionStyleField;
      history = commitHistory(history, { ...history.present, captions: history.present.captions.map((caption) => {
        if (caption.id !== selected.id) return caption;
        if (styleField) return { ...caption, style: { ...caption.style, [styleField]: Number(input.value) } };
        return { ...caption, [field]: input.type === "number" ? Number(input.value) : input.value };
      }) });
    }
    scheduleSave();
    renderTimeline();
    drawPreview();
    elements.undo.disabled = !history.past.length;
    elements.redo.disabled = !history.future.length;
    currentTime = Math.min(currentTime, history.present.duration);
    updatePlaybackTime();
    if (input.type === "range" && input.nextElementSibling?.tagName === "OUTPUT") {
      input.nextElementSibling.value = input.dataset.clipField === "volume" ? `${Math.round(Number(input.value) * 100)}%` : input.value;
    }
  }

  function handleInspectorClick(event) {
    const button = event.target.closest("[data-add-keyframe]");
    if (!button || selected?.type !== "clip") return;
    const clip = history.present.clips.find((item) => item.id === selected.id);
    if (!clip || currentTime < clip.start || currentTime > clip.start + clipDuration(clip)) {
      notify("ضع مؤشر التشغيل داخل المقطع أولًا.", true);
      return;
    }
    const time = Math.max(0, currentTime - clip.start);
    const keyframe = { id: makeId("keyframe"), time, transform: structuredClone(clip.transform) };
    const keyframes = [...clip.keyframes.filter((item) => Math.abs(item.time - time) > 0.04), keyframe]
      .sort((first, second) => first.time - second.time);
    history = commitHistory(history, updateClip(history.present, clip.id, { keyframes }));
    scheduleSave();
    render();
    notify("تم تثبيت Keyframe للتكبير والموضع.");
  }

  function handleSourceDoubleClick(event) {
    const button = event.target.closest("[data-source-id]");
    if (!button) return;
    const source = history.present.sources.find((item) => item.id === button.dataset.sourceId);
    const trackType = ["microphone", "system-audio", "camera", "screen"].includes(source?.type) ? source.type : "screen";
    const track = history.present.tracks.find((item) => item.type === trackType);
    if (!source || !track) return;
    commit((project) => ({ ...project, clips: [...project.clips, createClip(source, track, project.duration)] }));
  }

  function handleTrackControl(event) {
    const button = event.target.closest("[data-track-mute]");
    if (button) toggleTrackMute(button.dataset.trackMute);
  }

  function toggleTrackMute(trackId) {
    commit((project) => ({ ...project, tracks: project.tracks.map((track) => track.id === trackId ? { ...track, muted: !track.muted } : track) }));
  }

  function updateTrackVolume(trackId, volume) {
    commit((project) => ({ ...project, tracks: project.tracks.map((track) => track.id === trackId ? { ...track, volume } : track) }));
  }

  function switchTool(tool) {
    setMobilePanel("library");
    selected = null;
    document.querySelectorAll("[data-editor-tool]").forEach((button) => {
      const active = button.dataset.editorTool === tool;
      button.classList.toggle("is-active", active);
      button.setAttribute("aria-pressed", String(active));
    });
    document.querySelectorAll("[data-tool-pane]").forEach((pane) => {
      const active = pane.dataset.toolPane === tool;
      pane.hidden = !active;
      pane.classList.toggle("is-active", active);
    });
    elements.libraryTitle.textContent = document.querySelector(`[data-editor-tool="${tool}"] span`)?.textContent || "الأدوات";
    app.classList.remove("is-library-collapsed");
    app.classList.add("is-inspector-collapsed");
    renderTimeline();
    renderInspector();
    drawPreview();
    requestAnimationFrame(updatePreviewScale);
  }

  async function openProjects() {
    if (busy || recordingSession) return;
    if (dirty && !await flushSave()) return;
    elements.projectsList.innerHTML = '<div class="screen-recorder-dialog-loading"><i class="fa-solid fa-spinner fa-spin"></i> جارٍ قراءة المشاريع المحلية…</div>';
    if (!elements.projectsDialog.open) elements.projectsDialog.showModal();
    let projects;
    try { projects = await listProjects(); }
    catch (_) {
      elements.projectsList.innerHTML = '<p role="alert">تعذر قراءة المشاريع. أغلق النافذة وحاول مجددًا.</p>';
      return;
    }
    elements.projectsList.innerHTML = projects.length ? projects.map((project) => `
      <article><span><i class="fa-solid fa-clapperboard"></i></span><div><strong>${escapeHtml(project.title)}</strong><small>${formatTime(project.duration)} · ${new Date(project.updatedAt).toLocaleString("ar")}</small></div><button type="button" data-open-project="${project.id}">فتح</button><button class="is-danger" type="button" data-delete-project="${project.id}" aria-label="حذف"><i class="fa-solid fa-trash"></i></button></article>`).join("")
      : '<div class="screen-recorder-dialog-empty"><i class="fa-regular fa-folder-open"></i><h3>لا توجد مشاريع محفوظة بعد</h3><p>ابدأ تسجيلًا جديدًا وسيُحفظ تلقائيًا هنا.</p></div>';
  }

  async function handleProjectLibraryAction(event) {
    const openButton = event.target.closest("[data-open-project]");
    const deleteButton = event.target.closest("[data-delete-project]");
    if (openButton) {
      if (dirty && !await flushSave()) return;
      const project = await loadProject(openButton.dataset.openProject);
      if (!project) return notify("تعذر فتح المشروع.", true);
      stopPlayback();
      history = createHistory(normalizeProject(project));
      selected = null;
      currentTime = 0;
      dirty = false;
      await refreshMediaPool();
      elements.projectsDialog.close();
      render();
      fitTimeline();
      notify("تم فتح المشروع المحلي.");
    }
    if (deleteButton) {
      const project = await loadProject(deleteButton.dataset.deleteProject);
      if (!confirm(`حذف مشروع «${project?.title || "المشروع"}» وملفاته المحلية؟ لا يمكن التراجع.`)) return;
      await deleteProject(deleteButton.dataset.deleteProject);
      if (history.present.id === deleteButton.dataset.deleteProject) {
        stopPlayback();
        window.clearTimeout(saveTimer);
        mediaPool?.dispose();
        mediaPool = null;
        await previewAudioContext?.close().catch(() => {});
        previewAudioContext = null;
        history = createHistory(createProject());
        selected = null;
        currentTime = 0;
        dirty = false;
        render();
      }
      await openProjects();
    }
  }

  async function openExport() {
    if (busy || recordingSession) return;
    if (!history.present.sources.length) return;
    stopPlayback();
    elements.export.disabled = true;
    try {
      const { detectExportCapabilities } = await loadExportModule();
      exportCapabilities = await detectExportCapabilities();
    } catch (_) {
      exportCapabilities = { webm: exportCapabilities.webm, mp4: false };
    } finally {
      elements.export.disabled = false;
    }
    elements.exportFormat.value = exportCapabilities.mp4 ? "mp4" : "webm";
    elements.exportFormat.querySelector('option[value="mp4"]').disabled = !exportCapabilities.mp4;
    elements.exportFormat.querySelector('option[value="webm"]').disabled = !exportCapabilities.webm;
    if (!exportCapabilities.webm && !exportCapabilities.mp4) return notify("لا يدعم هذا المتصفح التصدير. افتح الاستوديو في Chrome أو Edge حديث.", true);
    elements.exportQuality.value = history.present.exportPreset.quality;
    elements.exportAspect.value = history.present.settings.aspectRatio;
    elements.exportProgress.hidden = true;
    elements.confirmExport.disabled = false;
    updateExportSummary();
    elements.exportDialog.showModal();
  }

  function updateExportSummary() {
    const preset = currentExportPreset();
    const dimensions = exportDimensions(preset.quality, preset.aspectRatio);
    elements.exportTitle.textContent = history.present.title;
    elements.exportMeta.textContent = `${dimensions.width}×${dimensions.height} · 30fps · ${preset.format.toUpperCase()}`;
    elements.exportEstimate.textContent = formatBytes(estimateExportBytes(history.present.duration, preset));
  }

  async function runExport(event) {
    event.preventDefault();
    if (exportController) return;
    exportController = new AbortController();
    setBusy(true);
    const preset = currentExportPreset();
    elements.exportDialog.querySelectorAll("select").forEach((select) => { select.disabled = true; });
    elements.confirmExport.disabled = true;
    elements.exportProgress.hidden = false;
    updateExportProgress(0, "تجهيز المسارات…");

    try {
      const { exportProject } = await loadExportModule();
      await exportProject(structuredClone(history.present), preset, {
        controller: exportController,
        onProgress: (progress) => updateExportProgress(progress, preset.format === "mp4" && progress >= 0.72 ? "ترميز MP4…" : "إنشاء الفيديو محليًا…"),
        onStage: (stage) => updateExportProgress(stage === "converting" ? 0.72 : 0, stage === "converting" ? "ترميز MP4…" : "إنشاء الفيديو محليًا…")
      });
      updateExportProgress(1, "اكتمل التصدير");
      notify("اكتمل تصدير الفيديو إلى جهازك.");
      window.setTimeout(() => elements.exportDialog.close(), 900);
    } catch (error) {
      if (error?.name !== "AbortError") {
        const message = error.message || "تعذر تصدير الفيديو. أعد المحاولة.";
        updateExportProgress(0, message);
        notify(message, true);
      }
      else notify("أُلغي التصدير.");
    } finally {
      exportController = null;
      setBusy(false);
      elements.exportDialog.querySelectorAll("select").forEach((select) => { select.disabled = false; });
      elements.confirmExport.disabled = false;
    }
  }

  function updateExportProgress(progress, text) {
    const percent = Math.round(Math.max(0, Math.min(1, progress)) * 100);
    elements.exportProgressBar.style.width = `${percent}%`;
    elements.exportProgressText.value = `${percent}% · ${text}`;
  }

  function currentExportPreset() {
    return {
      format: elements.exportFormat.value,
      quality: elements.exportQuality.value,
      aspectRatio: elements.exportAspect.value,
      videoBitrate: config.exportPresets?.[elements.exportQuality.value]?.videoBitrate || 8_000_000,
      audioBitrate: config.audioBitrate || 192_000
    };
  }

  function scheduleSave() {
    dirty = true;
    revision += 1;
    elements.saveStatus.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جارٍ الحفظ محليًا…';
    const recoverySnapshot = structuredClone(history.present);
    journalSaveChain = saveChain = saveChain
      .then(() => saveProjectJournal(recoverySnapshot))
      .catch(() => {});
    window.clearTimeout(saveTimer);
    saveTimer = window.setTimeout(flushSave, 550);
  }

  async function flushSave() {
    window.clearTimeout(saveTimer);
    const snapshot = structuredClone(history.present);
    const savedRevision = revision;
    const journal = journalSaveChain;
    saveChain = saveChain.then(async () => {
      try {
        await journal;
        const saved = await saveProject({ ...snapshot, recoveryState: "clean" });
        if (history.present.id === saved.id && revision === savedRevision) {
          history.present.updatedAt = saved.updatedAt;
          history.present.recoveryState = "clean";
          dirty = false;
          elements.saveStatus.innerHTML = '<i class="fa-solid fa-shield-halved"></i> محفوظ محليًا فقط';
        }
        return true;
      } catch (_) {
        dirty = true;
        elements.saveStatus.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> تعذر الحفظ المحلي — حاول مجددًا';
        return false;
      }
    });
    return saveChain;
  }

  function handleKeyboardShortcuts(event) {
    if (document.querySelector("dialog[open]") || busy || recordingSession || event.altKey) return;
    const editing = ["INPUT", "TEXTAREA", "SELECT"].includes(event.target.tagName) || event.target.isContentEditable;
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "s") {
      event.preventDefault();
      flushSave();
      return;
    }
    if (editing) return;
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "z") {
      event.preventDefault();
      event.shiftKey ? redo() : undo();
    } else if (!editing && event.code === "Space") {
      event.preventDefault();
      togglePlayback();
    } else if (!editing && (event.key === "Delete" || event.key === "Backspace")) {
      event.preventDefault();
      deleteSelectedItem();
    } else if (!event.ctrlKey && !event.metaKey && event.key.toLowerCase() === "s") {
      splitSelectedClip();
    } else if (["ArrowLeft", "ArrowRight"].includes(event.key)) {
      event.preventDefault();
      stopPlayback();
      currentTime = Math.max(0, Math.min(history.present.duration, currentTime + (event.key === "ArrowRight" ? 1 : -1) * (event.shiftKey ? 1 : 1 / 30)));
      render();
    }
  }

  function updateModeCards() {
    document.querySelectorAll(".screen-recorder-mode-card").forEach((card) => card.classList.toggle("is-selected", card.querySelector("input").checked));
    const mode = document.querySelector('[name="recording_mode"]:checked')?.value;
    document.querySelectorAll('[name="recording_mode"]').forEach((radio) => { radio.disabled = radio.value !== "camera" && !capabilities.displayCapture; });
    if (!capabilities.displayCapture && mode !== "camera") {
      document.querySelector('[name="recording_mode"][value="camera"]').checked = true;
      updateModeCards();
      return;
    }
    elements.localFolderEnabled.closest("label").hidden = !("showDirectoryPicker" in window);
    elements.cameraSelect.closest("label").hidden = mode === "screen";
    elements.systemAudioEnabled.closest("label").hidden = mode === "camera";
    elements.start.innerHTML = mode === "camera"
      ? '<i class="fa-solid fa-circle"></i> بدء التسجيل'
      : '<i class="fa-solid fa-display"></i> اختيار الشاشة والمتابعة';
  }

  async function runCountdown(seconds) {
    if (seconds <= 0) return;
    elements.countdown.hidden = false;
    for (let remaining = seconds; remaining > 0; remaining -= 1) {
      elements.countdown.querySelector("strong").textContent = String(remaining);
      await new Promise((resolve) => window.setTimeout(resolve, 1000));
    }
    elements.countdown.hidden = true;
  }

  function updatePreviewScale() {
    const [aspectWidth, aspectHeight] = ASPECT_RATIOS[history.present.settings.aspectRatio] || ASPECT_RATIOS["16:9"];
    const viewportStyle = getComputedStyle(elements.previewViewport);
    const viewportWidth = Math.max(0, elements.previewViewport.clientWidth - parseFloat(viewportStyle.paddingLeft) - parseFloat(viewportStyle.paddingRight));
    const viewportHeight = Math.max(0, elements.previewViewport.clientHeight - parseFloat(viewportStyle.paddingTop) - parseFloat(viewportStyle.paddingBottom));
    const fittedWidth = Math.min(viewportWidth, viewportHeight * aspectWidth / aspectHeight, 1280);
    const zoom = Math.max(0.35, Number(elements.previewZoom.value) / 100);
    const width = fittedWidth * zoom;
    elements.canvasShell.style.width = `${width}px`;
    elements.canvasShell.style.height = `${width * aspectHeight / aspectWidth}px`;
  }

  function togglePreviewFocus() {
    const focused = !app.classList.contains("is-preview-focused");
    app.classList.toggle("is-preview-focused", focused);
    elements.previewFocus.setAttribute("aria-pressed", String(focused));
    elements.previewFocus.innerHTML = focused
      ? '<i class="fa-solid fa-compress"></i> العودة للمونتاج'
      : '<i class="fa-solid fa-expand"></i> معاينة كبيرة';
    requestAnimationFrame(updatePreviewScale);
  }

  function setMobilePanel(panel) {
    app.dataset.mobilePanel = panel;
    if (panel === "inspector") app.classList.remove("is-inspector-collapsed");
    document.querySelectorAll("button[data-mobile-panel]").forEach((button) => button.setAttribute("aria-pressed", String(button.dataset.mobilePanel === panel)));
  }

  function setBusy(value) {
    busy = value;
    app.dataset.busy = String(value);
    app.querySelectorAll(".screen-recorder-editor-shell, .screen-recorder-timeline, .screen-recorder-topbar, .screen-recorder-document-bar").forEach((element) => { element.inert = value; });
  }

  function showLivePreview(streams) {
    const screen = document.getElementById("screenRecorderLiveScreen");
    const camera = document.getElementById("screenRecorderLiveCamera");
    screen.srcObject = streams.get("display") || streams.get("camera") || null;
    camera.srcObject = streams.has("display") ? streams.get("camera") || null : null;
    camera.hidden = !camera.srcObject;
    screen.play().catch(() => {});
    if (camera.srcObject) camera.play().catch(() => {});
    document.getElementById("screenRecorderLivePreview").hidden = false;
    document.getElementById("screenRecorderLiveStatus").textContent = "جارٍ التسجيل";
    elements.mute.disabled = !streams.has("microphone");
    elements.mute.classList.remove("is-muted");
    elements.mute.innerHTML = '<i class="fa-solid fa-microphone"></i>';
    elements.mute.setAttribute("aria-pressed", "false");
    setMobilePanel("preview");
  }

  function hideLivePreview() {
    document.getElementById("screenRecorderLivePreview").hidden = true;
    for (const id of ["screenRecorderLiveScreen", "screenRecorderLiveCamera"]) document.getElementById(id).srcObject = null;
  }

  async function newProject() {
    if (busy || recordingSession || exportController) return;
    document.getElementById("screenRecorderFileMenu").open = false;
    if (!await flushSave()) return notify("تعذر حفظ المشروع الحالي. أعد المحاولة قبل بدء مشروع جديد.", true);
    stopPlayback();
    mediaPool?.dispose();
    mediaPool = null;
    await previewAudioContext?.close().catch(() => {});
    previewAudioContext = null;
    history = createHistory(createProject());
    currentTime = 0;
    selected = null;
    app.classList.add("is-inspector-collapsed");
    setMobilePanel("preview");
    render();
    notify("مشروع جديد جاهز. المشروع السابق موجود في «مشاريعي».");
  }

  function fitTimeline() {
    elements.timelineZoom.value = String(Math.max(1, Math.min(240, (elements.timelineScroll.clientWidth - 40) / Math.max(5, history.present.duration) * 2.5)));
    elements.timelineScroll.scrollLeft = 0;
    renderTimeline();
  }

  function renderStorageStatus() {
    if (!storageStatus.supported) {
      elements.storageStatus.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i><span>التخزين المحلي المتقدم غير مدعوم في هذا المتصفح.</span>';
      elements.storageStatus.classList.add("is-error");
      return;
    }
    const available = Math.max(0, storageStatus.quota - storageStatus.usage);
    elements.storageStatus.innerHTML = `<i class="fa-solid fa-hard-drive"></i><span>${formatBytes(available)} متاحة تقريبًا · ${storageStatus.persisted ? "تخزين دائم" : "تخزين المتصفح"}</span>`;
  }

  function setColorSwatches() {
    document.querySelectorAll("[data-background-color] span").forEach((swatch) => {
      swatch.style.setProperty("--swatch", swatch.parentElement.dataset.backgroundColor);
    });
  }

  function notify(message, error = false) {
    window.clearTimeout(toastTimer);
    elements.toast.textContent = message;
    elements.toast.classList.toggle("is-error", error);
    elements.toast.classList.add("is-visible");
    toastTimer = window.setTimeout(() => elements.toast.classList.remove("is-visible"), 4200);
  }

  function timelinePixelsPerSecond() {
    return Math.max(0.05, Number(elements.timelineZoom.value) / 2.5);
  }

  function timelineClipTemplate(clip, track, pixelsPerSecond) {
    const source = history.present.sources.find((item) => item.id === clip.sourceId);
    const active = selected?.type === "clip" && linkedClipIds(history.present, selected.id).includes(clip.id);
    const splitTarget = currentTime > clip.start + 0.05 && currentTime < clip.start + clipDuration(clip) - 0.05;
    const trimHandles = '<i class="screen-recorder-trim-handle is-start" data-trim-edge="start" title="اسحب لقص البداية وإغلاق الفراغ"></i><i class="screen-recorder-trim-handle is-end" data-trim-edge="end" title="اسحب لقص النهاية وإغلاق الفراغ"></i>';
    return `<button class="screen-recorder-timeline-clip is-${track.type}${active ? " is-selected" : ""}${splitTarget ? " is-split-target" : ""}" type="button" data-clip-id="${clip.id}" data-start="${clip.start}" style="--clip-start:${clip.start * pixelsPerSecond}px;--clip-width:${Math.max(24, clipDuration(clip) * pixelsPerSecond)}px">${trimHandles}<i class="fa-solid ${sourceIcon(source?.type)}"></i><span>${escapeHtml(source?.name || track.label)}</span></button>`;
  }

  function timelineEffectTemplate(effect, pixelsPerSecond) {
    const active = selected?.type === "effect" && selected.id === effect.id;
    return `<button class="screen-recorder-timeline-clip is-overlay${active ? " is-selected" : ""}" type="button" data-effect-id="${effect.id}" data-start="${effect.start}" style="--clip-start:${effect.start * pixelsPerSecond}px;--clip-width:${Math.max(24, effect.duration * pixelsPerSecond)}px"><i class="fa-solid fa-wand-magic-sparkles"></i><span>${escapeHtml(effect.text || effect.type)}</span></button>`;
  }

  function timelineCaptionTemplate(caption, pixelsPerSecond) {
    const active = selected?.type === "caption" && selected.id === caption.id;
    return `<button class="screen-recorder-timeline-clip is-captions${active ? " is-selected" : ""}" type="button" data-caption-id="${caption.id}" data-start="${caption.start}" style="--clip-start:${caption.start * pixelsPerSecond}px;--clip-width:${Math.max(24, (caption.end - caption.start) * pixelsPerSecond)}px"><i class="fa-solid fa-closed-captioning"></i><span>${escapeHtml(caption.text)}</span></button>`;
  }
}

function populateSelect(select, devices, fallbackLabel) {
  const current = select.value;
  select.innerHTML = `<option value="">${fallbackLabel}</option>${devices.map((device, index) => `<option value="${escapeHtml(device.deviceId)}">${escapeHtml(device.label || `${fallbackLabel} ${index + 1}`)}</option>`).join("")}`;
  if ([...select.options].some((option) => option.value === current)) select.value = current;
}

async function readMediaMetadata(file) {
  if (file.type.startsWith("image/")) {
    return new Promise((resolve, reject) => {
      const image = new Image();
      const url = URL.createObjectURL(file);
      image.onload = () => { resolve({ duration: 5, width: image.naturalWidth, height: image.naturalHeight }); URL.revokeObjectURL(url); };
      image.onerror = () => { reject(new Error("ملف الصورة غير قابل للقراءة.")); URL.revokeObjectURL(url); };
      image.src = url;
    });
  }

  const { Input, BlobSource, ALL_FORMATS } = await import("mediabunny");
  const input = new Input({ source: new BlobSource(file), formats: ALL_FORMATS });
  try {
    const duration = await input.computeDuration();
    if (!Number.isFinite(duration) || duration <= 0 || duration > 3600) throw new Error("اختر ملفًا صالحًا مدته لا تتجاوز 60 دقيقة.");
    const video = await input.getPrimaryVideoTrack();
    const audio = await input.getPrimaryAudioTrack();
    if (!video && !audio) throw new Error("لا يحتوي الملف على فيديو أو صوت قابل للقراءة.");
    return { duration, width: video?.displayWidth || 0, height: video?.displayHeight || 0 };
  } finally { input.dispose(); }
}

function sourceIcon(type) {
  return { screen: "fa-display", camera: "fa-camera", microphone: "fa-microphone", "system-audio": "fa-volume-high", image: "fa-image", media: "fa-film" }[type] || "fa-file-video";
}

function trackIcon(type) {
  return { overlay: "fa-layer-group", camera: "fa-camera", screen: "fa-display", microphone: "fa-microphone", "system-audio": "fa-volume-high", captions: "fa-closed-captioning" }[type] || "fa-film";
}

function formatTimelineLabel(seconds) {
  if (seconds >= 3600) return formatTime(seconds);
  const minutes = Math.floor(seconds / 60);
  const remaining = Math.floor(seconds % 60);
  return `${String(minutes).padStart(2, "0")}:${String(remaining).padStart(2, "0")}`;
}

function formatBytes(bytes) {
  const value = Math.max(0, Number(bytes) || 0);
  if (value < 1024) return `${value} B`;
  if (value < 1024 ** 2) return `${(value / 1024).toFixed(1)} KB`;
  if (value < 1024 ** 3) return `${(value / 1024 ** 2).toFixed(1)} MB`;
  return `${(value / 1024 ** 3).toFixed(1)} GB`;
}

function downloadText(content, fileName, type) {
  const url = URL.createObjectURL(new Blob([content], { type }));
  const anchor = document.createElement("a");
  anchor.href = url;
  anchor.download = fileName;
  anchor.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}

function captureErrorMessage(error) {
  if (error?.name === "NotReadableError") return "المصدر الذي اخترته غير قابل للقراءة أو تستخدمه أداة أخرى.";
  if (error?.name === "NotFoundError") return "لم نعثر على كاميرا أو ميكروفون متاح.";
  if (error?.name === "OverconstrainedError") return "الجهاز لا يدعم إعدادات الجودة المطلوبة. جرّب 720p.";
  return error?.message || "تعذر بدء التسجيل.";
}

function escapeHtml(value) {
  const span = document.createElement("span");
  span.textContent = String(value ?? "");
  return span.innerHTML;
}
