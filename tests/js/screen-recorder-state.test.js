import assert from "node:assert/strict";
import test from "node:test";
import { RecordingSession } from "../../resources/js/screen-recorder/capture.js";
import { connectProjectAudio, syncMediaAtTime } from "../../resources/js/screen-recorder/renderer.js";
import {
  calculateProjectDuration,
  clipDuration,
  commitHistory,
  createCaption,
  createClip,
  createHistory,
  createOverlay,
  createProject,
  defaultProjectTitle,
  estimateExportBytes,
  exportDimensions,
  formatTime,
  linkedClipIds,
  moveOverlayEffect,
  normalizeProject,
  overlayEffectContainsPoint,
  parseSrt,
  redoHistory,
  resizeOverlayEffect,
  rippleDelete,
  serializeSrt,
  shouldResumePlaybackAfterScrub,
  splitClip,
  splitLinkedClips,
  timelineSelectionTime,
  timelineTimeFromPointer,
  trimClipEdge,
  trimLinkedClipEdges,
  undoHistory
} from "../../resources/js/screen-recorder/state.js";

test("a failed recording track preserves healthy tracks and always releases capture devices", async () => {
  const originalWindow = globalThis.window;
  globalThis.window = { clearInterval() {} };
  try {
    const session = new RecordingSession("test", {});
    let released = false;
    session.started = true;
    session.startedAt = performance.now() - 2000;
    session.streams.set("camera", { getTracks: () => [{ stop() { released = true; } }] });
    session.recorders = [
      { recorder: { state: "inactive" }, stopped: Promise.resolve({ id: "healthy", bytes: 128 }) },
      { recorder: { state: "inactive" }, stopped: Promise.reject(new Error("disk full")) }
    ];
    const result = await session.stop();
    assert.equal(result.partial, true);
    assert.equal(result.sources.length, 1);
    assert.equal(result.sources[0].id, "healthy");
    assert.ok(result.sources[0].duration >= 2);
    assert.equal(released, true);
    assert.equal(session.streams.size, 0);
  } finally { globalThis.window = originalWindow; }
});

test("total recording failure releases devices before reporting the error", async () => {
  const originalWindow = globalThis.window;
  globalThis.window = { clearInterval() {} };
  try {
    const session = new RecordingSession("test", {});
    let released = false;
    session.started = true;
    session.startedAt = performance.now() - 1000;
    session.streams.set("screen", { getTracks: () => [{ stop() { released = true; } }] });
    session.recorders = [{ recorder: { state: "inactive" }, stopped: Promise.reject(new Error("disk full")) }];
    await assert.rejects(session.stop(), /disk full/);
    assert.equal(released, true);
  } finally { globalThis.window = originalWindow; }
});

test("imported video audio joins the export mixer once and follows clip mute and gain", () => {
  const names = ["HTMLMediaElement", "HTMLVideoElement", "HTMLAudioElement", "HTMLImageElement"];
  const originals = names.map((name) => [name, Object.getOwnPropertyDescriptor(globalThis, name)]);
  class Media { static HAVE_CURRENT_DATA = 2; }
  class Video extends Media {}
  for (const [name, value] of [["HTMLMediaElement", Media], ["HTMLVideoElement", Video], ["HTMLAudioElement", Media], ["HTMLImageElement", class {}]]) {
    Object.defineProperty(globalThis, name, { value, configurable: true });
  }
  try {
    const element = Object.assign(new Video(), { muted: true, paused: true, currentTime: 1, readyState: 4, seeking: false });
    const item = { element, connected: false };
    const pool = { get: () => item, items: new Map([["source", item]]) };
    let connections = 0;
    const gain = { gain: { value: 0 }, connect() {} };
    const context = { createMediaElementSource() { connections += 1; return { connect: () => gain }; }, createGain: () => gain };
    const clip = { id: "clip", sourceId: "source", trackId: "screen", start: 0, in: 0, out: 5, speed: 1, volume: 0.8, fadeIn: 0, fadeOut: 0 };
    const project = { sources: [{ id: "source", type: "media" }], tracks: [{ id: "screen", volume: 0.5 }], clips: [clip, { ...clip, id: "copy", start: 5 }] };
    connectProjectAudio(project, pool, context, {});
    assert.equal(connections, 1);
    assert.equal(element.muted, false);
    syncMediaAtTime(project, pool, 1, false);
    assert.equal(gain.gain.value, 0.4);
    clip.muted = true;
    syncMediaAtTime(project, pool, 1, false);
    assert.equal(gain.gain.value, 0);
  } finally {
    originals.forEach(([name, descriptor]) => descriptor ? Object.defineProperty(globalThis, name, descriptor) : delete globalThis[name]);
  }
});

