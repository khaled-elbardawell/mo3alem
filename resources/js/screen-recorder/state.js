export const SCHEMA_VERSION = 1;
export const HISTORY_LIMIT = 100;

export const TRACK_DEFINITIONS = [
  { type: "overlay", label: "العناصر", icon: "fa-layer-group" },
  { type: "camera", label: "الكاميرا", icon: "fa-camera" },
  { type: "screen", label: "الشاشة", icon: "fa-display" },
  { type: "microphone", label: "الميكروفون", icon: "fa-microphone" },
  { type: "system-audio", label: "صوت النظام", icon: "fa-volume-high" },
  { type: "captions", label: "الكابتشن", icon: "fa-closed-captioning" }
];

export const ASPECT_RATIOS = {
  "16:9": [16, 9],
  "9:16": [9, 16],
  "1:1": [1, 1],
  "4:3": [4, 3]
};

export function makeId(prefix = "item") {
  const value = globalThis.crypto?.randomUUID?.()
    || `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;

  return `${prefix}-${value}`;
}

export function defaultProjectTitle(date = new Date()) {
  const value = date instanceof Date && !Number.isNaN(date.getTime()) ? date : new Date();
  const pad = (part) => String(part).padStart(2, "0");

  return `تسجيل ${value.getFullYear()}-${pad(value.getMonth() + 1)}-${pad(value.getDate())} - ${pad(value.getHours())}-${pad(value.getMinutes())}`;
}

export function createProject(options = {}) {
  const now = new Date().toISOString();
  const quality = options.quality === "720p" ? "720p" : "1080p";
  const dimensions = quality === "720p" ? [1280, 720] : [1920, 1080];

  return {
    schemaVersion: SCHEMA_VERSION,
    id: options.id || makeId("project"),
    title: String(options.title || defaultProjectTitle()).slice(0, 120),
    createdAt: options.createdAt || now,
    updatedAt: now,
    duration: clamp(Number(options.duration) || 0, 0, 3600),
    recoveryState: "clean",
    settings: {
      width: dimensions[0],
      height: dimensions[1],
      fps: 30,
      aspectRatio: "16:9",
      background: "transparent",
      padding: 0,
      cornerRadius: 24,
      shadow: false
    },
    sources: [],
    tracks: TRACK_DEFINITIONS.map((definition, index) => ({
      id: makeId("track"),
      type: definition.type,
      label: definition.label,
      muted: false,
      volume: 1,
      order: index
    })),
    clips: [],
    effects: [],
    captions: [],
    markers: [],
    exportPreset: {
      format: "mp4",
      quality,
      aspectRatio: "16:9",
      fps: 30,
      videoBitrate: quality === "720p" ? 4_000_000 : 8_000_000,
      audioBitrate: 192_000
    }
  };
}

export function normalizeProject(value) {
  if (!value || typeof value !== "object") return createProject();

  const fallback = createProject({
    id: typeof value.id === "string" ? value.id : undefined,
    title: value.title,
    createdAt: value.createdAt,
    duration: value.duration,
    quality: value.exportPreset?.quality
  });
  const trackTypes = new Set(TRACK_DEFINITIONS.map(({ type }) => type));
  const sourceIds = new Set((Array.isArray(value.sources) ? value.sources : []).map((source) => source.id));
  const tracks = Array.isArray(value.tracks)
    ? value.tracks.filter((track) => trackTypes.has(track.type)).map((track, index) => ({
      id: String(track.id || makeId("track")),
      type: track.type,
      label: String(track.label || TRACK_DEFINITIONS.find((item) => item.type === track.type)?.label || "مسار"),
      muted: Boolean(track.muted),
      volume: clamp(Number(track.volume ?? 1), 0, 2),
      order: Number.isFinite(Number(track.order)) ? Number(track.order) : index
    }))
    : fallback.tracks;

  TRACK_DEFINITIONS.forEach((definition) => {
    if (!tracks.some((track) => track.type === definition.type)) {
      tracks.push({ id: makeId("track"), type: definition.type, label: definition.label, muted: false, volume: 1, order: tracks.length });
    }
  });

  const project = {
    ...fallback,
    ...value,
    schemaVersion: SCHEMA_VERSION,
    title: String(value.title || fallback.title).slice(0, 120),
    duration: clamp(Number(value.duration) || 0, 0, 3600),
    settings: normalizeSettings(value.settings, fallback.settings),
    sources: normalizeSources(value.sources),
    tracks,
    clips: normalizeClips(value.clips, sourceIds, tracks),
    effects: Array.isArray(value.effects) ? value.effects.map(normalizeEffect).filter(Boolean) : [],
    captions: Array.isArray(value.captions) ? value.captions.map(normalizeCaption).filter(Boolean) : [],
    markers: Array.isArray(value.markers)
      ? value.markers.map((marker) => ({ id: String(marker.id || makeId("marker")), time: clamp(Number(marker.time) || 0, 0, 3600), label: String(marker.label || "علامة") }))
      : [],
    exportPreset: normalizeExportPreset(value.exportPreset || fallback.exportPreset)
  };

  project.clips = repairLegacyLinkedClipOverlaps(project.clips);
  repairLegacyLeadingTrimGap(project);
  project.duration = calculateProjectDuration(project);

  return project;
}

function normalizeSettings(settings = {}, fallback) {
  const aspectRatio = ASPECT_RATIOS[settings.aspectRatio] ? settings.aspectRatio : fallback.aspectRatio;

  return {
    width: [1280, 1920].includes(Number(settings.width)) ? Number(settings.width) : fallback.width,
    height: [720, 1080].includes(Number(settings.height)) ? Number(settings.height) : fallback.height,
    fps: 30,
    aspectRatio,
    background: settings.background === "transparent" || isHexColor(settings.background) ? settings.background : fallback.background,
    padding: clamp(Number(settings.padding ?? fallback.padding), 0, 160),
    cornerRadius: clamp(Number(settings.cornerRadius ?? fallback.cornerRadius), 0, 80),
    shadow: settings.shadow !== false
  };
}

function normalizeSources(sources) {
  if (!Array.isArray(sources)) return [];

  return sources.map((source) => ({
    id: String(source.id || makeId("source")),
    type: ["screen", "camera", "microphone", "system-audio", "media", "image"].includes(source.type) ? source.type : "media",
    name: String(source.name || "وسائط محلية").slice(0, 160),
    path: String(source.path || ""),
    mimeType: String(source.mimeType || "application/octet-stream"),
    codec: String(source.codec || ""),
    duration: clamp(Number(source.duration) || 0, 0, 3600),
    width: Math.max(0, Number(source.width) || 0),
    height: Math.max(0, Number(source.height) || 0),
    bytes: Math.max(0, Number(source.bytes) || 0),
    createdAt: source.createdAt || new Date().toISOString()
  }));
}

function normalizeClips(clips, sourceIds, tracks) {
  if (!Array.isArray(clips)) return [];

  const trackIds = new Set(tracks.map((track) => track.id));

  return clips.filter((clip) => sourceIds.has(clip.sourceId) && trackIds.has(clip.trackId)).map((clip) => ({
    id: String(clip.id || makeId("clip")),
    groupId: clip.groupId ? String(clip.groupId) : null,
    sourceId: String(clip.sourceId),
    trackId: String(clip.trackId),
    start: clamp(Number(clip.start) || 0, 0, 3600),
    in: clamp(Number(clip.in) || 0, 0, 3600),
    out: clamp(Number(clip.out) || 0, 0, 3600),
    speed: clamp(Number(clip.speed) || 1, 0.25, 4),
    volume: clamp(Number(clip.volume ?? 1), 0, 2),
    muted: Boolean(clip.muted),
    fadeIn: clamp(Number(clip.fadeIn) || 0, 0, 10),
    fadeOut: clamp(Number(clip.fadeOut) || 0, 0, 10),
    transform: normalizeTransform(clip.transform),
    keyframes: normalizeKeyframes(clip.keyframes)
  })).filter((clip) => clip.out > clip.in);
}

function repairLegacyLinkedClipOverlaps(clips) {
  const groupedByStart = new Map();
  clips.filter((clip) => clip.groupId).forEach((clip) => {
    const startBucket = Math.round(clip.start * 20) / 20;
    const key = `${clip.groupId}:${startBucket}`;
    const group = groupedByStart.get(key) || [];
    group.push(clip);
    groupedByStart.set(key, group);
  });

  const removedIds = new Set();
  groupedByStart.forEach((group) => {
    const bySourceTime = new Map();
    group.forEach((clip) => {
      const sourceBucket = Math.round(clip.in * 20) / 20;
      const segment = bySourceTime.get(sourceBucket) || [];
      segment.push(clip);
      bySourceTime.set(sourceBucket, segment);
    });
    if (bySourceTime.size < 2) return;

    const segments = [...bySourceTime.values()].sort((first, second) => (
      new Set(second.map((clip) => clip.sourceId)).size - new Set(first.map((clip) => clip.sourceId)).size
    ));
    const bestCount = new Set(segments[0].map((clip) => clip.sourceId)).size;
    const nextCount = new Set(segments[1].map((clip) => clip.sourceId)).size;
    if (bestCount <= nextCount) return;

    segments.slice(1).flat().forEach((clip) => removedIds.add(clip.id));
  });

  return clips.filter((clip) => !removedIds.has(clip.id));
}

function repairLegacyLeadingTrimGap(project) {
  if (!project.clips.length) return;

  const leadingStart = Math.min(...project.clips.map((clip) => clip.start));
  if (leadingStart <= 0.05) return;

  const sourceTypes = new Map(project.sources.map((source) => [source.id, source.type]));
  const recordingTypes = new Set(["screen", "camera", "microphone", "system-audio"]);
  const leadingClips = project.clips.filter((clip) => Math.abs(clip.start - leadingStart) <= 0.05);
  const isLegacyTrimGap = leadingClips.length > 0 && leadingClips.every((clip) => (
    clip.groupId
    && recordingTypes.has(sourceTypes.get(clip.sourceId))
    && Math.abs(clip.in - leadingStart) <= 0.05
  ));

  if (!isLegacyTrimGap) return;

  const shiftTime = (time) => Math.max(0, Number(time) - leadingStart);
  project.clips = project.clips.map((clip) => ({ ...clip, start: shiftTime(clip.start) }));
  project.effects = project.effects.map((effect) => ({ ...effect, start: shiftTime(effect.start) }));
  project.captions = project.captions.map((caption) => ({
    ...caption,
    start: shiftTime(caption.start),
    end: Math.max(0.1, shiftTime(caption.end))
  }));
  project.markers = project.markers.map((marker) => ({ ...marker, time: shiftTime(marker.time) }));
}

function normalizeTransform(transform = {}) {
  return {
    x: clamp(Number(transform.x ?? 50), 0, 100),
    y: clamp(Number(transform.y ?? 50), 0, 100),
    scale: clamp(Number(transform.scale ?? 1), 0.1, 4),
    crop: clamp(Number(transform.crop) || 0, 0, 45),
    shape: ["rectangle", "circle"].includes(transform.shape) ? transform.shape : "rectangle",
    opacity: clamp(Number(transform.opacity ?? 1), 0, 1)
  };
}

function normalizeKeyframes(keyframes) {
  if (!Array.isArray(keyframes)) return [];

  return keyframes
    .filter((keyframe) => keyframe && Number.isFinite(Number(keyframe.time)))
    .map((keyframe) => ({
      id: String(keyframe.id || makeId("keyframe")),
      time: clamp(Number(keyframe.time), 0, 3600),
      transform: normalizeTransform(keyframe.transform)
    }))
    .sort((first, second) => first.time - second.time)
    .slice(0, 200);
}

function normalizeEffect(effect) {
  if (!effect || typeof effect !== "object") return null;
  const type = ["text", "title", "callout", "rectangle", "circle", "arrow", "blur"].includes(effect.type) ? effect.type : null;
  if (!type) return null;

  return {
    id: String(effect.id || makeId("effect")),
    type,
    start: clamp(Number(effect.start) || 0, 0, 3600),
    duration: clamp(Number(effect.duration) || 5, 0.1, 3600),
    text: String(effect.text || defaultOverlayText(type)).slice(0, 1000),
    color: isHexColor(effect.color) ? effect.color : "#ffffff",
    background: isHexColor(effect.background) ? effect.background : "#7c3aed",
    x: clamp(Number(effect.x ?? 50), 0, 100),
    y: clamp(Number(effect.y ?? 50), 0, 100),
    width: clamp(Number(effect.width ?? 32), 4, 100),
    height: clamp(Number(effect.height ?? 16), 4, 100),
    fontSize: clamp(Number(effect.fontSize ?? 54), 14, 180),
    opacity: clamp(Number(effect.opacity ?? 1), 0.1, 1),
    direction: ["left", "right", "up", "down"].includes(effect.direction) ? effect.direction : "left",
    keyframes: Array.isArray(effect.keyframes) ? effect.keyframes : []
  };
}

function normalizeCaption(caption) {
  if (!caption || typeof caption !== "object") return null;
  const start = clamp(Number(caption.start) || 0, 0, 3600);
  const end = clamp(Number(caption.end) || start + 3, start + 0.1, 3600);

  return {
    id: String(caption.id || makeId("caption")),
    start,
    end,
    text: String(caption.text || "اكتب نص الكابتشن").slice(0, 2000),
    style: {
      color: isHexColor(caption.style?.color) ? caption.style.color : "#ffffff",
      background: isHexColor(caption.style?.background) ? caption.style.background : "#0f172a",
      fontSize: clamp(Number(caption.style?.fontSize ?? 42), 18, 96)
    }
  };
}

export function createClip(source, track, start = 0, groupId = null) {
  return {
    id: makeId("clip"),
    groupId: groupId ? String(groupId) : null,
    sourceId: source.id,
    trackId: track.id,
    start: clamp(Number(start) || 0, 0, 3600),
    in: 0,
    out: Math.max(0.1, Number(source.duration) || 0.1),
    speed: 1,
    volume: 1,
    muted: false,
    fadeIn: 0,
    fadeOut: 0,
    transform: normalizeTransform(source.type === "camera" ? { x: 84, y: 78, scale: 0.24, shape: "circle" } : {}),
    keyframes: []
  };
}

export function createOverlay(type, start = 0) {
  return normalizeEffect({
    id: makeId("effect"),
    type,
    start,
    duration: 5,
    text: defaultOverlayText(type),
    x: 50,
    y: type === "title" ? 50 : 30,
    width: type === "arrow" ? 25 : 36,
    height: type === "arrow" ? 8 : 16
  });
}

export function overlayEffectBounds(effect) {
  const width = clamp(Number(effect?.width) || 4, 4, 100);
  const height = clamp(Number(effect?.height) || 4, 4, 100);
  const x = Number(effect?.x) || 0;
  const y = Number(effect?.y) || 0;

  return {
    left: x - width / 2,
    top: y - height / 2,
    right: x + width / 2,
    bottom: y + height / 2,
    width,
    height
  };
}

export function overlayEffectContainsPoint(effect, x, y) {
  const bounds = overlayEffectBounds(effect);

  return x >= bounds.left && x <= bounds.right && y >= bounds.top && y <= bounds.bottom;
}

export function moveOverlayEffect(effect, deltaX, deltaY) {
  const bounds = overlayEffectBounds(effect);
  const halfWidth = bounds.width / 2;
  const halfHeight = bounds.height / 2;

  return {
    ...effect,
    x: clamp((Number(effect.x) || 0) + Number(deltaX || 0), halfWidth, 100 - halfWidth),
    y: clamp((Number(effect.y) || 0) + Number(deltaY || 0), halfHeight, 100 - halfHeight)
  };
}

export function resizeOverlayEffect(effect, handle, pointerX, pointerY) {
  const bounds = overlayEffectBounds(effect);
  let left = bounds.left;
  let top = bounds.top;
  let right = bounds.right;
  let bottom = bounds.bottom;
  const x = clamp(Number(pointerX) || 0, 0, 100);
  const y = clamp(Number(pointerY) || 0, 0, 100);

  if (handle.includes("w")) left = Math.min(x, right - 4);
  if (handle.includes("e")) right = Math.max(x, left + 4);
  if (handle.includes("n")) top = Math.min(y, bottom - 4);
  if (handle.includes("s")) bottom = Math.max(y, top + 4);
  left = clamp(left, 0, right - 4);
  top = clamp(top, 0, bottom - 4);
  right = clamp(right, left + 4, 100);
  bottom = clamp(bottom, top + 4, 100);

  const resized = {
    ...effect,
    x: (left + right) / 2,
    y: (top + bottom) / 2,
    width: right - left,
    height: bottom - top
  };
  if (["text", "title", "callout"].includes(effect.type) && bounds.height > 0) {
    resized.fontSize = clamp((Number(effect.fontSize) || 54) * resized.height / bounds.height, 14, 180);
  }

  return resized;
}

export function createCaption(start = 0, text = "اكتب نص الكابتشن") {
  return normalizeCaption({ id: makeId("caption"), start, end: start + 3, text });
}

export function splitClip(project, clipId, splitTime) {
  const clip = project.clips.find((item) => item.id === clipId);
  if (!clip) return project;

  const localTime = (splitTime - clip.start) * clip.speed;
  const sourceTime = clip.in + localTime;
  if (sourceTime <= clip.in + 0.05 || sourceTime >= clip.out - 0.05) return project;

  const left = { ...structuredClone(clip), out: sourceTime };
  const right = {
    ...structuredClone(clip),
    id: makeId("clip"),
    in: sourceTime,
    start: splitTime
  };

  return recalculateDuration({
    ...project,
    clips: project.clips.flatMap((item) => item.id === clipId ? [left, right] : item)
  });
}

export function linkedClipIds(project, clipId) {
  const clip = project.clips.find((item) => item.id === clipId);
  if (!clip) return [];
  if (clip.groupId) {
    return project.clips.filter((item) => (
      item.groupId === clip.groupId
      && Math.abs(item.start - clip.start) <= 0.05
      && Math.abs(item.in - clip.in) <= 0.05
    )).map((item) => item.id);
  }

  const recordingTypes = new Set(["screen", "camera", "microphone", "system-audio"]);
  const source = project.sources.find((item) => item.id === clip.sourceId);
  if (!recordingTypes.has(source?.type)) return [clip.id];

  return project.clips.filter((candidate) => {
    const candidateSource = project.sources.find((item) => item.id === candidate.sourceId);

    return recordingTypes.has(candidateSource?.type)
      && Math.abs(candidate.start - clip.start) <= 0.05
      && Math.abs(candidate.in - clip.in) <= 0.05
      && Math.abs(clipDuration(candidate) - clipDuration(clip)) <= 0.25;
  }).map((candidate) => candidate.id);
}

export function splitLinkedClips(project, clipId, splitTime) {
  return linkedClipIds(project, clipId).reduce(
    (nextProject, linkedClipId) => splitClip(nextProject, linkedClipId, splitTime),
    project
  );
}

export function trimClipEdge(clip, sourceDuration, edge, deltaSeconds) {
  const speed = Math.max(0.25, Number(clip.speed) || 1);
  const minimumDuration = 0.05;
  const duration = clipDuration(clip);
  const requestedDelta = Number(deltaSeconds) || 0;

  if (edge === "start") {
    const minimumDelta = Math.max(-Number(clip.start), -Number(clip.in) / speed);
    const maximumDelta = Math.max(0, duration - minimumDuration);
    const delta = clamp(requestedDelta, minimumDelta, maximumDelta);

    return {
      ...clip,
      start: Math.max(0, Number(clip.start) + delta),
      in: Math.max(0, Number(clip.in) + delta * speed)
    };
  }

  if (edge === "end") {
    const minimumDelta = Math.min(0, -(duration - minimumDuration));
    const maximumDelta = Math.max(0, (Math.max(Number(sourceDuration) || 0, Number(clip.out)) - Number(clip.out)) / speed);
    const delta = clamp(requestedDelta, minimumDelta, maximumDelta);

    return {
      ...clip,
      out: Math.max(Number(clip.in) + minimumDuration * speed, Number(clip.out) + delta * speed)
    };
  }

  return clip;
}

export function trimLinkedClipEdges(project, clipId, edge, deltaSeconds) {
  const ids = new Set(linkedClipIds(project, clipId));
  if (!ids.size) return project;

  const originalClip = project.clips.find((clip) => clip.id === clipId);
  if (!originalClip) return project;

  let clips = project.clips.map((clip) => {
    if (!ids.has(clip.id)) return clip;
    const source = project.sources.find((item) => item.id === clip.sourceId);

    return trimClipEdge(clip, source?.duration || clip.out, edge, deltaSeconds);
  });

  const trimmedClip = clips.find((clip) => clip.id === clipId);
  if (!trimmedClip) return project;

  const originalEnd = originalClip.start + clipDuration(originalClip);
  let timelineDelta = 0;
  let rippleBoundary = originalEnd;

  if (edge === "start") {
    const removedDuration = trimmedClip.start - originalClip.start;

    if (removedDuration > 0) {
      timelineDelta = -removedDuration;
      rippleBoundary = originalClip.start + removedDuration;
      clips = clips.map((clip) => ids.has(clip.id)
        ? { ...clip, start: project.clips.find((item) => item.id === clip.id)?.start ?? clip.start }
        : clip);
    }
  } else if (edge === "end") {
    timelineDelta = clipDuration(trimmedClip) - clipDuration(originalClip);
  }

  if (Math.abs(timelineDelta) < 0.0001) {
    return recalculateDuration({ ...project, clips });
  }

  const shifted = shiftTimelineAfter(project, clips, rippleBoundary, timelineDelta, ids);

  return recalculateDuration(shifted);
}

function shiftTimelineAfter(project, clips, boundary, delta, excludedClipIds) {
  const shiftTime = (time) => Math.max(0, Number(time) + delta);

  return {
    ...project,
    clips: clips.map((clip) => !excludedClipIds.has(clip.id) && clip.start >= boundary - 0.001
      ? { ...clip, start: shiftTime(clip.start) }
      : clip),
    effects: project.effects.map((effect) => effect.start >= boundary - 0.001
      ? { ...effect, start: shiftTime(effect.start) }
      : effect),
    captions: project.captions.map((caption) => caption.start >= boundary - 0.001
      ? { ...caption, start: shiftTime(caption.start), end: shiftTime(caption.end) }
      : caption),
    markers: project.markers.map((marker) => marker.time >= boundary - 0.001
      ? { ...marker, time: shiftTime(marker.time) }
      : marker)
  };
}

export function rippleDelete(project, clipId) {
  const clip = project.clips.find((item) => item.id === clipId);
  if (!clip) return project;

  const removedDuration = clipDuration(clip);
  const removedIds = new Set(linkedClipIds(project, clipId));
  const clips = project.clips
    .filter((item) => !removedIds.has(item.id))
    .map((item) => item.start >= clip.start + removedDuration - 0.001
      ? { ...item, start: Math.max(0, item.start - removedDuration) }
      : item);
  const effects = project.effects.map((effect) => effect.start >= clip.start + removedDuration
    ? { ...effect, start: Math.max(0, effect.start - removedDuration) }
    : effect);
  const captions = project.captions.map((caption) => caption.start >= clip.start + removedDuration
    ? { ...caption, start: caption.start - removedDuration, end: caption.end - removedDuration }
    : caption);

  return recalculateDuration({ ...project, clips, effects, captions });
}

export function updateClip(project, clipId, changes) {
  return recalculateDuration({
    ...project,
    clips: project.clips.map((clip) => clip.id === clipId
      ? { ...clip, ...changes, transform: changes.transform ? normalizeTransform({ ...clip.transform, ...changes.transform }) : clip.transform }
      : clip)
  });
}

export function calculateProjectDuration(project) {
  return Math.min(3600, Math.max(
    0,
    ...project.clips.map((clip) => clip.start + clipDuration(clip)),
    ...project.effects.map((effect) => effect.start + effect.duration),
    ...project.captions.map((caption) => caption.end)
  ));
}

export function clipDuration(clip) {
  return Math.max(0, (Number(clip.out) - Number(clip.in)) / Math.max(0.25, Number(clip.speed) || 1));
}

export function createHistory(project) {
  return { past: [], present: normalizeProject(project), future: [] };
}

export function commitHistory(history, nextProject, limit = HISTORY_LIMIT) {
  const normalized = normalizeProject({ ...nextProject, updatedAt: new Date().toISOString(), recoveryState: "dirty" });

  return {
    past: [...history.past, history.present].slice(-limit),
    present: normalized,
    future: []
  };
}

export function undoHistory(history) {
  if (!history.past.length) return history;
  const previous = history.past.at(-1);

  return { past: history.past.slice(0, -1), present: previous, future: [history.present, ...history.future] };
}

export function redoHistory(history) {
  if (!history.future.length) return history;
  const next = history.future[0];

  return { past: [...history.past, history.present].slice(-HISTORY_LIMIT), present: next, future: history.future.slice(1) };
}

export function formatTime(seconds, includeFrames = false) {
  const safeSeconds = Math.max(0, Number(seconds) || 0);
  const hours = Math.floor(safeSeconds / 3600);
  const minutes = Math.floor((safeSeconds % 3600) / 60);
  const wholeSeconds = Math.floor(safeSeconds % 60);
  const value = [hours, minutes, wholeSeconds].map((part) => String(part).padStart(2, "0")).join(":");

  if (!includeFrames) return value;

  return `${value}:${String(Math.floor((safeSeconds % 1) * 30)).padStart(2, "0")}`;
}

export function parseSrt(content) {
  return String(content || "").replace(/\r/g, "").trim().split(/\n{2,}/).map((block) => {
    const lines = block.split("\n");
    const timingIndex = lines.findIndex((line) => line.includes("-->"));
    if (timingIndex < 0) return null;
    const [start, end] = lines[timingIndex].split("-->").map((value) => parseSrtTime(value.trim()));
    if (!Number.isFinite(start) || !Number.isFinite(end) || end <= start) return null;

    return createCaption(start, lines.slice(timingIndex + 1).join("\n").trim() || "كابتشن");
  }).filter(Boolean).map((caption, index, captions) => ({
    ...caption,
    end: Math.min(3600, Math.max(caption.start + 0.1, parseBlockEnd(content, index, captions, caption)))
  }));
}

function parseBlockEnd(content, index, captions, caption) {
  const blocks = String(content).replace(/\r/g, "").trim().split(/\n{2,}/);
  const lines = blocks[index]?.split("\n") || [];
  const timing = lines.find((line) => line.includes("-->"));
  const end = timing ? parseSrtTime(timing.split("-->")[1].trim()) : NaN;

  return Number.isFinite(end) ? end : (captions[index + 1]?.start || caption.start + 3);
}

export function serializeSrt(captions) {
  return [...captions].sort((first, second) => first.start - second.start).map((caption, index) => [
    index + 1,
    `${formatSrtTime(caption.start)} --> ${formatSrtTime(caption.end)}`,
    caption.text.trim(),
    ""
  ].join("\n")).join("\n");
}

export function normalizeExportPreset(preset = {}) {
  const quality = preset.quality === "720p" ? "720p" : "1080p";

  return {
    format: preset.format === "webm" ? "webm" : "mp4",
    quality,
    aspectRatio: ASPECT_RATIOS[preset.aspectRatio] ? preset.aspectRatio : "16:9",
    fps: 30,
    videoBitrate: quality === "720p" ? 4_000_000 : 8_000_000,
    audioBitrate: 192_000
  };
}

export function exportDimensions(quality, aspectRatio) {
  const maximum = quality === "720p" ? 1280 : 1920;
  const [widthRatio, heightRatio] = ASPECT_RATIOS[aspectRatio] || ASPECT_RATIOS["16:9"];

  if (widthRatio >= heightRatio) {
    return { width: makeEven(maximum), height: makeEven(maximum * heightRatio / widthRatio) };
  }

  return { width: makeEven(maximum * widthRatio / heightRatio), height: makeEven(maximum) };
}

export function estimateExportBytes(duration, preset) {
  const normalized = normalizeExportPreset(preset);

  return Math.ceil(Math.max(0, Number(duration) || 0) * (normalized.videoBitrate + normalized.audioBitrate) / 8);
}

function recalculateDuration(project) {
  return { ...project, duration: calculateProjectDuration(project) };
}

function defaultOverlayText(type) {
  if (type === "title") return "عنوان الدرس";
  if (type === "callout") return "معلومة مهمة";
  if (type === "text") return "اكتب النص هنا";

  return "";
}

function parseSrtTime(value) {
  const match = value.match(/^(\d{1,2}):(\d{2}):(\d{2})[,.](\d{3})$/);
  if (!match) return NaN;

  return Number(match[1]) * 3600 + Number(match[2]) * 60 + Number(match[3]) + Number(match[4]) / 1000;
}

function formatSrtTime(seconds) {
  const safe = Math.max(0, Number(seconds) || 0);
  const milliseconds = Math.floor((safe % 1) * 1000);

  return `${formatTime(safe)},${String(milliseconds).padStart(3, "0")}`;
}

function makeEven(value) {
  return Math.max(2, Math.round(value / 2) * 2);
}

function isHexColor(value) {
  return typeof value === "string" && /^#[0-9a-f]{6}$/i.test(value);
}

export function timelineTimeFromPointer(pointerX, rulerLeft, pixelsPerSecond, duration, grabOffset = 0) {
  const scale = Math.max(1, Number(pixelsPerSecond) || 1);
  const maximum = Math.max(0, Number(duration) || 0);
  const time = (Number(pointerX) - Number(rulerLeft) - Number(grabOffset || 0)) / scale;

  return clamp(time, 0, maximum);
}

export function timelineSelectionTime(start, duration, requestedTime, edgeInset = 0.06) {
  const safeStart = Math.max(0, Number(start) || 0);
  const safeDuration = Math.max(0, Number(duration) || 0);
  const inset = Math.min(Math.max(0, Number(edgeInset) || 0), safeDuration / 2);

  return clamp(Number(requestedTime) || 0, safeStart + inset, safeStart + safeDuration - inset);
}

export function shouldResumePlaybackAfterScrub(wasPlaying, currentTime, duration) {
  const projectDuration = Math.max(0, Number(duration) || 0);

  return Boolean(wasPlaying) && projectDuration > 0 && Number(currentTime) < projectDuration;
}

export function clamp(value, minimum, maximum) {
  return Math.min(maximum, Math.max(minimum, value));
}
