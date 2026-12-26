import { makeId } from "./state.js";
import { createSourceWriter } from "./storage.js";

const CHUNK_INTERVAL = 2000;

export function captureCapabilities() {
  const secure = globalThis.isSecureContext || ["localhost", "127.0.0.1"].includes(location.hostname);

  return {
    secure,
    displayCapture: Boolean(navigator.mediaDevices?.getDisplayMedia),
    userMedia: Boolean(navigator.mediaDevices?.getUserMedia),
    mediaRecorder: "MediaRecorder" in globalThis,
    opfs: Boolean(navigator.storage?.getDirectory),
    fileSystemAccess: "showSaveFilePicker" in globalThis,
    documentPictureInPicture: "documentPictureInPicture" in globalThis,
    webCodecs: "VideoEncoder" in globalThis && "VideoDecoder" in globalThis
  };
}

export async function enumerateCaptureDevices(requestPermission = false) {
  let permissionStream = null;

  if (requestPermission) {
    permissionStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: true }).catch(() => null);
  }

  const devices = await navigator.mediaDevices.enumerateDevices().catch(() => []);
  permissionStream?.getTracks().forEach((track) => track.stop());

  return {
    microphones: devices.filter((device) => device.kind === "audioinput"),
    cameras: devices.filter((device) => device.kind === "videoinput")
  };
}

export class RecordingSession {
  constructor(projectId, options, callbacks = {}) {
    this.projectId = projectId;
    this.options = options;
    this.callbacks = callbacks;
    this.streams = new Map();
    this.recorders = [];
    this.sources = [];
    this.startedAt = 0;
    this.pausedAt = 0;
    this.pausedDuration = 0;
    this.timer = null;
    this.stopping = false;
    this.prepared = false;
    this.started = false;
    this.streamEnded = false;
    this.microphoneMuted = false;
  }

  async start() {
    await this.prepare();

    return this.startPrepared();
  }

  async prepare() {
    if (this.prepared) return this;

    const mode = this.options.mode || "screen";
    const quality = this.options.quality === "720p" ? { width: 1280, height: 720 } : { width: 1920, height: 1080 };

    try {
      if (mode !== "camera") {
        const displayStream = await navigator.mediaDevices.getDisplayMedia({
          video: { width: { ideal: quality.width }, height: { ideal: quality.height }, frameRate: { ideal: 30, max: 30 } },
          audio: Boolean(this.options.systemAudio),
          preferCurrentTab: false,
          selfBrowserSurface: "exclude",
          surfaceSwitching: "include",
          systemAudio: this.options.systemAudio ? "include" : "exclude"
        });
        this.streams.set("display", displayStream);
        displayStream.getVideoTracks()[0]?.addEventListener("ended", () => {
          this.streamEnded = true;
          if (this.started && !this.stopping) this.callbacks.onUnexpectedEnd?.("screen-ended");
        }, { once: true });
      }

      if (mode !== "screen") {
        const cameraStream = await navigator.mediaDevices.getUserMedia({
          video: {
            deviceId: this.options.cameraId ? { exact: this.options.cameraId } : undefined,
            width: { ideal: 1280 },
            height: { ideal: 720 },
            frameRate: { ideal: 30, max: 30 }
          },
          audio: false
        });
        this.streams.set("camera", cameraStream);
      }

      if (this.options.microphone) {
        const microphoneStream = await navigator.mediaDevices.getUserMedia({
          audio: {
            deviceId: this.options.microphoneId ? { exact: this.options.microphoneId } : undefined,
            echoCancellation: true,
            noiseSuppression: true,
            autoGainControl: true,
            channelCount: 1
          },
          video: false
        });
        this.streams.set("microphone", microphoneStream);
      }

      await this.prepareRecorders();
      this.prepared = true;

      return this;
    } catch (error) {
      await this.abort();
      throw error;
    }
  }

