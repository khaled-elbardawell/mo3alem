import { clipDuration, overlayEffectBounds } from "./state.js";

export class ProjectMediaPool {
  constructor(project, fileResolver, onFrameReady = () => {}) {
    this.project = project;
    this.fileResolver = fileResolver;
    this.onFrameReady = onFrameReady;
    this.items = new Map();
  }

  async load() {
    const results = await Promise.allSettled(this.project.sources.map(async (source) => {
      const file = await this.fileResolver(source).catch(() => null);
      if (!file) throw new Error(`ملف «${source.name}» غير موجود في التخزين المحلي. أعد استيراده قبل التصدير.`);
      const url = URL.createObjectURL(file);
      let element;

      if (source.type === "image" || source.mimeType.startsWith("image/")) {
        element = new Image();
        element.src = url;
      } else if (source.type === "microphone" || source.type === "system-audio" || source.mimeType.startsWith("audio/")) {
        element = new Audio(url);
        element.preload = "auto";
      } else {
        element = document.createElement("video");
        element.src = url;
        element.preload = "auto";
        element.playsInline = true;
        element.muted = source.type !== "media";
        element.addEventListener("loadeddata", () => this.onFrameReady(source.id));
        element.addEventListener("seeked", () => this.onFrameReady(source.id));
      }

      this.items.set(source.id, { source, file, url, element, connected: false });
      if (element instanceof HTMLImageElement) await element.decode();
      else await waitForMedia(element);
    }));
    const failure = results.find((result) => result.status === "rejected");
    if (failure) {
      this.dispose();
      throw failure.reason;
    }

    return this;
  }

  get(sourceId) {
    return this.items.get(sourceId) || null;
  }

  dispose() {
    this.items.forEach(({ url, element }) => {
      if (element instanceof HTMLMediaElement) {
        element.pause();
        element.removeAttribute("src");
        element.load();
      }
      URL.revokeObjectURL(url);
    });
    this.items.clear();
  }
}

export function syncMediaAtTime(project, mediaPool, time, playing = false) {
  let visualFramePending = false;

  mediaPool.items.forEach((item, sourceId) => {
    if (!item?.element || item.element instanceof HTMLImageElement) return;
    const clip = project.clips.find((candidate) => candidate.sourceId === sourceId && isClipActive(candidate, time));

    if (!clip) {
      if (!item.element.paused) item.element.pause();
      if (item.gainNode) item.gainNode.gain.value = 0;
      item.activeClipId = null;
      return;
    }

    const track = project.tracks.find((candidate) => candidate.id === clip.trackId);
    const volume = clip.muted || track?.muted ? 0 : Math.min(2, clip.volume * (track?.volume ?? 1) * fadeGain(clip, time));
    if (item.gainNode) item.gainNode.gain.value = volume;
    else item.element.volume = Math.min(1, volume);
    const sourceTime = clip.in + (time - clip.start) * clip.speed;
    const clipChanged = item.activeClipId !== clip.id;
    if (clipChanged || Math.abs((item.element.currentTime || 0) - sourceTime) > (playing ? 0.3 : 0.04)) {
      item.element.currentTime = Math.max(0, sourceTime);
      if (item.element instanceof HTMLVideoElement) visualFramePending = true;
    }
    item.activeClipId = clip.id;
    if (item.element instanceof HTMLVideoElement && (item.element.seeking || item.element.readyState < HTMLMediaElement.HAVE_CURRENT_DATA)) visualFramePending = true;
    item.element.playbackRate = clip.speed;
    if (playing && item.element.paused) item.element.play().catch(() => {});
    if (!playing && !item.element.paused) item.element.pause();
  });

  return { visualFramePending };
}

export async function waitForPendingVisualFrames(mediaPool, timeout = 800) {
  const pending = [...mediaPool.items.values()]
    .map((item) => item?.element)
    .filter((element) => element instanceof HTMLVideoElement && (
      element.seeking || element.readyState < HTMLMediaElement.HAVE_CURRENT_DATA
    ));

  await Promise.all(pending.map((element) => waitForVisualFrame(element, timeout)));
}

