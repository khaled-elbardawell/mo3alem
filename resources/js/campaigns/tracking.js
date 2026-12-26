function setupCampaignTracking() {
  const placements = [...document.querySelectorAll("[data-view-endpoint]")];

  if (!placements.length) return;

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || "";
  const visibilityTimers = new WeakMap();

  const postEngagement = (endpoint) => fetch(endpoint, {
    method: "POST",
    credentials: "same-origin",
    keepalive: true,
    headers: {
      Accept: "application/json",
      "X-CSRF-TOKEN": csrfToken
    }
  });

  const isHalfVisible = (placement) => {
    const rectangle = placement.getBoundingClientRect();
    const visibleWidth = Math.max(
      0,
      Math.min(rectangle.right, window.innerWidth) - Math.max(rectangle.left, 0)
    );
    const visibleHeight = Math.max(
      0,
      Math.min(rectangle.bottom, window.innerHeight) - Math.max(rectangle.top, 0)
    );
    const placementArea = rectangle.width * rectangle.height;

    return placementArea > 0
      && (visibleWidth * visibleHeight) / placementArea >= 0.5;
  };

  const clearVisibilityTimer = (placement) => {
    const timer = visibilityTimers.get(placement);

    if (timer) {
      window.clearTimeout(timer);
      visibilityTimers.delete(placement);
    }
  };

  const scheduleView = (placement, observer) => {
    if (
      placement.dataset.viewState
      || visibilityTimers.has(placement)
      || !isHalfVisible(placement)
    ) {
      return;
    }

    const image = placement.querySelector("img");

    if (image && (!image.complete || image.naturalWidth === 0)) {
      if (!image.dataset.viewLoadListener) {
        image.dataset.viewLoadListener = "waiting";
        image.addEventListener("load", () => {
          image.dataset.viewLoadListener = "loaded";
          scheduleView(placement, observer);
        }, { once: true });
      }

      return;
    }

    const timer = window.setTimeout(() => {
      visibilityTimers.delete(placement);

      if (document.visibilityState === "visible" && isHalfVisible(placement)) {
        recordView(placement, observer);
      }
    }, 1000);

    visibilityTimers.set(placement, timer);
  };

  const recordView = async (placement, observer = null) => {
    if (placement.dataset.viewState) return;

    clearVisibilityTimer(placement);
    placement.dataset.viewState = "pending";

    try {
      const response = await postEngagement(placement.dataset.viewEndpoint);

      if (!response.ok) throw new Error("Campaign view was not recorded.");

      placement.dataset.viewState = "recorded";
      observer?.unobserve(placement);
    } catch (_) {
      delete placement.dataset.viewState;
    }
  };

  placements.forEach((placement) => {
    placement.addEventListener("click", () => {
      postEngagement(placement.dataset.openEndpoint).catch(() => {});
    });
  });

  if (!("IntersectionObserver" in window)) {
    placements.forEach((placement) => recordView(placement));
    return;
  }

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting || entry.intersectionRatio < 0.5) {
        clearVisibilityTimer(entry.target);
        return;
      }

      scheduleView(entry.target, observer);
    });
  }, {
    threshold: [0, 0.5]
  });

  placements.forEach((placement) => {
    observer.observe(placement);
  });
}

setupCampaignTracking();

