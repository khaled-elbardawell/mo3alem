const DATABASE_NAME = "mo3alem-screen-recorder";
const DATABASE_VERSION = 2;
const PROJECT_STORE = "projects";
const HANDLE_STORE = "handles";
const JOURNAL_STORE = "journals";
const ROOT_DIRECTORY = "screen-recorder-projects";

function openDatabase() {
  return new Promise((resolve, reject) => {
    const request = indexedDB.open(DATABASE_NAME, DATABASE_VERSION);

    request.onupgradeneeded = () => {
      const database = request.result;
      if (!database.objectStoreNames.contains(PROJECT_STORE)) {
        database.createObjectStore(PROJECT_STORE, { keyPath: "id" });
      }
      if (!database.objectStoreNames.contains(HANDLE_STORE)) {
        database.createObjectStore(HANDLE_STORE);
      }
      if (!database.objectStoreNames.contains(JOURNAL_STORE)) {
        database.createObjectStore(JOURNAL_STORE, { keyPath: "id" });
      }
    };
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
  });
}

async function useStore(storeName, mode, callback) {
  const database = await openDatabase();

  return new Promise((resolve, reject) => {
    const transaction = database.transaction(storeName, mode);
    const store = transaction.objectStore(storeName);
    let result;

    try {
      result = callback(store);
    } catch (error) {
      database.close();
      reject(error);
      return;
    }

    transaction.oncomplete = () => resolve(result);
    transaction.onerror = () => reject(transaction.error);
    transaction.onabort = () => reject(transaction.error);
  }).finally(() => database.close());
}

export function supportsLocalProjects() {
  return "indexedDB" in globalThis && Boolean(navigator.storage?.getDirectory);
}

export async function initializeLocalStorage() {
  if (!supportsLocalProjects()) {
    return { supported: false, persisted: false, usage: 0, quota: 0 };
  }

  const persisted = await navigator.storage.persist?.().catch(() => false) || false;
  const estimate = await navigator.storage.estimate?.().catch(() => ({})) || {};

  return {
    supported: true,
    persisted,
    usage: Number(estimate.usage) || 0,
    quota: Number(estimate.quota) || 0
  };
}

export async function saveProject(project) {
  const snapshot = structuredClone(project);
  snapshot.updatedAt = new Date().toISOString();
  await useStore(PROJECT_STORE, "readwrite", (store) => store.put(snapshot));
  await clearProjectJournal(snapshot.id);

  return snapshot;
}

export async function loadProject(projectId) {
  const [project, journal] = await Promise.all([
    getStoredValue(PROJECT_STORE, projectId),
    getStoredValue(JOURNAL_STORE, projectId)
  ]);
  if (!journal) return project;
  if (!project || new Date(journal.updatedAt).getTime() > new Date(project.updatedAt).getTime()) {
    return { ...journal, recoveryState: "recovered" };
  }

  return project;
}

export async function listProjects() {
  const [projects, journals] = await Promise.all([
    getAllStoredValues(PROJECT_STORE),
    getAllStoredValues(JOURNAL_STORE)
  ]);
  const merged = new Map(projects.map((project) => [project.id, project]));
  journals.forEach((journal) => {
    const project = merged.get(journal.id);
    if (!project || new Date(journal.updatedAt).getTime() > new Date(project.updatedAt).getTime()) {
      merged.set(journal.id, { ...journal, recoveryState: "recovered" });
    }
  });

  return [...merged.values()].sort((first, second) =>
    new Date(second.updatedAt).getTime() - new Date(first.updatedAt).getTime());
}

export async function saveProjectJournal(project) {
  const snapshot = structuredClone(project);
  snapshot.updatedAt = new Date().toISOString();
  snapshot.recoveryState = "dirty";
  await useStore(JOURNAL_STORE, "readwrite", (store) => store.put(snapshot));
}

export async function clearProjectJournal(projectId) {
  await useStore(JOURNAL_STORE, "readwrite", (store) => store.delete(projectId));
}

export async function deleteProject(projectId) {
  await useStore(PROJECT_STORE, "readwrite", (store) => store.delete(projectId));
  await useStore(HANDLE_STORE, "readwrite", (store) => store.delete(projectId));
  await clearProjectJournal(projectId);

  if (navigator.storage?.getDirectory) {
    const root = await getProjectsRoot();
    await root.removeEntry(projectId, { recursive: true }).catch((error) => {
      if (error?.name !== "NotFoundError") throw error;
    });
  }
}

export async function saveProjectFolderHandle(projectId, handle) {
  if (!handle) return;
  await useStore(HANDLE_STORE, "readwrite", (store) => store.put(handle, projectId));
}

export async function loadProjectFolderHandle(projectId) {
  const database = await openDatabase();

  return new Promise((resolve, reject) => {
    const request = database.transaction(HANDLE_STORE).objectStore(HANDLE_STORE).get(projectId);
    request.onsuccess = () => resolve(request.result || null);
    request.onerror = () => reject(request.error);
  }).finally(() => database.close());
}

