import {
  ALL_FORMATS,
  BlobSource,
  BufferTarget,
  Conversion,
  Input,
  Mp4OutputFormat,
  Output,
  StreamTarget
} from "mediabunny";
import { exportDimensions, normalizeExportPreset } from "./state.js";
import { createTemporaryWriter, getSourceFile, removeTemporaryFile } from "./storage.js";
import { connectProjectAudio, drawProjectFrame, ProjectMediaPool, syncMediaAtTime, waitForPendingVisualFrames } from "./renderer.js";

export async function detectExportCapabilities() {
  const result = { webm: ["video/webm;codecs=vp9,opus", "video/webm;codecs=vp8,opus", "video/webm"].some((type) => MediaRecorder.isTypeSupported(type)), mp4: false };
  if (!("VideoEncoder" in globalThis) || !("AudioEncoder" in globalThis)) return result;

  const [video, audio] = await Promise.all([
    VideoEncoder.isConfigSupported({ codec: "avc1.42001f", width: 1280, height: 720, bitrate: 4_000_000, framerate: 30 }).catch(() => null),
    AudioEncoder.isConfigSupported({ codec: "mp4a.40.2", sampleRate: 48_000, numberOfChannels: 2, bitrate: 192_000 }).catch(() => null)
  ]);
  result.mp4 = Boolean(result.webm && video?.supported && audio?.supported);

  return result;
}

export async function exportProject(project, preset, callbacks = {}) {
  const normalizedPreset = normalizeExportPreset(preset);
  const controller = callbacks.controller || new AbortController();
  const dimensions = exportDimensions(normalizedPreset.quality, normalizedPreset.aspectRatio);
  const fileName = `${safeFileName(project.title)}.${normalizedPreset.format}`;
  const fileHandle = await chooseExportFile(fileName, normalizedPreset.format);
  const temporaryName = `render-${Date.now()}.webm`;

  try {
    controller.signal.throwIfAborted();
    await document.fonts.ready;
    callbacks.onStage?.("rendering");
    const compositeFile = await renderProjectToWebM(project, dimensions, temporaryName, {
      signal: controller.signal,
      videoBitrate: normalizedPreset.videoBitrate,
      audioBitrate: normalizedPreset.audioBitrate,
      onProgress: (progress) => callbacks.onProgress?.(progress * (normalizedPreset.format === "mp4" ? 0.72 : 1))
    });
    controller.signal.throwIfAborted();
    if (!compositeFile.size) throw new Error("لم ينتج المتصفح فيديو صالحًا. أعد المحاولة أو استخدم متصفحًا آخر.");
    if (normalizedPreset.format === "webm") {
      await writeFile(compositeFile, fileHandle, fileName);
      callbacks.onProgress?.(1);
      return { format: "webm", fileName, bytes: compositeFile.size };
    }

    callbacks.onStage?.("converting");
    const result = await convertToMp4(compositeFile, fileHandle, fileName, dimensions, normalizedPreset, {
      signal: controller.signal,
      onProgress: (progress) => callbacks.onProgress?.(0.72 + progress * 0.28)
    });
    callbacks.onProgress?.(1);

    return result;
  } finally {
    await removeTemporaryFile(project.id, temporaryName);
  }
}

async function renderProjectToWebM(project, dimensions, temporaryName, options) {
  if (!project.duration) throw new Error("لا يحتوي المشروع على مدة قابلة للتصدير.");
  const canvas = document.createElement("canvas");
  canvas.width = dimensions.width;
  canvas.height = dimensions.height;
  const mediaPool = await new ProjectMediaPool(project, (source) => getSourceFile(project.id, source.path)).load();
  const audioContext = new AudioContext({ sampleRate: 48_000 });
  const destination = audioContext.createMediaStreamDestination();
  const silence = audioContext.createConstantSource();
  silence.offset.value = 0;
  silence.connect(destination);
  silence.start();
  connectProjectAudio(project, mediaPool, audioContext, destination);
  const canvasStream = canvas.captureStream(30);
  destination.stream.getAudioTracks().forEach((track) => canvasStream.addTrack(track));
  const mimeType = ["video/webm;codecs=vp9,opus", "video/webm;codecs=vp8,opus", "video/webm"]
    .find((candidate) => MediaRecorder.isTypeSupported(candidate)) || "video/webm";
  const recorder = new MediaRecorder(canvasStream, {
    mimeType,
    videoBitsPerSecond: options.videoBitrate,
    audioBitsPerSecond: options.audioBitrate
  });
  const writer = await createTemporaryWriter(project.id, temporaryName);
  let writeChain = Promise.resolve();
  let writeError = null;

  recorder.addEventListener("dataavailable", (event) => {
    if (event.data?.size) writeChain = writeChain.then(() => writer.write(event.data)).catch((error) => { writeError = error; });
  });
  const stopped = new Promise((resolve, reject) => {
    recorder.addEventListener("stop", async () => {
      try {
        await writeChain;
        if (writeError) throw writeError;
        resolve(await writer.close());
      } catch (error) {
        reject(error);
      }
    }, { once: true });
    recorder.addEventListener("error", (event) => reject(event.error || new Error("تعذر إنشاء ملف التصدير.")), { once: true });
  });
  stopped.catch(() => {});

  try {
    await audioContext.resume();
    syncMediaAtTime(project, mediaPool, 0, false);
    await waitForPendingVisualFrames(mediaPool);
    drawProjectFrame(canvas, project, mediaPool, 0);
    syncMediaAtTime(project, mediaPool, 0, true);
    recorder.start(2000);
    let startedAt = performance.now();

    while (true) {
      if (writeError) throw writeError;
      if (options.signal?.aborted) throw new DOMException("Export canceled", "AbortError");
      const time = Math.min(project.duration, (performance.now() - startedAt) / 1000);
      const syncState = syncMediaAtTime(project, mediaPool, time, true);
      if (syncState.visualFramePending) {
        const stalledAt = performance.now();
        await changeRecorderState(recorder, "pause");
        syncMediaAtTime(project, mediaPool, time, false);
        await waitForPendingVisualFrames(mediaPool);
        drawProjectFrame(canvas, project, mediaPool, time);
        syncMediaAtTime(project, mediaPool, time, true);
        await changeRecorderState(recorder, "resume");
        startedAt += performance.now() - stalledAt;
      }
      drawProjectFrame(canvas, project, mediaPool, time);
      options.onProgress?.(Math.min(1, time / project.duration));
      if (time >= project.duration) break;
      await nextAnimationFrame();
    }

    recorder.stop();
    return await stopped;
  } catch (error) {
    if (recorder.state !== "inactive") {
      recorder.stop();
      await stopped.catch(() => {});
    } else {
      await writer.abort(error).catch(() => {});
    }
    throw error;
  } finally {
    await writer.abort().catch(() => {});
    mediaPool.dispose();
    silence.stop();
    canvasStream.getTracks().forEach((track) => track.stop());
    await audioContext.close().catch(() => {});
  }
}

