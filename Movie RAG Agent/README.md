---
title: Movie RAG Agent
emoji: 🎬
colorFrom: yellow
colorTo: purple
sdk: gradio
sdk_version: 6.33.1
python_version: "3.12"
app_file: app.py
pinned: false
short_description: Agentic RAG movie assistant with LangGraph, ChromaDB, Gemini
---

# 🎬 Movie RAG Agent (LangGraph)

**Live app:** _add your Hugging Face Space link here once it is running_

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

- **Retrieval (the tools):** the 32 movies in `movies.json` are turned into vectors by `SentenceTransformer` (`all-MiniLM-L6-v2`) and stored in an in-memory **ChromaDB** collection (cosine distance). `search_movies` finds movies by meaning. `top_rated_movies` lists the best movies of a genre.
- **The agent (the graph):** Gemini reads the question and chooses: call a tool, or answer. After each tool call the graph goes back to Gemini, so it can search again if the results were not good enough.
- **Grounding:** the instruction tells Gemini to answer using **only** the movies the tools returned.
- **Memory:** `MemorySaver` plus a `thread_id` per browser tab, so follow-ups like _"which of those is the oldest?"_ work, and two visitors never see each other's chat.
- **UI:** Gradio chat on the left, movie cards with posters on the right, and a "graph path" panel that shows the route the agent took (for example `agent → search_movies(...) → tools → agent → final answer`).

## Files

| File | What it does |
| --- | --- |
| `app.py` | The Gradio web app (chat, movie cards, graph path, new chat) |
| `agent.py` | Knowledge base, embeddings, ChromaDB, the two tools and the LangGraph graph |
| `posters.py` | Poster lookup (OMDb, then TMDb, then a built-in title card) and the HTML cards |
| `movies.json` | The 32 movies (ratings approximate, reviews written for the demo) |
| `requirements.txt` | Python packages (CPU-only PyTorch, to keep the build small) |
| `.env.example` | The settings the app reads; copy to `.env` for local runs |

## What changed from the workshop notebook

| Notebook | This app | Why |
| --- | --- | --- |
| Colab secrets, `getpass`, `IPython.display` | Reads environment variables (host secrets or a local `.env`) | Runs anywhere, not only in Colab |
| OMDb and TMDb keys written in the code | `OMDB_API_KEY` and `TMDB_API_KEY` secrets, both optional | Keys in a public repo get copied and abused |
| Global `last_found` list | Tools return `(text, movies)` with `response_format="content_and_artifact"`; the movies travel inside the `ToolMessage` | A global is shared by every visitor, so two people asking at once could see each other's posters |
| One fixed `thread_id` (`"student-1"`) | A new `thread_id` per browser tab, reset by "New chat" | Separate memory for each visitor |
| `gemini-2.5-flash` | `gemini-3.8-flash`, changeable with `GEMINI_MODEL` | Google now limits 2.5 models to accounts that used them before |
| One tool | Two tools (`search_movies`, `top_rated_movies`) | Shows the LLM *choosing* between tools (an idea from the notebook's "what to try next") |
| No loop limit | `recursion_limit` of 12 graph steps | Stops a confused agent from looping and spending quota |
| Title match with `in` | Bold-title or whole-word match | The movie "Up" no longer matches "cheer **up**" |
| Poster lookups one by one, every time | Looked up in parallel and cached; HTML escaped | Faster and safe |
| Placeholder images from placehold.co | Built-in SVG title cards | One less website that can fail |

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

## Host it for free on Hugging Face Spaces

InfinityFree (used for Interview Coach) only runs PHP and MySQL, so it cannot run Python, LangGraph or ChromaDB. Hugging Face Spaces runs Gradio apps for free (2 CPUs, 16 GB RAM). The app sleeps after about 48 hours without visitors and wakes up when someone opens it (the first load then takes a minute or two).

### 1. Get a Gemini API key
1. Open <https://aistudio.google.com/apikey> and sign in with a Google account.
2. Click **Create API key**, pick (or create) a project, and click **Create**.
3. Click **Copy**. Keep it somewhere private for step 4. Do not put it in any file you upload or push.

### 2. Create a Hugging Face account
1. Open <https://huggingface.co/join>, enter your email and a password, and click **Next**.
2. Choose a username (it becomes part of your app's link), fill the form and click **Create Account**.
3. Open the confirmation email and click the link.

### 3. Create the Space
1. Open <https://huggingface.co/new-space>.
2. **Space name:** `movie-rag-agent`.
3. **Short description:** `Agentic RAG movie assistant with LangGraph`.
4. **Select the Space SDK:** click **Gradio**, then template **Blank**.
5. **Space hardware:** keep **CPU Basic · FREE**.
6. Keep it **Public** so your teacher can open it.
7. Click **Create Space**.

### 4. Add the secrets (before uploading the code)
1. In your Space, click **Settings** (top right).
2. Scroll to **Variables and secrets** and click **New secret**.
3. **Name:** `GOOGLE_API_KEY`. **Value:** paste your Gemini key. Click **Save**.
4. Optional, for real posters: add `OMDB_API_KEY` and/or `TMDB_API_KEY` the same way, with your own free keys.

### 5. Upload the files
1. Click the **Files** tab, then **+ Contribute** → **Upload files**.
2. From the `Movie RAG Agent` folder, drag in these six files: `README.md`, `app.py`, `agent.py`, `posters.py`, `movies.json`, `requirements.txt`. (Do not upload `.env`.)
3. Click **Commit changes to main**.
4. Click the **App** tab. It shows **Building** for a few minutes, then **Running**, and the app appears.

Your link is `https://huggingface.co/spaces/<your-username>/movie-rag-agent`. Paste it at the top of this README.

### If something goes wrong
- **"The app has no Gemini API key yet":** the secret name must be exactly `GOOGLE_API_KEY`. After fixing it, click **Settings** → **Factory rebuild** (or **Restart this Space**).
- **Error mentioning the model (404 / not found):** add a variable `GEMINI_MODEL` with another model from <https://ai.google.dev/gemini-api/docs/models>, for example `gemini-3.5-flash-lite`.
- **Error 429 / quota:** the free Gemini tier has a per-minute and per-day limit. Wait a minute, or check your limits at <https://aistudio.google.com/rate-limit>.
- **Build failed:** open the **Logs** button next to the status badge and read the last red lines.

## Ideas to try next
- Add a third node that checks the answer only uses retrieved movies, and loops back if not.
- Add a rewrite node: if the best distance is weak, let the LLM rewrite the question before searching again.
- Load a bigger movie list (for example a CSV of a few thousand films) into ChromaDB.
- Stream the answer token by token with `app.stream(..., stream_mode="messages")`.