  async startPrepared() {
    if (!this.prepared) await this.prepare();
    if (this.started) return this;

    try {
      const hasEndedTrack = this.streamEnded || [...this.streams.values()].some((stream) => (
        stream.getTracks().some((track) => track.readyState === "ended")
      ));
      if (hasEndedTrack) throw new DOMException("The selected capture source ended before recording started.", "NotReadableError");

      this.recorders.forEach(({ recorder }) => recorder.start(CHUNK_INTERVAL));
      this.started = true;
      this.startedAt = performance.now();
      this.timer = window.setInterval(() => this.tick(), 250);
      this.callbacks.onStarted?.({ streams: this.streams });

      return this;
    } catch (error) {
      await this.abort();
      throw error;
    }
  }

  async prepareRecorders() {
    const display = this.streams.get("display");
    const camera = this.streams.get("camera");
    const microphone = this.streams.get("microphone");

    if (display?.getVideoTracks().length) {
      await this.addRecorder("screen", new MediaStream(display.getVideoTracks()));
    }
    if (display?.getAudioTracks().length) {
      await this.addRecorder("system-audio", new MediaStream(display.getAudioTracks()));
    }
    if (camera?.getVideoTracks().length) {
      await this.addRecorder(this.options.mode === "camera" ? "screen" : "camera", new MediaStream(camera.getVideoTracks()));
      camera.getVideoTracks()[0].addEventListener("ended", () => {
        if (this.started && !this.stopping) this.callbacks.onUnexpectedEnd?.("camera-ended");
      }, { once: true });
    }
    if (microphone?.getAudioTracks().length) {
      await this.addRecorder("microphone", new MediaStream(microphone.getAudioTracks()));
    }

  }

  async addRecorder(type, stream) {
    const sourceId = makeId(type);
    const mimeType = preferredMimeType(type.includes("audio") || type === "microphone");
    const recorder = new MediaRecorder(stream, {
      mimeType,
      videoBitsPerSecond: type === "screen" ? Number(this.options.videoBitrate) || 8_000_000 : 3_000_000,
      audioBitsPerSecond: 192_000
    });
    const writer = await createSourceWriter(this.projectId, sourceId, "webm", this.options.mirrorDirectory);
    const track = stream.getTracks()[0];
    const settings = track?.getSettings?.() || {};
    const source = {
      id: sourceId,
      type,
      name: this.options.mode === "camera" && type === "screen" ? "تسجيل الكاميرا" : sourceName(type),
      path: writer.path,
      mimeType: recorder.mimeType || mimeType,
      codec: recorder.mimeType || mimeType,
      duration: 0,
      width: Number(settings.width) || 0,
      height: Number(settings.height) || 0,
      bytes: 0,
      createdAt: new Date().toISOString()
    };
    let writeChain = Promise.resolve();
    let writeError = null;

    recorder.addEventListener("dataavailable", (event) => {
      if (!event.data?.size) return;
      writeChain = writeChain.then(() => {
        if (!writeError) return writer.write(event.data);
      }).catch((error) => {
        writeError = error;
        this.callbacks.onError?.(error);
      });
    });

    const stopped = new Promise((resolve, reject) => {
      recorder.addEventListener("stop", async () => {
        try {
          await writeChain;
          if (writeError) throw writeError;
          source.bytes = await writer.close();
          resolve(source);
        } catch (error) {
          await writer.abort(error);
          reject(error);
        }
      }, { once: true });
      recorder.addEventListener("error", (event) => {
        const error = event.error || new Error("تعذر تسجيل الوسائط.");
        this.callbacks.onError?.(error);
        reject(error);
      }, { once: true });
    });
    stopped.catch(() => {});

    this.sources.push(source);
    this.recorders.push({ recorder, source, stopped, writer });
  }

  pause() {
    if (!this.recorders.some(({ recorder }) => recorder.state === "recording")) return;
    this.recorders.forEach(({ recorder }) => {
      if (recorder.state === "recording") recorder.pause();
    });
    this.pausedAt = performance.now();
    this.callbacks.onPaused?.();
  }

