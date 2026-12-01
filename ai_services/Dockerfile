FROM python:3.11-slim
WORKDIR /app
ENV SENTENCE_TRANSFORMERS_HOME=/models HF_HOME=/models U2NET_HOME=/models/u2net
RUN apt-get update && apt-get install -y --no-install-recommends libglib2.0-0 libgl1 && rm -rf /var/lib/apt/lists/*
RUN pip install --no-cache-dir flask gunicorn sentence-transformers pillow "rembg[cpu]"
COPY api_vector.py hosted.py ./
CMD ["sh", "-c", "gunicorn --bind 0.0.0.0:${PORT:-10000} --workers 1 --threads 1 --timeout 180 hosted:app"]
