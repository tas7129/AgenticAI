"""Poster lookup and movie cards. Only for looks, not part of RAG.

Tries OMDb, then TMDb, then a plain placeholder. Keys are optional and come from
the environment (OMDB_API_KEY, TMDB_API_KEY), never from the code.
"""

import html
import json
import os
import urllib.parse
import urllib.request
from concurrent.futures import ThreadPoolExecutor
from functools import lru_cache

OMDB_KEY = os.getenv("OMDB_API_KEY", "")
TMDB_KEY = os.getenv("TMDB_API_KEY", "")


def _read_json(url):
    with urllib.request.urlopen(url, timeout=5) as response:
        return json.loads(response.read().decode())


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
            return "https://image.tmdb.org/t/p/w300" + results[0]["poster_path"]
    except Exception as error:
        print("TMDb failed for", title, "->", error)
    return None


def _placeholder(title):
    """A built-in poster (an SVG data URL), so no extra website is needed."""
    words, lines = html.escape(title).split(), [""]
    for word in words:                       # wrap the title to about 14 characters a line
        if len(lines[-1]) + len(word) > 14 and lines[-1]:
            lines.append("")
        lines[-1] = (lines[-1] + " " + word).strip()
    text = "".join(f'<tspan x="90" dy="{0 if i == 0 else 22}">{line}</tspan>'
                   for i, line in enumerate(lines[:5]))
    svg = ('<svg xmlns="http://www.w3.org/2000/svg" width="180" height="267">'
           '<rect width="100%" height="100%" fill="#1a1625"/>'
           '<text x="90" y="40" font-size="34" text-anchor="middle">🎬</text>'
           f'<text x="90" y="110" fill="#f5c518" font-family="sans-serif" font-size="17" '
           f'font-weight="bold" text-anchor="middle">{text}</text></svg>')
    return "data:image/svg+xml;charset=utf-8," + urllib.parse.quote(svg)


@lru_cache(maxsize=256)          # each poster is looked up once per server start
def get_poster_url(title, year):
    return _poster_from_omdb(title, year) or _poster_from_tmdb(title, year) or _placeholder(title)


def movies_to_html(movies, heading):
    """One card per movie. Posters are fetched in parallel. Every value is HTML-escaped."""
    if not movies:
        return ""
    with ThreadPoolExecutor(max_workers=6) as pool:
        posters = list(pool.map(lambda m: get_poster_url(m["title"], m["year"]), movies))

    cards = []
    for movie, poster in zip(movies, posters):
        e = {k: html.escape(str(v)) for k, v in movie.items()}
        genres = "".join(f'<span class="chip">{html.escape(g.strip())}</span>'
                         for g in movie["genre"].split(","))
        cards.append(f"""
        <div class="movie-card">
          <img src="{html.escape(poster)}" alt="{e['title']} poster" loading="lazy"
               onerror="this.onerror=null;this.src='{_placeholder(movie['title'])}'">
          <div class="movie-body">
            <h3>{e['title']} <span class="year">({e['year']})</span></h3>
            <div class="meta"><span class="rating">★ {e['rating']}</span>{genres}</div>
            <p class="cast"><b>Cast:</b> {e['cast']}</p>
            <p>{e['overview']}</p>
            <p class="review">“{e['review']}”</p>
          </div>
        </div>""")
    return f'<h2 class="cards-heading">{html.escape(heading)}</h2>' + "".join(cards)
