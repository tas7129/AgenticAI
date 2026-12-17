# 🎬 CineRAG: Movie RAG Agent (LangGraph)

**Live app:** _add your Render link here once it is running_

An **agentic RAG** movie assistant. Instead of a fixed list of steps, the agent is a **graph** and the LLM decides what to do next: search, search again with better words, use a different tool, or answer.

![Screenshot](docs/preview.png)

## How it works

```
 START
   |
   v
 agent  (Gemini)  ---- needs a tool? ---->  tools  (search_movies, top_rated_movies)
   ^                                          |
   |____________ results come back ___________|
   |
   | no more tool calls
   v
  END   (the answer)
```

- **Retrieval (the tools):** the 32 movies in `movies.json` are turned into vectors by the `all-MiniLM-L6-v2` embedding model (the same model `SentenceTransformer` uses, run through ChromaDB's built-in ONNX runtime) and stored in an in-memory **ChromaDB** collection (cosine distance). `search_movies` finds movies by meaning. `top_rated_movies` lists the best movies of a genre.
- **The agent (the graph):** Gemini reads the question and chooses: call a tool, or answer. After each tool call the graph goes back to Gemini, so it can search again if the results were not good enough.
- **Grounding:** the instruction tells Gemini to answer using **only** the movies the tools returned.
- **Memory:** `MemorySaver` plus a `thread_id` per browser tab, so follow-ups like _"which of those is the oldest?"_ work, and two visitors never see each other's chat.
- **UI:** a custom HTML/CSS/JavaScript page served by a small FastAPI server. A landing page with a search box, example chips and a poster rail of the whole collection; then a chat on the left and the agent's picks as poster cards on the right, with the path the agent took through the graph (for example `agent → search_movies(...)`, `tools → returned 5 movies`, `agent → final answer`).
- **Speed:** the agent uses `gemini-3.5-flash-lite` (about a second per call) and falls back to `gemini-3.1-flash-lite`, then `gemini-3.8-flash`, with a 20 second limit per call, so a busy model never freezes the page.

## Files

| File | What it does |
| --- | --- |
| `app.py` | FastAPI server: `/api/chat` runs the agent, `/api/movies` lists the collection, `/api/poster` serves posters |
| `static/` | The web page: `index.html`, `style.css`, `app.js` |
| `agent.py` | Knowledge base, embeddings, ChromaDB, the two tools and the LangGraph graph |
| `posters.py` | Poster lookup (Wikipedia with no key, then OMDb/TMDb if you add keys, then a built-in title card), cached in `posters_cache.json` |
| `movies.json` | The 32 movies (ratings approximate, reviews written for the demo) |
| `requirements.txt` | Python packages (no PyTorch, so it fits a 512 MB free server) |
| `.env.example` | The settings the app reads; copy to `.env` for local runs |

## What changed from the workshop notebook

| Notebook | This app | Why |
| --- | --- | --- |
| Colab secrets, `getpass`, `IPython.display` | Reads environment variables (host secrets or a local `.env`) | Runs anywhere, not only in Colab |
| OMDb and TMDb keys written in the code | `OMDB_API_KEY` and `TMDB_API_KEY` secrets, both optional | Keys in a public repo get copied and abused |
| Global `last_found` list | Tools return `(text, movies)` with `response_format="content_and_artifact"`; the movies travel inside the `ToolMessage` | A global is shared by every visitor, so two people asking at once could see each other's posters |
| One fixed `thread_id` (`"student-1"`) | A new `thread_id` per browser tab, reset by "New chat" | Separate memory for each visitor |
| `gemini-2.5-flash` | `gemini-3.5-flash-lite` with automatic fallbacks, changeable with `GEMINI_MODEL` | 2.5 models are no longer available to new users, and the bigger 3.x Flash models were timing out when tested |
| One tool | Two tools (`search_movies`, `top_rated_movies`) | Shows the LLM *choosing* between tools (an idea from the notebook's "what to try next") |
| No loop limit | `recursion_limit` of 12 graph steps | Stops a confused agent from looping and spending quota |
| Title match with `in` | Bold-title or whole-word match | The movie "Up" no longer matches "cheer **up**" |
| Poster lookups one by one, every time | Loaded by the browser in parallel and cached; all text escaped | Faster and safe |
| `SentenceTransformer` (pulls in PyTorch, about 1 GB of RAM) | Same `all-MiniLM-L6-v2` model through ChromaDB's ONNX runtime, about 400 MB for the whole app | Fits Render's free 512 MB plan |
| Gradio interface | Custom page (FastAPI + HTML/CSS/JS) | Full control over the look |
| Posters only with OMDb/TMDb keys | Wikipedia posters with no key, cached; SVG title card as a last resort | Works out of the box |

## Run it on your computer

```bash
cd "Movie RAG Agent"
python -m venv .venv
source .venv/bin/activate          # Windows: .venv\Scripts\activate
pip install -r requirements.txt
cp .env.example .env               # then open .env and paste your Gemini key after GOOGLE_API_KEY=
python app.py                      # open http://127.0.0.1:7860
```

The first start downloads the embedding model (about 90 MB).

## Host it for free on Render

InfinityFree (used for Interview Coach) only runs PHP and MySQL, so it cannot run Python. Hugging Face Spaces stopped offering free CPU Gradio Spaces to new accounts in 2026. [Render](https://render.com)'s free web service needs no card: 512 MB RAM, it sleeps after 15 minutes without visitors, and the first visit after that takes about a minute to wake it up.

### 1. Get a Gemini API key
Open <https://aistudio.google.com/apikey>, click **Create API key**, and copy the key somewhere private. Never put it in a file you push.

### 2. Create a Render account
1. Open <https://dashboard.render.com/register>.
2. Click **GitHub** and sign in with your GitHub account (`tas7129`), then click **Authorize Render**.
3. Answer the short welcome questions if asked.

### 3. Create the web service
1. In the Render dashboard click **+ New** (top right) → **Web Service**.
2. Under **Git Provider** click **GitHub**, then **Configure account** / **Connect GitHub**, choose **Only select repositories**, pick `AgenticAI`, and click **Install**. Back in Render, click the `AgenticAI` repository.
3. Fill in the form:
   - **Name:** `movie-rag-agent`
   - **Language:** `Python 3`
   - **Branch:** `main`
   - **Region:** the one closest to you (for India, **Singapore**)
   - **Root Directory:** `Movie RAG Agent`
   - **Build Command:** `pip install -r requirements.txt && python -c "import agent; agent.get_embedder().encode(['warm up'])"`
   - **Start Command:** `python app.py`
   - **Instance Type:** **Free**
4. Under **Environment Variables** click **+ Add Environment Variable** and add:
   - `GOOGLE_API_KEY` = your Gemini key
   - `PYTHON_VERSION` = `3.12.12`
   - Optional, for real posters: `OMDB_API_KEY` and/or `TMDB_API_KEY`
5. Click **Deploy Web Service**. The log shows the build (about 3 to 5 minutes). When it says **Your service is live**, open the link at the top (`https://movie-rag-agent-xxxx.onrender.com`).

### If something goes wrong
- **"The app has no Gemini API key yet":** check the variable name is exactly `GOOGLE_API_KEY` (**Environment** tab), then click **Manual Deploy** → **Deploy latest commit**.
- **Error mentioning the model (404 / not found):** add a variable `GEMINI_MODEL` with another model from <https://ai.google.dev/gemini-api/docs/models>, for example `gemini-3.5-flash-lite`.
- **Error 429 / quota:** the free Gemini tier has a per-minute and per-day limit. Wait a minute, or check <https://aistudio.google.com/rate-limit>.
- **"Ran out of memory" or the build fails:** open the **Logs** tab and read the last red lines.

## Ideas to try next
- Add a third node that checks the answer only uses retrieved movies, and loops back if not.
- Add a rewrite node: if the best distance is weak, let the LLM rewrite the question before searching again.
- Load a bigger movie list (for example a CSV of a few thousand films) into ChromaDB.
- Stream the answer token by token with `app.stream(..., stream_mode="messages")`.
