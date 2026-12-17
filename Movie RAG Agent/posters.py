"""Poster lookup. Only for looks, not part of RAG.

Order: Wikipedia (free, no key) -> OMDb -> TMDb (only if you set their keys)
-> a built-in SVG title card. Results are saved in posters_cache.json, so each
poster is looked up once, even across restarts.

Wikipedia blocks bursts of requests (HTTP 429), so at startup prefetch() asks
for all movies in a few batched requests (up to 50 titles each), and single
lookups go out one at a time.
"""

import html
import json
import os
import ssl
import threading
import time
import urllib.parse
import urllib.request
from pathlib import Path

OMDB_KEY = os.getenv("OMDB_API_KEY", "")
TMDB_KEY = os.getenv("TMDB_API_KEY", "")
CACHE_FILE = Path(__file__).parent / "posters_cache.json"
# Wikipedia asks API clients to name themselves with a way to reach the project
HEADERS = {"User-Agent": "CineRAG/1.0 (https://github.com/tas7129/AgenticAI; student project)"}

try:                     # macOS Python often lacks root certificates; certifi brings its own
    import certifi
    SSL_CONTEXT = ssl.create_default_context(cafile=certifi.where())
except ImportError:
    SSL_CONTEXT = ssl.create_default_context()

_lock = threading.Lock()
_network_lock = threading.Lock()      # one outside lookup at a time
try:
    _cache = json.loads(CACHE_FILE.read_text(encoding="utf-8"))
except Exception:
    _cache = {}


def _read_json(url):
    request = urllib.request.Request(url, headers=HEADERS)
    with urllib.request.urlopen(request, timeout=8, context=SSL_CONTEXT) as response:
        return json.loads(response.read().decode())


def _wikipedia_thumbnails(pages):
    """Ask Wikipedia for the main image of up to 50 pages in ONE request.
    Returns {requested page name: image url} for the pages that have one."""
    query = urllib.parse.urlencode({
        "action": "query", "format": "json", "redirects": 1, "titles": "|".join(pages),
        "prop": "pageimages", "piprop": "thumbnail", "pithumbsize": 500, "pilicense": "any",
    })
    data = _read_json("https://en.wikipedia.org/w/api.php?" + query).get("query", {})
    final = {name: name for name in pages}            # follow renames and redirects
    for step in data.get("normalized", []) + data.get("redirects", []):
        for name, current in final.items():
            if current == step["from"]:
                final[name] = step["to"]
    images = {info["title"]: info["thumbnail"]["source"]
              for info in data.get("pages", {}).values() if "thumbnail" in info}
    return {name: images[current] for name, current in final.items() if current in images}


def _candidates(title, year):
    # Most specific first: plain "The Martian" is a disambiguation page.
    return [f"{title} ({year} film)", f"{title} (film)", title]


def _poster_from_wikipedia(title, year):
    try:
        for page in _candidates(title, year):
            found = _wikipedia_thumbnails([page])
            if page in found:
                return found[page]
    except Exception as error:
        print("Wikipedia poster failed for", title, "->", error)
    return None


def prefetch(movies):
    """Fill the cache for every movie with a handful of batched Wikipedia requests."""
    todo = [m for m in movies if f"{m['title']} ({m['year']})" not in _cache]
    if not todo:
        return
    with _network_lock:
        for attempt in range(3):                       # "(YEAR film)", then "(film)", then the plain title
            pages = {_candidates(m["title"], m["year"])[attempt]: m for m in todo}
            try:
                found = _wikipedia_thumbnails(list(pages))
            except Exception as error:
                print("Poster prefetch stopped:", error)
                break
            for page, url in found.items():
                movie = pages[page]
                _remember(f"{movie['title']} ({movie['year']})", url)
            todo = [m for m in todo if f"{m['title']} ({m['year']})" not in _cache]
            if not todo:
                break
            time.sleep(1)
    print(f"Posters ready: {len(movies) - len(todo)} of {len(movies)}")


def _remember(key, url):
    with _lock:
        _cache[key] = url
        try:
            CACHE_FILE.write_text(json.dumps(_cache, indent=1), encoding="utf-8")
        except OSError:
            pass


def _poster_from_omdb(title, year):
    if not OMDB_KEY:
        return None
    query = urllib.parse.urlencode({"t": title, "y": year, "apikey": OMDB_KEY})
    try:
        poster = _read_json("https://www.omdbapi.com/?" + query).get("Poster", "N/A")
        return poster if poster.startswith("http") else None
    except Exception as error:
        print("OMDb failed for", title, "->", error)
        return None


def _poster_from_tmdb(title, year):
    if not TMDB_KEY:
        return None
    query = urllib.parse.urlencode({"api_key": TMDB_KEY, "query": title, "year": year})
    try:
        results = _read_json("https://api.themoviedb.org/3/search/movie?" + query).get("results", [])
        if results and results[0].get("poster_path"):
            return "https://image.tmdb.org/t/p/w500" + results[0]["poster_path"]
    except Exception as error:
        print("TMDb failed for", title, "->", error)
    return None


def placeholder_svg(title):
    """A built-in poster (SVG), so a card never shows a broken image."""
    words, lines = html.escape(title).split(), [""]
    for word in words:                       # wrap the title to about 14 characters a line
        if len(lines[-1]) + len(word) > 14 and lines[-1]:
            lines.append("")
        lines[-1] = (lines[-1] + " " + word).strip()
    text = "".join(f'<tspan x="150" dy="{0 if i == 0 else 30}">{line}</tspan>'
                   for i, line in enumerate(lines[:5]))
    return ('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="450" viewBox="0 0 300 450">'
            '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            '<stop offset="0" stop-color="#2a1f3d"/><stop offset="1" stop-color="#0f0b16"/></linearGradient></defs>'
            '<rect width="300" height="450" fill="url(#g)"/>'
            '<text x="150" y="150" font-size="56" text-anchor="middle">🎬</text>'
            f'<text x="150" y="230" fill="#f5c518" font-family="Helvetica, Arial, sans-serif" font-size="24" '
            f'font-weight="700" text-anchor="middle">{text}</text></svg>')


def get_poster_url(title, year):
    """Return a poster URL, or None if no source has one (then use placeholder_svg)."""
    key = f"{title} ({year})"
    with _lock:
        if key in _cache:
            return _cache[key]
    with _network_lock:                      # never several lookups at the same moment
        with _lock:
            if key in _cache:                # filled while we waited
                return _cache[key]
        url = (_poster_from_wikipedia(title, year) or _poster_from_omdb(title, year)
               or _poster_from_tmdb(title, year))
    if url:                                  # not found or offline: try again next time
        _remember(key, url)
    return url