export function connectProjectAudio(project, mediaPool, audioContext, destination) {
  const connections = [];

  project.clips.forEach((clip) => {
    const item = mediaPool.get(clip.sourceId);
    const source = project.sources.find((candidate) => candidate.id === clip.sourceId);
    if (!item?.element || !(item.element instanceof HTMLMediaElement) || !["microphone", "system-audio", "media"].includes(source?.type)) return;
    if (item.connected) return;

    const track = project.tracks.find((candidate) => candidate.id === clip.trackId);
    const mediaSource = audioContext.createMediaElementSource(item.element);
    const gain = audioContext.createGain();
    gain.gain.value = clip.muted || track?.muted ? 0 : Math.min(2, clip.volume * (track?.volume ?? 1));
    mediaSource.connect(gain).connect(destination);
    item.element.muted = false;
    item.connected = true;
    item.gainNode = gain;
    connections.push({ mediaSource, gain, item });
  });

  return connections;
}

export function drawProjectFrame(canvas, project, mediaPool, time, options = {}) {
  const context = canvas.getContext("2d", { alpha: true });
  const width = canvas.width;
  const height = canvas.height;
  context.save();
  context.clearRect(0, 0, width, height);
  if (project.settings.background !== "transparent") {
    context.fillStyle = project.settings.background || "#111827";
    context.fillRect(0, 0, width, height);
  }

  const screenClip = activeClipByType(project, "screen", time)
    || activeClipByType(project, "media", time);
  if (screenClip) drawScreen(context, canvas, project, mediaPool, screenClip, time, options);

  const cameraClip = activeClipByType(project, "camera", time);
  if (cameraClip) drawCamera(context, canvas, project, mediaPool, cameraClip, time);

  project.effects.filter((effect) => time >= effect.start && time <= effect.start + effect.duration)
    .forEach((effect) => drawEffect(context, canvas, effect));

  const caption = [...project.captions]
    .sort((first, second) => first.start - second.start)
    .find((item) => time >= item.start && time <= item.end);
  if (caption) drawCaption(context, canvas, caption);

  if (options.selectedEffectId) {
    const selected = project.effects.find((effect) => effect.id === options.selectedEffectId);
    if (selected && time >= selected.start && time <= selected.start + selected.duration) {
      drawSelection(context, canvas, selected);
    }
  }

  context.restore();
}

function drawScreen(context, canvas, project, mediaPool, clip, time) {
  const item = mediaPool.get(clip.sourceId);
  if (!item?.element || !mediaReady(item.element)) return;
  const transform = transformAtTime(clip, time);
  const padding = Math.round(project.settings.padding / 1920 * canvas.width);
  const x = padding;
  const y = padding;
  const width = canvas.width - padding * 2;
  const height = canvas.height - padding * 2;
  const radius = Math.round(project.settings.cornerRadius / 1920 * canvas.width);

  context.save();
  if (project.settings.shadow) {
    context.shadowColor = "rgba(0, 0, 0, 0.38)";
    context.shadowBlur = Math.max(12, canvas.width * 0.018);
    context.shadowOffsetY = Math.max(6, canvas.height * 0.012);
  }
  roundedRect(context, x, y, width, height, radius);
  if (project.settings.background !== "transparent") {
    context.fillStyle = "#020617";
    context.fill();
  }
  context.shadowColor = "transparent";
  context.clip();
  drawContainedMedia(context, item.element, x, y, width, height, transform);
  context.restore();
}

