"""The agent: knowledge base, vector store, tools and the LangGraph graph.

Graph:

    START -> agent (Gemini) --needs a tool?--> tools
               ^                                 |
               |________ results come back ______|
               |
               | no more tool calls
               v
              END

The LLM decides which tool to call (or none), not our code.
"""

import json
import os
import re
from pathlib import Path

import chromadb
import numpy as np
from langchain_core.messages import AIMessage, HumanMessage, SystemMessage, ToolMessage
from langchain_core.tools import tool
from langgraph.checkpoint.memory import MemorySaver
from langgraph.graph import START, MessagesState, StateGraph
from langgraph.prebuilt import ToolNode, tools_condition

# ---------------------------------------------------------------------------
# Settings (all can be changed with environment variables / host secrets)
# ---------------------------------------------------------------------------
EMBEDDING_MODEL = "all-MiniLM-L6-v2"                                 # 384 numbers per text
MODEL_DIR = Path(__file__).parent / ".model_cache"                   # downloaded once (about 80 MB)
# Flash-Lite answers in about a second; the bigger Flash models were timing out
# (504) or overloaded (503) when this was tested, so they are only fallbacks.
LLM_MODEL = os.getenv("GEMINI_MODEL", "gemini-3.5-flash-lite")      # the agent's brain
# Tried in order if the main model fails or is too slow
FALLBACK_MODELS = [m.strip() for m in os.getenv(
    "GEMINI_FALLBACK_MODELS", "gemini-3.1-flash-lite,gemini-3.8-flash").split(",") if m.strip()]
LLM_TIMEOUT = float(os.getenv("GEMINI_TIMEOUT", "20"))               # seconds per call
TOP_K = int(os.getenv("TOP_K", "5"))                                 # movies per search
MAX_GRAPH_STEPS = 12          # safety net: stops an agent that keeps looping

# ---------------------------------------------------------------------------
# 1. Knowledge base: 32 movies kept in movies.json
#    (Ratings are approximate; the one-line reviews were written for the demo.)
# ---------------------------------------------------------------------------
MOVIES = json.loads((Path(__file__).parent / "movies.json").read_text(encoding="utf-8"))
GENRES = sorted({g.strip() for m in MOVIES for g in m["genre"].split(",")})


def movie_to_text(movie):
    """Describe one movie as a single line. This is what gets embedded and what the LLM reads."""
    return (f"{movie['title']} ({movie['year']}) | Genre: {movie['genre']} | Rating: {movie['rating']} "
            f"| Cast: {movie['cast']} | Plot: {movie['overview']} | Review: {movie['review']}")


# ---------------------------------------------------------------------------
# 2. Embeddings + ChromaDB (built lazily, so importing this file is fast)
# ---------------------------------------------------------------------------
_embedder = None
_collection = None


class MiniLMEmbedder:
    """all-MiniLM-L6-v2, the same model SentenceTransformer uses, run with ONNX Runtime.

    ChromaDB already ships this, so we do not need PyTorch (about 700 MB less to
    install, and the app fits in a 512 MB free server). Vectors come out normalized.
    """

    def __init__(self):
        from chromadb.utils.embedding_functions import ONNXMiniLM_L6_V2
        ONNXMiniLM_L6_V2.DOWNLOAD_PATH = MODEL_DIR / EMBEDDING_MODEL
        self._embed = ONNXMiniLM_L6_V2(preferred_providers=["CPUExecutionProvider"])

    def encode(self, texts, normalize_embeddings=True):
        # One text at a time: a big batch makes ONNX Runtime reserve ~300 MB extra memory.
        return np.array([self._embed([text])[0] for text in texts], dtype=np.float32)


def get_embedder():
    global _embedder
    if _embedder is None:
        _embedder = MiniLMEmbedder()
    return _embedder


def get_collection():
    """Create the in-memory ChromaDB collection once and reuse it."""
    global _collection
    if _collection is None:
        texts = [movie_to_text(m) for m in MOVIES]
        vectors = get_embedder().encode(texts, normalize_embeddings=True)
        client = chromadb.EphemeralClient()
        collection = client.get_or_create_collection(
            name="movie_collection",
            metadata={"hnsw:space": "cosine"},   # cosine distance: 0 = same meaning
        )
        collection.add(
            ids=[str(i) for i in range(len(MOVIES))],
            embeddings=vectors.tolist(),
            documents=texts,
            metadatas=MOVIES,
        )
        _collection = collection
    return _collection


def search_movies_chroma(question, k=TOP_K):
    """Return the k movies whose meaning is closest to the question (smaller distance = closer)."""
    vector = get_embedder().encode([question], normalize_embeddings=True).tolist()
    results = get_collection().query(query_embeddings=vector, n_results=k)
    found = []
    for movie, distance in zip(results["metadatas"][0], results["distances"][0]):
        movie = dict(movie)
        movie["distance"] = round(float(distance), 3)
        found.append(movie)
    return found


def _as_bullets(found):
    return "\n".join("- " + movie_to_text(m) for m in found) or "No movies found."


