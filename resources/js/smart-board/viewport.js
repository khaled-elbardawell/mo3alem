export function boardViewport(width, height, zoom = null, aspectRatio = "auto") {
  aspectRatio = aspectRatio.replaceAll(" ", "");
  const availableWidth = Math.max(1, width);
  const availableHeight = Math.max(1, height);
  const ratio = aspectRatio === "16/9" ? 16 / 9 : aspectRatio === "4/3" ? 4 / 3 : null;
  const automaticFit = Math.min(availableWidth / 960, availableHeight / 600, 1);
  const canvasWidth = ratio ? Math.max(960, availableWidth) : availableWidth / automaticFit;
  const canvasHeight = ratio ? canvasWidth / ratio : availableHeight / automaticFit;
  const fit = Math.min(availableWidth / canvasWidth, availableHeight / canvasHeight, 1);
  const scale = zoom === null ? fit : Math.max(fit, Math.min(2, zoom));
  return { width: canvasWidth, height: canvasHeight, scale, fit };
}