function drawCamera(context, canvas, project, mediaPool, clip, time) {
  const item = mediaPool.get(clip.sourceId);
  if (!item?.element || !mediaReady(item.element)) return;
  const transform = transformAtTime(clip, time);
  const size = Math.max(120, Math.min(canvas.width, canvas.height) * transform.scale);
  const x = canvas.width * transform.x / 100 - size / 2;
  const y = canvas.height * transform.y / 100 - size / 2;

  context.save();
  context.shadowColor = "rgba(0, 0, 0, 0.45)";
  context.shadowBlur = Math.max(10, canvas.width * 0.012);
  context.beginPath();
  if (transform.shape === "circle") context.arc(x + size / 2, y + size / 2, size / 2, 0, Math.PI * 2);
  else roundedRect(context, x, y, size, size * 0.75, Math.max(12, size * 0.08));
  context.clip();
  drawCoverMedia(context, item.element, x, y, size, transform.shape === "circle" ? size : size * 0.75);
  context.restore();

  context.save();
  context.strokeStyle = "rgba(255, 255, 255, 0.92)";
  context.lineWidth = Math.max(3, canvas.width * 0.003);
  context.beginPath();
  if (transform.shape === "circle") context.arc(x + size / 2, y + size / 2, size / 2, 0, Math.PI * 2);
  else roundedRect(context, x, y, size, size * 0.75, Math.max(12, size * 0.08));
  context.stroke();
  context.restore();
}

function drawEffect(context, canvas, effect) {
  const x = canvas.width * effect.x / 100;
  const y = canvas.height * effect.y / 100;
  const width = canvas.width * effect.width / 100;
  const height = canvas.height * effect.height / 100;
  context.save();
  context.globalAlpha = effect.opacity;
  context.translate(x, y);

  if (["text", "title", "callout"].includes(effect.type)) {
    if (effect.type === "callout") {
      context.fillStyle = effect.background;
      roundedRect(context, -width / 2, -height / 2, width, height, Math.min(24, height * 0.2));
      context.fill();
    }
    context.fillStyle = effect.color;
    context.font = `700 ${Math.max(18, effect.fontSize / 1920 * canvas.width)}px RB, sans-serif`;
    context.textAlign = "center";
    context.textBaseline = "middle";
    drawWrappedText(context, effect.text, 0, 0, width * 0.9, Math.max(28, effect.fontSize / 1920 * canvas.width * 1.3));
  } else if (effect.type === "blur") {
    context.fillStyle = "rgba(15, 23, 42, 0.82)";
    roundedRect(context, -width / 2, -height / 2, width, height, 16);
    context.fill();
    context.fillStyle = "rgba(255,255,255,.28)";
    for (let line = -height / 2; line < height / 2; line += 12) context.fillRect(-width / 2, line, width, 3);
  } else if (effect.type === "arrow") {
    const vertical = ["up", "down"].includes(effect.direction);
    const length = vertical ? height : width;
    const thickness = vertical ? width : height;
    const rotation = { left: 0, right: Math.PI, up: Math.PI / 2, down: -Math.PI / 2 }[effect.direction] || 0;
    context.rotate(rotation);
    context.strokeStyle = effect.background;
    context.fillStyle = effect.background;
    context.lineWidth = Math.max(8, canvas.width * 0.006);
    context.lineCap = "round";
    context.beginPath();
    context.moveTo(length / 2, 0);
    context.lineTo(-length / 2, 0);
    context.stroke();
    context.beginPath();
    context.moveTo(-length / 2, 0);
    context.lineTo(-length / 2 + thickness, -thickness / 2);
    context.lineTo(-length / 2 + thickness, thickness / 2);
    context.closePath();
    context.fill();
  } else {
    context.strokeStyle = effect.background;
    context.lineWidth = Math.max(6, canvas.width * 0.005);
    context.beginPath();
    if (effect.type === "circle") context.ellipse(0, 0, width / 2, height / 2, 0, 0, Math.PI * 2);
    else context.rect(-width / 2, -height / 2, width, height);
    context.stroke();
  }

  context.restore();
}

