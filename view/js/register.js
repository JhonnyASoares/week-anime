document.addEventListener("DOMContentLoaded", function () {
  getAnimes();
});

const form = document.getElementById("form-anime");
const seasonImportForm = document.getElementById("season-import-form");
const animeList = document.getElementById("anime-list");
const importSeasonButton = document.getElementById("import-season-button");
const importSeasonStatus = document.getElementById("import-season-status");
var selectedAnimeId = null;
var animeData = [];

seasonImportForm.addEventListener("submit", async function (event) {
  event.preventDefault();

  const year = seasonImportForm.elements.year.value;
  const season = seasonImportForm.elements.season.value;
  const confirmed = window.confirm(
    `Importar ${season} de ${year}? Isso substituirá todos os animes cadastrados e removerá suas associações com plataformas de streaming.`,
  );
  if (!confirmed) {
    return;
  }

  importSeasonButton.disabled = true;
  importSeasonStatus.textContent = "Buscando dados no MyAnimeList...";

  try {
    const formData = new FormData(seasonImportForm);
    formData.append("action", "import_season");
    const response = await fetch("api/Anime.php", {
      method: "POST",
      body: formData,
    });
    const result = await response.json();

    if (!response.ok || !result.success) {
      throw new Error(result.message || "Não foi possível importar a temporada.");
    }

    importSeasonStatus.textContent = result.message;
    showToast(result.message, "success");
    clearForm();
    getAnimes();
  } catch (error) {
    console.error("Erro ao importar temporada:", error);
    const message = error.message || "Não foi possível conectar com a API.";
    importSeasonStatus.textContent = message;
    showToast(message, "error");
  } finally {
    importSeasonButton.disabled = false;
  }
});

form.addEventListener("submit", async function (event) {
  event.preventDefault();

  const formData = new FormData(form);

  if (selectedAnimeId != null) {
    formData.append("id", selectedAnimeId);
  }

  for (const [key, value] of formData.entries()) {
    console.log(key, value);
  }

  try {
    const requisicao = await fetch("api/Anime.php", {
      method: "POST",
      body: formData,
    });

    const resposta_api = await requisicao.json();

    if (resposta_api.success) {
      showToast(resposta_api.message, "success");
      form.reset();
      getAnimes();
      clearForm();
    } else {
      showToast(resposta_api.message, "error");
    }
  } catch (erro) {
    console.error("Erro ao conectar com a API:", erro);
    showToast("Não foi possível conectar com a API.", "error");
  }
});

function getAnimes() {
  fetch("api/Anime.php?animes=true")
    .then((response) => response.json())
    .then((data) => {
      animeData = data;
      searchBar();
    })
    .catch((error) => {
      console.error("Erro ao buscar animes:", error);
    });
}

function searchBar() {
  const search = document
    .querySelector("#search-bar")
    .value.toLowerCase()
    .trim();

  const filteredAnimes = animeData.filter((anime) =>
    anime.name.toLowerCase().includes(search),
  );

  listAnimes(filteredAnimes);
}

function listAnimes(data) {
  animeList.innerHTML = "";

  data.forEach((anime) => {
    const animeItem = document.createElement("div");
    animeItem.classList.add("anime-item");
    animeItem.dataset.animeId = anime.id;
    animeItem.addEventListener("click", () => {
      updateFormWithAnimeData(anime);

      // Remove a seleção dos outros cards
      document.querySelectorAll(".anime-item").forEach((item) => {
        item.classList.remove("anime-selected");
      });

      // Seleciona o card clicado
      if (anime.id == selectedAnimeId) {
        animeItem.classList.add("anime-selected");
      }
    });

    const animeImage = document.createElement("img");
    animeImage.src = anime.image_url;
    animeImage.alt = anime.name;

    const animeName = document.createElement("span");
    animeName.classList.add("anime-name");
    animeName.textContent = anime.name;

    animeItem.appendChild(animeImage);
    animeItem.appendChild(animeName);

    animeList.appendChild(animeItem);
  });
}

function updateFormWithAnimeData(anime) {
  selectedAnimeId = anime.id;
  updateDisplayText();
  form.elements["name"].value = anime.name;
  form.elements["day"].value = anime.day;
  form.elements["link"].value = /^\d+$/.test(anime.link)
    ? `https://myanimelist.net/anime/${anime.link}`
    : anime.link;
  form.elements["image_url"].value = anime.image_url;
  form.elements["time"].value = anime.time;

  // Atualiza os checkboxes de streaming
  const streamingCheckboxes = form.querySelectorAll(
    'input[name="streaming[]"]',
  );

  streamingCheckboxes.forEach((checkbox) => {
    checkbox.checked = anime.streaming.includes(Number(checkbox.value));
  });
}

function updateDisplayText() {
  const formTitle = document.getElementById("form-title");
  const formSubtitle = document.getElementById("form-subtitle");
  const submitButton = document.getElementById("submit-button");

  if (selectedAnimeId) {
    formTitle.textContent = "Editar Anime";
    formSubtitle.textContent = "Edite os detalhes do anime selecionado.";
    submitButton.textContent = "Salvar Alterações";
  } else {
    formTitle.textContent = "Adicionar Anime";
    formSubtitle.textContent = "Cadastre um novo anime na sua lista.";
    submitButton.textContent = "Adicionar Anime";
  }
}

function clearForm() {
  var searchBar = document.getElementById("search-bar");
  searchBar.value = "";

  selectedAnimeId = null;
  updateDisplayText();

  var $day = form.elements["day"].value;
  form.reset();
  form.elements["day"].value = $day;

  // Limpa os checkboxes de streaming
  const streamingCheckboxes = form.querySelectorAll(
    'input[name="streaming[]"]',
  );
  streamingCheckboxes.forEach((checkbox) => {
    checkbox.checked = false;
  });
}
