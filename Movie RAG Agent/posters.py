"""Poster lookup. Only for looks, not part of RAG.

Order: Wikipedia (free, no key) -> OMDb -> TMDb (only if you set their keys)
-> a built-in SVG title card. Results are saved in posters_cache.json, so each
poster is looked up once, even across restarts.
"""

import html
import json
import os
import ssl
import threading
import urllib.parse
import urllib.request
from pathlib import Path

OMDB_KEY = os.getenv("OMDB_API_KEY", "")
TMDB_KEY = os.getenv("TMDB_API_KEY", "")
CACHE_FILE = Path(__file__).parent / "posters_cache.json"
HEADERS = {"User-Agent": "MovieRAGAgent/1.0 (student project)"}

try:                     # macOS Python often lacks root certificates; certifi brings its own
    import certifi
    SSL_CONTEXT = ssl.create_default_context(cafile=certifi.where())
except ImportError:
    SSL_CONTEXT = ssl.create_default_context()

_lock = threading.Lock()
try:
    _cache = json.loads(CACHE_FILE.read_text(encoding="utf-8"))
except Exception:
    _cache = {}


def _read_json(url):
    request = urllib.request.Request(url, headers=HEADERS)
    with urllib.request.urlopen(request, timeout=8, context=SSL_CONTEXT) as response:
        return json.loads(response.read().decode())


def _poster_from_wikipedia(title, year):
    """The film's Wikipedia article image is almost always its poster."""
    for page in (f"{title} ({year} film)", f"{title} (film)", title):
        query = urllib.parse.urlencode({
            "action": "query", "format": "json", "redirects": 1, "titles": page,
            "prop": "pageimages", "piprop": "thumbnail", "pithumbsize": 500, "pilicense": "any",
        })
        try:
            pages = _read_json("https://en.wikipedia.org/w/api.php?" + query)["query"]["pages"]
            for info in pages.values():
                if "thumbnail" in info:
                    return info["thumbnail"]["source"]
        except Exception as error:
            print("Wikipedia poster failed for", page, "->", error)
            return None
    return None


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
    url = (_poster_from_wikipedia(title, year) or _poster_from_omdb(title, year)
           or _poster_from_tmdb(title, year))
    if url is None:                          # not found or offline: try again next time
        return None
    with _lock:
        _cache[key] = url
        try:
            CACHE_FILE.write_text(json.dumps(_cache, indent=1), encoding="utf-8")
        except OSError:
            pass
    return url
