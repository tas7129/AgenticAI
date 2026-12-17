"""CineRAG: the web app around the LangGraph agent in agent.py.

Run:  python app.py   then open http://127.0.0.1:7860
Needs GOOGLE_API_KEY in a .env file next to this one (see .env.example).

The page itself is static/index.html (HTML, CSS and JavaScript). This file is a
small FastAPI server with three endpoints the page calls:
  POST /api/chat     run the agent on a question
  GET  /api/movies   the whole movie list (for the "Browse" view)
  GET  /api/poster   a movie's poster (redirect to the image, or a built-in SVG)
"""

import os
import threading
import time
import uuid
from pathlib import Path

try:                                   # load the local .env file
    from dotenv import load_dotenv
    load_dotenv(Path(__file__).parent / ".env")
except ImportError:
    pass

import uvicorn
from fastapi import FastAPI
from fastapi.responses import FileResponse, RedirectResponse, Response
from fastapi.staticfiles import StaticFiles
from pydantic import BaseModel

import agent
from posters import get_poster_url, placeholder_svg, prefetch

HERE = Path(__file__).parent

print("Loading the embedding model and building the vector store...")
agent.get_collection()
APP = agent.build_app() if os.getenv("GOOGLE_API_KEY") else None
print("Gemini model:", agent.LLM_MODEL, "| fallbacks:", ", ".join(agent.FALLBACK_MODELS))
if APP is None:
    print("WARNING: GOOGLE_API_KEY is not set. Put it in the .env file next to app.py.")

threading.Thread(target=prefetch, args=(agent.MOVIES,), daemon=True).start()   # posters in the background

server = FastAPI(title="CineRAG")
server.mount("/static", StaticFiles(directory=HERE / "static"), name="static")


class ChatRequest(BaseModel):
    message: str
    thread_id: str | None = None


@server.get("/")
def home():
    return FileResponse(HERE / "static" / "index.html")


@server.get("/api/movies")
def all_movies():
    return sorted(agent.MOVIES, key=lambda m: m["rating"], reverse=True)


@server.post("/api/chat")
def chat(request: ChatRequest):
    """Runs in a worker thread, so several visitors can ask at once."""
    message = request.message.strip()[:500]
    thread_id = request.thread_id or str(uuid.uuid4())
    if not message:
        return {"thread_id": thread_id, "error": "Please type a question."}
    if APP is None:
        return {"thread_id": thread_id,
                "error": "No Gemini API key found. Add GOOGLE_API_KEY=your-key to the .env file "
                         "next to app.py, then restart the app."}

    print(f"\nQuestion: {message}")
    started = time.time()
    try:
        answer, found, steps = agent.ask(APP, message, thread_id)
    except Exception as error:                          # quota, network, wrong model...
        print(f"  Agent error after {time.time() - started:.1f}s: {error!r}"[:1500])
        return {"thread_id": thread_id, "error": friendly_error(error)}

    for step in steps:
        print("  ", step)
    seconds = round(time.time() - started, 1)
    print(f"   done in {seconds}s")

    picked = agent.pick_recommended(answer, found)
    return {
        "thread_id": thread_id,
        "answer": answer,
        "movies": picked or found,
        "movies_label": "The agent's picks" if picked else ("What the search found" if found else ""),
        "steps": steps,
        "seconds": seconds,
    }


def friendly_error(error):
    text = str(error)
    if "API key not valid" in text or "API_KEY_INVALID" in text:
        return "Gemini says the API key is not valid. Check GOOGLE_API_KEY in the .env file, then restart."
    if "429" in text or "RESOURCE_EXHAUSTED" in text or "quota" in text.lower():
        return "Gemini's free quota is used up for now. Wait a minute and try again."
    if "timed out" in text.lower() or "timeout" in text.lower():
        return "Gemini took too long to answer. Check your internet connection and try again."
    return f"The agent hit an error: {type(error).__name__}: {text[:300]}"


@server.get("/api/poster")
def poster(title: str, year: int):
    url = get_poster_url(title, year)
    if url:
        return RedirectResponse(url, headers={"Cache-Control": "public, max-age=86400"})
    return Response(placeholder_svg(title), media_type="image/svg+xml")


if __name__ == "__main__":
    port = int(os.getenv("PORT", "7860"))
    host = "0.0.0.0" if os.getenv("PORT") else "127.0.0.1"
    print(f"\nOpen http://127.0.0.1:{port} in your browser (Ctrl + C to stop)\n")
    uvicorn.run(server, host=host, port=port, log_level="warning")