test("screen selection completes before countdown can start the media recorders", async () => {
  const originalNavigator = Object.getOwnPropertyDescriptor(globalThis, "navigator");
  const originalWindow = Object.getOwnPropertyDescriptor(globalThis, "window");
  const events = [];
  const track = {
    readyState: "live",
    addEventListener() {},
    stop() { this.readyState = "ended"; }
  };
  const displayStream = {
    getVideoTracks: () => [track],
    getAudioTracks: () => [],
    getTracks: () => [track]
  };

  Object.defineProperty(globalThis, "navigator", {
    configurable: true,
    value: {
      mediaDevices: {
        getDisplayMedia: async () => {
          events.push("screen-selected");
          return displayStream;
        }
      }
    }
  });
  Object.defineProperty(globalThis, "window", {
    configurable: true,
    value: { setInterval: () => 1, clearInterval: () => {} }
  });

  try {
    const recorder = {
      state: "inactive",
      start() {
        this.state = "recording";
        events.push("recording-started");
      }
    };
    const session = new RecordingSession("project-one", { mode: "screen" }, {
      onStarted: () => events.push("started-callback")
    });
    session.prepareRecorders = async () => {
      events.push("recorders-prepared");
      session.recorders.push({ recorder });
    };

    await session.prepare();
    assert.deepEqual(events, ["screen-selected", "recorders-prepared"]);

    await session.startPrepared();
    assert.deepEqual(events, ["screen-selected", "recorders-prepared", "recording-started", "started-callback"]);
    session.stopStreams();
  } finally {
    if (originalNavigator) Object.defineProperty(globalThis, "navigator", originalNavigator);
    else delete globalThis.navigator;
    if (originalWindow) Object.defineProperty(globalThis, "window", originalWindow);
    else delete globalThis.window;
  }
});

test("timeline pointer movement maps to a clamped playhead time", () => {
  assert.equal(timelineTimeFromPointer(350, 100, 50, 20), 5);
  assert.equal(timelineTimeFromPointer(355, 100, 50, 20, 5), 5);
  assert.equal(timelineTimeFromPointer(50, 100, 50, 20), 0);
  assert.equal(timelineTimeFromPointer(2000, 100, 50, 20), 20);
});

test("clicking a clip chooses the requested split time away from its edges", () => {
  assert.equal(timelineSelectionTime(10, 8, 13.25), 13.25);
  assert.equal(timelineSelectionTime(10, 8, 9), 10.06);
  assert.equal(timelineSelectionTime(10, 8, 20), 17.94);
});

test("playback resumes after scrubbing only when it was already playing", () => {
  assert.equal(shouldResumePlaybackAfterScrub(true, 8, 20), true);
  assert.equal(shouldResumePlaybackAfterScrub(false, 8, 20), false);
  assert.equal(shouldResumePlaybackAfterScrub(true, 20, 20), false);
});

test("overlay effects move and resize directly inside preview bounds", () => {
  const effect = { id: "overlay-one", x: 50, y: 50, width: 20, height: 10 };
  const moved = moveOverlayEffect(effect, 80, -80);
  const resized = resizeOverlayEffect(effect, "nw", 10, 20);

  assert.deepEqual({ x: moved.x, y: moved.y }, { x: 90, y: 5 });
  assert.deepEqual(
    { x: resized.x, y: resized.y, width: resized.width, height: resized.height },
    { x: 35, y: 37.5, width: 50, height: 35 }
  );
  assert.equal(overlayEffectContainsPoint(effect, 50, 50), true);
  assert.equal(overlayEffectContainsPoint(effect, 20, 20), false);
});

test("new recorder projects use the local-first production limits", () => {
  const project = createProject({ title: defaultProjectTitle(new Date(2026, 10, 28, 14, 7)) });

  assert.equal(project.schemaVersion, 1);
  assert.equal(project.settings.width, 1920);
  assert.equal(project.settings.height, 1080);
  assert.equal(project.settings.fps, 30);
  assert.equal(project.settings.background, "transparent");
  assert.equal(project.settings.padding, 0);
  assert.equal(project.title, "تسجيل 2026-11-28 - 14-07");
  assert.equal(project.exportPreset.format, "mp4");
  assert.deepEqual(project.tracks.map((track) => track.type), [
    "overlay", "camera", "screen", "microphone", "system-audio", "captions"
  ]);
});

