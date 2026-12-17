"""Movie RAG Agent: a Gradio web app around the LangGraph agent in agent.py.

Run locally:   python app.py     (needs GOOGLE_API_KEY, see .env.example)
On Render the start command is also `python app.py` (see README).
"""

import html
import os
import time
import uuid

import gradio as gr

try:                                   # load a local .env file if python-dotenv is installed
    from dotenv import load_dotenv
    load_dotenv()
except ImportError:
    pass

import agent
from posters import movies_to_html

# Build the vector store and the graph once, when the server starts.
agent.get_collection()
APP = agent.build_app() if os.getenv("GOOGLE_API_KEY") else None

EXAMPLES = [
    "Something like Interstellar, but shorter and more hopeful",
    "A funny animated movie the whole family can enjoy",
    "Movies with Tom Hanks",
    "The top rated sci-fi movies",
    "A tense thriller for a late night",
]

EMPTY_CARDS = '<div class="empty">Movie cards for the agent\'s picks will appear here.</div>'


def steps_to_html(steps):
    items = "".join(f"<li><code>{html.escape(s)}</code></li>" for s in steps)
    return f'<ol class="steps">{items}</ol>'


def add_question(message, history):
    """Show the question in the chat right away, before the agent starts working."""
    message = (message or "").strip()
    if not message:
        return gr.skip(), history, ""
    return "", history + [{"role": "user", "content": message}], message


def respond(message, history, thread_id):
    """Runs the agent. Returns the updated chat, cards, steps and thread id."""
    thread_id = thread_id or str(uuid.uuid4())        # one conversation per browser tab
    if not message:
        return history, gr.skip(), gr.skip(), thread_id

    if APP is None:
        reply = ("The app has no Gemini API key yet. Put `GOOGLE_API_KEY=your-key` in the "
                 "`.env` file next to app.py (or in the host's secrets) and restart.")
        return history + [{"role": "assistant", "content": reply}], gr.skip(), "", thread_id

    print(f"\nQuestion: {message}")
    started = time.time()
    try:
        answer, found, steps = agent.ask(APP, message, thread_id)
    except Exception as error:                          # quota, wrong model name, network...
        print(f"Agent error after {time.time() - started:.1f}s:", repr(error)[:1000])
        reply = ("Sorry, the agent hit an error talking to Gemini "
                 f"(model `{agent.LLM_MODEL}`). Details: `{type(error).__name__}: {str(error)[:400]}`")
        return history + [{"role": "assistant", "content": reply}], gr.skip(), "", thread_id

    for step in steps:
        print("  ", step)
    print(f"   done in {time.time() - started:.1f}s")

    picked = agent.pick_recommended(answer, found)
    if picked:
        cards = movies_to_html(picked, "The agent's picks")
    elif found:
        cards = movies_to_html(found, "What the search found")
    else:
        cards = gr.skip()                               # e.g. "hello": keep the old cards

    return history + [{"role": "assistant", "content": answer}], cards, steps_to_html(steps), thread_id


def new_chat():
    return [], EMPTY_CARDS, "", str(uuid.uuid4())


CSS = """
.gradio-container {max-width: 1250px !important; margin: auto;}
#hero h1 {font-size: 2.1rem; margin-bottom: .2rem;}
#hero p {opacity: .8; margin-top: 0;}
.movie-card {display: flex; gap: 16px; padding: 14px; margin-bottom: 14px; border-radius: 14px;
  background: linear-gradient(135deg, #221c2e, #17131f); border: 1px solid #3a3150; color: #eee;
  animation: rise .45s ease both;}
.movie-card:nth-child(3) {animation-delay: .08s} .movie-card:nth-child(4) {animation-delay: .16s}
.movie-card img {width: 120px; height: 178px; object-fit: cover; border-radius: 8px; flex-shrink: 0;
  box-shadow: 0 6px 18px rgba(0,0,0,.45);}
.movie-body h3 {margin: 0 0 6px; font-size: 1.2rem; color: #fff !important;}
.movie-body .year {color: #aaa; font-weight: 400;}
.movie-card p, .movie-card b {color: #e9e4f2 !important;}
.movie-body p {margin: 5px 0; font-size: .93rem; line-height: 1.4;}
.movie-card .review {font-style: italic; color: #c9c2d8 !important;}
.meta {display: flex; flex-wrap: wrap; gap: 6px; align-items: center;}
.rating {color: #f5c518; font-weight: 700; margin-right: 4px;}
.chip {background: #3a3150; color: #e6dcff; padding: 1px 9px; border-radius: 999px; font-size: .78rem;}
.cards-heading {font-size: 1.05rem; text-transform: uppercase; letter-spacing: .08em; color: #b45309 !important;}
.empty {padding: 40px 20px; text-align: center; opacity: .6; border: 1px dashed #555; border-radius: 14px;}
.steps {margin: 0; padding-left: 1.2rem;} .steps li {margin: 3px 0;}
@keyframes rise {from {opacity: 0; transform: translateY(12px);} to {opacity: 1; transform: none;}}
"""

THEME = gr.themes.Soft(primary_hue="amber", secondary_hue="purple", neutral_hue="slate")

with gr.Blocks(title="Movie RAG Agent") as demo:
    thread_id = gr.State(None)

    gr.Markdown(
        "# 🎬 Movie RAG Agent\n"
        "Ask for a movie by mood, genre, plot or actor. A **LangGraph** agent powered by **Gemini** "
        "decides when to search a **ChromaDB** vector store of 32 movies, and answers only from what it finds. "
        "Follow-up questions remember the conversation.",
        elem_id="hero",
    )

    with gr.Row(equal_height=False):
        with gr.Column(scale=5):
            chatbot = gr.Chatbot(label="Chat", height=470, buttons=["copy"],
                                 placeholder="Try one of the examples below, or ask anything about movies.")
            with gr.Row():
                box = gr.Textbox(placeholder="e.g. a heartwarming animated movie for the whole family",
                                 show_label=False, scale=5, autofocus=True)
                send = gr.Button("Ask", variant="primary", scale=1)
            gr.Examples(EXAMPLES, inputs=box, label="Examples")
            with gr.Accordion("How the agent got there (graph path)", open=False):
                steps_view = gr.HTML()
            clear = gr.Button("New chat", variant="secondary")
        with gr.Column(scale=6):
            cards_view = gr.HTML(EMPTY_CARDS)

    pending = gr.State("")                              # the question waiting for an answer
    for trigger in (box.submit, send.click):
        trigger(add_question, [box, chatbot], [box, chatbot, pending], queue=False).then(
            respond, [pending, chatbot, thread_id], [chatbot, cards_view, steps_view, thread_id])
    clear.click(new_chat, None, [chatbot, cards_view, steps_view, thread_id])
    chatbot.clear(new_chat, None, [chatbot, cards_view, steps_view, thread_id])   # the bin icon

if __name__ == "__main__":
    # Render (and most hosts) tell the app which port to use through $PORT.
    port = int(os.getenv("PORT", "7860"))
    host = "0.0.0.0" if os.getenv("PORT") else "127.0.0.1"
    demo.queue(default_concurrency_limit=2).launch(
        server_name=host, server_port=port, theme=THEME, css=CSS, show_error=True)