function changeRecorderState(recorder, action) {
  const targetState = action === "pause" ? "paused" : "recording";
  if ((action === "pause" && recorder.state !== "recording") || (action === "resume" && recorder.state !== "paused")) {
    return Promise.resolve();
  }

  return new Promise((resolve) => {
    let settled = false;
    const finish = () => {
      if (settled) return;
      settled = true;
      window.clearTimeout(timer);
      recorder.removeEventListener(action, finish);
      resolve();
    };
    const timer = window.setTimeout(finish, 300);
    recorder.addEventListener(action, finish, { once: true });
    recorder[action]();
    if (recorder.state === targetState) window.queueMicrotask(finish);
  });
}

async function convertToMp4(file, fileHandle, fileName, dimensions, preset, options) {
  const input = new Input({ source: new BlobSource(file), formats: ALL_FORMATS });
  let output;
  let bufferTarget;

  if (fileHandle) {
    const writable = await fileHandle.createWritable();
    output = new Output({ format: new Mp4OutputFormat(), target: new StreamTarget(writable, { chunked: true }) });
  } else {
    bufferTarget = new BufferTarget();
    output = new Output({ format: new Mp4OutputFormat(), target: bufferTarget });
  }

  let conversion;
  const abortHandler = () => conversion?.cancel().catch(() => {});
  try {
    options.signal?.throwIfAborted();
    conversion = await Conversion.init({
      input,
      output,
      tracks: "primary",
      video: { codec: "avc", width: dimensions.width, height: dimensions.height, fit: "contain", bitrate: preset.videoBitrate, forceTranscode: true },
      audio: { codec: "aac", bitrate: preset.audioBitrate, forceTranscode: true },
      copy: false,
      showWarnings: false
    });

    if (!conversion.isValid) throw new Error("لا يدعم هذا الجهاز ترميز MP4 المطلوب. جرّب WebM.");
    conversion.onProgress = (progress) => options.onProgress?.(progress);
    options.signal?.addEventListener("abort", abortHandler, { once: true });
    options.signal?.throwIfAborted();
    await conversion.execute();
    options.signal?.throwIfAborted();
  } catch (error) {
    await output.cancel().catch(() => {});
    if (options.signal?.aborted) throw new DOMException("Export canceled", "AbortError");
    throw error;
  } finally {
    options.signal?.removeEventListener("abort", abortHandler);
    input.dispose();
  }

  if (!fileHandle && bufferTarget?.buffer) {
    downloadBlob(new Blob([bufferTarget.buffer], { type: "video/mp4" }), fileName);
  }

  return { format: "mp4", fileName, bytes: bufferTarget?.buffer?.byteLength || 0 };
}

async function chooseExportFile(fileName, format) {
  if (!("showSaveFilePicker" in window)) return null;

  return window.showSaveFilePicker({
    id: "mo3alem-screen-recorder-export",
    suggestedName: fileName,
    types: [{
      description: format === "mp4" ? "فيديو MP4" : "فيديو WebM",
      accept: { [format === "mp4" ? "video/mp4" : "video/webm"]: [`.${format}`] }
    }]
  });
}

async function writeFile(file, fileHandle, fileName) {
  if (fileHandle) {
    const writable = await fileHandle.createWritable();
    await file.stream().pipeTo(writable);
    return;
  }

  const downloadable = new Blob([await file.arrayBuffer()], { type: file.type || "video/webm" });
  downloadBlob(downloadable, fileName);
}

function downloadBlob(blob, fileName) {
  const url = URL.createObjectURL(blob);
  const anchor = document.createElement("a");
  anchor.href = url;
  anchor.download = fileName;
  anchor.click();
  window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

function nextAnimationFrame() {
  return new Promise((resolve) => requestAnimationFrame(resolve));
}

function safeFileName(value) {
  const normalized = String(value || "mo3alem-video").trim().replace(/[\\/:*?"<>|]+/g, "-");

  return normalized.slice(0, 100) || "mo3alem-video";
}