test("legacy or malformed projects normalize into safe editor state", () => {
  const project = normalizeProject({
    id: "project-one",
    title: "درس العلوم",
    duration: 9999,
    settings: { aspectRatio: "invalid", background: "red", fps: 120 },
    tracks: []
  });

  assert.equal(project.duration, 0);
  assert.equal(project.settings.aspectRatio, "16:9");
  assert.equal(project.settings.background, "transparent");
  assert.equal(project.settings.fps, 30);
  assert.equal(project.tracks.length, 6);
});

test("clips split non-destructively and ripple deletion closes the gap", () => {
  const project = createProject();
  const source = { id: "source-one", type: "screen", name: "الشاشة", path: "sources/screen.webm", mimeType: "video/webm", duration: 20 };
  const track = project.tracks.find((item) => item.type === "screen");
  project.sources.push(source);
  project.clips.push(createClip(source, track, 0));
  project.duration = calculateProjectDuration(project);

  const split = splitClip(project, project.clips[0].id, 8);
  assert.equal(split.clips.length, 2);
  assert.equal(split.clips[0].out, 8);
  assert.equal(split.clips[1].in, 8);
  assert.equal(split.clips[1].start, 8);

  const deleted = rippleDelete(split, split.clips[0].id);
  assert.equal(deleted.clips.length, 1);
  assert.equal(deleted.clips[0].start, 0);
  assert.equal(deleted.duration, 12);
});

test("clip edges trim directly while preserving source boundaries and a visible duration", () => {
  const clip = { start: 5, in: 2, out: 12, speed: 1 };

  assert.deepEqual(
    trimClipEdge(clip, 20, "start", 3),
    { start: 8, in: 5, out: 12, speed: 1 }
  );
  assert.deepEqual(
    trimClipEdge(clip, 20, "start", -10),
    { start: 3, in: 0, out: 12, speed: 1 }
  );
  assert.equal(trimClipEdge(clip, 20, "end", -4).out, 8);
  assert.equal(trimClipEdge(clip, 20, "end", 20).out, 20);
  assert.ok(clipDuration(trimClipEdge(clip, 20, "end", -20)) >= 0.05);
});

test("recording tracks split and trim together as one linked recording", () => {
  const project = createProject();
  const groupId = "recording-group-one";
  const sources = ["screen", "camera", "microphone"].map((type) => ({
    id: `source-${type}`,
    type,
    name: type,
    path: `${type}.webm`,
    mimeType: "video/webm",
    duration: 12
  }));
  project.sources.push(...sources);
  sources.forEach((source) => {
    const track = project.tracks.find((item) => item.type === source.type);
    project.clips.push(createClip(source, track, 0, groupId));
  });
  project.effects.push({ ...createOverlay("text", 8), duration: 1 });
  project.captions.push({ ...createCaption(9, "نص متزامن"), end: 10 });
  project.markers.push({ id: "marker-after-trim", time: 10, label: "علامة" });

  const recoveredLegacyTrim = normalizeProject({
    ...structuredClone(project),
    clips: project.clips.map((clip) => ({ ...clip, start: 2, in: 2 }))
  });
  assert.equal(recoveredLegacyTrim.clips.every((clip) => clip.start === 0 && clip.in === 2), true);
  assert.equal(recoveredLegacyTrim.effects[0].start, 6);
  assert.equal(recoveredLegacyTrim.markers[0].time, 8);

  const primaryId = project.clips[0].id;
  assert.equal(linkedClipIds(project, primaryId).length, 3);

  const trimmed = trimLinkedClipEdges(project, primaryId, "start", 2);
  assert.deepEqual(trimmed.clips.map((clip) => [clip.start, clip.in]), [[0, 2], [0, 2], [0, 2]]);
  assert.equal(trimmed.effects[0].start, 6);
  assert.deepEqual([trimmed.captions[0].start, trimmed.captions[0].end], [7, 8]);
  assert.equal(trimmed.markers[0].time, 8);
  assert.equal(trimmed.duration, 10);

  const split = splitLinkedClips(project, primaryId, 5);
  assert.equal(split.clips.length, 6);
  assert.equal(split.clips.filter((clip) => clip.start === 5).length, 3);

  const rightScreen = split.clips.find((clip) => clip.sourceId === "source-screen" && clip.start === 5);
  const trimmedRight = trimLinkedClipEdges(split, rightScreen.id, "start", 1);
  assert.equal(trimmedRight.clips.filter((clip) => clip.start === 0 && clip.in === 0).length, 3);
  assert.equal(trimmedRight.clips.filter((clip) => clip.start === 5 && clip.in === 6).length, 3);
  assert.equal(trimmedRight.duration, 11);

  const leftScreen = split.clips.find((clip) => clip.sourceId === "source-screen" && clip.start === 0);
  const trimmedLeft = trimLinkedClipEdges(split, leftScreen.id, "end", -1);
  assert.equal(trimmedLeft.clips.filter((clip) => clip.start === 4 && clip.in === 5).length, 3);
  assert.equal(trimmedLeft.duration, 11);

  const deletedRight = rippleDelete(split, rightScreen.id);
  assert.equal(deletedRight.clips.length, 3);
  assert.equal(deletedRight.clips.every((clip) => clip.start === 0 && clip.in === 0 && clip.out === 5), true);
});

