// CineRAG front end: talks to the FastAPI server in app.py.

const EXAMPLES = [
  "Something like Interstellar, but shorter and more hopeful",
  "A funny animated movie the whole family can enjoy",
  "Movies with Tom Hanks",
  "The top rated sci-fi movies",
  "A tense thriller for a late night",
  "A feel-good movie after a long week",
];
const STATUS = ["Thinking…", "Searching the movie database…", "Comparing the matches…", "Writing the answer…"];

const $ = (selector) => document.querySelector(selector);
let threadId = sessionStorage.getItem("threadId") || null;
let busy = false;

// ---------- helpers ----------
const escapeHtml = (text) => String(text).replace(/[&<>"']/g, (c) =>
  ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

function posterUrl(movie) {
  return `/api/poster?title=${encodeURIComponent(movie.title)}&year=${movie.year}`;
}

// A small, safe Markdown renderer for the agent's answer (bold, italics, lists, paragraphs).
function renderMarkdown(text) {
  const inline = (s) => escapeHtml(s)
    .replace(/\*\*(.+?)\*\*/g, "<strong>$1</strong>")
    .replace(/(^|[^*])\*(?!\s)(.+?)\*(?!\*)/g, "$1<em>$2</em>");
  const out = [];
  let list = null;
  for (const raw of text.split("\n")) {
    const line = raw.trim();
    const bullet = line.match(/^[-*•]\s+(.*)/);
    const numbered = line.match(/^\d+[.)]\s+(.*)/);
    if (bullet || numbered) {
      const type = bullet ? "ul" : "ol";
      if (list !== type) { if (list) out.push(`</${list}>`); out.push(`<${type}>`); list = type; }
      out.push(`<li>${inline((bullet || numbered)[1])}</li>`);
      continue;
    }
    if (list) { out.push(`</${list}>`); list = null; }
    if (line) out.push(`<p>${inline(line)}</p>`);
  }
  if (list) out.push(`</${list}>`);
  return out.join("");
}

// ---------- landing ----------
function buildChips() {
  const chips = $("#chips");
  EXAMPLES.forEach((example) => {
    const chip = document.createElement("button");
    chip.type = "button";
    chip.className = "chip";
    chip.textContent = example;
    chip.onclick = () => ask(example);
    chips.appendChild(chip);
  });
}

async function buildRail() {
  const movies = await fetch("/api/movies").then((r) => r.json());
  $("#countLabel").textContent = `${movies.length} movies · click one to ask about it`;
  const rail = $("#rail");
  movies.forEach((movie) => {
    const item = document.createElement("button");
    item.type = "button";
    item.className = "mini";
    item.innerHTML = `
      <div class="poster"><img src="${posterUrl(movie)}" alt="${escapeHtml(movie.title)} poster" loading="lazy">
        <span class="rating">★ ${movie.rating}</span></div>
      <div class="title">${escapeHtml(movie.title)}</div>
      <div class="year">${movie.year} · ${escapeHtml(movie.genre.split(",")[0])}</div>`;
    item.onclick = () => ask(`Movies similar to ${movie.title}`);
    rail.appendChild(item);
  });
}

// ---------- conversation ----------
function showWorkspace() {
  $("#landing").classList.add("hidden");
  $("#workspace").classList.remove("hidden");
}

function addMessage(kind, html) {
  const box = document.createElement("div");
  box.className = `msg ${kind}`;
  box.innerHTML = html;
  $("#messages").appendChild(box);
  box.scrollIntoView({ behavior: "smooth", block: "end" });
  return box;
}

function renderCards(movies, label, seconds) {
  const grid = $("#grid");
  grid.innerHTML = "";
  $("#resultsLabel").textContent = label || "Recommendations";
  $("#resultsMeta").textContent = seconds ? `answered in ${seconds}s` : "";
  const template = $("#cardTemplate");
  movies.forEach((movie, index) => {
    const card = template.content.firstElementChild.cloneNode(true);
    card.style.animationDelay = `${index * 70}ms`;
    const img = card.querySelector("img");
    img.src = posterUrl(movie);
    img.alt = `${movie.title} poster`;
    card.querySelector(".rating").textContent = `★ ${movie.rating}`;
    card.querySelector("h3").innerHTML = `${escapeHtml(movie.title)} <span class="year">(${movie.year})</span>`;
    card.querySelector(".genres").innerHTML = movie.genre.split(",")
      .map((g) => `<span class="genre">${escapeHtml(g.trim())}</span>`).join("");
    card.querySelector(".overview").textContent = movie.overview;
    card.querySelector(".cast").textContent = `Cast: ${movie.cast}`;
    card.querySelector(".review").textContent = `“${movie.review}”`;
    grid.appendChild(card);
  });
}

function renderPath(steps) {
  $("#path").innerHTML = (steps || []).map((step) => {
    const kind = step.includes("final answer") ? "answer" : step.startsWith("agent →") ? "tool" : "";
    return `<span class="step ${kind}">${escapeHtml(step)}</span>`;
  }).join("");
}

async function ask(question) {
  question = (question || "").trim();
  if (!question || busy) return;
  busy = true;
  document.querySelectorAll("[data-form] button").forEach((b) => (b.disabled = true));
  showWorkspace();
  addMessage("user", escapeHtml(question));

  const typing = addMessage("bot", `<span class="typing"><span class="dots"><i></i><i></i><i></i></span><span class="status">${STATUS[0]}</span></span>`);
  let tick = 0;
  const timer = setInterval(() => {
    tick = Math.min(tick + 1, STATUS.length - 1);
    typing.querySelector(".status").textContent = STATUS[tick];
  }, 2500);

  try {
    const response = await fetch("/api/chat", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ message: question, thread_id: threadId }),
    });
    const data = await response.json();
    threadId = data.thread_id;
    sessionStorage.setItem("threadId", threadId);
    typing.remove();

    if (data.error) {
      addMessage("bot error", escapeHtml(data.error));
    } else {
      addMessage("bot", renderMarkdown(data.answer) + `<span class="meta">answered in ${data.seconds}s</span>`);
      renderPath(data.steps);
      if (data.movies && data.movies.length) renderCards(data.movies, data.movies_label, data.seconds);
    }
  } catch (error) {
    typing.remove();
    addMessage("bot error", "Could not reach the app. Is <code>python app.py</code> still running in Terminal?");
  } finally {
    clearInterval(timer);
    busy = false;
    document.querySelectorAll("[data-form] button").forEach((b) => (b.disabled = false));
    $("#workspace input").focus();
  }
}

function newChat() {
  threadId = null;
  sessionStorage.removeItem("threadId");
  $("#messages").innerHTML = "";
  $("#path").innerHTML = "";
  $("#grid").innerHTML = '<div class="empty">Ask a question and the agent\'s picks will appear here.</div>';
  $("#resultsMeta").textContent = "";
  $("#workspace").classList.add("hidden");
  $("#landing").classList.remove("hidden");
  $("#landing input").value = "";
  $("#landing input").focus();
}

// ---------- wiring ----------
document.querySelectorAll("[data-form]").forEach((form) => {
  form.addEventListener("submit", (event) => {
    event.preventDefault();
    const input = form.querySelector("input");
    const question = input.value;
    input.value = "";
    ask(question);
  });
});
$("#newChatBtn").onclick = newChat;
$("#howBtn").onclick = () => $("#howDialog").showModal();

sessionStorage.removeItem("threadId");   // a page reload starts a fresh conversation
threadId = null;
buildChips();
buildRail();