export async function chooseProjectFolder(projectId) {
  if (!("showDirectoryPicker" in window)) return null;
  const handle = await window.showDirectoryPicker({ id: "mo3alem-screen-recorder", mode: "readwrite", startIn: "videos" });
  await saveProjectFolderHandle(projectId, handle);

  return handle;
}

export async function createSourceWriter(projectId, sourceId, extension = "webm", mirrorDirectory = null) {
  const projectDirectory = await getProjectDirectory(projectId, true);
  const sourcesDirectory = await projectDirectory.getDirectoryHandle("sources", { create: true });
  const fileName = `${safeFileName(sourceId)}.${safeFileName(extension)}`;
  const fileHandle = await sourcesDirectory.getFileHandle(fileName, { create: true });
  const writable = await fileHandle.createWritable();
  const mirrorHandle = mirrorDirectory
    ? await mirrorDirectory.getFileHandle(fileName, { create: true }).catch(() => null)
    : null;
  const mirrorWritable = mirrorHandle ? await mirrorHandle.createWritable() : null;
  let bytes = 0;

  return {
    path: `sources/${fileName}`,
    async write(blob) {
      if (!blob?.size) return;
      await writable.write(blob);
      if (mirrorWritable) await mirrorWritable.write(blob);
      bytes += blob.size;
    },
    async close() {
      await writable.close();
      if (mirrorWritable) await mirrorWritable.close();
      return bytes;
    },
    async abort(reason) {
      await writable.abort(reason).catch(() => {});
      if (mirrorWritable) await mirrorWritable.abort(reason).catch(() => {});
    }
  };
}

export async function importSourceFile(projectId, sourceId, file) {
  const extension = file.name.split(".").pop()?.toLowerCase() || mimeExtension(file.type);
  const writer = await createSourceWriter(projectId, sourceId, extension);
  await writer.write(file);
  const bytes = await writer.close();

  return { path: writer.path, bytes };
}

export async function getSourceFile(projectId, path) {
  if (!path) return null;
  const projectDirectory = await getProjectDirectory(projectId, false);
  if (!projectDirectory) return null;
  const parts = String(path).split("/").filter(Boolean);
  let directory = projectDirectory;

  for (const part of parts.slice(0, -1)) {
    directory = await directory.getDirectoryHandle(part);
  }

  return (await directory.getFileHandle(parts.at(-1))).getFile();
}

export async function createTemporaryWriter(projectId, fileName) {
  const projectDirectory = await getProjectDirectory(projectId, true);
  const temporaryDirectory = await projectDirectory.getDirectoryHandle("temporary", { create: true });
  const fileHandle = await temporaryDirectory.getFileHandle(safeFileName(fileName), { create: true });
  const writable = await fileHandle.createWritable();

  return {
    fileHandle,
    async write(chunk) {
      await writable.write(chunk);
    },
    async close() {
      await writable.close();
      return fileHandle.getFile();
    },
    async abort(reason) {
      await writable.abort(reason).catch(() => {});
    }
  };
}

export async function removeTemporaryFile(projectId, fileName) {
  const projectDirectory = await getProjectDirectory(projectId, false);
  if (!projectDirectory) return;
  const temporaryDirectory = await projectDirectory.getDirectoryHandle("temporary").catch(() => null);
  await temporaryDirectory?.removeEntry(safeFileName(fileName)).catch(() => {});
}

export async function getStorageEstimate() {
  const estimate = await navigator.storage?.estimate?.().catch(() => ({})) || {};

  return { usage: Number(estimate.usage) || 0, quota: Number(estimate.quota) || 0 };
}

async function getProjectsRoot() {
  const originRoot = await navigator.storage.getDirectory();

  return originRoot.getDirectoryHandle(ROOT_DIRECTORY, { create: true });
}

async function getProjectDirectory(projectId, create) {
  const root = await getProjectsRoot();

  try {
    return await root.getDirectoryHandle(safeFileName(projectId), { create });
  } catch (error) {
    if (!create && error?.name === "NotFoundError") return null;
    throw error;
  }
}

function safeFileName(value) {
  return String(value || "file").replace(/[^a-z0-9._-]/gi, "-").slice(0, 180);
}

async function getStoredValue(storeName, key) {
  const database = await openDatabase();

  return new Promise((resolve, reject) => {
    const request = database.transaction(storeName).objectStore(storeName).get(key);
    request.onsuccess = () => resolve(request.result || null);
    request.onerror = () => reject(request.error);
  }).finally(() => database.close());
}

async function getAllStoredValues(storeName) {
  const database = await openDatabase();

  return new Promise((resolve, reject) => {
    const request = database.transaction(storeName).objectStore(storeName).getAll();
    request.onsuccess = () => resolve(request.result || []);
    request.onerror = () => reject(request.error);
  }).finally(() => database.close());
}

function mimeExtension(mimeType) {
  if (mimeType.includes("png")) return "png";
  if (mimeType.includes("jpeg")) return "jpg";
  if (mimeType.includes("webp")) return "webp";
  if (mimeType.includes("mp4")) return "mp4";
  if (mimeType.includes("mpeg")) return "mp3";

  return "webm";
}
