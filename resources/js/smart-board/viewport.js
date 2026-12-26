export function boardViewport(width, height, zoom = null, aspectRatio = "auto") {
  aspectRatio = aspectRatio.replaceAll(" ", "");
  const availableWidth = Math.max(1, width);
  const availableHeight = Math.max(1, height);
  const canvasWidth = Math.max(960, availableWidth);
  const ratio = aspectRatio === "16/9" ? 16 / 9 : aspectRatio === "4/3" ? 4 / 3 : null;
  const canvasHeight = ratio ? canvasWidth / ratio : Math.max(600, availableHeight);
  const fit = Math.min(availableWidth / canvasWidth, availableHeight / canvasHeight, 1);
  const scale = zoom === null ? fit : Math.max(fit, Math.min(2, zoom));
  return { width: canvasWidth, height: canvasHeight, scale, fit };
}