  resume() {
    if (!this.recorders.some(({ recorder }) => recorder.state === "paused")) return;
    this.recorders.forEach(({ recorder }) => {
      if (recorder.state === "paused") recorder.resume();
    });
    this.pausedDuration += Math.max(0, performance.now() - this.pausedAt);
    this.pausedAt = 0;
    this.callbacks.onResumed?.();
  }

  toggleMicrophone() {
    this.microphoneMuted = !this.microphoneMuted;
    this.streams.get("microphone")?.getAudioTracks().forEach((track) => {
      track.enabled = !this.microphoneMuted;
    });

    return this.microphoneMuted;
  }

  addMarker() {
    return { id: makeId("marker"), time: this.elapsedSeconds(), label: `علامة ${new Date().toLocaleTimeString("ar")}` };
  }

  elapsedSeconds() {
    if (!this.startedAt) return 0;
    const endpoint = this.pausedAt || performance.now();

    return Math.max(0, (endpoint - this.startedAt - this.pausedDuration) / 1000);
  }

  tick() {
    const elapsed = this.elapsedSeconds();
    this.callbacks.onTick?.(elapsed);
    if (elapsed >= Number(this.options.maxDurationSeconds || 3600)) {
      this.callbacks.onLimitReached?.();
    }
  }

  async stop() {
    if (this.stopping) return this.stopping;
    this.stopping = this.finishStop();

    return this.stopping;
  }

  async finishStop() {
    if (!this.started) {
      await this.abort();

      return { duration: 0, sources: [] };
    }

    window.clearInterval(this.timer);
    const duration = Math.min(Number(this.options.maxDurationSeconds || 3600), this.elapsedSeconds());
    this.recorders.forEach(({ recorder }) => {
      if (recorder.state !== "inactive") recorder.stop();
    });
    try {
      const results = await Promise.allSettled(this.recorders.map(({ stopped }) => stopped));
      const sources = results.filter((result) => result.status === "fulfilled").map((result) => result.value);
      if (!sources.length && results.length) throw results.find((result) => result.status === "rejected").reason;
      sources.forEach((source) => { source.duration = duration; });
      const partial = results.some((result) => result.status === "rejected");
      this.callbacks.onStopped?.({ duration, sources, partial });
      return { duration, sources, partial };
    } finally {
      this.stopStreams();
    }
  }

  async abort() {
    window.clearInterval(this.timer);
    await Promise.allSettled(this.recorders.map(async ({ recorder, stopped, writer }) => {
      if (recorder.state === "inactive") {
        await writer.abort("Recording aborted");
        return;
      }

      recorder.stop();
      await stopped;
    }));
    this.stopStreams();
  }

  stopStreams() {
    this.streams.forEach((stream) => stream.getTracks().forEach((track) => track.stop()));
    this.streams.clear();
  }
}

export function createAudioMeter(stream, onLevel) {
  if (!stream?.getAudioTracks().length) return () => {};
  const context = new AudioContext();
  const analyser = context.createAnalyser();
  analyser.fftSize = 256;
  context.createMediaStreamSource(stream).connect(analyser);
  const values = new Uint8Array(analyser.frequencyBinCount);
  let frame = 0;

  const update = () => {
    analyser.getByteFrequencyData(values);
    const average = values.reduce((sum, value) => sum + value, 0) / Math.max(1, values.length);
    onLevel(Math.min(1, average / 128));
    frame = requestAnimationFrame(update);
  };

  update();

  return () => {
    cancelAnimationFrame(frame);
    context.close().catch(() => {});
  };
}

function preferredMimeType(audioOnly) {
  const candidates = audioOnly
    ? ["audio/webm;codecs=opus", "audio/webm"]
    : ["video/webm;codecs=vp9", "video/webm;codecs=vp8", "video/webm"];

  return candidates.find((mimeType) => MediaRecorder.isTypeSupported(mimeType)) || "";
}

function sourceName(type) {
  return {
    screen: "تسجيل الشاشة",
    camera: "تسجيل الكاميرا",
    microphone: "الميكروفون",
    "system-audio": "صوت النظام"
  }[type] || "وسائط مسجلة";
}