function drawCaption(context, canvas, caption) {
  const fontSize = Math.max(22, caption.style.fontSize / 1920 * canvas.width);
  const maximumWidth = canvas.width * 0.72;
  context.save();
  context.font = `700 ${fontSize}px RB, sans-serif`;
  const lines = wrapText(context, caption.text, maximumWidth);
  const lineHeight = fontSize * 1.42;
  const width = Math.min(maximumWidth + fontSize, Math.max(...lines.map((line) => context.measureText(line).width)) + fontSize * 1.4);
  const height = lines.length * lineHeight + fontSize * 0.65;
  const x = (canvas.width - width) / 2;
  const y = canvas.height - height - canvas.height * 0.07;
  context.globalAlpha = 0.9;
  context.fillStyle = caption.style.background;
  roundedRect(context, x, y, width, height, fontSize * 0.35);
  context.fill();
  context.globalAlpha = 1;
  context.fillStyle = caption.style.color;
  context.textAlign = "center";
  context.textBaseline = "middle";
  lines.forEach((line, index) => context.fillText(line, canvas.width / 2, y + fontSize * 0.55 + lineHeight * (index + 0.5)));
  context.restore();
}

function drawSelection(context, canvas, effect) {
  const bounds = overlayEffectBounds(effect);
  const x = canvas.width * bounds.left / 100;
  const y = canvas.height * bounds.top / 100;
  const width = canvas.width * bounds.width / 100;
  const height = canvas.height * bounds.height / 100;
  const handleSize = Math.max(18, canvas.width * 0.014);
  const handles = [
    [x, y], [x + width / 2, y], [x + width, y],
    [x + width, y + height / 2], [x + width, y + height],
    [x + width / 2, y + height], [x, y + height], [x, y + height / 2]
  ];
  context.save();
  context.strokeStyle = "#a78bfa";
  context.setLineDash([12, 8]);
  context.lineWidth = Math.max(2, canvas.width * 0.002);
  context.strokeRect(x, y, width, height);
  context.setLineDash([]);
  handles.forEach(([handleX, handleY]) => {
    context.fillStyle = "#ffffff";
    context.strokeStyle = "#7c3aed";
    context.lineWidth = Math.max(3, canvas.width * 0.002);
    context.fillRect(handleX - handleSize / 2, handleY - handleSize / 2, handleSize, handleSize);
    context.strokeRect(handleX - handleSize / 2, handleY - handleSize / 2, handleSize, handleSize);
  });
  context.restore();
}

function activeClipByType(project, type, time) {
  const sourceIds = new Set(project.sources.filter((source) => source.type === type || (type === "media" && source.type === "image")).map((source) => source.id));

  return project.clips.find((clip) => sourceIds.has(clip.sourceId) && isClipActive(clip, time));
}

function isClipActive(clip, time) {
  return time >= clip.start && time <= clip.start + clipDuration(clip);
}

function mediaReady(element) {
  return element instanceof HTMLImageElement ? element.complete : element.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA;
}

function drawContainedMedia(context, media, x, y, width, height, transform = {}) {
  const mediaWidth = media.videoWidth || media.naturalWidth || width;
  const mediaHeight = media.videoHeight || media.naturalHeight || height;
  const cropRatio = Math.max(0.1, 1 - (Number(transform.crop) || 0) / 50);
  const sourceWidth = mediaWidth * cropRatio;
  const sourceHeight = mediaHeight * cropRatio;
  const sourceX = (mediaWidth - sourceWidth) / 2;
  const sourceY = (mediaHeight - sourceHeight) / 2;
  const scale = Math.min(width / sourceWidth, height / sourceHeight) * Math.max(1, Number(transform.scale) || 1);
  const drawWidth = sourceWidth * scale;
  const drawHeight = sourceHeight * scale;
  const centerX = x + width * (Number(transform.x ?? 50) / 100);
  const centerY = y + height * (Number(transform.y ?? 50) / 100);
  context.drawImage(media, sourceX, sourceY, sourceWidth, sourceHeight, centerX - drawWidth / 2, centerY - drawHeight / 2, drawWidth, drawHeight);
}

function fadeGain(clip, time) {
  const elapsed = Math.max(0, time - clip.start);
  const remaining = Math.max(0, clipDuration(clip) - elapsed);
  const fadeIn = clip.fadeIn > 0 ? Math.min(1, elapsed / clip.fadeIn) : 1;
  const fadeOut = clip.fadeOut > 0 ? Math.min(1, remaining / clip.fadeOut) : 1;

  return Math.min(fadeIn, fadeOut);
}