test("arrows preserve a normalized selectable direction", () => {
  assert.equal(createOverlay("arrow", 0).direction, "left");
  assert.equal(normalizeProject({ effects: [{ type: "arrow", direction: "up" }] }).effects[0].direction, "up");
  assert.equal(normalizeProject({ effects: [{ type: "arrow", direction: "diagonal" }] }).effects[0].direction, "left");
});

test("legacy linked clips recover from the old single-track ripple deletion overlap", () => {
  const project = createProject();
  const groupId = "legacy-recording-group";
  const sources = ["screen", "camera", "microphone"].map((type) => ({
    id: `legacy-${type}`,
    type,
    name: type,
    path: `${type}.webm`,
    mimeType: "video/webm",
    duration: 12
  }));
  project.sources.push(...sources);
  sources.forEach((source) => {
    const track = project.tracks.find((item) => item.type === source.type);
    project.clips.push(createClip(source, track, 0, groupId));
  });

  const split = splitLinkedClips(project, project.clips[0].id, 5);
  const corrupted = {
    ...split,
    clips: split.clips
      .filter((clip) => !(clip.sourceId === "legacy-screen" && clip.start === 0))
      .map((clip) => clip.start >= 5 ? { ...clip, start: clip.start - 5 } : clip)
  };
  const recovered = normalizeProject(corrupted);

  assert.equal(recovered.clips.length, 3);
  assert.equal(recovered.clips.every((clip) => clip.start === 0 && clip.in === 5), true);
});

test("history keeps one hundred non destructive edit operations", () => {
  let history = createHistory(createProject());

  for (let index = 0; index < 110; index += 1) {
    history = commitHistory(history, { ...history.present, title: `مشروع ${index}` });
  }

  assert.equal(history.past.length, 100);
  history = undoHistory(history);
  assert.equal(history.present.title, "مشروع 108");
  history = redoHistory(history);
  assert.equal(history.present.title, "مشروع 109");
});

test("SRT captions import and export with Arabic text", () => {
  const source = "1\n00:00:01,500 --> 00:00:04,000\nمرحبًا بكم في الدرس\n\n2\n00:00:05,000 --> 00:00:07,250\nلنبدأ الآن";
  const captions = parseSrt(source);

  assert.equal(captions.length, 2);
  assert.equal(captions[0].start, 1.5);
  assert.equal(captions[0].end, 4);
  assert.equal(captions[1].text, "لنبدأ الآن");
  assert.match(serializeSrt(captions), /00:00:05,000 --> 00:00:07,250/);
});

test("export dimensions and size estimates match the fixed presets", () => {
  assert.deepEqual(exportDimensions("1080p", "16:9"), { width: 1920, height: 1080 });
  assert.deepEqual(exportDimensions("1080p", "9:16"), { width: 1080, height: 1920 });
  assert.equal(estimateExportBytes(60, { quality: "720p", format: "mp4", aspectRatio: "16:9" }), 31_440_000);
  assert.equal(formatTime(3661.8), "01:01:01");
});

test("captions always use a positive bounded duration", () => {
  const caption = createCaption(3599.9, "نهاية الدرس");

  assert.equal(caption.start, 3599.9);
  assert.equal(caption.end, 3600);
});

test("visual keyframes normalize and remain ordered for smooth transforms", () => {
  const project = createProject();
  const source = { id: "source-keyframes", type: "screen", name: "الشاشة", path: "sources/keyframes.webm", mimeType: "video/webm", duration: 20 };
  const track = project.tracks.find((item) => item.type === "screen");
  const clip = createClip(source, track, 0);
  clip.keyframes = [
    { id: "late", time: 8, transform: { x: 90, y: 50, scale: 3, crop: 10 } },
    { id: "early", time: 2, transform: { x: 10, y: 50, scale: 1.5, crop: 0 } }
  ];
  project.sources.push(source);
  project.clips.push(clip);

  const normalized = normalizeProject(project);

  assert.deepEqual(normalized.clips[0].keyframes.map((keyframe) => keyframe.id), ["early", "late"]);
  assert.equal(normalized.clips[0].keyframes[1].transform.scale, 3);
});