# ---------------------------------------------------------------------------
# 3. Tools. response_format="content_and_artifact" means each tool returns
#    (text for the LLM, raw movie dicts for the UI). The dicts travel inside the
#    ToolMessage, so there is no global `last_found` shared between users.
# ---------------------------------------------------------------------------
@tool(response_format="content_and_artifact")
def search_movies(query: str):
    """Search the movie database by meaning. Use it to find movies by genre, mood, plot,
    cast member, theme or review, or movies similar to a title the user mentions.

    Args:
        query: what to look for, rephrased as a short description,
            for example "hopeful space adventure" or "Tom Hanks".
    """
    found = search_movies_chroma(query)
    return _as_bullets(found), found


@tool(response_format="content_and_artifact")
def top_rated_movies(genre: str, count: int = 3):
    """List the highest rated movies in one genre. Use it when the user asks for the
    best, top or highest rated movies of a genre.

    Args:
        genre: one genre name, for example "Sci-Fi", "Animation", "Drama" or "Comedy".
        count: how many movies to return (1 to 10).
    """
    count = max(1, min(int(count), 10))
    matches = [m for m in MOVIES if genre.strip().lower() in m["genre"].lower()]
    matches = sorted(matches, key=lambda m: m["rating"], reverse=True)[:count]
    if not matches:
        return f"No movies with genre '{genre}'. Known genres: {', '.join(GENRES)}.", []
    return _as_bullets(matches), [dict(m) for m in matches]


TOOLS = [search_movies, top_rated_movies]

INSTRUCTION = (
    "You are a friendly movie assistant for a small movie database. "
    "Use your tools to look up movies before recommending or describing any movie. "
    "You may call the tools more than once, for example with a reworded query if the first results are weak. "
    "Answer using ONLY movies that the tools returned in this conversation, and never invent details. "
    "When recommending, pick up to 3 movies that really fit (only the ones that fit, and never say a number "
    "you do not list), write each title in **bold** exactly as the tool wrote it, and give one short reason for each. "
    "If the tool results do not contain the answer, say so honestly. "
    "For small talk such as greetings, answer briefly without using the tools."
)


# ---------------------------------------------------------------------------
# 4. The graph
# ---------------------------------------------------------------------------
def build_app(llm=None):
    """Compile the LangGraph app. Pass `llm` to swap the model (used by the tests)."""
    if llm is None:
        from langchain_google_genai import ChatGoogleGenerativeAI

        def gemini(name):
            # Fail fast: the library default (6 retries with growing waits) makes the app
            # look frozen when a quota is used up or a model name is wrong.
            return ChatGoogleGenerativeAI(model=name, max_retries=0, timeout=LLM_TIMEOUT).bind_tools(TOOLS)

        llm_with_tools = gemini(LLM_MODEL).with_fallbacks(
            [gemini(name) for name in FALLBACK_MODELS if name != LLM_MODEL])
    else:
        llm_with_tools = llm.bind_tools(TOOLS)

    def agent_node(state: MessagesState):
        """Ask the LLM what to do next: call a tool, or answer."""
        reply = llm_with_tools.invoke([SystemMessage(INSTRUCTION)] + state["messages"])
        return {"messages": [reply]}

    graph = StateGraph(MessagesState)
    graph.add_node("agent", agent_node)
    graph.add_node("tools", ToolNode(TOOLS))
    graph.add_edge(START, "agent")
    graph.add_conditional_edges("agent", tools_condition)   # tool call -> tools, else -> END
    graph.add_edge("tools", "agent")
    return graph.compile(checkpointer=MemorySaver())        # remembers each thread_id's chat


def ask(app, question, thread_id):
    """Run one question through the graph.

    Returns (answer_text, movies_found_this_turn, steps) where steps lists the
    path the agent took, e.g. ["agent -> search_movies(query='space')", ...].
    """
    config = {"configurable": {"thread_id": thread_id}, "recursion_limit": MAX_GRAPH_STEPS}
    result = app.invoke({"messages": [HumanMessage(question)]}, config)
    messages = result["messages"]

    # Only look at the messages created for this question.
    start = max(i for i, m in enumerate(messages) if isinstance(m, HumanMessage))
    turn = messages[start + 1:]

    steps, found, seen = [], [], set()
    for m in turn:
        if isinstance(m, AIMessage) and m.tool_calls:
            for call in m.tool_calls:
                args = ", ".join(f"{k}={v!r}" for k, v in call["args"].items())
                steps.append(f"agent → {call['name']}({args})")
        elif isinstance(m, ToolMessage):
            movies = m.artifact or []
            steps.append(f"tools → returned {len(movies)} movies")
            for movie in movies:
                if movie["title"] not in seen:
                    seen.add(movie["title"])
                    found.append(movie)
    steps.append("agent → final answer")
    return messages[-1].text, found, steps


def pick_recommended(answer, found):
    """Keep the movies the answer actually mentions, in the order they appear in it."""
    positions = {}
    for movie in found:
        title = re.escape(movie["title"])
        # Prefer the **bold** titles the instruction asks for; otherwise an exact,
        # case-sensitive whole-word match (so the movie "Up" does not match "cheer up").
        hit = (re.search(r"\*\*" + title + r"\*\*", answer, re.IGNORECASE)
               or re.search(r"\b" + title + r"(?!\w)", answer))
        if hit:
            positions[movie["title"]] = hit.start()
    mentioned = [m for m in found if m["title"] in positions]
    return sorted(mentioned, key=lambda m: positions[m["title"]])