function transformAtTime(clip, projectTime) {
  const keyframes = Array.isArray(clip.keyframes) ? clip.keyframes : [];
  if (!keyframes.length) return clip.transform;
  const localTime = Math.max(0, projectTime - clip.start);
  const previous = [...keyframes].reverse().find((keyframe) => keyframe.time <= localTime);
  const next = keyframes.find((keyframe) => keyframe.time >= localTime);
  if (!previous) return next.transform;
  if (!next || previous.id === next.id || next.time === previous.time) return previous.transform;
  const progress = Math.max(0, Math.min(1, (localTime - previous.time) / (next.time - previous.time)));
  const numericFields = ["x", "y", "scale", "crop", "opacity"];
  const transform = { ...previous.transform, shape: progress < 0.5 ? previous.transform.shape : next.transform.shape };
  numericFields.forEach((field) => {
    transform[field] = previous.transform[field] + (next.transform[field] - previous.transform[field]) * progress;
  });

  return transform;
}

function drawCoverMedia(context, media, x, y, width, height) {
  const mediaWidth = media.videoWidth || media.naturalWidth || width;
  const mediaHeight = media.videoHeight || media.naturalHeight || height;
  const scale = Math.max(width / mediaWidth, height / mediaHeight);
  const sourceWidth = width / scale;
  const sourceHeight = height / scale;
  context.drawImage(media, (mediaWidth - sourceWidth) / 2, (mediaHeight - sourceHeight) / 2, sourceWidth, sourceHeight, x, y, width, height);
}

function drawWrappedText(context, text, x, y, maximumWidth, lineHeight) {
  const lines = wrapText(context, text, maximumWidth);
  const offset = (lines.length - 1) * lineHeight / 2;
  lines.forEach((line, index) => context.fillText(line, x, y + index * lineHeight - offset));
}

function wrapText(context, text, maximumWidth) {
  const words = String(text || "").split(/\s+/).filter(Boolean);
  if (!words.length) return [""];
  const lines = [];
  let current = words.shift();

  words.forEach((word) => {
    const candidate = `${current} ${word}`;
    if (context.measureText(candidate).width <= maximumWidth) current = candidate;
    else {
      lines.push(current);
      current = word;
    }
  });
  lines.push(current);

  return lines.slice(0, 5);
}

function roundedRect(context, x, y, width, height, radius) {
  const safeRadius = Math.min(Math.abs(width) / 2, Math.abs(height) / 2, Math.max(0, radius));
  context.beginPath();
  context.roundRect(x, y, width, height, safeRadius);
}

function waitForMedia(element) {
  if (element.readyState >= HTMLMediaElement.HAVE_METADATA) return Promise.resolve();

  return new Promise((resolve, reject) => {
    const cleanup = () => {
      clearTimeout(timer);
      element.removeEventListener("loadedmetadata", ready);
      element.removeEventListener("error", failed);
    };
    const ready = () => { cleanup(); resolve(); };
    const failed = () => { cleanup(); reject(new Error("تعذر قراءة أحد ملفات المشروع. تحقق من الملف أو جرّب صيغة أخرى.")); };
    const timer = setTimeout(failed, 15000);
    element.addEventListener("loadedmetadata", ready, { once: true });
    element.addEventListener("error", failed, { once: true });
  });
}

function waitForVisualFrame(element, timeout) {
  if (!element.seeking && element.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA) return Promise.resolve();

  return new Promise((resolve) => {
    let settled = false;
    const finish = () => {
      if (settled) return;
      settled = true;
      window.clearTimeout(timer);
      element.removeEventListener("seeked", finish);
      element.removeEventListener("loadeddata", finish);
      element.removeEventListener("error", finish);
      resolve();
    };
    const timer = window.setTimeout(finish, timeout);
    element.addEventListener("seeked", finish, { once: true });
    element.addEventListener("loadeddata", finish, { once: true });
    element.addEventListener("error", finish, { once: true });
  });
}
