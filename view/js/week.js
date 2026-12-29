const VISIBILITY_SETTINGS_KEY = "weekAnimeVisibilitySettings";
const seasonKey = document.body.dataset.seasonKey || "manual";
const settingsToggle = document.getElementById("anime-settings-toggle");
const settingsPanel = document.getElementById("anime-visibility-panel");
const settingsList = document.getElementById("anime-visibility-list");
const visibilityStatus = document.getElementById("visibility-status");
const animeLinks = Array.from(
  document.querySelectorAll(".anime-list a[data-visibility-id]"),
);

let hiddenAnimeIds = loadVisibilitySettings();
applyVisibilitySettings();
buildVisibilityList();

settingsToggle.addEventListener("click", () => {
  const isOpen = settingsPanel.hidden;
  settingsPanel.hidden = !isOpen;
  settingsToggle.setAttribute("aria-expanded", String(isOpen));
});

document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && !settingsPanel.hidden) {
    settingsPanel.hidden = true;
    settingsToggle.setAttribute("aria-expanded", "false");
    settingsToggle.focus();
  }
});

function loadVisibilitySettings() {
  const savedSettings = localStorage.getItem(VISIBILITY_SETTINGS_KEY);
  if (!savedSettings) {
    return new Set();
  }

  let settings;
  try {
    settings = JSON.parse(savedSettings);
  } catch (error) {
    console.warn("As preferências de visibilidade estavam inválidas.", error);
    localStorage.removeItem(VISIBILITY_SETTINGS_KEY);
    return new Set();
  }

  if (
    settings.seasonKey !== seasonKey ||
    !Array.isArray(settings.hiddenAnimeIds) ||
    typeof settings.savedAt !== "string"
  ) {
    localStorage.removeItem(VISIBILITY_SETTINGS_KEY);
    return new Set();
  }
  visibilityStatus.textContent = `Preferências são salvas em localmente em seu navegador.`;
  // visibilityStatus.textContent = `Preferências salvas em ${new Date(settings.savedAt).toLocaleString()}.`;
  console.log(
    `Preferências salvas em ${new Date(settings.savedAt).toLocaleString()}.`,
  );
  return new Set(settings.hiddenAnimeIds.map(String));
}

function saveVisibilitySettings(nextHiddenIds) {
  const savedAt = new Date().toISOString();
  try {
    localStorage.setItem(
      VISIBILITY_SETTINGS_KEY,
      JSON.stringify({
        seasonKey,
        savedAt,
        hiddenAnimeIds: Array.from(nextHiddenIds),
      }),
    );
  } catch (error) {
    console.error(
      "Não foi possível salvar as preferências de visibilidade.",
      error,
    );
    visibilityStatus.textContent =
      "Não foi possível salvar as preferências neste navegador.";
    return false;
  }

  hiddenAnimeIds = nextHiddenIds;
  visibilityStatus.textContent = `Preferências salvas em ${new Date(savedAt).toLocaleString()}.`;
  return true;
}

function applyVisibilitySettings() {
  animeLinks.forEach((link) => {
    link.hidden = hiddenAnimeIds.has(link.dataset.visibilityId);
  });
}

function buildVisibilityList() {
  let hasAnimes = false;

  document.querySelectorAll(".day-section").forEach((daySection) => {
    const links = Array.from(
      daySection.querySelectorAll(".anime-list a[data-visibility-id]"),
    );
    if (links.length === 0) {
      return;
    }

    hasAnimes = true;
    const group = document.createElement("section");
    group.className = "visibility-day";

    const heading = document.createElement("h3");
    heading.textContent = daySection
      .querySelector("h2 span")
      .textContent.trim();
    group.appendChild(heading);

    links.forEach((link) => {
      const id = link.dataset.visibilityId;
      const name = link.querySelector(".anime-name span").textContent.trim();
      const row = document.createElement("div");
      row.className = "visibility-anime";

      const animeImage = document.createElement("img");
      animeImage.className = "visibility-anime-image";
      animeImage.src = link.dataset.imageUrl;
      animeImage.alt = "";
      animeImage.loading = "lazy";

      const animeName = document.createElement("span");
      animeName.className = "visibility-anime-name";
      animeName.textContent = name;

      const toggle = document.createElement("button");
      toggle.className = "visibility-toggle";
      toggle.type = "button";
      toggle.addEventListener("click", () => {
        const nextHiddenIds = new Set(hiddenAnimeIds);
        if (nextHiddenIds.has(id)) {
          nextHiddenIds.delete(id);
        } else {
          nextHiddenIds.add(id);
        }

        if (saveVisibilitySettings(nextHiddenIds)) {
          link.hidden = nextHiddenIds.has(id);
          updateVisibilityButton(toggle, name, nextHiddenIds.has(id));
        }
      });
      updateVisibilityButton(toggle, name, hiddenAnimeIds.has(id));

      row.append(animeImage, animeName, toggle);
      group.appendChild(row);
    });

    settingsList.appendChild(group);
  });

  if (!hasAnimes) {
    const emptyMessage = document.createElement("p");
    emptyMessage.textContent = "Não há animes cadastrados para configurar.";
    settingsList.appendChild(emptyMessage);
  }
}

function updateVisibilityButton(button, animeName, isHidden) {
  button.replaceChildren(createEyeIcon(!isHidden));
  button.setAttribute("aria-pressed", String(!isHidden));
  button.setAttribute(
    "aria-label",
    `${isHidden ? "Mostrar" : "Ocultar"} ${animeName}`,
  );
  button.title = isHidden ? "Mostrar anime" : "Ocultar anime";
}

function createEyeIcon(isVisible) {
  const icon = document.createElement("img");
  icon.src = isVisible
    ? "view/icons/eye-open.svg"
    : "view/icons/eye-closed.svg";
  icon.alt = "";
  return icon;
}

function toggleDay(dayId, button) {
  const animeList = document.getElementById(dayId);

  const isHidden = animeList.classList.toggle("collapsed");

  button.textContent = isHidden ? "+" : "−";
}
